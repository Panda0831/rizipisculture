<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:promote-admin {email}', function (string $email): int {
    $user = User::query()->where('email', $email)->first();
    if (! $user) {
        $this->error("Aucun compte trouvé pour {$email}.");

        return self::FAILURE;
    }

    $user->update(['role' => User::ROLE_ADMIN, 'exploitation_id' => null]);
    $this->info("Le compte {$email} est maintenant administrateur.");

    return self::SUCCESS;
})->purpose('Attribuer le rôle administrateur à un compte existant');
