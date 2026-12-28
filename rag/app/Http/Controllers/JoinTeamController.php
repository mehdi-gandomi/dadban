<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JoinTeamController extends Controller
{
    public function __invoke(Request $request)
    {
        $account = $request->user();
        $data = $request->validate(['code' => 'required|string|size:48'] + ($account ? [] : [
            'email' => 'required|email|max:254',
            'name' => 'required|string|max:80',
            'password' => 'required|string|confirmed|min:12|max:128',
        ]));
        $email = strtolower($account?->email ?? $data['email']);
        [$user, $workspace] = DB::transaction(function () use ($data, $email, $account) {
            $invite = DB::table('team_invitations')->where('digest', hash('sha256', $data['code']))->where('email', $email)
                ->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $invite) {
                throw ValidationException::withMessages(['code' => 'کد معتبر نیست، منقضی شده یا برای ایمیل دیگری صادر شده است.']);
            }
            if ($account) {
                $user = User::lockForUpdate()->findOrFail($account->id);
                if (! $user->legal_admin || strtolower($user->email) !== $email || $user->belongsToOrganization($invite->organization_id)) {
                    throw ValidationException::withMessages(['code' => 'وضعیت حساب یا عضویت فعلی اجازهٔ پیوستن به این تیم را نمی‌دهد.']);
                }
            } else {
                if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
                    throw ValidationException::withMessages(['code' => 'ابتدا وارد حساب خود شوید و سپس به صفحهٔ دعوت برگردید.']);
                }
                $user = new User(['name' => $data['name'], 'email' => $email, 'password' => $data['password']]);
                $user->legal_admin = true;
                $user->save();
            }
            $user->organizations()->attach($invite->organization_id, ['role' => $invite->role]);
            DB::table('team_invitations')->where('id', $invite->id)->delete();
            AuditLog::record('team.join', $invite->organization_id, $user, ['role' => $invite->role]);

            return [$user, $invite->organization_id];
        });
        if (! $account) {
            Auth::login($user);
        }
        $request->session()->regenerate();
        $request->session()->put('workspace_id', $workspace);

        return redirect('/admin/bot-home');
    }
}
