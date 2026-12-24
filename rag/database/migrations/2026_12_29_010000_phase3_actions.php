<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('connectors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->string('type'); // woocommerce|custom
            $t->string('base_url');
            $t->boolean('enabled')->default(true);
            $t->timestamps();
            $t->unique(['organization_id', 'type']);
        });
        Schema::create('connector_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->string('action');
            $t->string('idempotency_key')->unique();
            $t->string('status')->default('proposed'); // proposed|confirmed|done|failed
            $t->json('payload')->nullable();
            $t->json('result')->nullable();
            $t->timestamps();
        });
        Schema::create('customer_otps', function (Blueprint $t) {
            $t->id();
            $t->string('identity')->index();
            $t->string('code_hash');
            $t->timestamp('expires_at');
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('name')->nullable();
            $t->timestamps();
            $t->index(['organization_id', 'phone']);
        });
        Schema::create('customer_identities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('channel');
            $t->string('external_id');
            $t->timestamps();
            $t->unique(['channel', 'external_id']);
        });
    }
    public function down(): void {
        foreach (['customer_identities','customers','customer_otps','connector_actions','connectors'] as $n) {
            Schema::dropIfExists($n);
        }
    }
};
