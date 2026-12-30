<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);
test('operator profile shows in widget header data', function () {
    $user = User::factory()->create(['legal_admin' => true, 'display_name' => 'سارا پشتیبان', 'operator_status' => 'online', 'working_hours' => '۹ تا ۱۷', 'working_days' => 'شنبه تا پنجشنبه']);
    DB::table('operator_presence')->insert(['user_id' => $user->id, 'available' => true, 'max_open' => 5, 'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    expect($user->operatorPresenceStatus())->toBe('online');
    $this->get('/widget/1')->assertOk()->assertSee('سارا پشتیبان')->assertSee('id="ops"', false);
});
