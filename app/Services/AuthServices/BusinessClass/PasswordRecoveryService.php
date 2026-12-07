<?php

declare(strict_types=1);

namespace App\Services\AuthServices\BusinessClass;

use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Hash;

class PasswordRecoveryService extends BaseBusinessService
{
    /**
     * @DTO Payload Requirements:
     * - email (string)
     * - password (string)
     */
    public function resetPassword(): array
    {
        $email = strtolower(trim((string) $this->getPayloadValue('email')));
        $password = (string) $this->getPayloadValue('password');

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return ResponseContract::not_found('Akun tidak ditemukan.');
        }

        $user->password = Hash::make($password);
        $user->save();

        return ResponseContract::success_ok('Password berhasil diperbarui. Silakan login kembali.');
    }
}
