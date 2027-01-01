<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'display_name', 'avatar_path', 'operator_status', 'working_hours', 'working_days', 'operator_welcome'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function operatorPresenceStatus(): string
    {
        if (in_array($this->operator_status, ['busy', 'offline'], true)) {
            return $this->operator_status;
        }
        $presence = DB::table('operator_presence')->where('user_id', $this->id)->first();
        $seen = $presence?->last_seen_at ? Carbon::parse($presence->last_seen_at) : null;

        return ($presence && $presence->available && $seen && $seen->gt(now()->subMinutes(3))) ? 'online' : 'offline';
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? asset('storage/'.$this->avatar_path) : null;
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'memberships')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function belongsToOrganization(Organization|int $organization): bool
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()->whereKey($id)->exists();
    }

    public function roleIn(Organization|int $organization): ?string
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()->whereKey($id)->first()?->pivot->role;
    }

    public function hasWorkspaceRole(string ...$roles): bool
    {
        return in_array($this->roleIn($this->ensureOrganization()), $roles, true);
    }

    /** Resolve the selected workspace only through current memberships. */
    public function ensureOrganization(): Organization
    {
        $selected = session('workspace_id');
        if ($selected && ($org = $this->organizations()->whereKey($selected)->first())) {
            return $org;
        }

        $org = $this->organizations()->orderBy('organizations.id')->first();
        if ($org) {
            return $org;
        }
        abort_unless($this->legal_admin, 403);

        return DB::transaction(function () {
            $default = Organization::where('slug', 'dadban')->lockForUpdate()->firstOrFail();
            $org = $this->organizations()->orderBy('organizations.id')->first();
            if ($org) {
                return $org;
            }

            // Only the first legacy administrator can claim the initial installation.
            if ($default->members()->exists()) {
                $org = Organization::create(['slug' => 'workspace-'.Str::uuid(), 'name' => $this->name]);
            } else {
                $org = $default;
                LegalSetting::whereNull('organization_id')->update(['organization_id' => $org->id]);
            }

            $this->organizations()->attach($org->id, ['role' => 'owner']);

            return $org;
        });
    }

    public function managesInstallation(): bool
    {
        if (! $this->legal_admin) {
            return false;
        }

        return $this->hasWorkspaceRole('owner') && ($this->ensureOrganization()->slug === 'dadban' || config('danagoo.deployment_mode') === 'self_hosted');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return ($this->legal_admin || $this->organizations()->exists()) && $this->canUseDemoHost();
    }

    public function canUseDemoHost(): bool
    {
        $slug = config('app.demo_workspace');

        return ! $slug || ($this->organizations()->count() === 1
            && $this->organizations()->where('slug', $slug)->exists());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'legal_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
