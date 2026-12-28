<?php

use App\Filament\Pages\TeamManagement;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('an invited existing operator must sign in as the recipient and keeps previous memberships', function () {
    $owner = User::factory()->create(['legal_admin' => true]);
    $this->actingAs($owner);
    $team = $owner->ensureOrganization();
    $recipient = User::factory()->create(['legal_admin' => true]);
    $previous = $recipient->ensureOrganization();
    $page = Livewire::test(TeamManagement::class);
    $page->set('email', $owner->email)->call('invite')->assertHasErrors('email');
    $code = $page->set('email', $recipient->email)->call('invite')->assertHasNoErrors()->get('invitation');
    $this->post('/join', ['code' => $code, 'email' => $recipient->email])->assertSessionHasErrors('code');
    auth()->logout();
    $this->get('/join/login')->assertRedirect('/admin/login')->assertSessionHas('url.intended', url('/join'));
    $this->actingAs($recipient)->get('/join')->assertOk()->assertSee($recipient->email)->assertDontSee('name="password"', false);
    $this->post('/join', ['code' => $code])->assertRedirect('/admin/bot-home')->assertSessionHas('workspace_id', $team->id);
    expect($recipient->roleIn($team))->toBe('operator')->and($recipient->roleIn($previous))->toBe('owner');
    $this->post('/join', ['code' => $code])->assertSessionHasErrors('code');
});

test('team invite joins one operator, limits writes, expires on use and releases chats after revocation', function () {
    $owner = User::factory()->create(['legal_admin' => true]);
    $this->actingAs($owner)->get('/admin/team-management')->assertOk()->assertSee('کد دعوت');
    $page = Livewire::test(TeamManagement::class)->set('email', 'operator@example.test')->call('invite')->assertHasNoErrors();
    $code = $page->get('invitation');
    $this->assertDatabaseMissing('team_invitations', ['digest' => $code]);
    auth()->logout();
    $data = ['email' => 'operator@example.test', 'code' => $code, 'name' => 'پشتیبان اول', 'password' => 'test-password-value', 'password_confirmation' => 'test-password-value'];
    $this->get('/join')->assertOk();
    $this->post('/join', $data)->assertRedirect('/admin/bot-home');
    $agent = auth()->user();
    expect($agent->roleIn($owner->ensureOrganization()))->toBe('operator');
    $this->get('/admin/inbox-management')->assertOk();
    $this->get('/admin/team-management')->assertForbidden();
    $this->get('/admin/legal-settings')->assertForbidden();
    $this->get('/admin/knowledge-management')->assertForbidden();
    $this->post('/admin/bots', ['name' => 'forbidden'])->assertForbidden();
    $this->post('/admin/1/sources', [])->assertForbidden();
    $chat = Consultation::create(['owner' => 'customer', 'bot_id' => 1, 'state' => 'human', 'operator_id' => $agent->id, 'title' => 'سوال']);
    auth()->logout();
    $this->post('/join', $data)->assertSessionHasErrors('code');
    Livewire::actingAs($owner)->test(TeamManagement::class)->call('updateMember', $agent->id, 'remove');
    expect($agent->fresh()->legal_admin)->toBeFalse()->and($chat->refresh()->state)->toBe('waiting')->and($chat->operator_id)->toBeNull();
});

test('team management disallows owner creation via invitation, protects owners and expires invitations', function () {
    $owner = User::factory()->create(['legal_admin' => true]);
    $page = Livewire::actingAs($owner)->test(TeamManagement::class)->set('email', 'staff@example.test')->set('role', 'owner')->call('invite')->assertHasErrors('role');
    $page->set('role', 'supervisor')->call('invite')->assertHasNoErrors();
    $code = $page->get('invitation');
    Livewire::test(TeamManagement::class)->call('updateMember', $owner->id, 'remove')->assertForbidden();
    auth()->logout();
    $this->travel(25)->hours();
    $this->postJson('/join', ['code' => $code, 'email' => 'staff@example.test', 'name' => 'Test', 'password' => 'test-password-value', 'password_confirmation' => 'test-password-value'])->assertUnprocessable();
    $this->assertDatabaseMissing('users', ['email' => 'staff@example.test']);
});
