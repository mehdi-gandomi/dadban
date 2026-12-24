<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;

class CustomerAuth
{
    /** Issue a one-time code; delivery (SMS) is wired by the operator. Returns code for the sender only. */
    public function issue(string $identity): string
    {
        $code = (string) random_int(100000, 999999);
        DB::table('customer_otps')->insert([
            'identity' => $identity,
            'code_hash' => hash('sha256', $identity.':'.$code),
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $code;
    }

    public function verify(string $identity, string $code): bool
    {
        $row = DB::table('customer_otps')->where('identity', $identity)
            ->whereNull('verified_at')->where('expires_at', '>', now())
            ->latest('id')->first();
        if (! $row || ! hash_equals($row->code_hash, hash('sha256', $identity.':'.$code))) {
            return false;
        }
        DB::table('customer_otps')->where('id', $row->id)->update(['verified_at' => now()]);

        return true;
    }

    public function isVerified(string $identity): bool
    {
        return DB::table('customer_otps')->where('identity', $identity)
            ->whereNotNull('verified_at')->where('verified_at', '>', now()->subHours(12))->exists();
    }
}
