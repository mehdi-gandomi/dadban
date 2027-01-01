// WhatsApp QR core: our own separate service implementing the same HTTP
// contract Laravel talks to (accounts/create|status|delete, chats/send,
// callbacks to Laravel). Built on the open-source whatsmeow library.
// The WhatsApp session of each linked number stays in this service's data
// volume; Laravel never stores it. Unofficial path: numbers can be banned.
package main

import (
	"context"
	"encoding/json"
	"fmt"
	"log"
	"math/rand"
	"net/http"
	"net/url"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"sync"
	"time"

	_ "github.com/mattn/go-sqlite3"
	"go.mau.fi/whatsmeow"
	waE2E "go.mau.fi/whatsmeow/binary/proto"
	"go.mau.fi/whatsmeow/store/sqlstore"
	"go.mau.fi/whatsmeow/types"
	"go.mau.fi/whatsmeow/types/events"
	waLog "go.mau.fi/whatsmeow/util/log"
	"google.golang.org/protobuf/proto"
)

type accountMeta struct {
	SiteUnique  string `json:"site_unique"`
	SiteURL     string `json:"site_url"`
	SystemToken string `json:"system_token"`
	APIToken    string `json:"api_token"`
	WSID        string `json:"wsid"`
	Unique      string `json:"unique"`
	UID         string `json:"uid"`
	Hash        string `json:"hash"`
	Proxy       string `json:"proxy,omitempty"`
	TunnelURL   string `json:"tunnel_url,omitempty"`
}

type account struct {
	meta         accountMeta
	client       *whatsmeow.Client
	qr           string
	lastError    string
	receiveChats bool
	randomSend   bool
	randomMin    int
	randomMax    int
	queue        chan sendJob
}

type sendJob struct {
	recipient string
	message   string
	fileURL   string
	fileType  string
	caption   string
	done      chan error
}

type server struct {
	secret   string
	dataDir  string
	mu       sync.Mutex
	accounts map[string]*account
}

func main() {
	addr := envOr("WHATSAPP_QR_ADDR", ":8092")
	s := &server{
		secret:   os.Getenv("WHATSAPP_QR_SECRET"),
		dataDir:  envOr("WHATSAPP_QR_DATA", "/data"),
		accounts: map[string]*account{},
	}
	if err := os.MkdirAll(s.dataDir, 0o700); err != nil {
		log.Fatal(err)
	}
	s.restore()
	mux := http.NewServeMux()
	mux.HandleFunc("/", s.route)
	log.Printf("whatsapp-qr listening on %s", addr)
	log.Fatal(http.ListenAndServe(addr, mux))
}

func envOr(key, fallback string) string {
	if v := os.Getenv(key); v != "" {
		return v
	}
	return fallback
}

func writeJSON(w http.ResponseWriter, status int, data any) {
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(map[string]any{"status": status, "data": data})
}

func (s *server) authorized(secret string) bool {
	return s.secret != "" && secret == s.secret
}

func (s *server) route(w http.ResponseWriter, r *http.Request) {
	parts := strings.Split(strings.Trim(r.URL.Path, "/"), "/")
	if r.URL.Path == "/" {
		writeJSON(w, 200, map[string]any{"version": "1.0.0", "service": "whatsapp-qr"})
		return
	}
	// /accounts/create/{secret}
	if len(parts) == 3 && parts[0] == "accounts" && parts[1] == "create" && r.Method == http.MethodPost {
		if !s.authorized(parts[2]) {
			writeJSON(w, 403, nil)
			return
		}
		s.create(w, r)
		return
	}
	// /accounts/{status|delete}/{site}/{unique}/{secret}
	if len(parts) == 5 && parts[0] == "accounts" {
		if !s.authorized(parts[4]) {
			writeJSON(w, 403, nil)
			return
		}
		switch parts[1] {
		case "status":
			s.status(w, parts[3])
		case "delete":
			s.disconnect(w, parts[3])
		default:
			writeJSON(w, 404, nil)
		}
		return
	}
	// /accounts/total/{site}/{secret}
	if len(parts) == 4 && parts[0] == "accounts" && parts[1] == "total" {
		if !s.authorized(parts[3]) {
			writeJSON(w, 403, nil)
			return
		}
		s.mu.Lock()
		total := len(s.accounts)
		s.mu.Unlock()
		writeJSON(w, 200, map[string]any{"total": total})
		return
	}
	// /accounts/update/{site}/{unique}/{secret}
	if len(parts) == 5 && parts[0] == "accounts" && parts[1] == "update" && r.Method == http.MethodPost {
		if !s.authorized(parts[4]) {
			writeJSON(w, 403, nil)
			return
		}
		s.update(w, r, parts[3])
		return
	}
	// /files/download/{site}/{unique}/{secret}/{file}
	if len(parts) == 6 && parts[0] == "files" && parts[1] == "download" {
		if !s.authorized(parts[4]) {
			writeJSON(w, 403, nil)
			return
		}
		http.ServeFile(w, r, filepath.Join(s.dataDir, "received", parts[3], filepath.Base(parts[5])))
		return
	}
	// /groups|contacts/{site}/{unique}/{secret}
	if len(parts) == 4 && (parts[0] == "groups" || parts[0] == "contacts") {
		if !s.authorized(parts[3]) {
			writeJSON(w, 403, nil)
			return
		}
		if parts[0] == "groups" {
			s.groups(w, parts[2])
		} else {
			s.contacts(w, parts[2])
		}
		return
	}
	// /chats/send/{site}/{unique}/{secret}
	if len(parts) == 5 && parts[0] == "chats" && parts[1] == "send" && r.Method == http.MethodPost {
		if !s.authorized(parts[4]) {
			writeJSON(w, 403, nil)
			return
		}
		s.send(w, r, parts[3])
		return
	}
	writeJSON(w, 404, nil)
}

func (s *server) metaPath(unique string) string {
	return filepath.Join(s.dataDir, unique+".json")
}

func (s *server) restore() {
	entries, _ := filepath.Glob(filepath.Join(s.dataDir, "*.json"))
	for _, path := range entries {
		raw, err := os.ReadFile(path)
		if err != nil {
			continue
		}
		var meta accountMeta
		if json.Unmarshal(raw, &meta) == nil && meta.Unique != "" {
			if _, err := s.connect(meta); err != nil {
				log.Printf("restore %s: %v", meta.Unique, err)
			}
		}
	}
}

func (s *server) connect(meta accountMeta) (*account, error) {
	s.mu.Lock()
	defer s.mu.Unlock()
	if acc, ok := s.accounts[meta.Unique]; ok {
		acc.meta = meta
		return acc, nil
	}
	ctx := context.Background()
	dbPath := filepath.Join(s.dataDir, meta.Unique+".db")
	container, err := sqlstore.New(ctx, "sqlite3", "file:"+dbPath+"?_foreign_keys=on", waLog.Noop)
	if err != nil {
		return nil, err
	}
	device, err := container.GetFirstDevice(ctx)
	if err != nil {
		return nil, err
	}
	client := whatsmeow.NewClient(device, waLog.Noop)
	if meta.Proxy != "" {
		if err := client.SetProxyAddress(meta.Proxy); err != nil {
			return nil, err
		}
	}
	acc := &account{meta: meta, client: client, receiveChats: true, randomMin: 1, randomMax: 5, queue: make(chan sendJob, 100)}
	go s.worker(acc)
	client.AddEventHandler(func(evt any) { s.onEvent(acc, evt) })
	s.accounts[meta.Unique] = acc
	if client.Store.ID == nil {
		qrChan, err := client.GetQRChannel(ctx)
		if err != nil {
			return acc, err
		}
		if err := client.Connect(); err != nil {
			return acc, err
		}
		go func() {
			for evt := range qrChan {
				if evt.Event == "code" {
					acc.qr = evt.Code
				}
				if evt.Event == "success" {
					acc.qr = ""
					s.callback(acc, "link/success", url.Values{"wid": {widOf(client)}})
				}
			}
		}()
	} else if err := client.Connect(); err != nil {
		return acc, err
	}
	return acc, nil
}

func widOf(client *whatsmeow.Client) string {
	if client.Store.ID == nil {
		return ""
	}
	return client.Store.ID.User + ":" + strconv.Itoa(int(client.Store.ID.Device))
}

func (s *server) create(w http.ResponseWriter, r *http.Request) {
	if err := r.ParseForm(); err != nil {
		writeJSON(w, 422, nil)
		return
	}
	meta := accountMeta{
		SiteUnique:  r.FormValue("site_unique"),
		SiteURL:     strings.TrimRight(r.FormValue("site_url"), "/"),
		SystemToken: r.FormValue("system_token"),
		APIToken:    r.FormValue("api_token"),
		WSID:        r.FormValue("wsid"),
		Unique:      r.FormValue("unique"),
		UID:         r.FormValue("uid"),
		Hash:        r.FormValue("hash"),
		Proxy:       r.FormValue("proxy"),
		TunnelURL:   strings.TrimRight(r.FormValue("tunnel_url"), "/"),
	}
	if meta.Unique == "" || strings.ContainsAny(meta.Unique, "/\\") {
		writeJSON(w, 422, nil)
		return
	}
	raw, _ := json.Marshal(meta)
	if err := os.WriteFile(s.metaPath(meta.Unique), raw, 0o600); err != nil {
		writeJSON(w, 500, nil)
		return
	}
	acc, err := s.connect(meta)
	if err != nil {
		log.Printf("create %s: %v", meta.Unique, err)
		writeJSON(w, 500, nil)
		return
	}
	// Wait briefly for the first QR code.
	for i := 0; i < 50 && acc.qr == "" && acc.client.Store.ID == nil; i++ {
		time.Sleep(200 * time.Millisecond)
	}
	writeJSON(w, 200, map[string]any{"qr": acc.qr, "wid": widOf(acc.client)})
}

func (s *server) status(w http.ResponseWriter, unique string) {
	s.mu.Lock()
	acc, ok := s.accounts[unique]
	s.mu.Unlock()
	if !ok {
		writeJSON(w, 200, map[string]any{"connected": false})
		return
	}
	writeJSON(w, 200, map[string]any{
		"connected":  acc.client.IsConnected() && acc.client.Store.ID != nil,
		"wid":        widOf(acc.client),
		"last_error": acc.lastError,
	})
}

func (s *server) disconnect(w http.ResponseWriter, unique string) {
	s.mu.Lock()
	acc, ok := s.accounts[unique]
	if ok {
		delete(s.accounts, unique)
	}
	s.mu.Unlock()
	if ok {
		_ = acc.client.Logout(context.Background())
		acc.client.Disconnect()
		s.callback(acc, "link/unlink", url.Values{})
	}
	_ = os.Remove(s.metaPath(unique))
	writeJSON(w, 200, nil)
}

func (s *server) send(w http.ResponseWriter, r *http.Request, unique string) {
	if err := r.ParseForm(); err != nil {
		writeJSON(w, 422, nil)
		return
	}
	s.mu.Lock()
	acc, ok := s.accounts[unique]
	s.mu.Unlock()
	if !ok || acc.client.Store.ID == nil {
		writeJSON(w, 409, nil)
		return
	}
	job := sendJob{
		recipient: strings.TrimPrefix(r.FormValue("recipient"), "+"),
		message:   r.FormValue("message"),
		fileURL:   r.FormValue("file_url"),
		fileType:  r.FormValue("file_type"),
		caption:   r.FormValue("caption"),
		done:      make(chan error, 1),
	}
	select {
	case acc.queue <- job:
	default:
		writeJSON(w, 429, map[string]any{"error": "queue full"})
		return
	}
	if err := <-job.done; err != nil {
		acc.lastError = err.Error()
		log.Printf("send %s: %v", unique, err)
		writeJSON(w, 500, map[string]any{"error": err.Error()})
		return
	}
	writeJSON(w, 200, nil)
}

func (s *server) onEvent(acc *account, evt any) {
	switch e := evt.(type) {
	case *events.Message:
		if e.Info.IsFromMe {
			return
		}
		text := e.Message.GetConversation()
		if text == "" && e.Message.GetExtendedTextMessage() != nil {
			text = e.Message.GetExtendedTextMessage().GetText()
		}
		if !acc.receiveChats {
			return
		}
		fileName, fileType, caption := s.downloadMedia(acc, e)
		if text == "" {
			text = caption
		}
		if text == "" && fileName == "" {
			return
		}
		if text == "" {
			text = "[media]"
		}
		form := url.Values{
			"phone":       {e.Info.Sender.User},
			"sender_name": {e.Info.PushName},
			"message":     {text},
			"timestamp":   {strconv.FormatInt(e.Info.Timestamp.Unix(), 10)},
			"file":        {fileName},
			"file_type":   {fileType},
			"is_group":    {strconv.FormatBool(e.Info.IsGroup)},
			"chat_id":     {e.Info.Chat.String()},
		}
		s.postCallback(acc, "received", form)
	case *events.LoggedOut:
		s.callback(acc, "link/unlink", url.Values{})
	case *events.Disconnected:
		acc.lastError = "disconnected"
		go func() {
			for i := 0; i < 10 && !acc.client.IsConnected(); i++ {
				time.Sleep(time.Duration(i+1) * 5 * time.Second)
				_ = acc.client.Connect()
			}
		}()
	}
}

func (acc *account) callbackBase() string {
	if acc.meta.TunnelURL != "" {
		return strings.TrimRight(acc.meta.TunnelURL, "/") + "/api"
	}
	return acc.meta.SiteURL
}

func (s *server) callbackValues(acc *account, extra url.Values) url.Values {
	values := url.Values{
		"system_token": {acc.meta.SystemToken},
		"api_token":    {acc.meta.APIToken},
		"wsid":         {acc.meta.WSID},
		"uid":          {acc.meta.UID},
		"hash":         {acc.meta.Hash},
		"unique":       {acc.meta.Unique},
	}
	for key, vals := range extra {
		values[key] = vals
	}
	return values
}

func (s *server) callback(acc *account, path string, extra url.Values) {
	target := fmt.Sprintf("%s/whatsapp/%s?%s", acc.callbackBase(), path, s.callbackValues(acc, extra).Encode())
	resp, err := http.Get(target)
	if err != nil {
		log.Printf("callback %s: %v", path, err)
		return
	}
	resp.Body.Close()
}

func (s *server) postCallback(acc *account, path string, form url.Values) {
	for key, vals := range s.callbackValues(acc, nil) {
		form[key] = vals
	}
	resp, err := http.PostForm(acc.callbackBase()+"/whatsapp/"+path, form)
	if err != nil {
		log.Printf("callback %s: %v", path, err)
		return
	}
	resp.Body.Close()
}

// worker drains the per-account queue with rate limiting and optional
// random delay, like the reference product's random_send settings.
func (s *server) worker(acc *account) {
	for job := range acc.queue {
		if acc.randomSend && acc.randomMax > acc.randomMin {
			delay := acc.randomMin + rand.Intn(acc.randomMax-acc.randomMin+1)
			time.Sleep(time.Duration(delay) * time.Second)
		}
		job.done <- s.deliver(acc, job)
		time.Sleep(time.Second)
	}
}

func (s *server) deliver(acc *account, job sendJob) error {
	jid := types.NewJID(job.recipient, types.DefaultUserServer)
	if strings.Contains(job.recipient, "@") {
		if parsed, err := types.ParseJID(job.recipient); err == nil {
			jid = parsed
		}
	}
	ctx := context.Background()
	if job.fileURL == "" {
		_, err := acc.client.SendMessage(ctx, jid, &waE2E.Message{Conversation: proto.String(job.message)})
		return err
	}
	resp, err := http.Get(job.fileURL)
	if err != nil {
		return err
	}
	defer resp.Body.Close()
	data := make([]byte, 0, 1<<20)
	buf := make([]byte, 32<<10)
	for {
		n, readErr := resp.Body.Read(buf)
		data = append(data, buf[:n]...)
		if readErr != nil {
			break
		}
		if len(data) > 64<<20 {
			return fmt.Errorf("file too large")
		}
	}
	mediaType := whatsmeow.MediaImage
	switch job.fileType {
	case "video":
		mediaType = whatsmeow.MediaVideo
	case "audio", "voice":
		mediaType = whatsmeow.MediaAudio
	case "document":
		mediaType = whatsmeow.MediaDocument
	}
	uploaded, err := acc.client.Upload(ctx, data, mediaType)
	if err != nil {
		return err
	}
	caption := job.caption
	if caption == "" {
		caption = job.message
	}
	var msg *waE2E.Message
	switch mediaType {
	case whatsmeow.MediaVideo:
		msg = &waE2E.Message{VideoMessage: &waE2E.VideoMessage{
			URL: proto.String(uploaded.URL), DirectPath: proto.String(uploaded.DirectPath),
			MediaKey: uploaded.MediaKey, FileEncSHA256: uploaded.FileEncSHA256,
			FileSHA256: uploaded.FileSHA256, FileLength: proto.Uint64(uploaded.FileLength),
			Mimetype: proto.String(http.DetectContentType(data)), Caption: proto.String(caption),
		}}
	case whatsmeow.MediaAudio:
		msg = &waE2E.Message{AudioMessage: &waE2E.AudioMessage{
			URL: proto.String(uploaded.URL), DirectPath: proto.String(uploaded.DirectPath),
			MediaKey: uploaded.MediaKey, FileEncSHA256: uploaded.FileEncSHA256,
			FileSHA256: uploaded.FileSHA256, FileLength: proto.Uint64(uploaded.FileLength),
			Mimetype: proto.String(http.DetectContentType(data)), PTT: proto.Bool(job.fileType == "voice"),
		}}
	case whatsmeow.MediaDocument:
		msg = &waE2E.Message{DocumentMessage: &waE2E.DocumentMessage{
			URL: proto.String(uploaded.URL), DirectPath: proto.String(uploaded.DirectPath),
			MediaKey: uploaded.MediaKey, FileEncSHA256: uploaded.FileEncSHA256,
			FileSHA256: uploaded.FileSHA256, FileLength: proto.Uint64(uploaded.FileLength),
			Mimetype: proto.String(http.DetectContentType(data)), Caption: proto.String(caption),
		}}
	default:
		msg = &waE2E.Message{ImageMessage: &waE2E.ImageMessage{
			URL: proto.String(uploaded.URL), DirectPath: proto.String(uploaded.DirectPath),
			MediaKey: uploaded.MediaKey, FileEncSHA256: uploaded.FileEncSHA256,
			FileSHA256: uploaded.FileSHA256, FileLength: proto.Uint64(uploaded.FileLength),
			Mimetype: proto.String(http.DetectContentType(data)), Caption: proto.String(caption),
		}}
	}
	_, err = acc.client.SendMessage(ctx, jid, msg)
	return err
}

func (s *server) update(w http.ResponseWriter, r *http.Request, unique string) {
	if err := r.ParseForm(); err != nil {
		writeJSON(w, 422, nil)
		return
	}
	s.mu.Lock()
	acc, ok := s.accounts[unique]
	s.mu.Unlock()
	if !ok {
		writeJSON(w, 404, nil)
		return
	}
	if v := r.FormValue("receive_chats"); v != "" {
		acc.receiveChats = v != "0" && v != "1"
	}
	if v := r.FormValue("proxy"); v != "" && v != acc.meta.Proxy {
		if err := acc.client.SetProxyAddress(v); err != nil {
			writeJSON(w, 422, map[string]any{"error": err.Error()})
			return
		}
		acc.meta.Proxy = v
		raw, _ := json.Marshal(acc.meta)
		_ = os.WriteFile(s.metaPath(unique), raw, 0o600)
		acc.client.Disconnect()
		_ = acc.client.Connect()
	}
	if v := r.FormValue("tunnel_url"); v != "" {
		acc.meta.TunnelURL = strings.TrimRight(v, "/")
	}
	acc.randomSend = r.FormValue("random_send") == "1" || r.FormValue("random_send") == "2"
	if v, err := strconv.Atoi(r.FormValue("random_min")); err == nil && v >= 0 {
		acc.randomMin = v
	}
	if v, err := strconv.Atoi(r.FormValue("random_max")); err == nil && v >= acc.randomMin {
		acc.randomMax = v
	}
	writeJSON(w, 200, nil)
}

func (s *server) accountByUnique(unique string) (*account, bool) {
	s.mu.Lock()
	defer s.mu.Unlock()
	acc, ok := s.accounts[unique]
	return acc, ok
}

func (s *server) groups(w http.ResponseWriter, unique string) {
	acc, ok := s.accountByUnique(unique)
	if !ok || acc.client.Store.ID == nil {
		writeJSON(w, 409, nil)
		return
	}
	joined, err := acc.client.GetJoinedGroups(context.Background())
	if err != nil {
		writeJSON(w, 500, map[string]any{"error": err.Error()})
		return
	}
	out := []map[string]any{}
	for _, g := range joined {
		out = append(out, map[string]any{"id": g.JID.String(), "name": g.Name, "participants": len(g.Participants)})
	}
	writeJSON(w, 200, map[string]any{"groups": out})
}

func (s *server) contacts(w http.ResponseWriter, unique string) {
	acc, ok := s.accountByUnique(unique)
	if !ok || acc.client.Store.ID == nil {
		writeJSON(w, 409, nil)
		return
	}
	all, err := acc.client.Store.Contacts.GetAllContacts(context.Background())
	if err != nil {
		writeJSON(w, 500, map[string]any{"error": err.Error()})
		return
	}
	out := []map[string]any{}
	for jid, c := range all {
		name := c.FullName
		if name == "" {
			name = c.PushName
		}
		out = append(out, map[string]any{"id": jid.String(), "phone": jid.User, "name": name})
	}
	writeJSON(w, 200, map[string]any{"contacts": out})
}

// downloadMedia stores incoming image/video/audio/document and returns its
// file name for the Laravel callback (served via /files/download/...).
func (s *server) downloadMedia(acc *account, e *events.Message) (string, string, string) {
	var downloadable whatsmeow.DownloadableMessage
	ext, fileType, caption := "bin", "", ""
	switch {
	case e.Message.GetImageMessage() != nil:
		downloadable, ext, fileType, caption = e.Message.GetImageMessage(), "jpg", "image", e.Message.GetImageMessage().GetCaption()
	case e.Message.GetVideoMessage() != nil:
		downloadable, ext, fileType, caption = e.Message.GetVideoMessage(), "mp4", "video", e.Message.GetVideoMessage().GetCaption()
	case e.Message.GetAudioMessage() != nil:
		downloadable, ext, fileType = e.Message.GetAudioMessage(), "ogg", "audio"
	case e.Message.GetDocumentMessage() != nil:
		downloadable, ext, fileType, caption = e.Message.GetDocumentMessage(), "bin", "document", e.Message.GetDocumentMessage().GetCaption()
	default:
		return "", "", ""
	}
	data, err := acc.client.Download(context.Background(), downloadable)
	if err != nil {
		acc.lastError = err.Error()
		return "", "", ""
	}
	dir := filepath.Join(s.dataDir, "received", acc.meta.Unique)
	if os.MkdirAll(dir, 0o700) != nil {
		return "", "", ""
	}
	name := e.Info.ID + "." + ext
	if os.WriteFile(filepath.Join(dir, name), data, 0o600) != nil {
		return "", "", ""
	}
	return name, fileType, caption
}
