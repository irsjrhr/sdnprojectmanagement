<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\MonitoringServices\FaceCade\MonitoringTrafficFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class TrafficController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman analisis trafik dan jaringan sistem.
     * @route GET /monitoring/traffic (monitoring.traffic)
     */
    public function index(): View
    {
        $res = MonitoringTrafficFacade::execute('get_filters', recordLog: false);

        return view('monitoring.traffic.index', [
            'domains' => $res['data']['domains'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML endpoint trafik & jaringan secara asynchronous.
     * @route GET /monitoring/traffic/async (monitoring.traffic.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = MonitoringTrafficFacade::execute(
            'get_data',
            $request->only(['domain_slug']),
            recordLog: false
        );

        return view('monitoring.traffic.index_async', [
            'endpoints' => $res['data']['endpoints'] ?? collect(),
            'metrics' => $res['data']['metrics'] ?? [
                'avg2xxPct' => 100.0,
                'avg4xxPct' => 0.0,
                'avg5xxPct' => 0.0,
                'bandwidthGb24h' => 0,
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data trafik.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan endpoint trafik baru.
     * @route POST /monitoring/api-data/traffic (monitoring.traffic.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'method' => 'required|in:GET,POST,PUT,PATCH,DELETE',
                'endpoint_path' => 'required|string|max:200',
                'requests_24h' => 'required|integer|min:0',
                'avg_latency_ms' => 'required|integer|min:1',
                'status_2xx_pct' => 'required|numeric|min:0|max:100',
                'status_4xx_pct' => 'required|numeric|min:0|max:100',
                'status_5xx_pct' => 'required|numeric|min:0|max:100',
                'bandwidth_gb_24h' => 'required|numeric|min:0',
            ]);

            $res = MonitoringTrafficFacade::execute('store', $validated);

            return $this->crudResponse($request, $res, 'monitoring.traffic', 'Gagal menambahkan endpoint trafik.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        }
    }

    /**
     * Memperbarui endpoint trafik.
     * @route PUT /monitoring/api-data/traffic/{id} (monitoring.traffic.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'method' => 'required|in:GET,POST,PUT,PATCH,DELETE',
                'endpoint_path' => 'required|string|max:200',
                'requests_24h' => 'required|integer|min:0',
                'avg_latency_ms' => 'required|integer|min:1',
                'status_2xx_pct' => 'required|numeric|min:0|max:100',
                'status_4xx_pct' => 'required|numeric|min:0|max:100',
                'status_5xx_pct' => 'required|numeric|min:0|max:100',
                'bandwidth_gb_24h' => 'required|numeric|min:0',
            ]);
            $validated['id'] = $id;

            $res = MonitoringTrafficFacade::execute('update', $validated);

            return $this->crudResponse($request, $res, 'monitoring.traffic', 'Gagal memperbarui endpoint trafik.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        }
    }

    /**
     * Menghapus endpoint trafik (Soft Delete).
     * @route DELETE /monitoring/api-data/traffic/{id} (monitoring.traffic.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringTrafficFacade::execute('destroy', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.traffic', 'Gagal menghapus endpoint trafik.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        }
    }

    /**
     * Mengirim live test HTTP request ke endpoint trafik.
     * @route POST /monitoring/api-data/traffic/{id}/test-request (monitoring.traffic.test-request)
     */
    public function testRequest(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'headers_json' => 'nullable|string',
                'payload_json' => 'nullable|string',
            ]);
            $validated['id'] = $id;

            $res = MonitoringTrafficFacade::execute('test_request', $validated);

            return $this->crudResponse($request, $res, 'monitoring.traffic', 'Gagal menguji endpoint trafik.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        }
    }

    /**
     * Memulihkan endpoint trafik yang terkena Soft Delete.
     * @route POST /monitoring/api-data/traffic/{id}/restore (monitoring.traffic.restore)
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringTrafficFacade::execute('restore', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.traffic', 'Gagal memulihkan endpoint trafik.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.traffic', $e->getMessage());
        }
    }
}
