<?php

use App\Jobs\AnswerChat;
use App\Models\LegalSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('widget has no external search checkbox and bot default keeps prior behavior', function () {
    $bot = LegalSetting::current();
    expect((bool) $bot->external_search)->toBeTrue();
    $this->withoutVite()->get('/widget/'.$bot->id)->assertOk()
        ->assertDontSee('id="external"', false)
        ->assertDontSee(__('ui.widget.s41'));
});

test('admin external search toggle controls answering, not the visitor payload', function () {
    Queue::fake();
    $bot = LegalSetting::current();
    $bot->update(['external_search' => false]);
    $key = str_repeat('a', 64);
    $this->withToken($key)->postJson('/api/widget/'.$bot->id, [
        'text' => 'سلام، سؤال دارم', 'external' => true,
    ])->assertOk();
    Queue::assertPushed(AnswerChat::class, fn (AnswerChat $job) => $job->external === false);

    $bot->update(['external_search' => true]);
    $this->withToken($key)->postJson('/api/widget/'.$bot->id, [
        'text' => 'سؤال دوم من این است',
    ])->assertOk();
    Queue::assertPushed(AnswerChat::class, fn (AnswerChat $job) => $job->external === true);
});
