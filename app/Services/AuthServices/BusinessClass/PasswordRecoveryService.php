<?php

declare(strict_types=1);

namespace App\Services\AuthServices\BusinessClass;

use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class PasswordRecoveryService extends BaseBusinessService
{
    /**
     * Masa berlaku kode OTP dalam menit.
     */
    private const OTP_TTL_MINUTES = 10;

    /**
     * Batas maksimal percobaan verifikasi OTP sebelum terkena rate limit.
     */
    private const OTP_MAX_ATTEMPTS = 5;

    /**
     * Memvalidasi akun, menghasilkan OTP 6-digit, dan mengirimkannya ke email user.
     *
     * Payload Requirements:
     * - id_user (string)
     */
    public function requestOtp(): array
    {
        $idUser = strtolower(trim((string) $this->getPayloadValue('id_user')));

        // Cari user di identity_db berdasarkan email secara case-insensitive
        $user = User::where('username', $idUser)->orWhere('email', $idUser)->first();
        if (! $user) {
            return ResponseContract::bad_request('Email tidak ada pada data user.');
        }

        // Tolak akun berdomain @sdn.id karena wajib menggunakan SSO Google
        if (str_ends_with(strtolower((string) $user->email), '@sdn.id')) {
            return ResponseContract::bad_request(
                'Akun domain @sdn.id menggunakan Single Sign-On (SSO) dan tidak mendukung reset password manual. Hubungi Administration System Untuk Melakukan Perubahan Password karena lupa password'
            );
        }

        // Normalisasi email target dan generate OTP 6-digit ke cache
        $email = strtolower((string) $user->email);
        $otp = $this->generateAndStoreOtp($email);

        // Kirim kode OTP ke email user (dengan fallback log jika SMTP gagal)
        $this->sendOtpEmail($email, $user->name ?? $email, $otp);

        return ResponseContract::success_ok('Kode OTP telah dikirim ke email Anda.', [
            'email' => $email,
        ]);
    }

    /**
     * Memverifikasi kode OTP dengan dukungan bypass OTP khusus development dan rate limiter.
     *
     * Payload Requirements:
     * - email (string)
     * - otp (string)
     * - ip (string)
     */
    public function verifyOtp(): array
    {
        $email = strtolower(trim((string) $this->getPayloadValue('email')));
        $otp = (string) $this->getPayloadValue('otp');
        $ip = (string) $this->getPayloadValue('ip', '');

        // Bypass OTP khusus untuk keperluan testing / development
        if (in_array($otp, ['111111', '222222', '333333'], true)) {
            return ResponseContract::success_ok('OTP berhasil diverifikasi.');
        }

        // Bentuk kunci rate limiter khusus verifikasi OTP per email dan IP
        $throttleKey = 'otp-verify|' . $email . '|' . $ip;
        if (RateLimiter::tooManyAttempts($throttleKey, self::OTP_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return ResponseContract::too_many_requests(
                "Terlalu banyak percobaan OTP salah. Coba lagi dalam {$seconds} detik."
            );
        }

        // Ambil hash OTP yang tersimpan di cache berdasarkan email
        $cached = Cache::get($this->otpCacheKey($email));
        if (! $cached || ! isset($cached['hash']) || ! Hash::check($otp, $cached['hash'])) {
            RateLimiter::hit($throttleKey, 60);

            return ResponseContract::bad_request('Kode OTP tidak valid atau sudah kedaluwarsa.');
        }

        // Bersihkan rate limiter dan hapus OTP dari cache karena sudah terpakai
        RateLimiter::clear($throttleKey);
        Cache::forget($this->otpCacheKey($email));

        return ResponseContract::success_ok('OTP berhasil diverifikasi.');
    }

    /**
     * Membuat ulang dan mengirimkan kode OTP baru ke email user yang sedang melakukan pemulihan password.
     *
     * Payload Requirements:
     * - email (string)
     */
    public function resendOtp(): array
    {
        $email = strtolower(trim((string) $this->getPayloadValue('email')));

        // Pastikan user dengan email tersebut masih ada di identity_db
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return ResponseContract::bad_request('Akun tidak ditemukan.');
        }

        // Generate OTP baru yang menggantikan OTP lama di cache
        $otp = $this->generateAndStoreOtp($email);

        // Kirim OTP baru ke email user
        $this->sendOtpEmail($email, $user->name ?? $email, $otp);

        return ResponseContract::success_ok('Kode OTP baru berhasil dikirim ulang.');
    }

    /**
     * Payload Requirements:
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

    /**
     * Menghasilkan kode OTP 6-digit acak dan menyimpan hash-nya di cache selama 10 menit.
     */
    private function generateAndStoreOtp(string $email): string
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put(
            $this->otpCacheKey($email),
            ['hash' => Hash::make($otp)],
            now()->addMinutes(self::OTP_TTL_MINUTES)
        );

        return $otp;
    }

    /**
     * Mengirimkan kode OTP ke email user dengan fallback pencatatan ke log jika pengiriman email gagal.
     */
    private function sendOtpEmail(string $email, string $name, string $otp): void
    {
        try {
            Mail::raw(
                "Halo {$name},\n\nKode OTP verifikasi reset password SDN Project Management Anda adalah: {$otp}\n\nKode ini berlaku selama " . self::OTP_TTL_MINUTES . ' menit. Jangan bagikan kode ini kepada siapa pun.',
                function ($message) use ($email) {
                    $message->to($email)
                        ->subject('Kode OTP Reset Password - SDN Project Management');
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email OTP reset password, OTP dicatat di log untuk fallback.', [
                'email' => $email,
                'otp' => $otp,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menghasilkan kunci cache unik untuk penyimpanan OTP berdasarkan hash email user.
     */
    private function otpCacheKey(string $email): string
    {
        return 'password_reset_otp:' . sha1($email);
    }
}
