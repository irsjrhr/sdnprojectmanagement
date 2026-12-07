<?php

declare(strict_types=1);

namespace App\Services\AuthServices\BusinessClass;

use App\Exceptions\LdapAuthenticationException;
use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\LdapAuthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthService extends BaseBusinessService
{
    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_DECAY_SECONDS = 60;

    /**
     * @DTO Payload Requirements:
     * - id_user (string)
     * - password (string)
     * - remember (bool)
     * - ip (?string)
     */
    public function login(): array
    {
        // Normalisasi input login dan ambil kredensial dari DTO payload
        $login = strtolower(trim((string) $this->getPayloadValue('id_user')));
        $password = (string) $this->getPayloadValue('password');
        $remember = (bool) $this->getPayloadValue('remember', false);
        $ip = (string) $this->getPayloadValue('ip', '127.0.0.1');

        // Bentuk kunci rate limiter berdasarkan kombinasi login dan IP
        $throttleKey = Str::transliterate(Str::lower($login).'|'.$ip);

        // Tolak jika melebihi batas maksimal percobaan login
        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $msg = 'Terlalu banyak percobaan login ('.self::LOGIN_MAX_ATTEMPTS.' kali). Coba lagi dalam '.$seconds.' detik.';

            return ResponseContract::too_many_requests($msg);
        }

        // Jika email @sdn.id -> autentikasi via LDAP Active Directory
        if (Str::contains($login, '@') && Str::endsWith($login, '@sdn.id')) {
            try {
                app(LdapAuthService::class)->attempt($login, $password);
            } catch (LdapAuthenticationException $e) {
                return $this->failWithRateLimit($throttleKey, $e->getMessage());
            }

            // Cari akun user pada tabel users di db_sdnprojectmanagement
            $user = User::where('email', $login)->first();

            if (! $user) {
                return ResponseContract::unauthorized('Login gagal. Tidak ada autorisasi ke aplikasi.');
            }

            // Daftarkan user ke guard Auth dan bersihkan rate limiter
            Auth::login($user, $remember);
            RateLimiter::clear($throttleKey);

            return ResponseContract::success_ok('Login berhasil.', [
                'user_name' => $user->name,
                'user_role' => $user->roles->first()?->name ?? '-',
            ]);
        }

        // Selain @sdn.id -> autentikasi lokal ke db_sdnprojectmanagement (email lalu username)
        if (
            Auth::attempt(['email' => $login, 'password' => $password], $remember) ||
            Auth::attempt(['username' => $login, 'password' => $password], $remember)
        ) {
            /** @var User $currentUser */
            $currentUser = Auth::user();
            RateLimiter::clear($throttleKey);

            return ResponseContract::success_ok('Login berhasil.', [
                'user_name' => $currentUser->name,
                'user_role' => $currentUser->roles->first()?->name ?? '-',
            ]);
        }

        return $this->failWithRateLimit($throttleKey, 'Login gagal.');
    }

    /**
     * Mengakhiri sesi autentikasi pengguna pada guard web.
     */
    public function logout(): array
    {
        Auth::guard('web')->logout();

        return ResponseContract::success_ok('Logout berhasil.');
    }

    /**
     * Mencatat kegagalan login ke rate limiter dan menyusun ResponseContract 401.
     */
    private function failWithRateLimit(string $throttleKey, string $baseMessage): array
    {
        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        $remaining = RateLimiter::remaining($throttleKey, self::LOGIN_MAX_ATTEMPTS);
        $message = $baseMessage.' Sisa percobaan: '.$remaining.' dari '.self::LOGIN_MAX_ATTEMPTS.'.';

        if ($remaining === 0) {
            $message .= ' Percobaan berikutnya akan diblokir sementara.';
        }

        return ResponseContract::unauthorized($message);
    }
}
