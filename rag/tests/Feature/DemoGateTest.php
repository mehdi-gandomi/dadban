<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('landing opens directly without an invite and admin still requires login', function () {
    $this->get('/')->assertOk();
    $this->get('/admin')->assertRedirectContains('login');
});

test('demo gateways have no invite gate', function () {
    foreach (['full.conf.template', 'gate.conf.template'] as $template) {
        $config = file_get_contents(base_path("docker/demo/{$template}"));
        expect($config)
            ->not->toContain('/visit/')
            ->not->toContain('invite')
            ->not->toContain('dadban_access')
            ->not->toContain('dadban_preview')
            ->not->toContain('$denied');
    }
});
