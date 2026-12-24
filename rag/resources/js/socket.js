import Pusher from 'pusher-js';

async function connect() {
    const {key, host, port, tls, id} = window.chatConfig;
    const {visitor, update, sync, status} = window.chatHandlers;
    const headers = {Accept: 'application/json'};
    let channel = 'private-desk.' + id;
    if (visitor) {
        headers.Authorization = 'Bearer ' + visitor;
        const bytes = new TextEncoder().encode(id + ':' + visitor);
        const hash = new Uint8Array(await crypto.subtle.digest('SHA-256', bytes));
        channel = 'private-widget.' + Array.from(hash, n => n.toString(16).padStart(2,'0')).join('');
    } else {
        headers['X-CSRF-TOKEN'] = document.querySelector('[name=_token]').value;
    }
    const client = new Pusher(key, {
        cluster: 'mt1', wsHost: host, wsPort: port, wssPort: port,
        forceTLS: tls, enabledTransports: ['ws','wss'], disableStats: true,
        channelAuthorization: {
            endpoint: (visitor ? '/api/widget/' : '/admin/') + id + '/socket',
            headers, transport: 'ajax'
        }
    });
    client.connection.bind('state_change', ({current})=>{
        if (current !== 'connected') status('در حال اتصال مجدد…');
    });
    const subscription = client.subscribe(channel);
    subscription.bind('pusher:subscription_succeeded',()=>{status('متصل');sync()});
    subscription.bind('pusher:subscription_error',()=>status('خطای دسترسی به چت زنده'));
    subscription.bind('chat.updated',update);
    subscription.bind('chat.delta',window.chatHandlers.delta);
    window.addEventListener('pageshow',e=>{if(e.persisted)sync()});
}
connect().catch(()=>window.chatHandlers.status('اتصال زنده در دسترس نیست'));
