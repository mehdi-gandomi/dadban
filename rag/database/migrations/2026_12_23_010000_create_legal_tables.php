<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('legal_admin')->default(false));
        Schema::create('legal_settings', function (Blueprint $t) {
            $t->text('instructions')->nullable();
            $t->boolean('enabled')->default(true);
            $t->string('name')->default('دادبان');
            $t->string('color')->default('#18564c');
            $t->string('welcome')->default('سلام، دربارهٔ کدام قانون سؤال دارید؟');
            $t->text('origins')->nullable();
            $t->id();
            $t->boolean('dadras')->default(true);
            $t->string('provider')->default('avalai');
            $t->string('model')->nullable();
            $t->timestamps();
        });
        DB::table('legal_settings')->insert(['name' => 'دادبان']);
        Schema::create('legal_sources', function (Blueprint $t) {
            $t->foreignId('bot_id')->constrained('legal_settings');
            $t->id();
            $t->string('title');
            $t->text('url');
            $t->longText('body');
            $t->boolean('active')->default(false);
            $t->timestamps();
        });
        Schema::create('consultations', function (Blueprint $t) {
            $t->foreignId('bot_id')->constrained('legal_settings');
            $t->uuid('id')->primary();
            $t->string('owner')->index();
            $t->string('title');
            $t->string('state')->default('bot');
            $t->foreignId('operator_id')->nullable()->constrained('users');
            $t->timestamps();
        });
        Schema::create('legal_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('consultation_id')->constrained()->cascadeOnDelete();
            $t->string('role');
            $t->text('body');
            $t->json('refs')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['legal_messages', 'consultations', 'legal_sources', 'legal_settings'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('legal_admin'));
    }
};
