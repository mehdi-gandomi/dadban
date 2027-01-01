<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            Schema::create('plans', function (Blueprint $t) {
                $t->id();
                $t->string('code')->unique();
                $t->string('name');
                $t->unsignedBigInteger('price_toman')->nullable(); // null = not priced yet (Mehdi decides)
                $t->unsignedSmallInteger('trial_days')->default(14);
                $t->json('limits')->nullable();
                $t->json('features')->nullable();
                $t->string('key_mode')->default('platform')->index();
                $t->boolean('is_active')->default(true);
                $t->unsignedSmallInteger('sort')->default(0);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
                $t->string('status')->default('trialing')->index();
                $t->timestamp('trial_ends_at')->nullable();
                $t->timestamp('current_period_start')->nullable();
                $t->timestamp('current_period_end')->nullable();
                $t->timestamp('grace_ends_at')->nullable();
                $t->boolean('cancel_at_period_end')->default(false);
                $t->timestamp('canceled_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
                $t->unsignedBigInteger('invoice_id')->nullable()->index();
                $t->string('gateway')->default('test');
                $t->string('authority')->nullable()->unique();
                $t->unsignedBigInteger('amount_toman')->default(0);
                $t->string('status')->default('pending')->index();
                $t->json('payload')->nullable();
                $t->timestamp('paid_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('onboarding_events')) {
            Schema::create('onboarding_events', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('event')->index();
                $t->json('meta')->nullable();
                $t->timestamps();
            });
        }
        Schema::table('invoices', function (Blueprint $t) {
            if (! Schema::hasColumn('invoices', 'subscription_id')) {
                $t->unsignedBigInteger('subscription_id')->nullable()->index();
            }
            if (! Schema::hasColumn('invoices', 'due_at')) {
                $t->timestamp('due_at')->nullable();
            }
            if (! Schema::hasColumn('invoices', 'paid_at')) {
                $t->timestamp('paid_at')->nullable();
            }
        });
        Schema::table('organizations', function (Blueprint $t) {
            if (! Schema::hasColumn('organizations', 'subscription_status')) {
                $t->string('subscription_status')->default('legacy')->index();
            }
            if (! Schema::hasColumn('organizations', 'billing_enforced')) {
                $t->boolean('billing_enforced')->default(false);
            }
            if (! Schema::hasColumn('organizations', 'onboarding_state')) {
                $t->json('onboarding_state')->nullable();
            }
            if (! Schema::hasColumn('organizations', 'widget_domain')) {
                $t->string('widget_domain')->nullable();
            }
            if (! Schema::hasColumn('organizations', 'widget_verified_at')) {
                $t->timestamp('widget_verified_at')->nullable();
            }
            if (! Schema::hasColumn('organizations', 'signup_source')) {
                $t->string('signup_source')->nullable();
            }
        });
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'phone')) {
                $t->string('phone')->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'phone_verified_at')) {
                $t->timestamp('phone_verified_at')->nullable();
            }
        });
        // BYOK: customer-owned provider keys, scoped to org and optionally one bot.
        Schema::table('ai_services', function (Blueprint $t) {
            if (! Schema::hasColumn('ai_services', 'organization_id')) {
                $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            }
            if (! Schema::hasColumn('ai_services', 'bot_id')) {
                $t->unsignedBigInteger('bot_id')->nullable()->index();
            }
            if (! Schema::hasColumn('ai_services', 'purpose')) {
                $t->string('purpose')->default('any')->index();
            }
            if (! Schema::hasColumn('ai_services', 'key_owner')) {
                $t->string('key_owner')->default('platform')->index();
            }
            if (! Schema::hasColumn('ai_services', 'fallback_to_platform')) {
                $t->boolean('fallback_to_platform')->default(false);
            }
            if (! Schema::hasColumn('ai_services', 'last_tested_at')) {
                $t->timestamp('last_tested_at')->nullable();
            }
            if (! Schema::hasColumn('ai_services', 'last_test_ok')) {
                $t->boolean('last_test_ok')->nullable();
            }
        });
        $now = now();
        foreach ([
            ['trial', 'آزمایشی', null, 14, ['bots' => 1, 'operators' => 2, 'sources' => 20, 'conversations' => 100, 'cost_cap' => 5], ['catalog' => false, 'graph' => false, 'channels' => false, 'byok' => true], 1],
            ['starter', 'شروع', null, 0, ['bots' => 2, 'operators' => 5, 'sources' => 100, 'conversations' => 1000, 'cost_cap' => 50], ['catalog' => true, 'graph' => false, 'channels' => false, 'byok' => true], 2],
            ['growth', 'رشد', null, 0, ['bots' => 10, 'operators' => 20, 'sources' => 1000, 'conversations' => 10000, 'cost_cap' => 300], ['catalog' => true, 'graph' => true, 'channels' => true, 'byok' => true], 3],
            // BYOK plans: cheaper because token cost is on the customer's key.
            // Prices stay null/configurable until Mehdi sets final numbers.
            ['starter_byok', 'شروع با کلید شما', null, 0, ['bots' => 2, 'operators' => 5, 'sources' => 100, 'conversations' => 1000, 'cost_cap' => 0], ['catalog' => true, 'graph' => false, 'channels' => false, 'byok' => true], 4, 'byok'],
            ['growth_byok', 'رشد با کلید شما', null, 0, ['bots' => 10, 'operators' => 20, 'sources' => 1000, 'conversations' => 10000, 'cost_cap' => 0], ['catalog' => true, 'graph' => true, 'channels' => true, 'byok' => true], 5, 'byok'],
        ] as $row) {
            [$code,$name,$price,$trial,$limits,$features,$sort] = $row;
            $keyMode = $row[7] ?? 'platform';
            DB::table('plans')->insertOrIgnore(['code' => $code, 'name' => $name, 'price_toman' => $price, 'trial_days' => $trial,
                'limits' => json_encode($limits), 'features' => json_encode($features), 'key_mode' => $keyMode, 'is_active' => true, 'sort' => $sort,
                'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        // Additive phase: never drop customer billing data on rollback.
    }
};
