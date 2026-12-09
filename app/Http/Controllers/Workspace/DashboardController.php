<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceServices\FaceCade\WorkspaceDashboardFacade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Dashboard Workspace proyek beserta filter proyek.
     * @route GET /workspace/dashboard (workspace.dashboard)
     */
    public function index(): View
    {
        $res = WorkspaceDashboardFacade::execute('get_filters', recordLog: false);
        $projects = $res['data']['projects'] ?? collect();

        return view('workspace.dashboard.index', compact('projects'));
    }

    /**
     * Memuat partial HTML KPI dan grafik Chart.js Workspace Dashboard secara asynchronous.
     * @route GET /workspace/dashboard/async (workspace.dashboard.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = WorkspaceDashboardFacade::execute('get_data', $request->only(['project_id']), recordLog: false);
        $data = $res['data'] ?? [];
        $dbError = ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data dashboard workspace.');

        return view('workspace.dashboard.index_async', [
            'projects' => $data['projects'] ?? collect(),
            'kpis' => $data['kpis'] ?? [
                'totalProjects' => 0,
                'totalTasks' => 0,
                'completedTasks' => 0,
                'urgentTasks' => 0,
                'avgProgress' => 0,
            ],
            'charts' => $data['charts'] ?? [
                'tasksByStatus' => ['labels' => [], 'counts' => []],
                'tasksByPriority' => ['labels' => [], 'counts' => []],
                'projectProgress' => ['labels' => [], 'progress' => []],
            ],
            'dbError' => $dbError,
        ]);
    }
}
