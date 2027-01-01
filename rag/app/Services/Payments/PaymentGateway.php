<?php

namespace App\Services\Payments;

use App\Models\Payment;

interface PaymentGateway
{
    public function name(): string;

    /** @return array{authority:string, redirect_url:string} */
    public function createCheckout(Payment $payment): array;

    /** @return array{ok:bool, reference:?string} */
    public function verify(Payment $payment, array $payload): array;
}
