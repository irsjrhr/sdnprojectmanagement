<?php

namespace App\Http\Controllers\Monitoring;

use App\Exports\MonitoringDatabaseXlsxExport;
use App\Http\Controllers\Controller;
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
    private const ALLOWED_TABS = ['database', 'tables', 'table-charts', 'sp-collector', 'overview', 'sources', 'servers', 'sp-templates'];
    private const ALLOWED_SECTIONS = ['dashboard', 'connections', 'sources', 'sp-templates'];

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman Production Tables (Monitoring Dashboard / Konfig Koneksi / Konfig Database / Konfig SP).
     * @route GET /monitoring/database* (monitoring.database*)
     */
    public function index(Request $request, string $section = 'dashboard'): View
    {
        $res = MonitoringDatabaseFacade::execute('get_filters', recordLog: false);
        $activeSection = in_array($section, self::ALLOWED_SECTIONS, true) ? $section : 'dashboard';

        $defaultTab = match ($activeSection) {
            'connections' => 'servers',
            'sources' => 'sources',
            'sp-templates' => 'sp-templates',
            default => 'overview',
        };

        $requestedTab = (string) $request->input('tab', $defaultTab);
        $activeTab = $activeSection === 'dashboard'
            ? 'overview'
            : $defaultTab;

        return view('monitoring.database.index', [
            'activeSection' => $activeSection,
            'activeTab' => $activeTab,
            'domains' => $res['data']['domains'] ?? collect(),
            'servers' => $res['data']['servers'] ?? collect(),
            'spTemplates' => $res['data']['spTemplates'] ?? collect(),
            'sources' => $res['data']['sources'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML tab aktif secara asynchronous.
     * @route GET /monitoring/database/async (monitoring.database.async)
     */
    public function indexAsync(Request $request): View
    {
        $requestedTab = (string) $request->input('tab', 'overview');
        $activeTab = in_array($requestedTab, self::ALLOWED_TABS, true) ? $requestedTab : 'overview';

        $payload = $request->only([
            'domain_slug',
            'database_name',
            'server_id',
            'schema_name',
            'search',
            'sort_by',
            'sort_dir',
            'per_page',
            'page',
        ]);
        $payload['tab'] = $activeTab;

        $res = MonitoringDatabaseFacade::execute('get_data', $payload, recordLog: false);

        return view('monitoring.database.index_async', [
            'activeTab' => $activeTab,
            'servers' => $res['data']['servers'] ?? collect(),
            'spTemplates' => $res['data']['spTemplates'] ?? collect(),
            'sources' => $res['data']['sources'] ?? collect(),
            'databases' => $res['data']['databases'] ?? collect(),
            'databaseStats' => $res['data']['databaseStats'] ?? collect(),
            'schemas' => $res['data']['schemas'] ?? collect(),
            'sortBy' => $res['data']['sortBy'] ?? 'total_space_mb',
            'sortDir' => $res['data']['sortDir'] ?? 'desc',
            'search' => (string) $request->input('search', ''),
            'perPage' => (int) $request->input('per_page', 25),
            'metrics' => $res['data']['metrics'] ?? [
                'serverCount' => 0,
                'spTemplateCount' => 0,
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
            ],
            'charts' => $res['data']['charts'] ?? [
                'topTables' => [],
                'spaceBreakdown' => [],
                'byDatabase' => [],
                'byServer' => [],
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data inventory database.'),
        ]);
    }

    /**
     * Mengekspor daftar Production Tables Inventory terfilter ke Excel (.xlsx) 2 sheet.
     * @route GET /monitoring/database/export (monitoring.database.export)
     */
    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $res = MonitoringDatabaseFacade::execute(
            'export_data',
            $request->only(['domain_slug', 'database_name', 'server_id', 'schema_name', 'search', 'sort_by', 'sort_dir']),
            recordLog: false
        );

        if (! ($res['success'] ?? false)) {
            return redirect()->route('monitoring.database')->with('error', $res['message'] ?? 'Gagal mengekspor data.');
        }

        $rows = $res['data']['databases'] ?? collect();
        $databaseStats = $res['data']['databaseStats'] ?? collect();
        $serverLabel = (string) ($res['data']['serverLabel'] ?? 'Semua Server');

        $xlsxPath = MonitoringDatabaseXlsxExport::generate($rows, [
            'generated_at' => now()->format('d M Y H:i:s'),
            'database_name' => (string) $request->input('database_name', 'all'),
            'database_type_label' => $serverLabel,
            'search' => (string) $request->input('search', ''),
        ], $databaseStats);

        $scope = (string) $request->input('scope', 'all');
        $prefix = match ($scope) {
            'database' => 'database_capacity_summary_',
            'tables' => 'table_explorer_inventory_',
            default => 'production_tables_inventory_',
        };
        $filename = $prefix . now()->format('Ymd_His') . '.xlsx';

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'nullable|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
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

    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'domain_id' => 'nullable|integer|exists:db_sdnprojectmanagement.monitoring_domains,id',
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

    public function addDatabase(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'database_name' => 'required|string|max:5000',
                'database_server_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_database_servers,id',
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

    public function updateDatabase(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'database_name' => 'required|string|max:128',
                'database_server_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_database_servers,id',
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

    public function syncDatabase(Request $request, ?int $id = null): RedirectResponse|JsonResponse
    {
        try {
            $targetSourceId = $request->input('target_source_id');
            $resolvedId = $id ?? (($targetSourceId && $targetSourceId !== 'all') ? (int) $targetSourceId : null);

            $res = MonitoringDatabaseFacade::execute('sync_database', [
                'id' => $resolvedId,
                'sp_template_id' => $request->input('sp_template_id'),
                'sp_args' => $request->input('sp_args', []),
            ]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menjalankan SP statistik database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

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

    // CRUD Master Server & Koneksi
    public function storeServer(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:100',
                'driver' => 'required|in:sqlsrv,mysql,pgsql',
                'db_host' => 'nullable|string|max:150',
                'db_port' => 'nullable|integer|min:1|max:65535',
                'db_username' => 'nullable|string|max:120',
                'db_password' => 'nullable|string|max:255',
                'connection_name' => 'nullable|string|max:80',
            ]);

            $res = MonitoringDatabaseFacade::execute('store_server', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menambahkan server database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    public function updateServer(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:100',
                'driver' => 'required|in:sqlsrv,mysql,pgsql',
                'db_host' => 'nullable|string|max:150',
                'db_port' => 'nullable|integer|min:1|max:65535',
                'db_username' => 'nullable|string|max:120',
                'db_password' => 'nullable|string|max:255',
                'connection_name' => 'nullable|string|max:80',
            ]);
            $validated['id'] = $id;

            $res = MonitoringDatabaseFacade::execute('update_server', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal memperbarui server database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    public function destroyServer(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('destroy_server', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menghapus server database.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    // CRUD Master SP & Template Eksekusi
    public function storeSpTemplate(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'database_source_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_database_sources,id',
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:100',
                'sp_name' => 'required|string|max:150',
                'sp_params' => 'nullable|string|max:200',
                'description' => 'nullable|string',
            ]);

            $res = MonitoringDatabaseFacade::execute('store_sp_template', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menambahkan SP template.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    public function updateSpTemplate(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'database_source_id' => 'required|integer|exists:db_sdnprojectmanagement.monitoring_database_sources,id',
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:100',
                'sp_name' => 'required|string|max:150',
                'sp_params' => 'nullable|string|max:200',
                'description' => 'nullable|string',
            ]);
            $validated['id'] = $id;

            $res = MonitoringDatabaseFacade::execute('update_sp_template', $validated);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal memperbarui SP template.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }

    public function destroySpTemplate(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDatabaseFacade::execute('destroy_sp_template', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.database', 'Gagal menghapus SP template.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.database', $e->getMessage());
        }
    }
}
