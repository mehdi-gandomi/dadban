<?php

use App\Jobs\AnswerChat;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);
function deskAdmin(): User
{
    $admin = User::factory()->create(['legal_admin' => true]);

    return $admin;
}
test('only administrators manage bots and their individual sources', function () {
    $this->get('/admin/legal-settings')->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->get('/admin/legal-settings')->assertForbidden();
    $response = $this->actingAs(deskAdmin())->post('/admin/bots', ['name' => 'فروشگاه']);
    $shop = LegalSetting::where('name', 'فروشگاه')->sole();
    $response->assertRedirect("/admin/legal-settings/{$shop->id}/edit");
    $this->get("/admin/workspace?bot={$shop->id}&tab=inbox")->assertRedirect("/admin/inbox-management?bot={$shop->id}");
    $this->get("/admin/workspace?bot={$shop->id}&tab=embed")->assertRedirect("/admin/embed-management?bot={$shop->id}");
    $this->get("/admin/inbox-management?bot={$shop->id}")->assertOk()->assertSee('فروشگاه');
    $this->get("/admin/embed-management?bot={$shop->id}")->assertOk()->assertSee('فروشگاه');
    $this->get("/admin/workspace?bot={$shop->id}&tab=sources")->assertRedirect("/admin/knowledge-management?bot={$shop->id}");
    $this->get("/admin/workspace?bot={$shop->id}&tab=settings")->assertRedirect("/admin/legal-settings/{$shop->id}/edit");
    $this->post("/admin/{$shop->id}/sources", ['title' => 'ارسال', 'body' => 'ارسال رایگان', 'url' => 'https://example.org', 'active' => 1])->assertRedirect();
    $this->delete('/admin/1/sources/'.$shop->sources()->sole()->id)->assertNotFound();
    Http::preventStrayRequests();
    foreach ([1, $shop->id] as $expectedRefs => $id) {
        $url = '/api/widget/'.$id;
        $response = $this->withToken(str_repeat('a', 64))->postJson($url, ['text' => 'ارسال', 'external' => false])->assertOk()->json();
        $this->getJson($url)->assertJsonCount($expectedRefs, 'messages.1.refs');
    }
});
test('widget, origin restrictions and disabled bots', function () {
    $this->get('/embed/1/widget.js')->assertOk();
    $this->get('/widget/1')->assertOk()->assertSee('پشتیبان انسانی');
    $this->getJson('/api/widget/1')->assertUnauthorized();
    LegalSetting::find(1)->update(['enabled' => false]);
    $this->get('/widget/1')->assertNotFound();
    $this->get('/embed/1/widget.js')->assertNotFound();
});
test('handoff invalidates late answers and isolates visitors', function () {
    Http::preventStrayRequests();
    $url = '/api/widget/1';
    $this->withToken(str_repeat('b', 64));
    Queue::fake();
    $first = $this->postJson($url, ['text' => 'قانون مدنی', 'external' => true])->json();
    $id = $first['id'];
    $this->postJson($url, ['chat' => $id, 'human' => true, 'text' => 'اپراتور', 'external' => true])->assertOk();
    Queue::assertPushed(AnswerChat::class, function ($job) {
        app()->call([$job, 'handle']);

        return true;
    });
    $this->actingAs(deskAdmin())->post('/admin/desk/'.$id, ['text' => 'سلام'])->assertRedirect();
    $this->get('/admin/inbox-management?bot=1&chat='.$id)->assertOk()->assertSee('سلام');
    $this->getJson($url)->assertJsonPath('messages.3.role', 'human')->assertJsonCount(4, 'messages');
    $this->withToken(str_repeat('c', 64))->getJson($url)->assertJsonCount(0, 'messages');
    $this->postJson($url, ['chat' => $id, 'text' => 'تست', 'external' => false])->assertNotFound();
});
test('optional avalai only uses cited material', function () {
    config(['legal.providers.avalai.key' => 'test']);
    LegalSetting::find(1)->update(['model' => 'test-model']);
    Http::fake(['mcp.dadrasai.com/*' => Http::response(['result' => ['content' => [['text' => "1. نمونه\nبند نمونه\nمتن کامل: https://dadrasai.com/laws/123"]]]]), 'api.avalai.ir/*' => Http::response(['choices' => [['message' => ['content' => 'طبق متن [1]']]]])]);
    $url = '/api/widget/1';
    $this->withToken(str_repeat('d', 64));
    $r = $this->postJson($url, ['text' => 'بند نمونه', 'external' => true])->json();
    $this->getJson($url)->assertJsonPath('messages.1.body', 'طبق متن [1]');
    Http::assertSentCount(2);
});
