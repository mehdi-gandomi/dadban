<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SignupService
{
    /**
     * Self-serve signup: user + organization + owner + first bot + trial,
     * idempotent per email (double submit returns the same workspace).
     *
     * @return array{user:User, organization:Organization, created:bool}
     */
    public function register(string $name, string $email, string $password, string $company, string $template = 'general', ?string $phone = null): array
    {
        $existing = User::where('email', $email)->first();
        if ($existing && $existing->organizations()->exists()) {
            return ['user' => $existing, 'organization' => $existing->organizations()->first(), 'created' => false];
        }

        return DB::transaction(function () use ($name, $email, $password, $company, $template, $phone, $existing) {
            $user = $existing ?? User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            if ($phone) {
                $user->forceFill(['phone' => $phone])->save();
            }
            $org = app(OnboardingService::class)->createOrganization($user, $company, $template, 'trial');
            $org->forceFill(['billing_enforced' => true, 'signup_source' => 'self_serve'])->save();
            app(SubscriptionService::class)->startTrial($org);
            DB::table('onboarding_events')->insert([
                ['organization_id' => $org->id, 'user_id' => $user->id, 'event' => 'signup', 'meta' => json_encode(['template' => $template]), 'created_at' => now(), 'updated_at' => now()],
                ['organization_id' => $org->id, 'user_id' => $user->id, 'event' => 'organization_created', 'meta' => null, 'created_at' => now(), 'updated_at' => now()],
            ]);

            return ['user' => $user, 'organization' => $org->fresh(), 'created' => true];
        });
    }
}
