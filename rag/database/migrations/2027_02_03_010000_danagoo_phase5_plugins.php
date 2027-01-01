<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Phase 5: plugin SDK + add-ons. Additive only, everything default off. */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('plugin_installations')) Schema::create('plugin_installations', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('organization_id')->index();
            $t->unsignedBigInteger('bot_id')->nullable()->index();
            $t->string('plugin_key')->index(); $t->string('version')->default('1.0.0');
            $t->boolean('enabled')->default(false); $t->json('settings')->nullable();
            $t->string('health')->default('installed'); $t->text('last_error')->nullable();
            $t->timestamps(); $t->unique(['organization_id','bot_id','plugin_key']);
        });
        if (!Schema::hasTable('customer_profiles')) Schema::create('customer_profiles', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('organization_id')->index();
            $t->unsignedBigInteger('bot_id')->index(); $t->string('external_id')->nullable();
            $t->string('name')->nullable(); $t->string('contact')->nullable();
            $t->boolean('consent')->default(false); $t->json('meta')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('leads')) Schema::create('leads', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('organization_id')->index();
            $t->unsignedBigInteger('bot_id')->index(); $t->unsignedBigInteger('profile_id')->index();
            $t->string('type')->default('general'); $t->string('status')->default('new'); $t->timestamps();
        });
        if (!Schema::hasTable('followups')) Schema::create('followups', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('organization_id')->index();
            $t->unsignedBigInteger('bot_id')->index(); $t->unsignedBigInteger('profile_id')->index();
            $t->string('kind'); $t->timestamp('due_at'); $t->string('status')->default('pending');
            $t->unsignedInteger('sent_count')->default(0); $t->timestamps();
        });
        if (!Schema::hasTable('content_drafts')) Schema::create('content_drafts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('organization_id')->index();
            $t->unsignedBigInteger('bot_id')->index(); $t->string('title');
            $t->text('body'); $t->string('status')->default('draft');
            $t->text('source_question')->nullable(); $t->timestamps();
        });
    }
    public function down(): void { /* additive: keep data */ }
};
