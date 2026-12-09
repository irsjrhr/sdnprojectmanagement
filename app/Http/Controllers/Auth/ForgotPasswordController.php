<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthServices\FaceCade\PasswordRecoveryFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ForgotPasswordController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Halaman Form Lupa Password)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman input email/username untuk memulai proses lupa password.
     * @route GET /forgot-password (password.request)
     */
    public function create(): Response
    {
        // Render view form lupa password dengan header anti-cache
        return response()
            ->view('auth.forgot-password')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Request OTP via PasswordRecoveryFacade)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi akun non-@sdn.id, membuat kode OTP 6-digit, dan mengirimkannya via PasswordRecoveryFacade.
     * @route POST /forgot-password (password.email)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        // Validasi input id_user wajib diisi berupa string
        $validated = $request->validate([
            'id_user' => 'required|string|max:255',
        ]);

        // Jalankan proses pembuatan & pengiriman OTP melalui 3-Tier Services Pipeline
        $res = PasswordRecoveryFacade::execute('requestOtp', [
            'id_user' => $validated['id_user'],
        ]);

        if (! ($res['success'] ?? false)) {
            return $this->errorResponse($request, $res['message'] ?? 'Gagal memproses permintaan OTP.', $res['http_status'] ?? 422);
        }

        // Simpan email target ke sesi untuk proses verifikasi OTP dan reset status verifikasi sebelumnya
        $email = (string) ($res['data']['email'] ?? '');
        $request->session()->put('password_reset_email', $email);
        $request->session()->forget('password_reset_verified');

        // Siapkan URL tujuan halaman input kode OTP
        $redirectUrl = route('password.otp');

        // Jika permintaan berasal dari AJAX/JSON, kirim respons JSON dengan URL redirect
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $res['message'] ?? 'Kode OTP telah dikirim ke email Anda.',
                'redirect' => $redirectUrl,
            ]);
        }

        // Jika permintaan form biasa, redirect ke halaman input OTP dengan flash status
        return redirect($redirectUrl)->with('status', $res['message'] ?? 'Kode OTP telah dikirim ke email Anda.');
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Halaman Verifikasi OTP)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman input kode OTP setelah user mengajukan lupa password.
     * @route GET /forgot-password/otp (password.otp)
     */
    public function showOtp(Request $request): Response|RedirectResponse
    {
        // Ambil email yang sedang menjalani proses reset password dari sesi
        $email = $request->session()->get('password_reset_email');

        // Jika belum ada sesi email, arahkan kembali ke halaman awal lupa password
        if (! $email) {
            return redirect()->route('password.request')
                ->with('error', 'Silakan masukkan ID User terlebih dahulu.');
        }

        // Render view verifikasi OTP dengan header anti-cache
        return response()
            ->view('auth.verify-otp', ['email' => $email])
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Verifikasi & Kirim Ulang OTP via PasswordRecoveryFacade)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memverifikasi 6-digit kode OTP yang dimasukkan user melalui PasswordRecoveryFacade.
     * @route POST /forgot-password/otp (password.otp.verify)
     */
    public function verifyOtp(Request $request): RedirectResponse|JsonResponse
    {
        // Ambil email target reset password dari sesi
        $email = $request->session()->get('password_reset_email');

        // Tolak jika sesi email tidak ditemukan
        if (! $email) {
            return $this->errorResponse($request, 'Sesi pemulihan password telah berakhir. Silakan ulangi dari awal.', 422);
        }

        // Validasi format OTP harus tepat 6 digit angka
        $validated = $request->validate([
            'otp' => 'required|string|digits:6',
        ]);

        // Jalankan verifikasi OTP (termasuk bypass testing & rate limiter) melalui PasswordRecoveryFacade
        $res = PasswordRecoveryFacade::execute('verifyOtp', [
            'email' => $email,
            'otp' => $validated['otp'],
            'ip' => $request->ip(),
        ]);

        if (! ($res['success'] ?? false)) {
            return $this->errorResponse($request, $res['message'] ?? 'Kode OTP tidak valid.', $res['http_status'] ?? 422);
        }

        // Tandai sesi sebagai sudah terverifikasi OTP
        $request->session()->put('password_reset_verified', true);

        // Siapkan URL tujuan halaman form set password baru
        $redirectUrl = route('password.reset');

        // Kembalikan JSON sukses jika request berasal dari AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $res['message'] ?? 'OTP berhasil diverifikasi.',
                'redirect' => $redirectUrl,
            ]);
        }

        // Redirect ke form set password baru dengan flash status
        return redirect($redirectUrl)->with('status', $res['message'] ?? 'OTP berhasil diverifikasi.');
    }

    /**
     * Membuat ulang dan mengirimkan kode OTP baru ke email user melalui PasswordRecoveryFacade.
     * @route POST /forgot-password/otp/resend (password.otp.resend)
     */
    public function resendOtp(Request $request): JsonResponse|RedirectResponse
    {
        // Ambil email target reset password dari sesi
        $email = $request->session()->get('password_reset_email');

        // Tolak jika sesi email tidak ditemukan
        if (! $email) {
            return $this->errorResponse($request, 'Sesi pemulihan password tidak ditemukan.', 422);
        }

        // Jalankan pengiriman ulang OTP melalui PasswordRecoveryFacade
        $res = PasswordRecoveryFacade::execute('resendOtp', [
            'email' => $email,
        ]);

        if (! ($res['success'] ?? false)) {
            return $this->errorResponse($request, $res['message'] ?? 'Gagal mengirim ulang OTP.', $res['http_status'] ?? 422);
        }

        // Kembalikan respons JSON sukses untuk AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $res['message'] ?? 'Kode OTP baru berhasil dikirim ulang.',
            ]);
        }

        // Kembalikan ke halaman sebelumnya dengan status sukses untuk non-AJAX
        return back()->with('status', $res['message'] ?? 'Kode OTP baru berhasil dikirim ulang.');
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Halaman Set Password Baru)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman input password baru setelah verifikasi OTP berhasil.
     * @route GET /reset-password (password.reset)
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

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Simpan Password Baru via PasswordRecoveryFacade)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memperbarui password user di identity_db dan membersihkan sesi pemulihan password.
     * @route POST /reset-password (password.store)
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
