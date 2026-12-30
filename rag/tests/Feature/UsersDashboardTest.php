<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;

uses(RefreshDatabase::class);

test('login lands on dashboard and users is a filament resource', function () {
    $owner = User::factory()->create(['legal_admin' => true, 'name' => 'مدیر']);
    $owner->ensureOrganization();
    $this->actingAs($owner)->get('/admin')->assertRedirect('/admin/dashboard');
    $this->get('/admin/dashboard')->assertOk()->assertSee('داشبورد')->assertSee('پیام‌های کاربران');
    $this->get('/admin/users')->assertOk()->assertSee('مدیریت کاربران')->assertSee('ساخت کاربر');
    Livewire::actingAs($owner)->test(CreateUser::class)
        ->fillForm(['name' => 'پشتیبان یک', 'email' => 'support1@example.test', 'password' => 'long-password-123', 'role' => 'operator', 'operator_status' => 'online'])
        ->call('create')->assertHasNoFormErrors();
    $created = User::where('email', 'support1@example.test')->sole();
    expect($created->legal_admin)->toBeTrue()
        ->and($created->roleIn($owner->ensureOrganization()))->toBe('operator');
    Livewire::actingAs($owner)->test(ListUsers::class)->assertCanSeeTableRecords([$owner, $created]);
});
