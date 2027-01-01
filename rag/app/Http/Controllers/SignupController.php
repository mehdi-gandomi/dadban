<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\OnboardingService;
use App\Services\SignupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SignupController extends Controller
{
    public function show()
    {
        abort_unless(config('danagoo.signup_enabled'), 404);

        return view('saas-signup', ['templates' => OnboardingService::templates()]);
    }

    public function store(Request $request)
    {
        abort_unless(config('danagoo.signup_enabled'), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'company' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'], 'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:200'],
            'template' => ['nullable', 'string', 'in:general,legal,shop,clinic,sales,support,after_sales,store'],
        ]);
        $result = app(SignupService::class)->register($data['name'], $data['email'], $data['password'],
            $data['company'], $data['template'] ?? 'general', $data['phone'] ?? null);
        Auth::login($result['user']);
        session(['workspace_id' => $result['organization']->id]);

        return redirect('/admin/onboarding-checklist');
    }

    public function pricing()
    {
        return view('saas-pricing', ['plans' => Plan::where('is_active', true)->orderBy('sort')->get()]);
    }
}
