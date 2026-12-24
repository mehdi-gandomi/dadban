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

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    /** First organization, bootstrapping legacy legal admins into the default one. */
    public function ensureOrganization(): Organization
    {
        $org = $this->organizations()->orderBy('organizations.id')->first();
        if ($org) {
            return $org;
        }
        $org = Organization::firstOrCreate(['slug' => 'dadban'], ['name' => 'دادبان']);
        $this->organizations()->syncWithoutDetaching([$org->id => ['role' => 'owner']]);
        LegalSetting::whereNull('organization_id')->update(['organization_id' => $org->id]);

        return $org;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->legal_admin;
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
            'password' => 'hashed',
        ];
    }
}
