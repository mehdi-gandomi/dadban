<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationsDataColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_data_supports_filament_format_query(): void
    {
        $this->assertTrue(Schema::hasTable('notifications'));
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => 1,
            'data' => json_encode(['format' => 'filament', 'title' => 'x']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $count = DB::table('notifications')
            ->where('data->format', 'filament')
            ->whereNull('read_at')
            ->count();
        $this->assertSame(1, $count);
    }
}
