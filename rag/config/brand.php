<?php

/*
 * Single source of truth for product branding and design tokens.
 * Panel settings (AppSetting keys brand_*) override these defaults at
 * runtime, so name/logo/colors change without code edits. Palette is
 * derived from the Danagoo logo: blue primary, teal secondary,
 * violet accent, ink text.
 */
return [
    'name' => ['fa' => 'داناگو', 'en' => 'Danagoo'],
    'logo' => '/brand/danagoo-icon.svg',
    'favicon' => '/brand/danagoo-icon.svg',
    'tokens' => [
        'primary' => '#2563EB',
        'secondary' => '#14B8A6',
        'accent' => '#7C3AED',
        'ink' => '#0F172A',
        'surface' => '#FFFFFF',
        'background' => '#F8FAFC',
        'muted' => '#64748B',
        'border' => '#E2E8F0',
        'success' => '#059669',
        'warning' => '#D97706',
        'danger' => '#DC2626',
        'info' => '#0284C7',
        'gradient_from' => '#14B8A6',
        'gradient_via' => '#2563EB',
        'gradient_to' => '#7C3AED',
        'radius' => '14px',
        'radius_lg' => '22px',
        'shadow' => '0 18px 40px rgba(37, 99, 235, 0.18)',
        'font' => 'Vazirmatn, Tahoma, sans-serif',
        'text_sm' => '13px',
        'text_base' => '15px',
        'text_lg' => '18px',
        'text_xl' => '26px',
    ],
];
