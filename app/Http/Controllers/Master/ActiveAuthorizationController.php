<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\ActiveAuthorizationFacade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActiveAuthorizationController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman matriks App, Role, dan Permission aktif berdasarkan user.
     * @route GET /master/active-authorization (master.active-authorization)
     */
    public function index(): View
    {
        $res = ActiveAuthorizationFacade::execute('get_filters', recordLog: false);
        $data = $res['data'] ?? [];

        return view('master.active-authorization.index', [
            'users' => $data['users'] ?? collect(),
            'roles' => $data['roles'] ?? collect(),
            'apps' => $data['apps'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML matriks App, Role, dan Permission aktif secara asynchronous.
     * @route GET /master/active-authorization/async (master.active-authorization.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = ActiveAuthorizationFacade::execute(
            'get_data',
            $request->only(['user_id', 'role_id', 'app_id', 'search', 'per_page', 'page']),
            recordLog: false
        );

        $data = $res['data'] ?? [];

        return view('master.active-authorization.index_async', [
            'matrix' => $data['matrix'] ?? collect(),
            'activePermissions' => $data['activePermissions'] ?? collect(),
            'activeRoles' => $data['activeRoles'] ?? collect(),
            'activeApps' => $data['activeApps'] ?? collect(),
            'charts' => $data['charts'] ?? [],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat matriks autorisasi aktif.'),
        ]);
    }
}
