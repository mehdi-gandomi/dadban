<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('organizations', function (Blueprint $t) {
            $t->decimal('monthly_cost_cap', 12, 2)->nullable();
            $t->unsignedTinyInteger('usage_alert_percent')->default(80);
            $t->string('plan')->default('free');
            $t->unsignedInteger('monthly_conversation_quota')->nullable();
        });
        Schema::table('usage_events', function (Blueprint $t) {
            $t->uuid('consultation_id')->nullable()->index();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action')->index();
            $t->string('subject_type')->nullable();
            $t->string('subject_id')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('audit_logs');
        Schema::table('usage_events', fn (Blueprint $t) => $t->dropColumn('consultation_id'));
        Schema::table('organizations', fn (Blueprint $t) => $t->dropColumn(['monthly_cost_cap','usage_alert_percent','plan','monthly_conversation_quota']));
    }
};
