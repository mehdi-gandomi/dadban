<?php

namespace App\Http\Middleware;

use App\Models\LegalSetting;
use Closure;
use Illuminate\Http\Request;

class DemoWorkspace
{
    public function handle(Request $request, Closure $next)
    {
        if ($slug = config('app.demo_workspace')) {
            abort_if($request->is('join', 'join/*', 'api/channels/*', 'api/voice/*', 'api/stores/*'), 404);
            if ($request->user()) {
                abort_unless($request->user()->canUseDemoHost(), 403);
            }
            $bot = $request->route('bot');
            if ($bot !== null) {
                $id = $bot instanceof LegalSetting ? $bot->id : $bot;
                abort_unless(LegalSetting::whereKey($id)->whereHas('organization', fn ($org) => $org->where('slug', $slug))->exists(), 404);
            }
        }

        return $next($request);
    }
}
