<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Str;

/** Test gateway only: no real money moves until Mehdi contracts a gateway. */
class TestGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'test';
    }

    public function createCheckout(Payment $payment): array
    {
        $authority = 'TEST-'.Str::upper(Str::random(16));

        return ['authority' => $authority, 'redirect_url' => route('payment.test', ['authority' => $authority])];
    }

    public function verify(Payment $payment, array $payload): array
    {
        $ok = ($payload['status'] ?? null) === 'success'
            && hash_equals((string) $payment->authority, (string) ($payload['authority'] ?? ''));

        return ['ok' => $ok, 'reference' => $ok ? 'TEST-REF-'.$payment->id : null];
    }
}
