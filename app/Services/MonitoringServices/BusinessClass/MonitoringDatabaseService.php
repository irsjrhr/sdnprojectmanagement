<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDatabase;
use App\Models\MonitoringDatabaseServer;
use App\Models\MonitoringDatabaseSource;
use App\Models\MonitoringDatabaseSpTemplate;
use App\Models\MonitoringDatabaseType;
use App\Models\MonitoringDomain;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MonitoringDatabaseService extends BaseBusinessService
{
    public function get_filters(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');

        $domains = $schema->hasTable('monitoring_domains')
            ? MonitoringDomain::where('is_active', true)->orderBy('fqdn')->get(['id', 'slug', 'fqdn', 'app_label'])
            : collect();

        $servers = $schema->hasTable('monitoring_database_servers')
            ? MonitoringDatabaseServer::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'driver', 'db_host', 'db_port', 'db_username', 'connection_name'])
            : collect();

        $hasSpServerFk = $schema->hasTable('monitoring_database_sp_templates') && $schema->hasColumn('monitoring_database_sp_templates', 'database_server_id');
        $hasSpSourceFk = $schema->hasTable('monitoring_database_sp_templates') && $schema->hasColumn('monitoring_database_sp_templates', 'database_source_id');
        $spTemplates = $schema->hasTable('monitoring_database_sp_templates')
            ? MonitoringDatabaseSpTemplate::where('is_active', true)
                ->with(array_filter([
                    $hasSpServerFk ? 'server:id,code,name,driver,db_host,db_port' : null,
                    $hasSpSourceFk ? 'databaseSource:id,database_server_id,database_name' : null,
                    $hasSpSourceFk ? 'databaseSource.server:id,code,name,driver,db_host,db_port' : null,
                ]))
                ->orderBy('name')
                ->get()
            : collect();

        $hasServerFk = $schema->hasTable('monitoring_database_sources') && $schema->hasColumn('monitoring_database_sources', 'database_server_id');
        $hasSpFk = $schema->hasTable('monitoring_database_sources') && $schema->hasColumn('monitoring_database_sources', 'sp_template_id');

        $sourceCols = array_values(array_filter([
            'id',
            'domain_id',
            'database_type_id',
            $hasServerFk ? 'database_server_id' : null,
            $hasSpFk ? 'sp_template_id' : null,
            'database_name',
            'label',
        ]));

        $sources = $schema->hasTable('monitoring_database_sources')
            ? MonitoringDatabaseSource::where('is_active', true)
                ->when($hasServerFk && $schema->hasTable('monitoring_database_servers'), fn ($q) => $q->with('server:id,name,driver'))
                ->orderBy('database_name')
                ->get($sourceCols)
            : collect();

        return ResponseContract::success_ok('Filter database dimuat.', [
            'domains' => $domains,
            'servers' => $servers,
            'spTemplates' => $spTemplates,
            'sources' => $sources,
        ]);
    }

    public function get_data(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');

        if (! $schema->hasTable('monitoring_databases')) {
            return ResponseContract::bad_request('Tabel monitoring_databases belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $tab = trim((string) $this->getPayloadValue('tab', 'overview'));
        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));
        $databaseName = trim((string) $this->getPayloadValue('database_name', 'all'));
        $serverId = trim((string) $this->getPayloadValue('server_id', 'all'));
        $perPage = max(10, min(100, (int) $this->getPayloadValue('per_page', 25)));
        $page = max(1, (int) $this->getPayloadValue('page', 1));

        $hasSourcesTable = $schema->hasTable('monitoring_database_sources');
        $hasServersTable = $schema->hasTable('monitoring_database_servers');
        $hasSpTemplatesTable = $schema->hasTable('monitoring_database_sp_templates');
        $hasServerFk = $hasSourcesTable && $schema->hasColumn('monitoring_database_sources', 'database_server_id');
        $hasSpFk = $hasSourcesTable && $schema->hasColumn('monitoring_database_sources', 'sp_template_id');

        $servers = $hasServersTable
            ? MonitoringDatabaseServer::query()
                ->when($hasServerFk, fn ($q) => $q->withCount('sources'))
                ->orderBy('name')
                ->get()
            : collect();

        $hasSpServerFk = $hasSpTemplatesTable && $schema->hasColumn('monitoring_database_sp_templates', 'database_server_id');
        $hasSpSourceFk = $hasSpTemplatesTable && $schema->hasColumn('monitoring_database_sp_templates', 'database_source_id');
        $spTemplates = ($hasSpTemplatesTable && in_array($tab, ['sp-collector', 'sp-templates'], true))
            ? MonitoringDatabaseSpTemplate::query()
                ->with(array_filter([
                    $hasSpServerFk ? 'server:id,code,name,driver,db_host,db_port' : null,
                    $hasSpSourceFk ? 'databaseSource:id,database_server_id,database_name' : null,
                    $hasSpSourceFk ? 'databaseSource.server:id,code,name,driver,db_host,db_port' : null,
                ]))
                ->when($hasSpFk, fn ($q) => $q->withCount('sources'))
                ->orderBy('name')
                ->get()
            : collect();

        $sources = ($hasSourcesTable && in_array($tab, ['sources', 'database'], true))
            ? MonitoringDatabaseSource::query()
                ->with(array_filter([
                    'domain:id,slug,fqdn,app_label',
                    $hasServersTable && $hasServerFk ? 'server:id,code,name,driver,db_host,db_port,db_username,connection_name' : null,
                    $hasSpTemplatesTable && $hasSpFk ? 'spTemplate' : null,
                ]))
                ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                    $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
                })
                ->when($databaseName !== '' && $databaseName !== 'all', function ($q) use ($databaseName) {
                    $q->where('database_name', $databaseName);
                })
                ->when($hasServersTable && $hasServerFk && $serverId !== '' && $serverId !== 'all', function ($q) use ($serverId) {
                    $q->where('database_server_id', (int) $serverId);
                })
                ->orderBy('database_name')
                ->get()
            : collect();

        // Tab non-analitik (sources, servers, sp-templates, sp-collector) tidak perlu membebani query tabel produksi
        if (! in_array($tab, ['overview', 'database', 'tables', 'table-charts'], true)) {
            return ResponseContract::success_ok('Data tab dimuat.', [
                'tab' => $tab,
                'servers' => $servers,
                'spTemplates' => $spTemplates,
                'sources' => $sources,
                'databases' => collect(),
                'databaseStats' => collect(),
                'schemas' => collect(),
                'sortBy' => 'total_space_mb',
                'sortDir' => 'desc',
                'metrics' => [
                    'serverCount' => $servers->count(),
                    'spTemplateCount' => $spTemplates->count(),
                    'databaseCount' => $sources->count(),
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
                'charts' => [
                    'topTables' => [],
                    'spaceBreakdown' => [],
                    'byDatabase' => [],
                    'byServer' => [],
                ],
            ]);
        }

        [$baseQuery, $sortBy, $sortDir, $hasSpColumns] = $this->buildFilteredDatabaseQuery($schema, $tab === 'overview');

        if ($tab === 'table-charts') {
            $sumSelect = $hasSpColumns
                ? 'COUNT(*) as tbl_count, COALESCE(SUM(row_count), 0) as total_rows, COALESCE(SUM(data_size_mb), 0) as data_mb, COALESCE(SUM(index_size_mb), 0) as idx_mb, COALESCE(SUM(unused_space_mb), 0) as unused_mb, COALESCE(SUM(CASE WHEN used_space_mb > 0 THEN used_space_mb ELSE data_size_mb + index_size_mb END), 0) as used_mb, COALESCE(SUM(CASE WHEN total_space_mb > 0 THEN total_space_mb ELSE data_size_mb + index_size_mb END), 0) as total_mb'
                : 'COUNT(*) as tbl_count, COALESCE(SUM(row_count), 0) as total_rows, COALESCE(SUM(data_size_mb), 0) as data_mb, COALESCE(SUM(index_size_mb), 0) as idx_mb, 0 as unused_mb, COALESCE(SUM(data_size_mb + index_size_mb), 0) as used_mb, COALESCE(SUM(data_size_mb + index_size_mb), 0) as total_mb';
            $totalsRow = (clone $baseQuery)->setEagerLoads([])->reorder()->selectRaw($sumSelect)->first();
            $totalDataMb = (float) ($totalsRow->data_mb ?? 0);
            $totalIndexMb = (float) ($totalsRow->idx_mb ?? 0);
            $totalUnusedMb = (float) ($totalsRow->unused_mb ?? 0);
            $totalUsedMb = (float) ($totalsRow->used_mb ?? 0);
            $totalSpaceMb = (float) ($totalsRow->total_mb ?? 0);
            $totalRows = (int) ($totalsRow->total_rows ?? 0);
            $tableCount = (int) ($totalsRow->tbl_count ?? 0);

            $topOrderExpr = $hasSpColumns
                ? 'CASE WHEN total_space_mb > 0 THEN total_space_mb ELSE (data_size_mb + index_size_mb) END DESC'
                : '(data_size_mb + index_size_mb) DESC';
            $topTables = (clone $baseQuery)
                ->reorder()
                ->orderByRaw($topOrderExpr)
                ->limit(10)
                ->get()
                ->map(function ($r) {
                    $dataMb = (float) $r->data_size_mb;
                    $idxMb = (float) $r->index_size_mb;
                    $unusedMb = (float) ($r->unused_space_mb ?? 0);
                    $totalMb = (float) (($r->total_space_mb ?? 0) > 0 ? $r->total_space_mb : ($dataMb + $idxMb));

                    return [
                        'label' => "{$r->schema_name}.{$r->table_name}",
                        'database_name' => $r->database_name ?? '-',
                        'data_space_mb' => round($dataMb, 2),
                        'index_space_mb' => round($idxMb, 2),
                        'unused_space_mb' => round($unusedMb, 2),
                        'total_space_mb' => round($totalMb, 2),
                        'total_rows' => (int) $r->row_count,
                    ];
                })
                ->values();

            return ResponseContract::success_ok('Data grafik Table Explorer dimuat.', [
                'tab' => $tab,
                'servers' => $servers,
                'spTemplates' => collect(),
                'sources' => $sources,
                'databases' => collect(),
                'databaseStats' => collect(),
                'schemas' => collect(),
                'sortBy' => $sortBy,
                'sortDir' => $sortDir,
                'metrics' => [
                    'tableCount' => $tableCount,
                    'totalRows' => $totalRows,
                    'totalSpaceMb' => round($totalSpaceMb, 2),
                    'totalUsedMb' => round($totalUsedMb, 2),
                    'totalDataMb' => round($totalDataMb, 2),
                    'totalIndexMb' => round($totalIndexMb, 2),
                    'totalUnusedMb' => round($totalUnusedMb, 2),
                ],
                'charts' => [
                    'topTables' => $topTables,
                    'spaceBreakdown' => [
                        ['label' => 'Data Space (MB)', 'total' => round($totalDataMb, 2)],
                        ['label' => 'Index Space (MB)', 'total' => round($totalIndexMb, 2)],
                        ['label' => 'Unused Space (MB)', 'total' => round($totalUnusedMb, 2)],
                    ],
                    'byDatabase' => [],
                    'byServer' => [],
                ],
            ]);
        }

        if ($tab === 'tables') {
            $databasesQuery = (clone $baseQuery)->orderBy($sortBy, $sortDir);
            if ($sortBy !== 'table_name') {
                $databasesQuery->orderBy('table_name');
            }
            $databases = $databasesQuery->paginate($perPage, ['*'], 'page', $page);

            return ResponseContract::success_ok('Data detail per table dimuat.', [
                'tab' => $tab,
                'servers' => $servers,
                'spTemplates' => collect(),
                'sources' => $sources,
                'databases' => $databases,
                'databaseStats' => collect(),
                'schemas' => collect(),
                'sortBy' => $sortBy,
                'sortDir' => $sortDir,
                'metrics' => [],
                'charts' => [
                    'topTables' => [],
                    'spaceBreakdown' => [],
                    'byDatabase' => [],
                    'byServer' => [],
                ],
            ]);
        }

        $usedSumExpr = $hasSpColumns
            ? 'COALESCE(SUM(CASE WHEN used_space_mb > 0 THEN used_space_mb ELSE data_size_mb + index_size_mb END), 0)'
            : 'COALESCE(SUM(data_size_mb + index_size_mb), 0)';
        $totalSumExpr = $hasSpColumns
            ? 'COALESCE(SUM(CASE WHEN total_space_mb > 0 THEN total_space_mb ELSE data_size_mb + index_size_mb END), 0)'
            : 'COALESCE(SUM(data_size_mb + index_size_mb), 0)';
        $unusedSumExpr = $hasSpColumns
            ? 'COALESCE(SUM(unused_space_mb), 0)'
            : '0';

        $kpiRow = (clone $baseQuery)->setEagerLoads([])->reorder()->selectRaw(
            "COUNT(*) as tbl_count, COUNT(DISTINCT schema_name) as schema_count, COUNT(DISTINCT database_name) as db_count, COALESCE(SUM(row_count), 0) as total_rows, COALESCE(SUM(data_size_mb), 0) as data_mb, COALESCE(SUM(index_size_mb), 0) as idx_mb, {$unusedSumExpr} as unused_mb, {$usedSumExpr} as used_mb, {$totalSumExpr} as total_mb"
        )->first();

        $totalDataMb = (float) ($kpiRow->data_mb ?? 0);
        $totalIndexMb = (float) ($kpiRow->idx_mb ?? 0);
        $totalUnusedMb = (float) ($kpiRow->unused_mb ?? 0);
        $totalUsedMb = (float) ($kpiRow->used_mb ?? 0);
        $totalSpaceMb = (float) ($kpiRow->total_mb ?? 0);

        $byDatabase = (clone $baseQuery)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw(
                "COALESCE(database_name, 'Default') as db_label, MAX(engine) as engine_name, COUNT(DISTINCT schema_name) as schema_count, COUNT(*) as table_count, COALESCE(SUM(row_count), 0) as total_rows, COALESCE(SUM(data_size_mb), 0) as data_space_mb, COALESCE(SUM(index_size_mb), 0) as index_space_mb, {$usedSumExpr} as used_space_mb, {$unusedSumExpr} as unused_space_mb, {$totalSumExpr} as total_space_mb"
            )
            ->groupByRaw("COALESCE(database_name, 'Default')")
            ->get()
            ->map(function ($r) {
                $totalMb = (float) ($r->total_space_mb ?? 0);
                $usedMb = (float) ($r->used_space_mb ?? 0);
                $usedPct = $totalMb > 0 ? round(($usedMb / $totalMb) * 100, 1) : 0.0;

                return [
                    'label' => (string) ($r->db_label ?? 'Default'),
                    'database_type' => (string) ($r->engine_name ?? 'SQL Server'),
                    'schema_count' => (int) ($r->schema_count ?? 0),
                    'table_count' => (int) ($r->table_count ?? 0),
                    'total_rows' => (int) ($r->total_rows ?? 0),
                    'data_space_mb' => round((float) ($r->data_space_mb ?? 0), 2),
                    'index_space_mb' => round((float) ($r->index_space_mb ?? 0), 2),
                    'used_space_mb' => round($usedMb, 2),
                    'unused_space_mb' => round((float) ($r->unused_space_mb ?? 0), 2),
                    'total_space_mb' => round($totalMb, 2),
                    'total_space_gb' => round($totalMb / 1024, 2),
                    'used_pct' => $usedPct,
                ];
            });

        $overviewSortKey = match ($sortBy) {
            'database_name' => 'label',
            'engine' => 'database_type',
            'schema_count' => 'schema_count',
            'table_count' => 'table_count',
            'row_count', 'total_rows' => 'total_rows',
            'data_size_mb' => 'data_space_mb',
            'index_size_mb' => 'index_space_mb',
            'used_space_mb' => 'used_space_mb',
            'unused_space_mb' => 'unused_space_mb',
            'used_pct' => 'used_pct',
            default => 'total_space_mb',
        };
        $byDatabase = ($sortDir === 'asc'
            ? $byDatabase->sortBy($overviewSortKey)
            : $byDatabase->sortByDesc($overviewSortKey)
        )->values();

        $byServer = (clone $baseQuery)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw("COALESCE(engine, 'SQL Server') as srv_label, COUNT(*) as table_count, {$totalSumExpr} as total_space_mb")
            ->groupByRaw("COALESCE(engine, 'SQL Server')")
            ->orderByDesc('total_space_mb')
            ->get()
            ->map(function ($r) {
                return [
                    'label' => (string) ($r->srv_label ?? 'SQL Server'),
                    'total_space_mb' => round((float) ($r->total_space_mb ?? 0), 2),
                    'table_count' => (int) ($r->table_count ?? 0),
                ];
            })
            ->values();

        return ResponseContract::success_ok('Data inventory database dimuat.', [
            'tab' => $tab,
            'servers' => $servers,
            'spTemplates' => collect(),
            'sources' => $sources,
            'databases' => collect(),
            'databaseStats' => $byDatabase,
            'schemas' => collect(),
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'metrics' => [
                'serverCount' => $servers->count(),
                'spTemplateCount' => $spTemplates->count(),
                'databaseCount' => (int) ($kpiRow->db_count ?? 0),
                'schemaCount' => (int) ($kpiRow->schema_count ?? 0),
                'tableCount' => (int) ($kpiRow->tbl_count ?? 0),
                'totalSizeGb' => round($totalSpaceMb / 1024, 2),
                'totalSpaceMb' => round($totalSpaceMb, 2),
                'totalUsedMb' => round($totalUsedMb, 2),
                'totalDataMb' => round($totalDataMb, 2),
                'totalIndexMb' => round($totalIndexMb, 2),
                'totalUnusedMb' => round($totalUnusedMb, 2),
                'totalRows' => (int) ($kpiRow->total_rows ?? 0),
            ],
            'charts' => [
                'topTables' => [],
                'spaceBreakdown' => [
                    ['label' => 'Data Space (MB)', 'total' => round($totalDataMb, 2)],
                    ['label' => 'Index Space (MB)', 'total' => round($totalIndexMb, 2)],
                    ['label' => 'Unused Space (MB)', 'total' => round($totalUnusedMb, 2)],
                ],
                'byDatabase' => $byDatabase,
                'byServer' => $byServer,
            ],
        ]);
    }

    /**
     * Mengambil seluruh data tabel produksi terfilter & tersortir untuk export XLSX 2 sheet.
     */
    public function export_data(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        if (! $schema->hasTable('monitoring_databases')) {
            return ResponseContract::bad_request('Tabel monitoring_databases belum tersedia.');
        }

        [$baseQuery, $sortBy, $sortDir] = $this->buildFilteredDatabaseQuery($schema);
        $query = (clone $baseQuery)->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'table_name') {
            $query->orderBy('table_name');
        }

        $rows = $query->get();

        $serverId = $this->getPayloadValue('server_id', 'all');
        $serverLabel = ($serverId !== 'all' && is_numeric($serverId) && $schema->hasTable('monitoring_database_servers'))
            ? (MonitoringDatabaseServer::whereKey((int) $serverId)->value('name') ?? 'Semua Server')
            : 'Semua Server';

        return ResponseContract::success_ok('Data export siap.', [
            'databases' => $rows,
            'databaseStats' => $this->buildDatabaseStats($rows),
            'serverLabel' => $serverLabel,
        ]);
    }

    private function buildDatabaseStats(Collection $rows): Collection
    {
        return $rows
            ->groupBy(fn ($r) => $r->database_name ?: ($r->domain->fqdn ?? 'Manual'))
            ->map(function ($items, $dbLabel) {
                $dataMb = (float) $items->sum('data_size_mb');
                $idxMb = (float) $items->sum('index_size_mb');
                $usedMb = (float) $items->sum(fn ($r) => (float) (($r->used_space_mb ?? 0) > 0 ? $r->used_space_mb : ((float) $r->data_size_mb + (float) $r->index_size_mb)));
                $unusedMb = (float) $items->sum('unused_space_mb');
                $totalMb = (float) $items->sum(fn ($r) => (float) (($r->total_space_mb ?? 0) > 0 ? $r->total_space_mb : ((float) $r->data_size_mb + (float) $r->index_size_mb)));
                $first = $items->first();
                $serverName = (string) ($first?->source?->server?->name ?? $first?->engine ?? 'SQL Server');

                return [
                    'label' => (string) $dbLabel,
                    'database_type' => $serverName,
                    'schema_count' => $items->pluck('schema_name')->filter()->unique()->count(),
                    'table_count' => $items->count(),
                    'total_rows' => (int) $items->sum('row_count'),
                    'data_space_mb' => round($dataMb, 2),
                    'index_space_mb' => round($idxMb, 2),
                    'used_space_mb' => round($usedMb, 2),
                    'unused_space_mb' => round($unusedMb, 2),
                    'total_space_mb' => round($totalMb, 2),
                    'total_space_gb' => round($totalMb / 1024, 2),
                    'used_pct' => $totalMb > 0 ? round(($usedMb / $totalMb) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total_space_mb')
            ->values();
    }

    private function buildFilteredDatabaseQuery($schema, bool $databaseSearchOnly = false): array
    {
        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));
        $databaseName = trim((string) $this->getPayloadValue('database_name', 'all'));
        $serverId = trim((string) $this->getPayloadValue('server_id', 'all'));
        $schemaFilter = trim((string) $this->getPayloadValue('schema_name', 'all'));
        $search = trim((string) $this->getPayloadValue('search', ''));
        $sortBy = trim((string) $this->getPayloadValue('sort_by', 'total_space_mb'));
        $sortDir = strtolower(trim((string) $this->getPayloadValue('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $hasSourcesTable = $schema->hasTable('monitoring_database_sources');
        $hasServersTable = $schema->hasTable('monitoring_database_servers');
        $hasSpTemplatesTable = $schema->hasTable('monitoring_database_sp_templates');
        $hasServerFk = $hasSourcesTable && $schema->hasColumn('monitoring_database_sources', 'database_server_id');
        $hasSpFk = $hasSourcesTable && $schema->hasColumn('monitoring_database_sources', 'sp_template_id');
        $hasSpColumns = $schema->hasColumns('monitoring_databases', ['database_source_id', 'database_name', 'total_space_mb', 'used_space_mb', 'unused_space_mb']);

        $sourceSelect = array_values(array_filter([
            'id',
            $hasServerFk ? 'database_server_id' : null,
            $hasSpFk ? 'sp_template_id' : null,
        ]));

        $baseQuery = MonitoringDatabase::query()
            ->with(array_filter([
                'domain:id,slug,fqdn,app_label',
                $hasSourcesTable ? 'source:' . implode(',', $sourceSelect) : null,
                $hasSourcesTable && $hasServersTable && $hasServerFk ? 'source.server:id,code,name,driver' : null,
                $hasSourcesTable && $hasSpTemplatesTable && $hasSpFk ? 'source.spTemplate:id,code,name,sp_name' : null,
            ]))
            ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
            })
            ->when($hasSpColumns && $databaseName !== '' && $databaseName !== 'all', function ($q) use ($databaseName) {
                $q->where('database_name', $databaseName);
            })
            ->when($hasServersTable && $hasServerFk && $hasSpColumns && $serverId !== '' && $serverId !== 'all', function ($q) use ($serverId) {
                $q->whereHas('source', fn ($s) => $s->where('database_server_id', (int) $serverId));
            })
            ->when($schemaFilter !== '' && $schemaFilter !== 'all', function ($q) use ($schemaFilter) {
                $q->where('schema_name', $schemaFilter);
            })
            ->when($search !== '', function ($q) use ($search, $hasSpColumns, $databaseSearchOnly) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like, $hasSpColumns, $databaseSearchOnly) {
                    if ($databaseSearchOnly) {
                        $sub->where('engine', 'like', $like);
                        if ($hasSpColumns) {
                            $sub->orWhere('database_name', 'like', $like);
                        }
                        return;
                    }
                    $sub->where('table_name', 'like', $like)
                        ->orWhere('schema_name', 'like', $like)
                        ->orWhere('engine', 'like', $like);
                    if ($hasSpColumns) {
                        $sub->orWhere('database_name', 'like', $like);
                    }
                });
            });

        $allowedSorts = $hasSpColumns
            ? ['database_name', 'engine', 'schema_count', 'table_count', 'table_name', 'row_count', 'data_size_mb', 'index_size_mb', 'used_space_mb', 'unused_space_mb', 'total_space_mb', 'used_pct']
            : ['engine', 'schema_count', 'table_count', 'table_name', 'row_count', 'data_size_mb', 'index_size_mb', 'used_pct'];

        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = $hasSpColumns ? 'total_space_mb' : 'data_size_mb';
        }

        return [$baseQuery, $sortBy, $sortDir, $hasSpColumns];
    }

    /**
     * Mendaftarkan 1 atau banyak database (relasi Server + SP Template) lalu menjalankan SP read-only.
     */
    public function add_database(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        if (! $schema->hasTable('monitoring_database_sources')) {
            return ResponseContract::bad_request('Tabel monitoring_database_sources belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainId = $this->getPayloadValue('domain_id');
        $serverId = $this->getPayloadValue('database_server_id');
        $rawNames = (string) $this->getPayloadValue('database_name');
        $label = trim((string) $this->getPayloadValue('label', ''));

        $dbNames = collect(preg_split('/[\r\n,;]+/', $rawNames, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($name) => trim((string) $name))
            ->filter(fn ($name) => $name !== '')
            ->unique()
            ->values();

        if ($dbNames->isEmpty()) {
            return ResponseContract::bad_request('Nama database wajib diisi.');
        }

        $tooLong = $dbNames->first(fn ($n) => mb_strlen($n) > 128);
        if ($tooLong !== null) {
            return ResponseContract::bad_request("Nama database '{$tooLong}' melebihi batas 128 karakter.");
        }

        if (! $serverId && $schema->hasTable('monitoring_database_servers')) {
            $serverId = MonitoringDatabaseServer::where('code', 'sqlsrv')->value('id')
                ?? MonitoringDatabaseServer::value('id');
        }

        $baseAttributes = [
            'domain_id' => $domainId ? (int) $domainId : null,
            'database_server_id' => $serverId ? (int) $serverId : null,
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
            'db_password' => $this->getPayloadValue('db_password') ?: null,
            'last_sync_status' => 'pending',
            'is_active' => true,
        ];

        if ($dbNames->count() === 1) {
            $databaseName = $dbNames->first();
            $source = MonitoringDatabaseSource::create(array_merge($baseAttributes, [
                'database_name' => $databaseName,
                'label' => $label !== '' ? $label : $databaseName,
            ]));

            return ResponseContract::created(
                "Database '{$source->database_name}' berhasil didaftarkan. Jalankan Sinkronisasi SP di Monitoring Dashboard untuk menarik statistik.",
                ['source' => $source->fresh('server')]
            );
        }

        $existingQuery = MonitoringDatabaseSource::whereIn('database_name', $dbNames->all());
        if ($serverId && $schema->hasColumn('monitoring_database_sources', 'database_server_id')) {
            $existingQuery->where('database_server_id', (int) $serverId);
        }
        $existingNames = $existingQuery->pluck('database_name')
            ->map(fn ($n) => strtolower((string) $n))
            ->all();

        $createdSources = [];
        $skippedCount = 0;

        foreach ($dbNames as $databaseName) {
            if (in_array(strtolower($databaseName), $existingNames, true)) {
                $skippedCount++;
                continue;
            }

            $source = MonitoringDatabaseSource::create(array_merge($baseAttributes, [
                'database_name' => $databaseName,
                'label' => $label !== '' ? "{$label} - {$databaseName}" : $databaseName,
            ]));
            $createdSources[] = $source->fresh('server');
        }

        $msg = 'Berhasil mendaftarkan ' . count($createdSources) . ' database.';
        if ($skippedCount > 0) {
            $msg .= " {$skippedCount} dilewati (sudah terdaftar).";
        }

        return ResponseContract::created($msg, [
            'sources' => $createdSources,
        ]);
    }

    public function update_database(): array
    {
        $source = MonitoringDatabaseSource::find((int) $this->getPayloadValue('id'));
        if (! $source) {
            return ResponseContract::not_found('Database terdaftar tidak ditemukan.');
        }

        $updateData = [
            'domain_id' => $this->getPayloadValue('domain_id') ? (int) $this->getPayloadValue('domain_id') : null,
            'database_server_id' => $this->getPayloadValue('database_server_id') ? (int) $this->getPayloadValue('database_server_id') : $source->database_server_id,
            'database_name' => trim((string) $this->getPayloadValue('database_name', $source->database_name)),
            'label' => trim((string) $this->getPayloadValue('label', $source->label)) ?: trim((string) $this->getPayloadValue('database_name', $source->database_name)),
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
        ];

        $newPassword = $this->getPayloadValue('db_password');
        if ($newPassword !== null && $newPassword !== '') {
            $updateData['db_password'] = $newPassword;
        }

        $source->update($updateData);

        return ResponseContract::success_ok(
            "Konfigurasi database '{$source->database_name}' berhasil diperbarui.",
            ['source' => $source->fresh('server')]
        );
    }

    public function sync_database(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        if (! $schema->hasTable('monitoring_database_sources')) {
            return ResponseContract::bad_request('Tabel monitoring_database_sources belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $sourceId = $this->getPayloadValue('id');
        $spTemplateId = $this->getPayloadValue('sp_template_id');
        $spArgs = $this->getPayloadValue('sp_args', []);
        $spArgs = is_array($spArgs) ? $spArgs : [];

        if ($sourceId) {
            $source = MonitoringDatabaseSource::find((int) $sourceId);
            if (! $source) {
                return ResponseContract::not_found('Database terdaftar tidak ditemukan.');
            }

            $overrideSp = $spTemplateId && $schema->hasTable('monitoring_database_sp_templates')
                ? MonitoringDatabaseSpTemplate::with('databaseSource.server')->find((int) $spTemplateId)
                : null;

            $res = $this->executeSpForSource($source, $overrideSp, $spArgs);
            if (! $res['success']) {
                return ResponseContract::bad_request("Gagal menjalankan SP untuk '{$source->database_name}': {$res['message']}");
            }

            return ResponseContract::success_ok(
                "SP berhasil dijalankan untuk '{$source->database_name}' ({$res['count']} tabel diperbarui).",
                ['source' => $source->fresh(['server', 'spTemplate'])]
            );
        }

        @set_time_limit(300);

        $overrideSp = null;
        $sourcesQuery = MonitoringDatabaseSource::where('is_active', true);

        if ($spTemplateId && $schema->hasTable('monitoring_database_sp_templates')) {
            $overrideSp = MonitoringDatabaseSpTemplate::with('databaseSource.server')->find((int) $spTemplateId);
            if (! $overrideSp) {
                return ResponseContract::not_found('Konfig SP tidak ditemukan.');
            }
            $targetServerId = $overrideSp->databaseSource?->database_server_id ?? $overrideSp->database_server_id;
            if ($targetServerId && $schema->hasColumn('monitoring_database_sources', 'database_server_id')) {
                $sourcesQuery->where('database_server_id', (int) $targetServerId);
            }

            $paramNames = $this->parseSpParamNames($overrideSp->sp_params);
            if ($paramNames !== []) {
                $firstArg = trim((string) ($spArgs[$paramNames[0]] ?? ''));
                if ($firstArg !== '') {
                    $matched = (clone $sourcesQuery)->where('database_name', $firstArg)->get();
                    if ($matched->isNotEmpty()) {
                        $sourcesQuery = (clone $sourcesQuery)->where('database_name', $firstArg);
                    } elseif ($overrideSp->database_source_id) {
                        $sourcesQuery->where('id', (int) $overrideSp->database_source_id);
                    }
                }
            }
        }

        $sources = $sourcesQuery->get();
        if ($sources->isEmpty()) {
            return ResponseContract::bad_request('Belum ada database yang didaftarkan pada server terkait untuk disinkronkan.');
        }

        $totalTables = 0;
        $failed = [];

        foreach ($sources as $source) {
            $res = $this->executeSpForSource($source, $overrideSp, $spArgs);
            if ($res['success']) {
                $totalTables += $res['count'];
            } else {
                $failed[] = "{$source->database_name}: {$res['message']}";
            }
        }

        if (! empty($failed)) {
            return ResponseContract::success_ok(
                "Sinkronisasi selesai ({$totalTables} tabel), dengan catatan gagal: " . implode(' | ', $failed)
            );
        }

        return ResponseContract::success_ok(
            "Berhasil menyinkronkan {$sources->count()} database ({$totalTables} tabel) melalui SP."
        );
    }

    public function destroy_database(): array
    {
        $source = MonitoringDatabaseSource::find((int) $this->getPayloadValue('id'));
        if (! $source) {
            return ResponseContract::not_found('Database terdaftar tidak ditemukan.');
        }

        $dbName = $source->database_name;
        MonitoringDatabase::where('database_source_id', $source->id)->delete();
        $source->delete();

        return ResponseContract::success_ok("Database '{$dbName}' dan statistik tabelnya berhasil dihapus.");
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // CRUD MASTER SERVER & KONEKSI
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    public function store_server(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_database_servers')) {
            return ResponseContract::bad_request('Tabel monitoring_database_servers belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $server = MonitoringDatabaseServer::create([
            'code' => strtolower(trim((string) $this->getPayloadValue('code'))),
            'name' => trim((string) $this->getPayloadValue('name')),
            'driver' => strtolower(trim((string) $this->getPayloadValue('driver', 'sqlsrv'))),
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
            'db_password' => $this->getPayloadValue('db_password') ?: null,
            'connection_name' => $this->getPayloadValue('connection_name') ? trim((string) $this->getPayloadValue('connection_name')) : null,
            'is_active' => true,
        ]);

        return ResponseContract::created("Server '{$server->name}' berhasil ditambahkan.", ['server' => $server]);
    }

    public function update_server(): array
    {
        $server = MonitoringDatabaseServer::find((int) $this->getPayloadValue('id'));
        if (! $server) {
            return ResponseContract::not_found('Server database tidak ditemukan.');
        }

        $updateData = [
            'code' => strtolower(trim((string) $this->getPayloadValue('code', $server->code))),
            'name' => trim((string) $this->getPayloadValue('name', $server->name)),
            'driver' => strtolower(trim((string) $this->getPayloadValue('driver', $server->driver ?? 'sqlsrv'))),
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
            'connection_name' => $this->getPayloadValue('connection_name') ? trim((string) $this->getPayloadValue('connection_name')) : null,
        ];

        $newPassword = $this->getPayloadValue('db_password');
        if ($newPassword !== null && $newPassword !== '') {
            $updateData['db_password'] = $newPassword;
        }

        $server->update($updateData);

        return ResponseContract::success_ok("Server '{$server->name}' berhasil diperbarui.", ['server' => $server]);
    }

    public function destroy_server(): array
    {
        $server = MonitoringDatabaseServer::find((int) $this->getPayloadValue('id'));
        if (! $server) {
            return ResponseContract::not_found('Server database tidak ditemukan.');
        }

        $name = $server->name;
        $server->delete();

        return ResponseContract::success_ok("Server '{$name}' berhasil dihapus.");
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // CRUD MASTER SP & TEMPLATE EKSEKUSI
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    public function store_sp_template(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        if (! $schema->hasTable('monitoring_database_sp_templates')) {
            return ResponseContract::bad_request('Tabel monitoring_database_sp_templates belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $dbSourceId = $this->getPayloadValue('database_source_id');
        $dbSource = $dbSourceId && $schema->hasTable('monitoring_database_sources')
            ? MonitoringDatabaseSource::with('server')->find((int) $dbSourceId)
            : null;
        $server = $dbSource?->server;
        $driver = strtolower(trim((string) ($server?->driver ?: $this->getPayloadValue('driver', 'sqlsrv'))));
        $spName = trim((string) $this->getPayloadValue('sp_name'));
        $spParams = $this->normalizeSpParam($this->getPayloadValue('sp_params', ''));
        $spDatabase = $dbSource?->database_name ?: trim((string) $this->getPayloadValue('sp_database', ''));
        $description = trim((string) $this->getPayloadValue('description', ''));

        $payload = [
            'database_server_id' => $server?->id,
            'database_source_id' => $dbSource?->id,
            'code' => strtolower(trim((string) $this->getPayloadValue('code'))),
            'name' => trim((string) $this->getPayloadValue('name')),
            'driver' => $driver,
            'sp_database' => $spDatabase !== '' ? $spDatabase : null,
            'sp_name' => $spName,
            'sp_params' => $spParams,
            'exec_template' => $this->buildSpExecutionSql($driver, $spName, $spParams),
            'is_active' => true,
        ];
        if ($schema->hasColumn('monitoring_database_sp_templates', 'description')) {
            $payload['description'] = $description !== '' ? $description : null;
        }

        $tpl = MonitoringDatabaseSpTemplate::create($payload);

        return ResponseContract::created("SP Template '{$tpl->name}' berhasil ditambahkan.", ['sp_template' => $tpl]);
    }

    public function update_sp_template(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        $tpl = MonitoringDatabaseSpTemplate::find((int) $this->getPayloadValue('id'));
        if (! $tpl) {
            return ResponseContract::not_found('SP Template tidak ditemukan.');
        }

        $dbSourceId = $this->getPayloadValue('database_source_id');
        $dbSource = $dbSourceId && $schema->hasTable('monitoring_database_sources')
            ? MonitoringDatabaseSource::with('server')->find((int) $dbSourceId)
            : $tpl->databaseSource;
        $server = $dbSource?->server ?? $tpl->server;
        $driver = strtolower(trim((string) ($server?->driver ?: $this->getPayloadValue('driver', $tpl->driver ?? 'sqlsrv'))));
        $spName = trim((string) $this->getPayloadValue('sp_name', $tpl->sp_name));
        $spParams = $this->normalizeSpParam($this->getPayloadValue('sp_params', (string) ($tpl->sp_params ?? '')));
        $spDatabase = $dbSource?->database_name ?: trim((string) $this->getPayloadValue('sp_database', (string) ($tpl->sp_database ?? '')));
        $description = trim((string) $this->getPayloadValue('description', (string) ($tpl->description ?? '')));

        $payload = [
            'database_server_id' => $server?->id,
            'database_source_id' => $dbSource?->id,
            'code' => strtolower(trim((string) $this->getPayloadValue('code', $tpl->code))),
            'name' => trim((string) $this->getPayloadValue('name', $tpl->name)),
            'driver' => $driver,
            'sp_database' => $spDatabase !== '' ? $spDatabase : null,
            'sp_name' => $spName,
            'sp_params' => $spParams,
            'exec_template' => $this->buildSpExecutionSql($driver, $spName, $spParams),
        ];
        if ($schema->hasColumn('monitoring_database_sp_templates', 'description')) {
            $payload['description'] = $description !== '' ? $description : null;
        }

        $tpl->update($payload);

        return ResponseContract::success_ok("SP Template '{$tpl->name}' berhasil diperbarui.", ['sp_template' => $tpl]);
    }

    public function destroy_sp_template(): array
    {
        $tpl = MonitoringDatabaseSpTemplate::find((int) $this->getPayloadValue('id'));
        if (! $tpl) {
            return ResponseContract::not_found('SP Template tidak ditemukan.');
        }

        $name = $tpl->name;
        $tpl->delete();

        return ResponseContract::success_ok("SP Template '{$name}' berhasil dihapus.");
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // RUNTIME CONNECTION & READ-ONLY SP EXECUTION
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    private function parseSpParamNames(?string $spParams): array
    {
        return array_values(array_filter(array_map(
            fn (string $part) => ltrim(trim($part), '@'),
            explode(',', (string) ($spParams ?? ''))
        ), fn (string $part) => $part !== ''));
    }

    private function normalizeSpParam(mixed $raw): ?string
    {
        $parts = $this->parseSpParamNames((string) ($raw ?? ''));

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    private function resolveSpExecutionPlan(string $driver, string $spName, ?string $spParams, string $defaultDbName, array $spArgs = [], ?string $legacyTemplate = null): array
    {
        $driver = strtolower($driver);
        $paramNames = $this->parseSpParamNames($spParams);
        $bindings = [];

        if ($paramNames !== []) {
            foreach ($paramNames as $idx => $paramName) {
                $provided = $spArgs[$paramName] ?? null;
                if ($provided !== null && trim((string) $provided) !== '') {
                    $bindings[] = trim((string) $provided);
                } elseif ($idx === 0) {
                    $bindings[] = $defaultDbName;
                } else {
                    $bindings[] = null;
                }
            }

            $placeholders = implode(', ', array_fill(0, count($bindings), '?'));
            if ($driver === 'mysql') {
                return ["CALL {$spName}({$placeholders})", $bindings];
            }
            if ($driver === 'pgsql') {
                return ["SELECT * FROM {$spName}({$placeholders})", $bindings];
            }

            $namedAssignments = implode(', ', array_map(fn (string $p) => "@{$p} = ?", $paramNames));
            return ["EXEC {$spName} {$namedAssignments}", $bindings];
        }

        $bindings = [$defaultDbName];
        if ($driver === 'mysql') {
            return ["CALL {$spName}(?)", $bindings];
        }
        if ($driver === 'pgsql') {
            return ["SELECT * FROM {$spName}(?)", $bindings];
        }
        if (! empty($legacyTemplate)) {
            $sql = str_contains($legacyTemplate, '{sp_name}')
                ? str_replace('{sp_name}', $spName, $legacyTemplate)
                : $legacyTemplate;
            return [$sql, $bindings];
        }

        return ["EXEC {$spName} ?", $bindings];
    }

    private function buildSpExecutionSql(string $driver, string $spName, ?string $spParams, ?string $legacyTemplate = null): string
    {
        [$sql] = $this->resolveSpExecutionPlan($driver, $spName, $spParams, '', [], $legacyTemplate);

        return $sql;
    }

    private function resolveConnectionForSource(MonitoringDatabaseSource $source, ?MonitoringDatabaseServer $server, ?MonitoringDatabaseSpTemplate $spTemplate = null): string
    {
        $host = $source->db_host ?: $server?->db_host;

        if (empty($host)) {
            return ($server && ! empty($server->connection_name)) ? $server->connection_name : 'db_sdnprojectmanagement';
        }

        $driver = strtolower((string) ($server?->driver ?: 'sqlsrv'));
        $port = $source->db_port ?: $server?->db_port ?: match ($driver) {
            'mysql' => 3306,
            'pgsql' => 5432,
            default => 1433,
        };
        $username = $source->db_username ?: $server?->db_username;
        $password = $source->db_password ?: $server?->db_password;
        $connectDb = $spTemplate?->databaseSource?->database_name
            ?: ($spTemplate?->sp_database ?: $source->database_name);

        $runtimeKey = 'monitoring_runtime_srv_' . ($server?->id ?? '0') . '_src_' . $source->id;

        $config = [
            'driver' => $driver,
            'host' => $host,
            'port' => (string) $port,
            'database' => $connectDb,
            'username' => (string) ($username ?? ''),
            'password' => (string) ($password ?? ''),
            'prefix' => '',
            'prefix_indexes' => true,
        ];

        if ($driver === 'sqlsrv') {
            $config['charset'] = 'utf8';
            $config['trust_server_certificate'] = true;
            $config['encrypt'] = 'no';
        } elseif ($driver === 'mysql') {
            $config['charset'] = 'utf8mb4';
            $config['collation'] = 'utf8mb4_unicode_ci';
            $config['strict'] = false;
            $config['engine'] = null;
        } elseif ($driver === 'pgsql') {
            $config['charset'] = 'utf8';
            $config['schema'] = 'public';
            $config['sslmode'] = 'prefer';
        }

        Config::set("database.connections.{$runtimeKey}", $config);
        DB::purge($runtimeKey);

        return $runtimeKey;
    }

    /**
     * Eksekusi Stored Procedure READ-ONLY pada server target, lalu simpan snapshot ke monitoring_databases.
     */
    private function executeSpForSource(MonitoringDatabaseSource $source, ?MonitoringDatabaseSpTemplate $overrideSp = null, array $spArgs = []): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        $spTemplate = $overrideSp;

        if (! $spTemplate && $schema->hasTable('monitoring_database_sp_templates')) {
            if ($source->sp_template_id) {
                $spTemplate = $source->spTemplate;
            }
            if (! $spTemplate && $schema->hasColumn('monitoring_database_sp_templates', 'database_source_id')) {
                $spTemplate = MonitoringDatabaseSpTemplate::with('databaseSource.server')
                    ->where('is_active', true)
                    ->where('database_source_id', $source->id)
                    ->first();
            }
            if (! $spTemplate && $source->database_server_id) {
                $spTemplate = MonitoringDatabaseSpTemplate::with('databaseSource.server')
                    ->where('is_active', true)
                    ->where(function ($q) use ($source) {
                        $q->where('database_server_id', $source->database_server_id)
                            ->orWhereHas('databaseSource', fn ($s) => $s->where('database_server_id', $source->database_server_id));
                    })
                    ->first();
            }
            if (! $spTemplate) {
                $spTemplate = MonitoringDatabaseSpTemplate::with('databaseSource.server')->where('is_active', true)->first();
            }
        }

        // Relasi koneksi utama mengikuti rantai: SP -> Database -> Koneksi (Server)
        $spServer = $spTemplate?->databaseSource?->server ?? $spTemplate?->server;
        $server = $spServer
            ?? (($schema->hasTable('monitoring_database_servers') && $source->database_server_id) ? $source->server : null);

        $driver = strtolower((string) ($server?->driver ?: $spTemplate?->driver ?: 'sqlsrv'));
        $spName = $spTemplate?->sp_name ?: ($source->databaseType?->sp_name ?: 'dbo.SP_Get_DatabaseTableStatistics');
        $spParams = $spTemplate?->sp_params;
        $legacyTpl = $spTemplate?->exec_template ?: $source->databaseType?->exec_template;
        $connName = $this->resolveConnectionForSource($source, $server, $spTemplate);
        $engineName = $server?->name ?: ($source->databaseType?->name ?: 'SQL Server');

        if (! preg_match('/^[a-zA-Z0-9_.]+$/', $spName)) {
            $msg = "Nama Stored Procedure '{$spName}' tidak valid.";
            $source->update([
                'last_sync_status' => 'failed',
                'last_sync_message' => $msg,
            ]);

            return ['success' => false, 'count' => 0, 'message' => $msg, 'sp_name' => $spName];
        }

        [$sql, $bindings] = $this->resolveSpExecutionPlan($driver, $spName, $spParams, $source->database_name, $spArgs, $legacyTpl);

        $conn = DB::connection($connName);
        $metaConn = DB::connection('db_sdnprojectmanagement');

        try {
            $rows = $conn->select($sql, $bindings);

            $now = now()->format('Y-m-d H:i:s');
            $firstBindingDbs = array_values(array_filter(array_map(
                'trim',
                preg_split('/[|,\r\n]+/', (string) ($bindings[0] ?? $source->database_name)) ?: []
            ), fn (string $db) => $db !== ''));

            $rowDbNames = collect($rows)
                ->map(fn ($r) => trim((string) ($r->database_name ?? '')))
                ->filter(fn (string $db) => $db !== '')
                ->unique()
                ->values()
                ->all();

            $targetDbNames = array_values(array_unique(array_merge($firstBindingDbs, $rowDbNames)));
            if ($targetDbNames === []) {
                $targetDbNames = [$source->database_name];
            }

            $matchedSources = MonitoringDatabaseSource::where('is_active', true)
                ->whereIn('database_name', $targetDbNames)
                ->when($server?->id, fn ($q) => $q->where('database_server_id', $server->id))
                ->get()
                ->keyBy('database_name');

            $matchedSourceIds = $matchedSources->pluck('id')->filter()->values()->all();

            $metaConn->transaction(function () use ($source, $rows, $now, $engineName, $targetDbNames, $matchedSources, $matchedSourceIds) {
                MonitoringDatabase::query()
                    ->where(function ($q) use ($targetDbNames, $matchedSourceIds) {
                        $q->whereIn('database_name', $targetDbNames);
                        if ($matchedSourceIds !== []) {
                            $q->orWhereIn('database_source_id', $matchedSourceIds);
                        }
                    })
                    ->delete();

                $insertPayload = [];
                foreach ($rows as $row) {
                    $rowDbName = trim((string) ($row->database_name ?? '')) ?: $source->database_name;
                    $rowSource = $matchedSources->get($rowDbName);
                    $dataMb = (float) ($row->data_space_mb ?? 0);
                    $indexMb = (float) ($row->index_space_mb ?? 0);
                    $totalMb = (float) ($row->total_space_mb ?? ($dataMb + $indexMb));
                    $usedMb = (float) ($row->used_space_mb ?? ($dataMb + $indexMb));
                    $unusedMb = (float) ($row->unused_space_mb ?? max(0, $totalMb - $usedMb));

                    $insertPayload[] = [
                        'domain_id' => $rowSource?->domain_id,
                        'database_source_id' => $rowSource?->id,
                        'database_name' => $rowDbName,
                        'schema_name' => (string) ($row->schema_name ?? 'dbo'),
                        'table_name' => (string) ($row->table_name ?? ''),
                        'engine' => $engineName,
                        'row_count' => (int) ($row->total_rows ?? 0),
                        'data_size_mb' => round($dataMb, 2),
                        'index_size_mb' => round($indexMb, 2),
                        'total_space_mb' => round($totalMb, 2),
                        'used_space_mb' => round($usedMb, 2),
                        'unused_space_mb' => round($unusedMb, 2),
                        'iops' => 0,
                        'status' => $totalMb >= 1024 ? 'warning' : 'healthy',
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($insertPayload, 100) as $chunk) {
                    MonitoringDatabase::insert($chunk);
                }
            });

            $count = count($rows);
            $countsByDb = collect($rows)->groupBy(fn ($r) => trim((string) ($r->database_name ?? '')) ?: $source->database_name);
            foreach ($matchedSources as $dbName => $matchedSrc) {
                $dbCount = $countsByDb->has($dbName) ? $countsByDb->get($dbName)->count() : 0;
                $matchedSrc->update([
                    'last_synced_at' => $now,
                    'last_sync_status' => 'synced',
                    'last_sync_message' => "Berhasil memuat {$dbCount} tabel dari {$spName}.",
                ]);
            }

            if ($matchedSources->isEmpty() && in_array($source->database_name, $targetDbNames, true)) {
                $source->update([
                    'last_synced_at' => $now,
                    'last_sync_status' => 'synced',
                    'last_sync_message' => "Berhasil memuat {$count} tabel dari {$spName}.",
                ]);
            }

            return ['success' => true, 'count' => $count, 'message' => 'OK', 'sp_name' => $spName];
        } catch (Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 480);
            $source->update([
                'last_sync_status' => 'failed',
                'last_sync_message' => $msg,
            ]);

            return ['success' => false, 'count' => 0, 'message' => $msg, 'sp_name' => $spName];
        }
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // CRUD MANUAL TABLE INVENTORY
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    public function store(): array
    {
        $db = MonitoringDatabase::create([
            'domain_id' => $this->getPayloadValue('domain_id') ? (int) $this->getPayloadValue('domain_id') : null,
            'database_name' => $this->getPayloadValue('database_name') ? trim((string) $this->getPayloadValue('database_name')) : null,
            'schema_name' => trim((string) $this->getPayloadValue('schema_name', 'dbo')),
            'table_name' => trim((string) $this->getPayloadValue('table_name')),
            'engine' => trim((string) $this->getPayloadValue('engine', 'SQL Server')),
            'row_count' => (int) $this->getPayloadValue('row_count', 0),
            'data_size_mb' => (float) $this->getPayloadValue('data_size_mb', 10.0),
            'index_size_mb' => (float) $this->getPayloadValue('index_size_mb', 2.0),
            'total_space_mb' => (float) $this->getPayloadValue('data_size_mb', 10.0) + (float) $this->getPayloadValue('index_size_mb', 2.0),
            'used_space_mb' => (float) $this->getPayloadValue('data_size_mb', 10.0) + (float) $this->getPayloadValue('index_size_mb', 2.0),
            'unused_space_mb' => 0,
            'iops' => (int) $this->getPayloadValue('iops', 100),
            'status' => trim((string) $this->getPayloadValue('status', 'healthy')),
            'is_active' => true,
        ]);

        return ResponseContract::created("Tabel '{$db->table_name}' berhasil ditambahkan.", $db);
    }

    public function update(): array
    {
        $db = MonitoringDatabase::find((int) $this->getPayloadValue('id'));
        if (! $db) {
            return ResponseContract::not_found('Inventory tabel tidak ditemukan.');
        }

        $dataMb = (float) $this->getPayloadValue('data_size_mb', $db->data_size_mb);
        $indexMb = (float) $this->getPayloadValue('index_size_mb', $db->index_size_mb);

        $db->update([
            'domain_id' => $this->getPayloadValue('domain_id') ? (int) $this->getPayloadValue('domain_id') : $db->domain_id,
            'schema_name' => trim((string) $this->getPayloadValue('schema_name', $db->schema_name)),
            'table_name' => trim((string) $this->getPayloadValue('table_name', $db->table_name)),
            'engine' => trim((string) $this->getPayloadValue('engine', $db->engine)),
            'row_count' => (int) $this->getPayloadValue('row_count', $db->row_count),
            'data_size_mb' => $dataMb,
            'index_size_mb' => $indexMb,
            'total_space_mb' => $dataMb + $indexMb + (float) ($db->unused_space_mb ?? 0),
            'used_space_mb' => $dataMb + $indexMb,
            'iops' => (int) $this->getPayloadValue('iops', $db->iops),
            'status' => trim((string) $this->getPayloadValue('status', $db->status)),
        ]);

        return ResponseContract::success_ok("Tabel '{$db->table_name}' berhasil diperbarui.", $db);
    }

    public function destroy(): array
    {
        $db = MonitoringDatabase::find((int) $this->getPayloadValue('id'));
        if (! $db) {
            return ResponseContract::not_found('Inventory tabel tidak ditemukan.');
        }

        $db->delete();

        return ResponseContract::success_ok("Tabel '{$db->table_name}' berhasil dihapus.");
    }
}
