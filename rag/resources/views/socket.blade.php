@php($socket=config('broadcasting.connections.reverb'))
<script>window.chatConfig=@js(['key'=>$socket['key'],'host'=>$socket['options']['host'],'port'=>(int)$socket['options']['port'],'tls'=>$socket['options']['useTLS'],'id'=>$bot->id]);</script>
@vite('resources/js/socket.js')
