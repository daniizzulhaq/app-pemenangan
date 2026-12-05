<?php

namespace App\Actions\Akun;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\PasswordGenerator;

class ResetPasswordAction
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** @return string password baru (plain) untuk ditampilkan satu kali */
    public function execute(User $target): string
    {
        $password = PasswordGenerator::generate();

        $target->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'remember_token' => null,
        ])->save();

        $this->logger->log(ActivityLogger::RESET_PASSWORD, "Reset password akun {$target->name}", $target);

        return $password;
    }
}
