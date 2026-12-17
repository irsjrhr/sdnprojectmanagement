<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\MonitoringServices\FaceCade\MonitoringDatabaseFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DatabaseController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pemantauan performa dan kapasitas database.
     * @route GET /monitoring/database (monitoring.database)
     */
    public function index(): View
    {
        $res = MonitoringDatabaseFacade::execute('get_filters', recordLog: false);

        return view('monitoring.database.index', [
            'domains' => $res['data']['domains'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML inventory tabel database secara asynchronous.
     * @route GET /monitoring/database/async (monitoring.database.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = MonitoringDatabaseFacade::execute(
            'get_data',
            $request->only(['domain_slug']),
            recordLog: false
        );

        return view('monitoring.database.index_async', [
            'databases' => $res['data']['databases'] ?? collect(),
            'metrics' => $res['data']['metrics'] ?? [
                'schemaCount' => 0,
                'tableCount' => 0,
                'totalSizeGb' => 0,
                'totalIops' => 0,
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data inventory database.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan inventory tabel database baru.
     * @route POST /monitoring/api-data/database (monitoring.database.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'schema_name' => 'required|string|max:80',
                'table_name' => 'required|string|max:120',
                'engine' => 'required|string|max:40',
                'row_count' => 'required|integer|min:0',
                'data_size_mb' => 'required|numeric|min:0',
                'index_size_mb' => 'required|numeric|min:0',
                'iops' => 'required|integer|min:0',
                'status' => 'nullable|in:healthy,warning,critical',
            ]);

            $res = MonitoringDatabaseFacade::execute('store', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menambahkan inventory tabel.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Memperbarui inventory tabel database.
     * @route PUT /monitoring/api-data/database/{id} (monitoring.database.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'schema_name' => 'required|string|max:80',
                'table_name' => 'required|string|max:120',
                'engine' => 'required|string|max:40',
                'row_count' => 'required|integer|min:0',
                'data_size_mb' => 'required|numeric|min:0',
                'index_size_mb' => 'required|numeric|min:0',
                'iops' => 'required|integer|min:0',
                'status' => 'nullable|in:healthy,warning,critical',
            ]);
            $validated['id'] = $id;

            $res = MonitoringDatabaseFacade::execute('update', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal memperbarui inventory tabel.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Menghapus inventory tabel database (Soft Delete).
     * @route DELETE /monitoring/api-data/database/{id} (monitoring.database.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('destroy', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menghapus inventory tabel.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Memulihkan inventory tabel database yang terkena Soft Delete.
     * @route POST /monitoring/api-data/database/{id}/restore (monitoring.database.restore)
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('restore', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal memulihkan inventory tabel.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }
}
