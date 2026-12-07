<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\LdapAuthenticationException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LdapAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthenticatedSessionController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_DECAY_SECONDS = 60;

    /**
     * Menampilkan halaman form login dengan header anti-cache agar token CSRF selalu valid.
     */
    public function create(): Response
    {
        // Render view auth.login dengan header anti-cache agar browser tidak menyimpan halaman login lama
        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');
    }

    /**
     * Memproses permintaan login (LDAP Active Directory untuk @sdn.id atau autentikasi lokal ke identity_db).
     */
    public function store(Request $request, LdapAuthService $ldap): RedirectResponse|JsonResponse
    {
        // Validasi input wajib: id_user (email/username) dan password
        $validated = $request->validate([
            'id_user' => 'required|string',
            'password' => 'required|string',
        ]);

        // Normalisasi input login menjadi huruf kecil tanpa spasi di awal/akhir
        $login = strtolower(trim($validated['id_user']));
        // Ambil password asli untuk proses verifikasi
        $password = $validated['password'];
        // Ambil status checkbox "Ingat saya" sebagai boolean
        $remember = $request->boolean('remember');

        // Bentuk kunci rate limiter berdasarkan kombinasi login dan IP pengguna
        $throttleKey = $this->throttleKey($request, $login);
        // Cek apakah percobaan login sudah melampaui batas maksimal
        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            // Hitung sisa waktu tunggu blokir dalam detik
            $seconds = RateLimiter::availableIn($throttleKey);
            // Susun pesan error batas percobaan login
            $msg = 'Terlalu banyak percobaan login ('.self::LOGIN_MAX_ATTEMPTS.' kali). Coba lagi dalam '.$seconds.' detik.';

            // Jika request berasal dari AJAX/JSON, kembalikan respons JSON status 429
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'redirect' => null,
                ], 429);
            }

            // Jika request form biasa, kembalikan ke halaman sebelumnya dengan pesan error
            return back()
                ->withInput($request->only('id_user'))
                ->with('error', $msg);
        }

        // Jika input mengandung '@' dan berakhiran '@sdn.id', lakukan autentikasi ke LDAP Active Directory
        if (Str::contains($login, '@') && Str::endsWith($login, '@sdn.id')) {
            try {
                // Verifikasi kredensial ke server LDAP Active Directory
                $ldap->attempt($login, $password);
            } catch (LdapAuthenticationException $e) {
                // Tangani kegagalan LDAP dan catat ke rate limiter
                return $this->loginFailureResponse($request, $throttleKey, $e->getMessage());
            }

            // Cari akun user pada tabel users di koneksi identity_db berdasarkan email
            $user = User::where('email', $login)->first();

            // Jika user berhasil di LDAP tetapi tidak terdaftar di identity_db, tolak akses
            if (! $user) {
                // Kembalikan respons JSON 401 jika request AJAX/JSON
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Login gagal. Tidak ada autorisasi ke aplikasi.',
                        'redirect' => null,
                    ], 401);
                }

                // Kembalikan redirect back dengan pesan error jika form biasa
                return back()
                    ->withInput($request->only('id_user'))
                    ->with('error', 'Login gagal. Tidak ada autorisasi ke aplikasi.');
            }

            // Proses login berhasil untuk user LDAP
            return $this->loginSuccessResponse($request, $throttleKey, $user, $remember);
        }

        // Selain @sdn.id, lakukan autentikasi lokal ke identity_db menggunakan email lalu username
        if (
            Auth::attempt(['email' => $login, 'password' => $password], $remember) ||
            Auth::attempt(['username' => $login, 'password' => $password], $remember)
        ) {
            // Ambil instance user yang baru saja terautentikasi
            /** @var User $currentUser */
            $currentUser = Auth::user();

            // Proses login berhasil tanpa memanggil Auth::login ulang
            return $this->loginSuccessResponse($request, $throttleKey, $currentUser, $remember, alreadyLoggedIn: true);
        }

        // Jika autentikasi lokal gagal, catat ke rate limiter dan kirim pesan gagal
        return $this->loginFailureResponse($request, $throttleKey, 'Login gagal.');
    }

    /**
     * Membuat sesi login, mereset rate limiter, dan mengembalikan respons sukses (JSON atau redirect).
     */
    private function loginSuccessResponse(
        Request $request,
        string $throttleKey,
        User $user,
        bool $remember,
        bool $alreadyLoggedIn = false
    ): RedirectResponse|JsonResponse {
        // Jika login berasal dari LDAP (belum melewati Auth::attempt), daftarkan user ke sesi Auth
        if (! $alreadyLoggedIn) {
            Auth::login($user, $remember);
        }

        // Regenerasi ID sesi untuk mencegah serangan session fixation
        $request->session()->regenerate();
        // Bersihkan catatan percobaan gagal pada rate limiter
        RateLimiter::clear($throttleKey);

        // Tentukan URL tujuan redirect (intended URL atau default ke kanban-project)
        $intended = redirect()->intended(route('workspace.kanban-project'))->getTargetUrl();

        // Jika request AJAX/JSON, kirim data user, role utama, dan URL redirect untuk animasi curtain
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'user_name' => $user->name,
                'user_role' => $user->roles->first()?->name ?? '-',
                'redirect' => $intended,
            ]);
        }

        // Jika form biasa, langsung redirect ke URL tujuan
        return redirect()->intended(route('workspace.kanban-project'));
    }

    /**
     * Mencatat percobaan login gagal ke rate limiter dan mengembalikan respons error beserta sisa percobaan.
     */
    private function loginFailureResponse(Request $request, string $throttleKey, string $baseMessage): RedirectResponse|JsonResponse
    {
        // Tambah hitungan percobaan gagal dengan durasi decay yang dikonfigurasi
        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        // Hitung sisa percobaan login yang masih tersedia
        $remaining = RateLimiter::remaining($throttleKey, self::LOGIN_MAX_ATTEMPTS);
        // Rangkai pesan error beserta informasi sisa percobaan
        $message = $baseMessage.' Sisa percobaan: '.$remaining.' dari '.self::LOGIN_MAX_ATTEMPTS.'.';

        // Tambahkan peringatan blokir sementara jika sisa percobaan sudah habis
        if ($remaining === 0) {
            $message .= ' Percobaan berikutnya akan diblokir sementara.';
        }

        // Jika request AJAX/JSON, kembalikan respons JSON 401
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'redirect' => null,
            ], 401);
        }

        // Jika form biasa, redirect kembali dengan input id_user dan pesan error
        return back()
            ->withInput($request->only('id_user'))
            ->with('error', $message);
    }

    /**
     * Menghasilkan kunci unik rate limiter berdasarkan kombinasi input login dan IP address pengguna.
     */
    private function throttleKey(Request $request, string $login): string
    {
        // Gabungkan login huruf kecil yang sudah ditransliterasi dengan IP address klien
        return Str::transliterate(Str::lower($login).'|'.$request->ip());
    }

    /**
     * Mengakhiri sesi autentikasi pengguna (logout) dan me-regenerate token CSRF.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Keluarkan user dari guard web
        Auth::guard('web')->logout();

        // Hapus seluruh data sesi aktif saat ini
        $request->session()->invalidate();

        // Buat ulang token CSRF baru untuk sesi berikutnya
        $request->session()->regenerateToken();

        // Arahkan pengguna kembali ke halaman login
        return redirect()->route('login');
    }
}
