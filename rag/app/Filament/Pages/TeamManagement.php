<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Consultation;
use App\Services\ChatSocket;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\User;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class TeamManagement extends Page
{
    use WithFileUploads;
    public ?int $profileUserId = null;
    public string $displayName = '';
    public string $operatorStatus = 'offline';
    public string $workingHours = '';
    public string $workingDays = '';
    public string $operatorWelcome = '';
    public $avatar = null;

    public const ROLES = ['operator' => 'پشتیبان', 'supervisor' => 'سرپرست', 'knowledge_admin' => 'مدیر منابع'];

    protected string $view = 'filament.pages.team-management';

    public string $email = '';

    public string $role = 'operator';

    #[Locked]
    public string $invitation = '';

    public static function getNavigationLabel(): string
    {
        return 'اعضای تیم';
    }

    public function getTitle(): string
    {
        return 'اعضای تیم';
    }

    public static function getNavigationGroup(): string
    {
        return __('ui.muchat.group_bot');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    private function org()
    {
        abort_unless(static::canAccess(), 403);

        return auth()->user()->ensureOrganization();
    }

    public function invite(): void
    {
        $org = $this->org();
        $this->invitation = '';
        $this->email = strtolower(trim($this->email));
        $this->validate(['email' => 'required|email|max:254', 'role' => ['required', Rule::in(array_keys(self::ROLES))]]);
        if ($org->members()->whereRaw('lower(users.email) = ?', [$this->email])->exists()) {
            $this->addError('email', 'این همکار عضو همین تیم است. نقش او را در فهرست اعضا تغییر دهید.');

            return;
        }
        $code = Str::random(48);
        DB::table('team_invitations')->upsert([
            'email' => $this->email, 'organization_id' => $org->id, 'role' => $this->role,
            'digest' => hash('sha256', $code), 'expires_at' => now()->addDay(),
        ], ['organization_id', 'email'], ['role', 'digest', 'expires_at']);
        $this->invitation = $code;
        AuditLog::record('team.invite', $org->id, null, ['role' => $this->role]);
        $this->reset('email', 'role');
    }

    public function invitations()
    {
        return DB::table('team_invitations')->where('organization_id', $this->org()->id)
            ->where('expires_at', '>', now())->get(['id', 'email', 'role', 'expires_at']);
    }

    public function cancel(int $id): void
    {
        DB::table('team_invitations')->where('organization_id', $this->org()->id)->where('id', $id)->delete();
        $this->invitation = '';
    }

    public function members()
    {
        return $this->org()->members()->orderBy('name')->get(['users.id', 'name', 'email']);
    }

    public function updateMember(int $id, string $role): void
    {
        $org = $this->org();
        abort_unless($role === 'remove' || isset(self::ROLES[$role]), 422);
        abort_if($id === auth()->id(), 403);
        DB::transaction(function () use ($id, $role, $org) {
            $org->newQuery()->lockForUpdate()->findOrFail($org->id);
            $member = $org->members()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($member->pivot->role === 'owner', 403);
            if ($role === 'remove') {
                $org->members()->detach($id);
                if (! $member->organizations()->exists()) {
                    $member->forceFill(['legal_admin' => false, 'remember_token' => null])->save();
                }
            } else {
                $org->members()->updateExistingPivot($id, ['role' => $role]);
            }
            if (in_array($role, ['remove', 'knowledge_admin'], true)) {
                $chats = Consultation::whereIn('bot_id', $org->bots()->select('id'))->where('operator_id', $id)->where('status', '!=', 'resolved')->lockForUpdate()->get();
                foreach ($chats as $chat) {
                    $chat->update(['operator_id' => null, 'assigned_at' => null, 'state' => 'waiting', 'status' => 'open']);
                    DB::afterCommit(fn () => ChatSocket::publish($chat, (int) $chat->messages()->max('id')));
                }
            }
            AuditLog::record('team.role', $org->id, $member, ['role' => $role]);
        });
    }

    public function editProfile(int $id): void { $u = User::findOrFail($id); $this->profileUserId = $id; $this->displayName = (string) ($u->display_name ?? $u->name); $this->operatorStatus = (string) ($u->operator_status ?? 'offline'); $this->workingHours = (string) ($u->working_hours ?? ''); $this->workingDays = (string) ($u->working_days ?? ''); $this->operatorWelcome = (string) ($u->operator_welcome ?? ''); }
    public function saveProfile(): void {
        $this->org();
        $this->validate(['profileUserId' => 'required|exists:users,id', 'displayName' => 'nullable|string|max:120', 'operatorStatus' => 'required|in:online,offline,busy', 'workingHours' => 'nullable|string|max:120', 'workingDays' => 'nullable|string|max:120', 'operatorWelcome' => 'nullable|string|max:300', 'avatar' => 'nullable|image|max:2048']);
        $data = ['display_name' => $this->displayName ?: null, 'operator_status' => $this->operatorStatus, 'working_hours' => $this->workingHours ?: null, 'working_days' => $this->workingDays ?: null, 'operator_welcome' => $this->operatorWelcome ?: null];
        if ($this->avatar) $data['avatar_path'] = $this->avatar->store('operators', 'public');
        User::findOrFail($this->profileUserId)->forceFill($data)->save();
        $this->avatar = null;
        Notification::make()->title(__('users.profile_saved'))->success()->send();
    }
}
