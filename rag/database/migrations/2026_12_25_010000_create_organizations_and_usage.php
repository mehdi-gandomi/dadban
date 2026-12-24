<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role')->default('operator'); // owner|knowledge_admin|supervisor|operator
            $t->timestamps();
            $t->unique(['organization_id', 'user_id']);
        });

        Schema::table('legal_settings', function (Blueprint $t) {
            $t->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('usage_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete();
            $t->string('channel')->default('web'); // web|voice|telegram|...
            $t->string('provider')->nullable();
            $t->string('model')->nullable();
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->unsignedInteger('embedding_tokens')->default(0);
            $t->decimal('cost', 12, 6)->default(0);
            $t->string('currency', 3)->default('USD');
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->index(['organization_id', 'created_at']);
        });

        // Backfill: one default organization owns existing bots, and
        // existing legal admins become its owners.
        $orgId = DB::table('organizations')->insertGetId([
            'name' => 'دادبان',
            'slug' => 'dadban',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('legal_settings')->whereNull('organization_id')
            ->update(['organization_id' => $orgId]);
        foreach (DB::table('users')->where('legal_admin', true)->pluck('id') as $userId) {
            DB::table('memberships')->insertOrIgnore([
                'organization_id' => $orgId,
                'user_id' => $userId,
                'role' => 'owner',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_events');
        Schema::table('legal_settings', function (Blueprint $t) {
            $t->dropConstrainedForeignId('organization_id');
        });
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('organizations');
    }
};
