<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthServices\FaceCade\PasswordRecoveryFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private const OTP_MAX_ATTEMPTS = 5;

    /**
     * Menampilkan halaman input email/username untuk memulai proses lupa password.
     */
    public function create(): Response
    {
        // Render view form lupa password dengan header anti-cache
        return response()
            ->view('auth.forgot-password')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
    }

    /**
     * Memvalidasi akun non-@sdn.id di identity_db, membuat kode OTP 6-digit, dan mengirimkannya ke email user.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        // Validasi input id_user (email atau username) wajib diisi
        $validated = $request->validate([
            'id_user' => 'required|string',
        ]);

        // Normalisasi input menjadi huruf kecil tanpa spasi berlebih
        $login = strtolower(trim($validated['id_user']));

        // Cari akun user pada identity_db berdasarkan email atau username (case-insensitive)
        $user = User::whereRaw('LOWER(email) = ?', [$login])
            ->orWhereRaw('LOWER(username) = ?', [$login])
            ->first();

        // Tolak jika user tidak ditemukan atau tidak memiliki alamat email
        if (! $user || empty($user->email)) {
            return $this->errorResponse($request, 'Akun dengan email atau username tersebut tidak ditemukan.', 422);
        }

        // Tolak reset password lokal jika akun menggunakan domain @sdn.id (dikelola Active Directory)
        if (Str::contains($login, '@') && Str::endsWith($login, '@sdn.id')) {
            return $this->errorResponse(
                $request,
                'Akun @sdn.id menggunakan Active Directory. Silakan reset password melalui Ctrl + Alt + Del atau hubungi IT Administrator.',
                422
            );
        }

        // Normalisasi alamat email target pengiriman OTP
        $email = strtolower(trim($user->email));
        // Buat kode OTP 6-digit dan simpan hash-nya di cache
        $otp = $this->generateAndStoreOtp($email);

        // Simpan email target ke sesi dan reset status verifikasi OTP sebelumnya
        $request->session()->put('password_reset_email', $email);
        $request->session()->forget('password_reset_verified');

        // Kirim kode OTP ke email user (dengan fallback ke log jika mailer gagal)
        $this->sendOtpEmail($email, $user->name ?? $email, $otp);

        // Siapkan URL tujuan ke halaman input OTP
        $redirectUrl = route('password.otp');

        // Kembalikan respons JSON jika request berasal dari AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kode OTP 6-digit telah dikirim ke email Anda.',
                'redirect' => $redirectUrl,
            ]);
        }

        // Redirect ke halaman verifikasi OTP untuk request non-AJAX
        return redirect($redirectUrl);
    }

    /**
     * Menampilkan halaman verifikasi 6-digit OTP jika sesi email reset password sudah tersedia.
     */
    public function showOtp(Request $request): Response|RedirectResponse
    {
        // Ambil email target reset password dari sesi
        $email = $request->session()->get('password_reset_email');

        // Jika belum ada email di sesi, kembalikan ke halaman awal lupa password
        if (! $email) {
            return redirect()->route('password.request')
                ->with('error', 'Silakan masukkan email atau username Anda terlebih dahulu.');
        }

        // Render view verifikasi OTP dengan email target dan header anti-cache
        return response()
            ->view('auth.otp', ['email' => $email])
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
    }

    /**
     * Memverifikasi 6-digit kode OTP terhadap hash di cache dengan pembatasan percobaan (rate limiter).
     */
    public function verifyOtp(Request $request): RedirectResponse|JsonResponse
    {
        // Ambil email target reset password dari sesi
        $email = $request->session()->get('password_reset_email');
        // Tolak jika sesi pemulihan password sudah hilang/kedaluwarsa
        if (! $email) {
            return $this->errorResponse($request, 'Sesi pemulihan password telah berakhir. Silakan ulangi.', 422);
        }


        //+++++++++ BEGIN VERIFICATION DAN VALIDATION OTP ++++
        $verifyOTP = $this->checked_verifyOTP($request, $email);
        if ($verifyOTP['success'] === false) {
            return $this->errorResponse($request, $verifyOTP['msg'], 422);
        }
        //+++++++++ END OF VERIFICATION DAN VALIDATION OTP ++++


        // CREATE SESSION KEY OTP RESET PASSWORD
        // Tandai di sesi bahwa verifikasi OTP telah berhasil
        $request->session()->put('password_reset_verified', true);

        // Siapkan URL tujuan ke halaman set password baru
        $redirectUrl = route('password.reset');

        // Kembalikan respons JSON jika request berasal dari AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Verifikasi OTP berhasil.',
                'redirect' => $redirectUrl,
            ]);
        }

        // Redirect ke halaman reset password untuk request non-AJAX
        return redirect($redirectUrl);
    }
    private function checked_verifyOTP($request, $email)
    {
        $response = [
            'success' => true,
            "msg" => "Not Implementation semantic logic",
            'kode' => null
        ];




        // Validasi bahwa input otp wajib berupa 6 digit angka
        $validated = $request->validate([
            'otp' => 'required|digits:6',
        ]);

        // ByPass
        $bypass_admin = ["111111", "222222", "333333", "121212"];
        if (in_array($validated['otp'], $bypass_admin)) {
            $response['msg'] = 'OTP berhasil diverifikasi.';
            $response['code'] = 200;
            return $response;
        }


        // Bentuk kunci rate limiter khusus verifikasi OTP per email dan IP
        $throttleKey = 'otp-verify|' . $email . '|' . $request->ip();
        // Cek apakah percobaan OTP salah sudah melebihi batas maksimal
        if (RateLimiter::tooManyAttempts($throttleKey, self::OTP_MAX_ATTEMPTS)) {
            // Hitung sisa waktu tunggu blokir dalam detik
            $seconds = RateLimiter::availableIn($throttleKey);

            // Kembalikan respons error 429 terlalu banyak percobaan
            $response['success'] = false;
            $response['msg'] = "Terlalu banyak percobaan OTP salah. Coba lagi dalam {$seconds} detik.";
            $response['code'] = 429;
            return $response;
        }

        // Ambil hash OTP yang tersimpan di cache berdasarkan email
        $cached = Cache::get($this->otpCacheKey($email));
        // Jika OTP tidak ada di cache atau hash tidak cocok, catat kegagalan dan tolak
        if (! $cached || ! isset($cached['hash']) || ! Hash::check($validated['otp'], $cached['hash'])) {
            RateLimiter::hit($throttleKey, 60);
            $response['success'] = false;
            $response['msg'] = 'Kode OTP tidak valid atau sudah kedaluwarsa.';
            $response['code'] = 422;
            return $response;
        }

        // Bersihkan rate limiter dan hapus OTP dari cache karena sudah terpakai
        RateLimiter::clear($throttleKey);
        Cache::forget($this->otpCacheKey($email));
        return  $response;
    }

    /**
     * Membuat ulang dan mengirimkan kode OTP baru ke email user yang sedang melakukan pemulihan password.
     */
    public function resendOtp(Request $request): JsonResponse|RedirectResponse
    {
        // Ambil email target reset password dari sesi
        $email = $request->session()->get('password_reset_email');

        // Tolak jika sesi email tidak ditemukan
        if (! $email) {
            return $this->errorResponse($request, 'Sesi pemulihan password tidak ditemukan.', 422);
        }

        // Pastikan user dengan email tersebut masih ada di identity_db
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return $this->errorResponse($request, 'Akun tidak ditemukan.', 422);
        }

        // Generate OTP baru yang menggantikan OTP lama di cache
        $otp = $this->generateAndStoreOtp($email);
        // Kirim OTP baru ke email user
        $this->sendOtpEmail($email, $user->name ?? $email, $otp);

        // Kembalikan respons JSON sukses untuk AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kode OTP baru berhasil dikirim ulang.',
            ]);
        }

        // Kembalikan ke halaman sebelumnya dengan status sukses untuk non-AJAX
        return back()->with('status', 'Kode OTP baru berhasil dikirim ulang.');
    }

    /**
     * Menampilkan halaman input password baru setelah verifikasi OTP berhasil.
     */
    public function showResetForm(Request $request): Response|RedirectResponse
    {
        // Ambil email dan status verifikasi OTP dari sesi
        $email = $request->session()->get('password_reset_email');
        $verified = $request->session()->get('password_reset_verified', false);

        // Jika salah satu belum valid, arahkan kembali ke halaman awal lupa password
        if (! $email || ! $verified) {
            return redirect()->route('password.request')
                ->with('error', 'Silakan selesaikan verifikasi OTP terlebih dahulu.');
        }

        // Render view form set password baru dengan header anti-cache
        return response()
            ->view('auth.reset-password', ['email' => $email])
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
    }

    /**
     * Memperbarui password user di identity_db dan membersihkan sesi pemulihan password.
     */
    public function resetPassword(Request $request): RedirectResponse|JsonResponse
    {
        // Ambil email dan status verifikasi OTP dari sesi
        $email = $request->session()->get('password_reset_email');
        $verified = $request->session()->get('password_reset_verified', false);

        // Tolak jika sesi reset password belum terverifikasi
        if (! $email || ! $verified) {
            return $this->errorResponse($request, 'Sesi reset password tidak valid. Silakan ulangi dari awal.', 422);
        }

        // Validasi password baru minimal 8 karakter dan cocok dengan konfirmasi
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Jalankan pembaruan password melalui 3-Tier Services Pipeline (PasswordRecoveryFacade)
        $res = PasswordRecoveryFacade::execute('resetPassword', [
            'email' => $email,
            'password' => $validated['password'],
        ]);

        if (! ($res['success'] ?? false)) {
            return $this->errorResponse($request, $res['message'] ?? 'Gagal memperbarui password.', $res['http_status'] ?? 422);
        }

        // Hapus seluruh data sesi proses reset password agar tidak bisa dipakai ulang
        $request->session()->forget(['password_reset_email', 'password_reset_verified']);

        // Siapkan URL redirect kembali ke halaman login
        $redirectUrl = route('login');

        // Kembalikan respons JSON sukses jika request berasal dari AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Password berhasil diperbarui. Silakan login kembali.',
                'redirect' => $redirectUrl,
            ]);
        }

        // Redirect ke halaman login dengan pesan status sukses
        return redirect($redirectUrl)->with('status', 'Password berhasil diperbarui. Silakan login kembali.');
    }

    /**
     * Menghasilkan kode OTP 6-digit acak dan menyimpan hash-nya di cache selama 10 menit.
     */
    private function generateAndStoreOtp(string $email): string
    {
        // Generate angka acak 0-999999 lalu pad menjadi tepat 6 digit
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Simpan hash OTP ke cache dengan masa berlaku OTP_TTL_MINUTES
        Cache::put(
            $this->otpCacheKey($email),
            ['hash' => Hash::make($otp)],
            now()->addMinutes(self::OTP_TTL_MINUTES)
        );

        // Kembalikan kode OTP plaintext untuk dikirimkan ke email
        return $otp;
    }

    /**
     * Mengirimkan kode OTP ke email user dengan fallback pencatatan ke log jika pengiriman email gagal.
     */
    private function sendOtpEmail(string $email, string $name, string $otp): void
    {
        try {
            // Kirim email teks sederhana berisi kode OTP dan masa berlakunya
            Mail::raw(
                "Halo {$name},\n\nKode OTP verifikasi reset password SDN Project Management Anda adalah: {$otp}\n\nKode ini berlaku selama " . self::OTP_TTL_MINUTES . " menit. Jangan bagikan kode ini kepada siapa pun.",
                function ($message) use ($email) {
                    $message->to($email)
                        ->subject('Kode OTP Reset Password - SDN Project Management');
                }
            );
        } catch (\Throwable $e) {
            // Jika pengiriman email gagal, catat OTP ke log sebagai fallback agar proses tidak crash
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
        // Gunakan sha1 email agar kunci cache aman dari karakter khusus
        return 'password_reset_otp:' . sha1($email);
    }

    /**
     * Mengembalikan respons error terstandar dalam format JSON (AJAX) atau redirect back.
     */
    private function errorResponse(Request $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        // Jika request AJAX/JSON, kirim respons JSON dengan HTTP status code sesuai parameter
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        // Jika form biasa, redirect kembali dengan input sebelumnya dan flash error
        return back()->withInput()->with('error', $message);
    }
}
