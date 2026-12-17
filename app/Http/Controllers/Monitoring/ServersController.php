<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\MonitoringServices\FaceCade\MonitoringServerFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ServersController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pemantauan kesehatan dan utilisasi server.
     * @route GET /monitoring/servers (monitoring.servers)
     */
    public function index(): View
    {
        $res = MonitoringServerFacade::execute('get_filters', recordLog: false);

        return view('monitoring.servers.index', [
            'domains' => $res['data']['domains'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar node server secara asynchronous.
     * @route GET /monitoring/servers/async (monitoring.servers.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = MonitoringServerFacade::execute(
            'get_data',
            $request->only(['domain_slug']),
            recordLog: false
        );

        return view('monitoring.servers.index_async', [
            'servers' => $res['data']['servers'] ?? collect(),
            'metrics' => $res['data']['metrics'] ?? [
                'totalNodes' => 0,
                'totalVcpu' => 0,
                'totalRamGb' => 0,
                'totalStorageTb' => 0,
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data server.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan node server baru.
     * @route POST /monitoring/api-data/servers (monitoring.servers.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'node_name' => 'required|string|max:100',
                'host_ip' => 'nullable|string|max:60',
                'region' => 'nullable|string|max:60',
                'os_stack' => 'nullable|string|max:80',
                'vcpu' => 'required|integer|min:1|max:256',
                'ram_gb' => 'required|integer|min:1|max:2048',
                'storage_tb' => 'required|numeric|min:0.1|max:100',
                'cpu_usage_pct' => 'nullable|numeric|min:0|max:100',
                'ram_usage_pct' => 'nullable|numeric|min:0|max:100',
                'status' => 'nullable|in:online,warning,offline',
            ]);

            $res = MonitoringServerFacade::execute('store', $validated);

            return $this->crudResponse($request, $res, 'monitoring.servers', 'Gagal menambahkan server.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        }
    }

    /**
     * Memperbarui node server.
     * @route PUT /monitoring/api-data/servers/{id} (monitoring.servers.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'node_name' => 'required|string|max:100',
                'host_ip' => 'nullable|string|max:60',
                'region' => 'nullable|string|max:60',
                'os_stack' => 'nullable|string|max:80',
                'vcpu' => 'required|integer|min:1|max:256',
                'ram_gb' => 'required|integer|min:1|max:2048',
                'storage_tb' => 'required|numeric|min:0.1|max:100',
                'cpu_usage_pct' => 'nullable|numeric|min:0|max:100',
                'ram_usage_pct' => 'nullable|numeric|min:0|max:100',
                'status' => 'nullable|in:online,warning,offline',
            ]);
            $validated['id'] = $id;

            $res = MonitoringServerFacade::execute('update', $validated);

            return $this->crudResponse($request, $res, 'monitoring.servers', 'Gagal memperbarui server.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        }
    }

    /**
     * Menghapus node server (Soft Delete).
     * @route DELETE /monitoring/api-data/servers/{id} (monitoring.servers.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringServerFacade::execute('destroy', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.servers', 'Gagal menghapus server.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        }
    }

    /**
     * Memulihkan node server yang terkena Soft Delete.
     * @route POST /monitoring/api-data/servers/{id}/restore (monitoring.servers.restore)
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringServerFacade::execute('restore', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.servers', 'Gagal memulihkan server.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.servers', $e->getMessage());
        }
    }
}
