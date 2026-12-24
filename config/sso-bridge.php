<?php

return [
    'subsystem_slug' => env('SSO_SUBSYSTEM_SLUG', 'career'),
    'portal_url' => rtrim((string) env('SSO_PORTAL_URL', ''), '/'),
    'public_key' => env('SSO_PUBLIC_KEY'),
    'public_key_path' => env('SSO_PUBLIC_KEY_PATH', storage_path('sso/public.pem')),
    'hmac_secret' => env('SSO_HMAC_SECRET', ''),
    'hmac_tolerance_seconds' => (int) env('SSO_HMAC_TOLERANCE', 300),

    'enforce_leaders' => (bool) env('SSO_ENFORCE_LEADERS', false),
    'enforce_mode' => env('SSO_ENFORCE_MODE', 'disabled'),
    'leader_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', env(
            'SSO_LEADER_ROLES',
            'superadmin,admin,manager,spv,general_manager,gm,direktur'
        ))
    ))),

    'user_model' => env('SSO_USER_MODEL', 'App\\Models\\User'),
    'email_column' => env('SSO_EMAIL_COLUMN', 'email'),
    'employee_id_column' => env('SSO_EMPLOYEE_ID_COLUMN', 'employee_id'),
    'default_redirect' => env('SSO_DEFAULT_REDIRECT', '/dashboard'),
    'guard' => env('SSO_AUTH_GUARD', 'web'),

    'kpi_provider' => \App\Services\Sso\CareerKpiProvider::class,
    'approval_handler' => null,
];
