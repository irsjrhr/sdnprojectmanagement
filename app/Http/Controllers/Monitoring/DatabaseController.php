<?php

namespace App\Http\Controllers\Monitoring;

use App\Exports\MonitoringDatabaseXlsxExport;
use App\Http\Controllers\Controller;
use App\Models\MonitoringDatabaseType;
use App\Services\MonitoringServices\FaceCade\MonitoringDatabaseFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
            'sources' => $res['data']['sources'] ?? collect(),
            'databaseTypes' => $res['data']['databaseTypes'] ?? collect(),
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
            $request->only(['domain_slug', 'database_name', 'database_type_id', 'schema_name', 'search', 'sort_by', 'sort_dir', 'per_page', 'page']),
            recordLog: false
        );

        return view('monitoring.database.index_async', [
            'databaseTypes' => $res['data']['databaseTypes'] ?? collect(),
            'sources' => $res['data']['sources'] ?? collect(),
            'databases' => $res['data']['databases'] ?? collect(),
            'databaseStats' => $res['data']['databaseStats'] ?? collect(),
            'schemas' => $res['data']['schemas'] ?? collect(),
            'sortBy' => $res['data']['sortBy'] ?? 'total_space_mb',
            'sortDir' => $res['data']['sortDir'] ?? 'desc',
            'search' => (string) $request->input('search', ''),
            'perPage' => (int) $request->input('per_page', 25),
            'metrics' => $res['data']['metrics'] ?? [
                'databaseCount' => 0,
                'schemaCount' => 0,
                'tableCount' => 0,
                'totalSizeGb' => 0,
                'totalSpaceMb' => 0,
                'totalUsedMb' => 0,
                'totalDataMb' => 0,
                'totalIndexMb' => 0,
                'totalUnusedMb' => 0,
                'totalRows' => 0,
                'totalIops' => 0,
            ],
            'charts' => $res['data']['charts'] ?? [
                'topTables' => [],
                'spaceBreakdown' => [],
                'byDatabase' => [],
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data inventory database.'),
        ]);
    }

    /**
     * Mengekspor daftar Production Tables Inventory terfilter ke Excel (.xlsx) ber-template.
     * @route GET /monitoring/database/export (monitoring.database.export)
     */
    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $res = MonitoringDatabaseFacade::execute(
            'export_data',
            $request->only(['domain_slug', 'database_name', 'database_type_id', 'schema_name', 'search', 'sort_by', 'sort_dir']),
            recordLog: false
        );

        if (! ($res['success'] ?? false)) {
            return redirect()->route('monitoring.database')->with('error', $res['message'] ?? 'Gagal mengekspor data.');
        }

        $rows = $res['data']['databases'] ?? collect();
        $databaseStats = $res['data']['databaseStats'] ?? collect();
        $typeId = $request->input('database_type_id', 'all');
        $typeLabel = ($typeId !== 'all' && is_numeric($typeId))
            ? (MonitoringDatabaseType::whereKey((int) $typeId)->value('name') ?? 'Semua Jenis')
            : 'Semua Jenis';

        $xlsxPath = MonitoringDatabaseXlsxExport::generate($rows, [
            'generated_at' => now()->format('d M Y H:i:s'),
            'database_name' => (string) $request->input('database_name', 'all'),
            'database_type_label' => $typeLabel,
            'search' => (string) $request->input('search', ''),
        ], $databaseStats);

        $filename = 'production_tables_inventory_' . now()->format('Ymd_His') . '.xlsx';

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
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

    /**
     * Mendaftarkan database baru dan menjalankan SP_Get_DatabaseTableStatistics.
     * @route POST /monitoring/api-data/database/sources (monitoring.database.sources.store)
     */
    public function addDatabase(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'database_name' => 'required|string|max:5000',
                'database_type_id' => 'nullable|integer|exists:db_sdnprojectmanagement.monitoring_database_types,id',
                'label' => 'nullable|string|max:150',
                'domain_id' => 'nullable|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'db_host' => 'nullable|string|max:150',
                'db_port' => 'nullable|integer|min:1|max:65535',
                'db_username' => 'nullable|string|max:120',
                'db_password' => 'nullable|string|max:255',
            ]);

            $res = MonitoringDatabaseFacade::execute('add_database', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal mendaftarkan database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Memperbarui konfigurasi koneksi database terdaftar lalu menjalankan ulang SP.
     * @route PUT /monitoring/api-data/database/sources/{id} (monitoring.database.sources.update)
     */
    public function updateDatabase(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'database_name' => 'required|string|max:5000',
                'database_type_id' => 'nullable|integer|exists:db_sdnprojectmanagement.monitoring_database_types,id',
                'label' => 'nullable|string|max:150',
                'domain_id' => 'nullable|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
                'db_host' => 'nullable|string|max:150',
                'db_port' => 'nullable|integer|min:1|max:65535',
                'db_username' => 'nullable|string|max:120',
                'db_password' => 'nullable|string|max:255',
            ]);
            $validated['id'] = $id;

            $res = MonitoringDatabaseFacade::execute('update_database', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal memperbarui database terdaftar.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Menjalankan ulang SP_Get_DatabaseTableStatistics untuk 1 atau semua database.
     * @route POST /monitoring/api-data/database/sources/sync/{id?} (monitoring.database.sources.sync)
     */
    public function syncDatabase(Request $request, ?int $id = null): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('sync_database', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menjalankan SP statistik database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Menghapus database terdaftar beserta statistik tabelnya.
     * @route DELETE /monitoring/api-data/database/sources/{id} (monitoring.database.sources.destroy)
     */
    public function destroyDatabase(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('destroy_database', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menghapus database terdaftar.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Menambahkan jenis database baru beserta template SP eksekusinya.
     * @route POST /monitoring/api-data/database/types (monitoring.database.types.store)
     */
    public function storeType(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:100',
                'driver' => 'required|in:sqlsrv,mysql,pgsql',
                'default_port' => 'nullable|integer|min:1|max:65535',
                'db_host' => 'nullable|string|max:150',
                'db_port' => 'nullable|integer|min:1|max:65535',
                'db_username' => 'nullable|string|max:120',
                'db_password' => 'nullable|string|max:255',
                'connection_name' => 'nullable|string|max:80',
                'sp_name' => 'required|string|max:150',
                'exec_template' => 'required|string|max:300',
            ]);

            $res = MonitoringDatabaseFacade::execute('store_type', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menambahkan jenis database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Memperbarui jenis database & template SP eksekusinya.
     * @route PUT /monitoring/api-data/database/types/{id} (monitoring.database.types.update)
     */
    public function updateType(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:100',
                'driver' => 'required|in:sqlsrv,mysql,pgsql',
                'default_port' => 'nullable|integer|min:1|max:65535',
                'db_host' => 'nullable|string|max:150',
                'db_port' => 'nullable|integer|min:1|max:65535',
                'db_username' => 'nullable|string|max:120',
                'db_password' => 'nullable|string|max:255',
                'connection_name' => 'nullable|string|max:80',
                'sp_name' => 'required|string|max:150',
                'exec_template' => 'required|string|max:300',
            ]);
            $validated['id'] = $id;

            $res = MonitoringDatabaseFacade::execute('update_type', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal memperbarui jenis database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    /**
     * Menghapus jenis database.
     * @route DELETE /monitoring/api-data/database/types/{id} (monitoring.database.types.destroy)
     */
    public function destroyType(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('destroy_type', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menghapus jenis database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }
}
