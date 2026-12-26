<?php

use App\Models\LegalSetting;
use App\Models\User;
use App\Services\WordPressSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('wordpress sync imports posts into knowledge and channels page loads', function () {
    Http::fake([
        'example.com/wp-json/wp/v2/posts*' => Http::response([[
            'title' => ['rendered' => 'مطلب نمونه'],
            'content' => ['rendered' => '<p>'.str_repeat('متن مطلب نمونه برای آموزش ربات. ', 10).'</p>'],
            'link' => 'https://example.com/post-1',
        ]]),
        'example.com/wp-json/wp/v2/pages*' => Http::response([]),
    ]);
    $bot = LegalSetting::find(1);
    $count = app(WordPressSync::class)->sync($bot, 'https://example.com');
    expect($count)->toBe(1)
        ->and($bot->sources()->where('source_type', 'wordpress')->exists())->toBeTrue();
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $this->get('/admin/channels-management')->assertOk()->assertSee(__('ui.muchat.wp_sync'));
});
