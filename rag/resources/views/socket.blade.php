@php($socket=config('broadcasting.connections.reverb'))
@if(config('app.demo_workspace'))
@php($socket['public_host'] = request()->getHost())
@php($socket['public_port'] = 443)
@php($socket['public_tls'] = true)
@endif
@php($config = ['key'=>$socket['key'],'host'=>$socket['public_host'],'port'=>(int)$socket['public_port'],'tls'=>$socket['public_tls'],'id'=>$bot->id,'strings'=>['reconnecting'=>__('ui.socket.reconnecting'),'connected'=>__('ui.socket.connected'),'access_error'=>__('ui.socket.access_error'),'unavailable'=>__('ui.socket.unavailable')]])
@if($inbox ?? false)
<dadban-inbox wire:ignore wire:key="socket-{{ $bot->id }}" data-config="{{ json_encode($config) }}" role="status"></dadban-inbox>
@else
<script>window.chatConfig=@js($config);</script>
@endif
{{-- Root fix: the socket script must never depend on the Vite dev server.
     @vite() follows public/hot, so a stale hot file (vite stopped, PC off)
     pointed the widget at a dead dev server and it sat on "connecting"
     forever, in local and production alike. Resolve the built asset from
     the manifest directly, ignoring the hot file entirely: local ws and
     production wss both load the same built socket.js. --}}
@php($manifestPath = public_path('build/manifest.json'))
@php($manifest = is_file($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [])
@php($socketAsset = $manifest['resources/js/socket.js']['file'] ?? null)
@if($socketAsset)
<script type="module" src="{{ asset('build/'.$socketAsset) }}"></script>
@endif
