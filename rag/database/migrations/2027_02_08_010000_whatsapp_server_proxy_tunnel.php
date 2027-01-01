<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_servers')) {
            return;
        }
        Schema::table('whatsapp_servers', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_servers', 'proxy')) {
                $table->text('proxy')->nullable();
            }
            if (! Schema::hasColumn('whatsapp_servers', 'tunnel_url')) {
                $table->string('tunnel_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('whatsapp_servers')) {
            Schema::table('whatsapp_servers', function (Blueprint $table) {
                $table->dropColumn(array_filter(['proxy', 'tunnel_url'], fn ($c) => Schema::hasColumn('whatsapp_servers', $c)));
            });
        }
    }
};
