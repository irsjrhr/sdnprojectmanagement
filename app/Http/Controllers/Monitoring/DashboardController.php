<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\MonitoringServices\FaceCade\MonitoringDashboardFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Dashboard Monitoring sistem dan infrastruktur.
     * @route GET /monitoring/dashboard (monitoring.dashboard)
     */
    public function index(): View
    {
        $res = MonitoringDashboardFacade::execute('get_filters', recordLog: false);

        return view('monitoring.dashboard.index', [
            'domains' => $res['data']['domains'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML metrik & health matrix Dashboard Monitoring secara asynchronous.
     * @route GET /monitoring/dashboard/async (monitoring.dashboard.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = MonitoringDashboardFacade::execute(
            'get_data',
            $request->only(['domain_slug']),
            recordLog: false
        );

        return view('monitoring.dashboard.index_async', [
            'domains' => $res['data']['domains'] ?? collect(),
            'metrics' => $res['data']['metrics'] ?? [
                'activeDomains' => 0,
                'totalTraffic24h' => 0,
                'validSslCount' => 0,
                'onlineNodes' => 0,
                'monitoredTables' => 0,
                'avgLatencyMs' => 0,
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data Dashboard Monitoring.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Melakukan dump/sinkronisasi snapshot domain dari proyek Workspace tanpa relasi FK.
     * @route POST /monitoring/api-data/sync-workspace (monitoring.sync-workspace)
     */
    public function syncWorkspace(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDashboardFacade::execute('sync_from_workspace');

            return $this->crudResponse($request, $res, 'monitoring.dashboard', 'Gagal menyinkronkan domain dari Workspace.');
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.dashboard', $e->getMessage());
        }
    }
}
