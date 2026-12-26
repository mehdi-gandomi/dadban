@php($socket=config('broadcasting.connections.reverb'))
<script>window.chatConfig=@js(['key'=>$socket['key'],'host'=>$socket['options']['host'],'port'=>(int)$socket['options']['port'],'tls'=>$socket['options']['useTLS'],'id'=>$bot->id,'strings'=>['reconnecting'=>__('ui.socket.reconnecting'),'connected'=>__('ui.socket.connected'),'access_error'=>__('ui.socket.access_error'),'unavailable'=>__('ui.socket.unavailable')]]);</script>
@vite('resources/js/socket.js')
