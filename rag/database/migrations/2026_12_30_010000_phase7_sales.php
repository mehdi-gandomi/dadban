<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->string('plan');
            $t->decimal('amount', 14, 2)->default(0);
            $t->string('status')->default('pending'); // pending|paid|failed
            $t->timestamp('period_start')->nullable();
            $t->timestamp('period_end')->nullable();
            $t->timestamps();
        });
        Schema::table('organizations', function (Blueprint $t) {
            $t->timestamp('trial_ends_at')->nullable();
            $t->timestamp('plan_renews_at')->nullable();
        });
    }
    public function down(): void {
        Schema::dropIfExists('invoices');
        Schema::table('organizations', fn (Blueprint $t) => $t->dropColumn(['trial_ends_at', 'plan_renews_at']));
    }
};
