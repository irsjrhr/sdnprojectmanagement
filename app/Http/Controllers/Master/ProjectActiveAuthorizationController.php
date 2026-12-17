<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\ProjectActiveAuthorizationFacade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectActiveAuthorizationController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman monitoring Active Authorization Matrix khusus Workspace Project.
     * @route GET /master/project-active-authorization (master.project-active-authorization)
     */
    public function index(): View
    {
        $filters = ProjectActiveAuthorizationFacade::execute('get_filters', recordLog: false);

        return view('master.project-active-authorization.index', [
            'projects' => $filters['data']['projects'] ?? collect(),
            'roles' => $filters['data']['roles'] ?? collect(),
            'modules' => $filters['data']['modules'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML KPI, Chart.js, dan tabel matriks Project RBAC secara asynchronous.
     * @route GET /master/project-active-authorization/async (master.project-active-authorization.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = ProjectActiveAuthorizationFacade::execute(
            'get_data',
            $request->only(['search', 'project_id', 'project_role_id', 'project_module_id', 'per_page', 'page']),
            recordLog: false
        );

        return view('master.project-active-authorization.index_async', [
            'summary' => $res['data']['summary'] ?? ['active_projects' => 0, 'active_roles' => 0, 'active_permissions' => 0],
            'charts' => $res['data']['charts'] ?? ['byProject' => collect(), 'byRole' => collect(), 'byModule' => collect()],
            'rows' => $res['data']['rows'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat Project Auth Matrix.'),
        ]);
    }
}
