<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// Phase 6 (self-hosted): additive only, idempotent, no data rewritten.
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('self_hosted_licenses')) {
            Schema::create('self_hosted_licenses', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->string('customer_name')->nullable();
                $t->string('plan')->default('self_hosted');
                $t->json('addons')->nullable();
                $t->string('key_hash')->unique();
                $t->string('status')->default('active');
                $t->timestamp('issued_at')->nullable();
                $t->timestamp('expires_at')->nullable();
                $t->timestamp('activated_at')->nullable();
                $t->timestamps();
            });
        }
    }
    public function down(): void { Schema::dropIfExists('self_hosted_licenses'); }
};
