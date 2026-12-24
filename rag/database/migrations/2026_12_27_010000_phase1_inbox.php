<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('consultations', function (Blueprint $t) {
            $t->string('status')->default('open')->index(); // open|pending|resolved
            $t->string('priority')->default('normal'); // low|normal|high|urgent
            $t->json('tags')->nullable();
            $t->string('channel')->default('web');
            $t->string('handoff_reason')->nullable();
            $t->text('summary')->nullable();
            $t->timestamp('assigned_at')->nullable();
            $t->timestamp('first_response_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('sla_due_at')->nullable();
            $t->unsignedTinyInteger('csat')->nullable();
        });
        Schema::create('internal_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('consultation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('canned_replies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('operator_presence', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->boolean('available')->default(true);
            $t->unsignedInteger('max_open')->default(10);
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('operator_presence');
        Schema::dropIfExists('canned_replies');
        Schema::dropIfExists('internal_notes');
        Schema::table('consultations', fn (Blueprint $t) => $t->dropColumn(['status','priority','tags','channel','handoff_reason','summary','assigned_at','first_response_at','resolved_at','sla_due_at','csat']));
    }
};
