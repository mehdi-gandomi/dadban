<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function test(string $authority)
    {
        $payment = Payment::where('authority', $authority)->firstOrFail();
        abort_unless($payment->gateway === 'test', 404);

        return view('saas-payment-test', ['payment' => $payment]);
    }

    public function callback(Request $request)
    {
        $payment = app(PaymentService::class)->handleCallback($request->all());
        abort_unless($payment, 404);
        $ok = $payment->status === 'paid';
        if (auth()->check()) {
            return redirect('/admin/billing')->with($ok ? 'status' : 'error',
                __($ok ? 'saas.payment_done' : 'saas.payment_failed'));
        }

        return response()->view('saas-payment-result', ['ok' => $ok]);
    }
}
