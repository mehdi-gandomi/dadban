<?php

return [
    // Public self-serve signup. Close with DANAGOO_SIGNUP_ENABLED=false;
    // existing customers keep logging in either way.
    'signup_enabled' => filter_var(env('DANAGOO_SIGNUP_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    // Subscription enforcement default OFF for legacy installs; new
    // self-serve organizations are created with billing_enforced=true.
    'enforce_subscription' => filter_var(env('DANAGOO_ENFORCE_SUBSCRIPTION', false), FILTER_VALIDATE_BOOLEAN),
    'trial_days' => (int) env('DANAGOO_TRIAL_DAYS', 14),
    'grace_days' => (int) env('DANAGOO_GRACE_DAYS', 3),
    // Payment gateway: 'test' until Mehdi contracts a real gateway.
    'payment_gateway' => env('DANAGOO_PAYMENT_GATEWAY', 'test'),
    'usage_warning_percents' => [70, 90, 100],
    'backup_path' => env('DANAGOO_BACKUP_PATH', storage_path('app/backups')),
];
