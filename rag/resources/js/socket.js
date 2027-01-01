import Pusher from 'pusher-js';

async function connect(config, handlers) {
    const {key, host, port, tls, id} = config;
    const {visitor, update, sync, status} = handlers;
    const headers = {Accept: 'application/json'};
    let channel = 'private-desk.' + id;
    if (visitor) {
        headers.Authorization = 'Bearer ' + visitor;
        const bytes = new TextEncoder().encode(id + ':' + visitor);
        const hash = new Uint8Array(await crypto.subtle.digest('SHA-256', bytes));
        channel = 'private-widget.' + Array.from(hash, n => n.toString(16).padStart(2,'0')).join('');
    } else {
        headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content ?? document.querySelector('[name=_token]').value;
    }
    // Without a key/host there is nothing to connect to: say so instead of
    // sitting on "reconnecting" forever, and keep the widget live by
    // polling sync() until the page is reloaded with a fixed config.
    if (!key || !host) {
        status('unavailable');
        const poll = setInterval(sync, 5000);
        return () => clearInterval(poll);
    }
    const client = new Pusher(key, {
        cluster: 'mt1', wsHost: host, wsPort: port, wssPort: port,
        forceTLS: tls, enabledTransports: ['ws','wss'], disableStats: true,
        channelAuthorization: {
            endpoint: (visitor ? '/api/widget/' : '/admin/') + id + '/socket',
            headers, transport: 'ajax'
        }
    });
    // Until the subscription succeeds the socket is not usable, so poll
    // sync() as a fallback: messages still arrive (a few seconds late)
    // even when Reverb is down, instead of the widget looking stuck.
    // If connecting takes too long, stop claiming "reconnecting" and say
    // live connection is unavailable; Pusher keeps retrying underneath
    // and a later subscription flips the status back to connected.
    let subscribed = false;
    const poll = setInterval(() => { if (!subscribed) sync(); }, 5000);
    let unavailableTimer = null;
    const armUnavailable = () => {
        clearTimeout(unavailableTimer);
        unavailableTimer = setTimeout(() => {
            if (!subscribed) status('unavailable');
        }, 8000);
    };
    armUnavailable();
    status('connecting');
    client.connection.bind('state_change', ({current})=>{
        if (current === 'connected') {
            // The websocket itself is up: show the solid green dot now.
            // Channel subscription may still be in flight; polling above
            // keeps messages flowing until it succeeds, but the indicator
            // must not stay yellow on a live connection.
            clearTimeout(unavailableTimer);
            status('connected');
        } else if (!subscribed) {
            status('connecting');
            armUnavailable();
        }
    });
    const subscription = client.subscribe(channel);
    subscription.bind('pusher:subscription_succeeded',()=>{
        subscribed = true;
        clearInterval(poll);
        clearTimeout(unavailableTimer);
        status('connected');
        sync();
    });
    subscription.bind('pusher:subscription_error',()=>{
        // A channel-auth hiccup on a live websocket is not a disconnect:
        // polling fallback is already running, keep the green dot.
        if (client.connection.state !== 'connected') status('error');
    });
    subscription.bind('chat.updated',update);
    if (handlers.delta) subscription.bind('chat.delta',handlers.delta);
    const restore = e => { if (e.persisted) sync(); };
    window.addEventListener('pageshow', restore);
    return () => {
        clearInterval(poll);
        clearTimeout(unavailableTimer);
        window.removeEventListener('pageshow', restore);
        client.unsubscribe(channel);
        client.disconnect();
    };
}

if (window.chatConfig && window.chatHandlers) {
    connect(window.chatConfig, window.chatHandlers).catch(()=>window.chatHandlers.status('unavailable'));
}

class InboxSocket extends HTMLElement {
    connectedCallback() {
        const config = JSON.parse(this.dataset.config);
        const owner = this.closest('[wire\\:id]').getAttribute('wire:id');
        const status = state => { this.textContent = config.strings[state === 'connecting' ? 'reconnecting' : state === 'error' ? 'access_error' : state] ?? ''; };
        const refresh = () => {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                if (this.isConnected) window.Livewire?.find(owner)?.$refresh();
            }, 120);
        };
        // Only renew an existing opt-in. Never re-enable a pause from another tab.
        this.heartbeat = setInterval(async () => {
            if (!this.parentElement?.querySelector('[data-presence="1"]')) return;
            try {
                const result = await fetch('/admin/presence', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({heartbeat: true}),
                });
                if (!result.ok || !(await result.json()).ok) refresh();
            } catch {
                status('connecting');
            }
        }, 60000);
        this.connection = connect(config, {status, update: refresh, sync: refresh})
            .catch(() => status('unavailable'));
    }

    disconnectedCallback() {
        clearInterval(this.heartbeat);
        clearTimeout(this.timer);
        this.connection?.then(disconnect => disconnect?.());
    }
}

if (!customElements.get('dadban-inbox')) customElements.define('dadban-inbox', InboxSocket);
