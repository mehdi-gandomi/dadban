<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\TestGateway;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function gateway(): PaymentGateway
    {
        // Real gateway plugs in here behind the same contract.
        return new TestGateway;
    }

    /** @return array{payment:Payment, redirect_url:string} */
    public function checkout(Organization $org, Plan $plan): array
    {
        return DB::transaction(function () use ($org, $plan) {
            $sub = $org->subscription()->first() ?? app(SubscriptionService::class)->startTrial($org);
            $amount = (int) ($plan->price_toman ?? 0);
            $invoiceId = DB::table('invoices')->insertGetId(['organization_id' => $org->id, 'plan' => $plan->code,
                'amount' => $amount, 'status' => 'pending', 'period_start' => now(), 'period_end' => now()->addMonth(),
                'subscription_id' => $sub->id, 'due_at' => now()->addDays(3), 'created_at' => now(), 'updated_at' => now()]);
            $payment = Payment::create(['organization_id' => $org->id, 'subscription_id' => $sub->id, 'invoice_id' => $invoiceId,
                'gateway' => $this->gateway()->name(), 'amount_toman' => $amount, 'status' => 'pending',
                'payload' => ['plan_code' => $plan->code]]);
            $checkout = $this->gateway()->createCheckout($payment);
            $payment->forceFill(['authority' => $checkout['authority']])->save();

            return ['payment' => $payment->fresh(), 'redirect_url' => $checkout['redirect_url']];
        });
    }

    /** Idempotent callback: paying twice never double-activates or double-charges state. */
    public function handleCallback(array $payload): ?Payment
    {
        $payment = Payment::where('authority', $payload['authority'] ?? '')->first();
        if (! $payment) {
            return null;
        }
        if ($payment->status === 'paid') {
            return $payment;
        }
        $result = $this->gateway()->verify($payment, $payload);

        return DB::transaction(function () use ($payment, $result) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status === 'paid') {
                return $payment;
            }
            if (! $result['ok']) {
                $payment->forceFill(['status' => 'failed'])->save();
                DB::table('invoices')->where('id', $payment->invoice_id)->update(['status' => 'failed', 'updated_at' => now()]);

                return $payment;
            }
            $payment->forceFill(['status' => 'paid', 'paid_at' => now(),
                'payload' => array_merge($payment->payload ?? [], ['reference' => $result['reference']])])->save();
            DB::table('invoices')->where('id', $payment->invoice_id)
                ->update(['status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
            $plan = Plan::where('code', $payment->payload['plan_code'] ?? '')->first();
            if ($payment->subscription) {
                app(SubscriptionService::class)->activate($payment->subscription, $plan);
            }

            return $payment;
        });
    }
}
