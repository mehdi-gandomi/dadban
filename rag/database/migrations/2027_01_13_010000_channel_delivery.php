<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_identities', function (Blueprint $t) {
            $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $t->dropUnique(['channel', 'external_id']);
        });
        DB::table('customer_identities')->update(['organization_id' => DB::raw('(select organization_id from customers where customers.id=customer_identities.customer_id)')]);
        Schema::table('customer_identities', fn (Blueprint $t) => $t->unique(['organization_id', 'channel', 'external_id'], 'identity_per_organization'));
        Schema::table('consultations', fn (Blueprint $t) => $t->foreignId('channel_identity_id')->nullable()->constrained('customer_identities')->nullOnDelete());
        Schema::table('legal_messages', fn (Blueprint $t) => $t->string('delivery_state', 16)->nullable());
        Schema::create('channel_receipts', function (Blueprint $t) {
            $t->string('fingerprint', 64)->primary();
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        if (DB::table('customer_identities')->groupBy('channel', 'external_id')->havingRaw('count(*) > 1')->exists()) {
            throw new RuntimeException('Export and reconcile cross-organization identities before rollback.');
        }
        Schema::dropIfExists('channel_receipts');
        Schema::table('legal_messages', fn (Blueprint $t) => $t->dropColumn('delivery_state'));
        Schema::table('consultations', fn (Blueprint $t) => $t->dropConstrainedForeignId('channel_identity_id'));
        Schema::table('customer_identities', function (Blueprint $t) {
            $t->dropUnique('identity_per_organization');
            $t->dropConstrainedForeignId('organization_id');
            $t->unique(['channel', 'external_id']);
        });
    }
};
