<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('legal:admin {email}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereEmail($email)->exists()) {
        $this->error('Use a valid, unused email.');

        return 1;
    }
    $password = $this->secret('Password (12+ characters)');
    if (strlen((string) $password) < 12) {
        $this->error('Password too short');

        return 1;
    }
    $user = new User(['name' => 'مدیر', 'email' => $email, 'password' => $password]);
    $user->legal_admin = true;
    $user->save();
    $this->info('Created.');
});

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
