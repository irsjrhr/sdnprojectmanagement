<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthServices\FaceCade\AuthFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthenticatedSessionController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Halaman Login)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman form login dengan header anti-cache agar token CSRF selalu valid.
     * @route GET /login (login)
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

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Autentikasi & Logout via AuthFacade)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menerima HTTP request login dan mendelegasikan prosesnya ke AuthFacade (3-Tier Services Pipeline).
     * @route POST /login
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        // Validasi input wajib: id_user (email/username) dan password
        $validated = $request->validate([
            'id_user' => 'required|string',
            'password' => 'required|string',
        ]);

        // Jalankan proses login melalui 3-Tier Services Pipeline (tercatat otomatis di log_services)
        $res = AuthFacade::execute('login', [
            'id_user' => $validated['id_user'],
            'password' => $validated['password'],
            'remember' => $request->boolean('remember'),
            'ip' => $request->ip(),
        ]);

        // Jika login gagal, kembalikan respons error JSON (AJAX) atau redirect back
        if (! ($res['success'] ?? false)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $res['message'] ?? 'Login gagal.',
                    'redirect' => null,
                ], $res['http_status'] ?? 401);
            }

            return back()
                ->withInput($request->only('id_user'))
                ->with('error', $res['message'] ?? 'Login gagal.');
        }

        // Regenerasi ID sesi untuk mencegah session fixation
        $request->session()->regenerate();

        // Tentukan URL tujuan redirect (intended URL atau default ke kanban-project)
        $intended = redirect()->intended(route('workspace.kanban-project'))->getTargetUrl();

        // Jika request AJAX/JSON, kirim payload sukses dan URL redirect untuk animasi curtain
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $res['message'] ?? 'Login berhasil.',
                'user_name' => $res['data']['user_name'] ?? null,
                'user_role' => $res['data']['user_role'] ?? '-',
                'redirect' => $intended,
            ]);
        }

        // Redirect ke halaman tujuan untuk request form biasa
        return redirect()->intended(route('workspace.kanban-project'));
    }

    /**
     * Mengakhiri sesi autentikasi pengguna (logout) melalui AuthFacade dan me-regenerate token CSRF.
     * @route POST /logout (logout)
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Jalankan logout melalui AuthFacade agar aktivitas logout tercatat di log_services
        AuthFacade::execute('logout');

        // Hapus seluruh data sesi aktif saat ini
        $request->session()->invalidate();

        // Buat ulang token CSRF baru untuk sesi berikutnya
        $request->session()->regenerateToken();

        // Arahkan pengguna kembali ke halaman login
        return redirect()->route('login');
    }
}
