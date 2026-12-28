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
@vite('resources/js/socket.js')
