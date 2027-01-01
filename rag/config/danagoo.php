<?php

return [
    // Public self-serve signup. Close with DANAGOO_SIGNUP_ENABLED=false;
    // existing customers keep logging in either way.
    'signup_enabled' => filter_var(env('DANAGOO_SIGNUP_ENABLED', env('DANAGOO_DEPLOYMENT_MODE', 'cloud') !== 'self_hosted'), FILTER_VALIDATE_BOOLEAN),
    // Subscription enforcement default OFF for legacy installs; new
    // self-serve organizations are created with billing_enforced=true.
    'enforce_subscription' => filter_var(env('DANAGOO_ENFORCE_SUBSCRIPTION', false), FILTER_VALIDATE_BOOLEAN),
    'trial_days' => (int) env('DANAGOO_TRIAL_DAYS', 14),
    'grace_days' => (int) env('DANAGOO_GRACE_DAYS', 3),
    // Payment gateway: 'test' until Mehdi contracts a real gateway.
    'payment_gateway' => env('DANAGOO_PAYMENT_GATEWAY', 'test'),
    'usage_warning_percents' => [70, 90, 100],
    'backup_path' => env('DANAGOO_BACKUP_PATH', storage_path('app/backups')),

    // Phase 6: same codebase, two deployments. 'cloud' (subscription) or
    // 'self_hosted' (customer server). In self-hosted mode public signup is
    // closed by default until the customer opens it explicitly.
    'deployment_mode' => env('DANAGOO_DEPLOYMENT_MODE', 'cloud'),
    'version' => env('DANAGOO_VERSION', '1.0.0'),
    // Offline license verification secret (vendor-issued keys are HMAC
    // signed; verification needs no internet). Set only in server .env.
    'license_secret' => env('DANAGOO_LICENSE_SECRET'),
    // SLA structure: numbers are Mehdi's decision, null until contracted.
    'sla' => [
        'support_hours' => env('DANAGOO_SLA_SUPPORT_HOURS'),
        'response_time_hours' => env('DANAGOO_SLA_RESPONSE_HOURS'),
        'update_policy' => env('DANAGOO_SLA_UPDATE_POLICY'),
        'training_hours' => env('DANAGOO_SLA_TRAINING_HOURS'),
    ],
    // Self-hosted pricing structure: configurable, no invented numbers.
    'self_hosted_pricing' => [
        'install_fee' => env('DANAGOO_PRICE_INSTALL'),
        'annual_license' => env('DANAGOO_PRICE_ANNUAL_LICENSE'),
        'maintenance' => env('DANAGOO_PRICE_MAINTENANCE'),
        'currency' => env('DANAGOO_PRICE_CURRENCY', 'IRR'),
    ],
];
