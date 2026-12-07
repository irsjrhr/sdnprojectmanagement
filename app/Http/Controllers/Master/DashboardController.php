<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\DashboardFacade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Dashboard Master beserta daftar role untuk filter grafik.
     */
    public function index(): View
    {
        $res = DashboardFacade::execute('get_filters', recordLog: false);
        $roles = $res['data']['roles'] ?? collect();

        return view('master.dashboard.index', compact('roles'));
    }

    /**
     * Memuat partial HTML statistik KPI dan dataset grafik Master Data secara asynchronous.
     */
    public function indexAsync(Request $request): View
    {
        $res = DashboardFacade::execute('get_data', $request->only(['role']), recordLog: false);
        $data = $res['data'] ?? [];
        $dbError = ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data dashboard.');

        return view('master.dashboard.index_async', [
            'kpis' => $data['kpis'] ?? [
                'totalUsers' => 0,
                'activeUsers' => 0,
                'trashedUsers' => 0,
                'totalRoles' => 0,
                'totalPermissions' => 0,
                'totalModules' => 0,
            ],
            'charts' => $data['charts'] ?? [
                'usersPerRole' => ['labels' => [], 'counts' => []],
                'userComposition' => ['labels' => [], 'counts' => []],
                'permissionsPerModule' => ['labels' => [], 'counts' => []],
                'permissionsPerRole' => ['labels' => [], 'counts' => []],
            ],
            'dbError' => $dbError,
        ]);
    }
}
