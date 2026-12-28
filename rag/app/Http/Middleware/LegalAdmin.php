<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LegalAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->legal_admin, 403);

        $action = $request->route()->getActionMethod();
        $roles = match ($action) {
            'index' => ['owner', 'operator', 'knowledge_admin', 'supervisor'],
            'socket','reply','copilot','presence','canned','triage' => ['owner', 'operator', 'supervisor'],
            'analytics' => ['owner', 'supervisor'],
            'save','remove','rollback','unanswered','playground' => ['owner', 'knowledge_admin', 'supervisor'],
            default => ['owner'],
        };
        abort_unless($request->user()->hasWorkspaceRole(...$roles), 403);
        if ($action === 'triage' && ($request->exists('assign_to') || $request->boolean('auto_assign'))) {
            abort_unless($request->user()->hasWorkspaceRole('owner', 'supervisor'), 403);
        }

        return $next($request);
    }
}
