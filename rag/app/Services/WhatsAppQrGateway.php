<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\WhatsAppServer;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Client for the separate Go WhatsApp core (QR-linked number, unofficial).
 * Contract mirrors the core's HTTP API: secret in the path, site identity is
 * sha1(site_url), accounts are keyed by a per-bot "unique", and the core
 * calls back into Laravel (link/received/messages/sent) with system_token.
 * The core keeps the WhatsApp session; Laravel never stores it.
 */
class WhatsAppQrGateway
{
    public function config(LegalSetting $bot): array
    {
        $config = app(ChannelGateway::class)->settings($bot, 'whatsapp_qr');
        $server = $this->selectedServer($bot);
        if ($server) {
            $config['gateway_url'] = $server->baseUrl();
            $config['token'] = $server->secret;
            $config['wsid'] = $server->id;
            $config['proxy'] = $server->proxy ?: ($config['proxy'] ?? null);
            $config['tunnel_url'] = $server->tunnel_url ?: ($config['tunnel_url'] ?? null);
        }

        return $config;
    }

    public function selectedServer(LegalSetting $bot): ?WhatsAppServer
    {
        if (! Schema::hasTable('whatsapp_servers')) {
            return null;
        }
        $id = Cache::get("whatsapp_qr:{$bot->id}:server_id");

        return $id ? WhatsAppServer::where('active', true)->find($id) : WhatsAppServer::where('active', true)->orderBy('id')->first();
    }

    public function selectServer(LegalSetting $bot, int $serverId): void
    {
        Cache::forever("whatsapp_qr:{$bot->id}:server_id", $serverId);
    }

    /** Probe any server (panel test): version + linked account count. */
    public function probeServer(WhatsAppServer $server): array
    {
        $version = Http::withoutRedirecting()->timeout(10)->get($server->baseUrl())->throw()->json('data.version');
        $total = Http::withoutRedirecting()->timeout(15)
            ->get($server->baseUrl().'/accounts/total/'.$this->siteUnique().'/'.$server->secret)->throw()->json('data');

        return ['version' => $version, 'accounts' => is_array($total) ? ($total['total'] ?? count($total)) : $total];
    }

    public function base(LegalSetting $bot): string
    {
        return rtrim((string) ($this->config($bot)['gateway_url'] ?? ''), '/');
    }

    public function siteUnique(): string
    {
        return sha1(url('/'));
    }

    public function unique(LegalSetting $bot): string
    {
        $config = $this->config($bot);
        if (! empty($config['unique'])) {
            return (string) $config['unique'];
        }

        return Cache::rememberForever("whatsapp_qr:{$bot->id}:unique",
            fn () => 'bot'.$bot->id.'-'.Str::lower(Str::random(16)));
    }

    public function account(LegalSetting $bot): array
    {
        return [
            'unique' => $this->unique($bot),
            'wid' => Cache::get("whatsapp_qr:{$bot->id}:wid"),
            'status' => Cache::get("whatsapp_qr:{$bot->id}:status", 'disconnected'),
        ];
    }

    /** Core version probe: GET {base}/ -> {data:{version}}. */
    public function check(LegalSetting $bot): string
    {
        $response = Http::withoutRedirecting()->timeout(10)->get($this->base($bot))->throw();

        return (string) ($response->json('data.version') ?? 'ok');
    }

    /** Create/link an account; returns the QR string to render for phone scan. */
    public function createQr(LegalSetting $bot): string
    {
        $config = $this->config($bot);
        $this->assertConfigured($config);
        $response = Http::withoutRedirecting()->asForm()->timeout(60)
            ->post($this->base($bot).'/accounts/create/'.$config['token'], [
                'system_token' => $config['system_token'] ?? $config['webhook_secret'] ?? '',
                'site_unique' => $this->siteUnique(),
                'site_url' => url('/api'),
                'api_token' => $config['webhook_secret'] ?? 'none',
                'wsid' => $config['wsid'] ?? 1,
                'unique' => $this->unique($bot),
                'uid' => $bot->id,
                'hash' => hash('sha256', (string) $bot->organization_id),
                'os' => config('app.name'),
                'proxy' => $config['proxy'] ?? '',
                'tunnel_url' => $config['tunnel_url'] ?? '',
            ])->throw();
        $qr = $response->json('data.qr');
        if ((int) $response->json('status') !== 200 || ! is_string($qr) || $qr === '') {
            throw new RuntimeException('WhatsApp QR core did not return a QR code');
        }
        Cache::forever("whatsapp_qr:{$bot->id}:status", 'waiting_scan');

        return $qr;
    }

    public function status(LegalSetting $bot): array
    {
        $config = $this->config($bot);
        $this->assertConfigured($config);
        $response = Http::withoutRedirecting()->timeout(30)->get(
            $this->base($bot).'/accounts/status/'.$this->siteUnique().'/'.$this->unique($bot).'/'.$config['token'])->throw();
        $data = (array) ($response->json('data') ?? []);
        $wid = $data['wid'] ?? Cache::get("whatsapp_qr:{$bot->id}:wid");
        if ($wid) {
            Cache::forever("whatsapp_qr:{$bot->id}:wid", $wid);
            Cache::forever("whatsapp_qr:{$bot->id}:status", 'connected');
        }

        return ['data' => $data] + $this->account($bot);
    }

    public function disconnect(LegalSetting $bot): void
    {
        $config = $this->config($bot);
        $this->assertConfigured($config);
        Http::withoutRedirecting()->timeout(60)->get(
            $this->base($bot).'/accounts/delete/'.$this->siteUnique().'/'.$this->unique($bot).'/'.$config['token'])->throw();
        Cache::forget("whatsapp_qr:{$bot->id}:wid");
        Cache::forever("whatsapp_qr:{$bot->id}:status", 'disconnected');
    }

    public function send(LegalSetting $bot, string $recipient, string $message): void
    {
        $config = $this->config($bot);
        $this->assertConfigured($config);
        $response = Http::withoutRedirecting()->asForm()->timeout(30)->post(
            $this->base($bot).'/chats/send/'.$this->siteUnique().'/'.$this->unique($bot).'/'.$config['token'],
            ['id' => (string) Str::uuid(), 'recipient' => ltrim($recipient, '+'), 'message' => $message])->throw();
        if ((int) $response->json('status') !== 200) {
            throw new RuntimeException('WhatsApp QR core rejected the message');
        }
    }

    /** Groups the linked number has joined, from the Go core. */
    public function groups(LegalSetting $bot): array
    {
        return $this->coreList($bot, 'groups');
    }

    /** Contacts known to the linked number, from the Go core. */
    public function contacts(LegalSetting $bot): array
    {
        return $this->coreList($bot, 'contacts');
    }

    private function coreList(LegalSetting $bot, string $kind): array
    {
        $config = $this->config($bot);
        $this->assertConfigured($config);
        $response = Http::withoutRedirecting()->timeout(30)->get(
            $this->base($bot).'/'.$kind.'/'.$this->siteUnique().'/'.$this->unique($bot).'/'.$config['token'])->throw();

        return (array) ($response->json('data.'.$kind) ?? []);
    }

    /** Download an incoming media file from the core; returns raw bytes. */
    public function downloadMedia(LegalSetting $bot, string $file): ?string
    {
        $config = $this->config($bot);
        if (empty($config['gateway_url']) || empty($config['token']) || $file === '') {
            return null;
        }
        $response = Http::withoutRedirecting()->timeout(60)->get(
            $this->base($bot).'/files/download/'.$this->siteUnique().'/'.$this->unique($bot).'/'.$config['token'].'/'.basename($file));

        return $response->successful() ? $response->body() : null;
    }

    /** Render a QR string as inline SVG (Simple QrCode if installed, else Filament's QR library). */
    public function qrSvg(string $qr): ?string
    {
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            return (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::size(240)->generate($qr);
        }
        if (class_exists(\chillerlan\QRCode\QRCode::class)) {
            $options = new \chillerlan\QRCode\QROptions(['outputType' => \chillerlan\QRCode\Output\QRMarkupSVG::class, 'svgAddXmlHeader' => false]);

            return (new \chillerlan\QRCode\QRCode($options))->render($qr);
        }

        return null;
    }

    private function assertConfigured(array $config): void
    {
        if (empty($config['gateway_url']) || empty($config['token'])) {
            throw new RuntimeException('WhatsApp QR core is not configured');
        }
    }
}
