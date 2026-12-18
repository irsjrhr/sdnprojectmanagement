<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDatabase;
use App\Models\MonitoringDatabaseSource;
use App\Models\MonitoringDatabaseType;
use App\Models\MonitoringDomain;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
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

        $sources = $schema->hasTable('monitoring_database_sources')
            ? MonitoringDatabaseSource::where('is_active', true)->orderBy('database_name')->get(['id', 'domain_id', 'database_type_id', 'database_name', 'label', 'last_synced_at', 'last_sync_status', 'last_sync_message'])
            : collect();

        $databaseTypes = $schema->hasTable('monitoring_database_types')
            ? MonitoringDatabaseType::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'driver', 'default_port', 'db_host', 'db_port', 'db_username', 'connection_name', 'sp_name', 'exec_template'])
            : collect();

        return ResponseContract::success_ok('Filter database dimuat.', [
            'domains' => $domains,
            'sources' => $sources,
            'databaseTypes' => $databaseTypes,
        ]);
    }

    public function get_data(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');

        if (! $schema->hasTable('monitoring_databases')) {
            return ResponseContract::bad_request('Tabel monitoring_databases belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));
        $databaseName = trim((string) $this->getPayloadValue('database_name', 'all'));
        $databaseTypeId = trim((string) $this->getPayloadValue('database_type_id', 'all'));
        $schemaFilter = trim((string) $this->getPayloadValue('schema_name', 'all'));
        $search = trim((string) $this->getPayloadValue('search', ''));
        $sortBy = trim((string) $this->getPayloadValue('sort_by', 'total_space_mb'));
        $sortDir = strtolower(trim((string) $this->getPayloadValue('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $perPage = max(10, min(100, (int) $this->getPayloadValue('per_page', 25)));
        $page = max(1, (int) $this->getPayloadValue('page', 1));
        $hasSourcesTable = $schema->hasTable('monitoring_database_sources');
        $hasTypesTable = $schema->hasTable('monitoring_database_types');
        $hasSpColumns = $schema->hasColumns('monitoring_databases', ['database_source_id', 'database_name', 'total_space_mb', 'used_space_mb', 'unused_space_mb']);

        $databaseTypes = $hasTypesTable
            ? MonitoringDatabaseType::where('is_active', true)->orderBy('name')->get()
            : collect();

        $sources = $hasSourcesTable
            ? MonitoringDatabaseSource::query()
                ->with(array_filter([
                    'domain:id,slug,fqdn,app_label',
                    $hasTypesTable ? 'databaseType:id,code,name,driver,default_port,db_host,db_port,db_username,connection_name,sp_name,exec_template' : null,
                ]))
                ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                    $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
                })
                ->when($databaseName !== '' && $databaseName !== 'all', function ($q) use ($databaseName) {
                    $q->where('database_name', $databaseName);
                })
                ->when($hasTypesTable && $databaseTypeId !== '' && $databaseTypeId !== 'all', function ($q) use ($databaseTypeId) {
                    $q->where('database_type_id', (int) $databaseTypeId);
                })
                ->orderBy('database_name')
                ->get()
            : collect();

        [$baseQuery, $sortBy, $sortDir] = $this->buildFilteredDatabaseQuery($schema);

        $allFiltered = (clone $baseQuery)->get();

        $databasesQuery = (clone $baseQuery)->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'table_name') {
            $databasesQuery->orderBy('table_name');
        }
        $databases = $databasesQuery->paginate($perPage, ['*'], 'page', $page);

        $totalDataMb = (float) $allFiltered->sum('data_size_mb');
        $totalIndexMb = (float) $allFiltered->sum('index_size_mb');
        $totalUsedMb = $hasSpColumns
            ? (float) $allFiltered->sum(fn ($r) => (float) ($r->used_space_mb > 0 ? $r->used_space_mb : ((float) $r->data_size_mb + (float) $r->index_size_mb)))
            : ($totalDataMb + $totalIndexMb);
        $totalUnusedMb = $hasSpColumns ? (float) $allFiltered->sum('unused_space_mb') : 0.0;
        $totalSpaceMb = $hasSpColumns
            ? (float) $allFiltered->sum(fn ($r) => (float) ($r->total_space_mb > 0 ? $r->total_space_mb : ((float) $r->data_size_mb + (float) $r->index_size_mb)))
            : ($totalDataMb + $totalIndexMb);

        $topTables = $allFiltered
            ->sortByDesc(fn ($r) => (float) ($r->total_space_mb > 0 ? $r->total_space_mb : ((float) $r->data_size_mb + (float) $r->index_size_mb)))
            ->take(10)
            ->values()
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
            });

        $byDatabase = $this->buildDatabaseStats($allFiltered);

        $byType = $allFiltered
            ->groupBy(fn ($r) => $r->source->databaseType->name ?? $r->engine ?? 'SQL Server')
            ->map(function ($items, $typeLabel) {
                $totalMb = (float) $items->sum(fn ($r) => (float) (($r->total_space_mb ?? 0) > 0 ? $r->total_space_mb : ((float) $r->data_size_mb + (float) $r->index_size_mb)));

                return [
                    'label' => (string) $typeLabel,
                    'total_space_mb' => round($totalMb, 2),
                    'table_count' => $items->count(),
                ];
            })
            ->sortByDesc('total_space_mb')
            ->values();

        return ResponseContract::success_ok('Data inventory database dimuat.', [
            'databaseTypes' => $databaseTypes,
            'sources' => $sources,
            'databases' => $databases,
            'databaseStats' => $byDatabase,
            'schemas' => $allFiltered->pluck('schema_name')->filter()->unique()->sort()->values(),
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'metrics' => [
                'databaseCount' => $hasSourcesTable ? $sources->count() : $allFiltered->pluck('database_name')->filter()->unique()->count(),
                'schemaCount' => $allFiltered->pluck('schema_name')->filter()->unique()->count(),
                'tableCount' => $allFiltered->count(),
                'totalSizeGb' => round($totalSpaceMb / 1024, 2),
                'totalSpaceMb' => round($totalSpaceMb, 2),
                'totalUsedMb' => round($totalUsedMb, 2),
                'totalDataMb' => round($totalDataMb, 2),
                'totalIndexMb' => round($totalIndexMb, 2),
                'totalUnusedMb' => round($totalUnusedMb, 2),
                'totalRows' => (int) $allFiltered->sum('row_count'),
                'totalIops' => (int) $allFiltered->sum('iops'),
            ],
            'charts' => [
                'topTables' => $topTables,
                'spaceBreakdown' => [
                    ['label' => 'Data Space (MB)', 'total' => round($totalDataMb, 2)],
                    ['label' => 'Index Space (MB)', 'total' => round($totalIndexMb, 2)],
                    ['label' => 'Unused Space (MB)', 'total' => round($totalUnusedMb, 2)],
                ],
                'byDatabase' => $byDatabase,
                'byType' => $byType,
            ],
        ]);
    }

    /**
     * Mengambil seluruh data tabel produksi terfilter & tersortir untuk keperluan export CSV.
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

        return ResponseContract::success_ok('Data export siap.', [
            'databases' => $rows,
            'databaseStats' => $this->buildDatabaseStats($rows),
        ]);
    }

    /**
     * Mengelompokkan data tabel menjadi statistik kapasitas per database.
     */
    private function buildDatabaseStats($rows)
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
                $dbTypeName = (string) ($first?->source?->databaseType?->name ?? $first?->engine ?? 'SQL Server');

                return [
                    'label' => (string) $dbLabel,
                    'database_type' => $dbTypeName,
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

    /**
     * Membangun query filter & sort terpadu untuk get_data() dan export_data().
     */
    private function buildFilteredDatabaseQuery($schema): array
    {
        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));
        $databaseName = trim((string) $this->getPayloadValue('database_name', 'all'));
        $databaseTypeId = trim((string) $this->getPayloadValue('database_type_id', 'all'));
        $schemaFilter = trim((string) $this->getPayloadValue('schema_name', 'all'));
        $search = trim((string) $this->getPayloadValue('search', ''));
        $sortBy = trim((string) $this->getPayloadValue('sort_by', 'total_space_mb'));
        $sortDir = strtolower(trim((string) $this->getPayloadValue('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $hasSourcesTable = $schema->hasTable('monitoring_database_sources');
        $hasTypesTable = $schema->hasTable('monitoring_database_types');
        $hasSpColumns = $schema->hasColumns('monitoring_databases', ['database_source_id', 'database_name', 'total_space_mb', 'used_space_mb', 'unused_space_mb']);

        $baseQuery = MonitoringDatabase::query()
            ->with(array_filter([
                'domain:id,slug,fqdn,app_label',
                $hasSourcesTable ? 'source:id,database_type_id' : null,
                $hasSourcesTable && $hasTypesTable ? 'source.databaseType:id,code,name,driver' : null,
            ]))
            ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
            })
            ->when($hasSpColumns && $databaseName !== '' && $databaseName !== 'all', function ($q) use ($databaseName) {
                $q->where('database_name', $databaseName);
            })
            ->when($hasTypesTable && $hasSpColumns && $databaseTypeId !== '' && $databaseTypeId !== 'all', function ($q) use ($databaseTypeId) {
                $q->whereHas('source', fn ($s) => $s->where('database_type_id', (int) $databaseTypeId));
            })
            ->when($schemaFilter !== '' && $schemaFilter !== 'all', function ($q) use ($schemaFilter) {
                $q->where('schema_name', $schemaFilter);
            })
            ->when($search !== '', function ($q) use ($search, $hasSpColumns) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like, $hasSpColumns) {
                    $sub->where('table_name', 'like', $like)
                        ->orWhere('schema_name', 'like', $like)
                        ->orWhere('engine', 'like', $like);
                    if ($hasSpColumns) {
                        $sub->orWhere('database_name', 'like', $like);
                    }
                });
            });

        $allowedSorts = $hasSpColumns
            ? ['database_name', 'engine', 'table_name', 'row_count', 'data_size_mb', 'index_size_mb', 'used_space_mb', 'unused_space_mb', 'total_space_mb']
            : ['engine', 'table_name', 'row_count', 'data_size_mb', 'index_size_mb'];

        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = $hasSpColumns ? 'total_space_mb' : 'data_size_mb';
        }

        return [$baseQuery, $sortBy, $sortDir];
    }

    /**
     * Mendaftarkan database baru lalu langsung menjalankan SP_Get_DatabaseTableStatistics.
     */
    public function add_database(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        if (! $schema->hasTable('monitoring_database_sources')) {
            return ResponseContract::bad_request('Tabel monitoring_database_sources belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainId = $this->getPayloadValue('domain_id');
        $databaseTypeId = $this->getPayloadValue('database_type_id');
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

        if (! $databaseTypeId && $schema->hasTable('monitoring_database_types')) {
            $databaseTypeId = MonitoringDatabaseType::where('code', 'sqlsrv')->value('id');
        }

        $baseAttributes = [
            'domain_id' => $domainId ? (int) $domainId : null,
            'database_type_id' => $databaseTypeId ? (int) $databaseTypeId : null,
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
            'db_password' => $this->getPayloadValue('db_password') ?: null,
            'last_sync_status' => 'pending',
            'is_active' => true,
        ];

        // Single database mode
        if ($dbNames->count() === 1) {
            $databaseName = $dbNames->first();
            $source = MonitoringDatabaseSource::create(array_merge($baseAttributes, [
                'database_name' => $databaseName,
                'label' => $label !== '' ? $label : $databaseName,
            ]));

            $syncResult = $this->executeSpForSource($source);

            if (! $syncResult['success']) {
                return ResponseContract::success_ok(
                    "Database '{$source->database_name}' terdaftar, namun eksekusi SP gagal: {$syncResult['message']}",
                    ['source' => $source->fresh('databaseType')]
                );
            }

            return ResponseContract::created(
                "Database '{$source->database_name}' ditambahkan dan {$syncResult['count']} tabel berhasil disinkronkan via {$syncResult['sp_name']}.",
                ['source' => $source->fresh('databaseType')]
            );
        }

        // Bulk multi-database mode
        @set_time_limit(300);

        $existingNames = MonitoringDatabaseSource::whereIn('database_name', $dbNames->all())
            ->pluck('database_name')
            ->map(fn ($n) => strtolower((string) $n))
            ->all();

        $createdSources = [];
        $syncedCount = 0;
        $totalTables = 0;
        $skippedCount = 0;
        $failedNames = [];

        foreach ($dbNames as $databaseName) {
            if (in_array(strtolower($databaseName), $existingNames, true)) {
                $skippedCount++;
                continue;
            }

            $source = MonitoringDatabaseSource::create(array_merge($baseAttributes, [
                'database_name' => $databaseName,
                'label' => $label !== '' ? "{$label} - {$databaseName}" : $databaseName,
            ]));

            $syncResult = $this->executeSpForSource($source);
            $createdSources[] = $source->fresh('databaseType');

            if ($syncResult['success']) {
                $syncedCount++;
                $totalTables += (int) $syncResult['count'];
            } else {
                $failedNames[] = $databaseName;
            }
        }

        $msgParts = ["Bulk import selesai: {$syncedCount} database berhasil disinkronkan ({$totalTables} tabel)"];
        if ($skippedCount > 0) {
            $msgParts[] = "{$skippedCount} dilewati (sudah terdaftar)";
        }
        if (! empty($failedNames)) {
            $msgParts[] = count($failedNames) . ' gagal SP (' . implode(', ', array_slice($failedNames, 0, 5)) . (count($failedNames) > 5 ? ', ...' : '') . ')';
        }

        return ResponseContract::created(implode(', ', $msgParts) . '.', [
            'sources' => $createdSources,
        ]);
    }

    /**
     * Menjalankan ulang SP_Get_DatabaseTableStatistics untuk 1 database atau semua database terdaftar.
     */
    public function sync_database(): array
    {
        $schema = Schema::connection('db_sdnprojectmanagement');
        if (! $schema->hasTable('monitoring_database_sources')) {
            return ResponseContract::bad_request('Tabel monitoring_database_sources belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $sourceId = $this->getPayloadValue('id');

        if ($sourceId) {
            $source = MonitoringDatabaseSource::find((int) $sourceId);
            if (! $source) {
                return ResponseContract::not_found('Database terdaftar tidak ditemukan.');
            }

            $res = $this->executeSpForSource($source);
            if (! $res['success']) {
                return ResponseContract::bad_request("Gagal menjalankan SP untuk '{$source->database_name}': {$res['message']}");
            }

            return ResponseContract::success_ok(
                "SP berhasil dijalankan untuk '{$source->database_name}' ({$res['count']} tabel diperbarui).",
                ['source' => $source->fresh()]
            );
        }

        @set_time_limit(300);

        $sources = MonitoringDatabaseSource::where('is_active', true)->get();
        if ($sources->isEmpty()) {
            return ResponseContract::bad_request('Belum ada database yang didaftarkan untuk disinkronkan.');
        }

        $totalTables = 0;
        $failed = [];

        foreach ($sources as $source) {
            $res = $this->executeSpForSource($source);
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
            "Berhasil menyinkronkan {$sources->count()} database ({$totalTables} tabel) melalui SP_Get_DatabaseTableStatistics."
        );
    }

    /**
     * Memperbarui konfigurasi database terdaftar (termasuk koneksi dinamis host/port/user/password).
     */
    public function update_database(): array
    {
        $source = MonitoringDatabaseSource::find((int) $this->getPayloadValue('id'));
        if (! $source) {
            return ResponseContract::not_found('Database terdaftar tidak ditemukan.');
        }

        $updateData = [
            'domain_id' => $this->getPayloadValue('domain_id') ? (int) $this->getPayloadValue('domain_id') : null,
            'database_type_id' => $this->getPayloadValue('database_type_id') ? (int) $this->getPayloadValue('database_type_id') : $source->database_type_id,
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
        $source->refresh();

        $syncResult = $this->executeSpForSource($source);

        if (! $syncResult['success']) {
            return ResponseContract::success_ok(
                "Konfigurasi '{$source->database_name}' diperbarui, namun eksekusi SP gagal: {$syncResult['message']}",
                ['source' => $source->fresh('databaseType')]
            );
        }

        return ResponseContract::success_ok(
            "Konfigurasi '{$source->database_name}' diperbarui dan {$syncResult['count']} tabel disinkronkan via {$syncResult['sp_name']}.",
            ['source' => $source->fresh('databaseType')]
        );
    }

    /**
     * Menghapus database terdaftar beserta seluruh statistik tabelnya.
     */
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

    /**
     * Menambah jenis database baru beserta template SP eksekusinya.
     */
    public function store_type(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_database_types')) {
            return ResponseContract::bad_request('Tabel monitoring_database_types belum tersedia. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $type = MonitoringDatabaseType::create([
            'code' => strtolower(trim((string) $this->getPayloadValue('code'))),
            'name' => trim((string) $this->getPayloadValue('name')),
            'driver' => strtolower(trim((string) $this->getPayloadValue('driver', 'sqlsrv'))),
            'default_port' => $this->getPayloadValue('default_port') ? (int) $this->getPayloadValue('default_port') : null,
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
            'db_password' => $this->getPayloadValue('db_password') ?: null,
            'connection_name' => $this->getPayloadValue('connection_name') ? trim((string) $this->getPayloadValue('connection_name')) : null,
            'sp_name' => trim((string) $this->getPayloadValue('sp_name')),
            'exec_template' => trim((string) $this->getPayloadValue('exec_template', 'EXEC {sp_name} @DatabaseName = ?')),
            'is_active' => true,
        ]);

        return ResponseContract::created("Jenis database '{$type->name}' berhasil ditambahkan.", ['type' => $type]);
    }

    /**
     * Memperbarui jenis database & template SP eksekusinya.
     */
    public function update_type(): array
    {
        $type = MonitoringDatabaseType::find((int) $this->getPayloadValue('id'));
        if (! $type) {
            return ResponseContract::not_found('Jenis database tidak ditemukan.');
        }

        $updateData = [
            'code' => strtolower(trim((string) $this->getPayloadValue('code', $type->code))),
            'name' => trim((string) $this->getPayloadValue('name', $type->name)),
            'driver' => strtolower(trim((string) $this->getPayloadValue('driver', $type->driver ?? 'sqlsrv'))),
            'default_port' => $this->getPayloadValue('default_port') ? (int) $this->getPayloadValue('default_port') : null,
            'db_host' => $this->getPayloadValue('db_host') ? trim((string) $this->getPayloadValue('db_host')) : null,
            'db_port' => $this->getPayloadValue('db_port') ? (int) $this->getPayloadValue('db_port') : null,
            'db_username' => $this->getPayloadValue('db_username') ? trim((string) $this->getPayloadValue('db_username')) : null,
            'connection_name' => $this->getPayloadValue('connection_name') ? trim((string) $this->getPayloadValue('connection_name')) : null,
            'sp_name' => trim((string) $this->getPayloadValue('sp_name', $type->sp_name)),
            'exec_template' => trim((string) $this->getPayloadValue('exec_template', $type->exec_template)),
        ];

        $newPassword = $this->getPayloadValue('db_password');
        if ($newPassword !== null && $newPassword !== '') {
            $updateData['db_password'] = $newPassword;
        }

        $type->update($updateData);

        return ResponseContract::success_ok("Jenis database '{$type->name}' berhasil diperbarui.", ['type' => $type]);
    }

    /**
     * Menghapus jenis database (divalidasi oleh MonitoringDatabaseTypeObserver).
     */
    public function destroy_type(): array
    {
        $type = MonitoringDatabaseType::find((int) $this->getPayloadValue('id'));
        if (! $type) {
            return ResponseContract::not_found('Jenis database tidak ditemukan.');
        }

        $name = $type->name;
        $type->delete();

        return ResponseContract::success_ok("Jenis database '{$name}' berhasil dihapus.");
    }

    /**
     * Membangun koneksi database dinamis di runtime dari kredensial DB atau fallback ke config/database.php.
     */
    private function resolveConnectionForSource(MonitoringDatabaseSource $source, ?MonitoringDatabaseType $dbType): string
    {
        $host = $source->db_host ?: $dbType?->db_host;

        if (empty($host)) {
            return ($dbType && ! empty($dbType->connection_name)) ? $dbType->connection_name : 'db_sdnprojectmanagement';
        }

        $driver = strtolower((string) ($dbType?->driver ?: 'sqlsrv'));
        $port = $source->db_port ?: $dbType?->db_port ?: $dbType?->default_port ?: match ($driver) {
            'mysql' => 3306,
            'pgsql' => 5432,
            default => 1433,
        };
        $username = $source->db_username ?: $dbType?->db_username;
        $password = $source->db_password ?: $dbType?->db_password;

        $runtimeKey = 'monitoring_runtime_' . $source->id;

        $config = [
            'driver' => $driver,
            'host' => $host,
            'port' => (string) $port,
            'database' => $source->database_name,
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
     * Eksekusi Stored Procedure sesuai jenis database sumber dan simpan hasilnya.
     */
    private function executeSpForSource(MonitoringDatabaseSource $source): array
    {
        $hasTypesTable = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_database_types');
        $dbType = $hasTypesTable ? $source->databaseType : null;

        $spName = $dbType?->sp_name ?: 'dbo.SP_Get_DatabaseTableStatistics';
        $execTemplate = $dbType?->exec_template ?: 'EXEC {sp_name} @DatabaseName = ?';
        $connName = $this->resolveConnectionForSource($source, $dbType);
        $engineName = $dbType?->name ?: 'SQL Server';

        if (! preg_match('/^[a-zA-Z0-9_.]+$/', $spName)) {
            $msg = "Nama Stored Procedure '{$spName}' tidak valid.";
            $source->update([
                'last_sync_status' => 'failed',
                'last_sync_message' => $msg,
            ]);

            return ['success' => false, 'count' => 0, 'message' => $msg, 'sp_name' => $spName];
        }

        $sql = str_contains($execTemplate, '{sp_name}')
            ? str_replace('{sp_name}', $spName, $execTemplate)
            : $execTemplate;

        $conn = DB::connection($connName);
        $metaConn = DB::connection('db_sdnprojectmanagement');

        try {
            $rows = $conn->select($sql, [$source->database_name]);

            $now = now()->format('Y-m-d H:i:s');

            $metaConn->transaction(function () use ($source, $rows, $now, $engineName) {
                MonitoringDatabase::where('database_source_id', $source->id)->delete();

                $insertPayload = [];
                foreach ($rows as $row) {
                    $dataMb = (float) ($row->data_space_mb ?? 0);
                    $indexMb = (float) ($row->index_space_mb ?? 0);
                    $totalMb = (float) ($row->total_space_mb ?? ($dataMb + $indexMb));
                    $usedMb = (float) ($row->used_space_mb ?? ($dataMb + $indexMb));
                    $unusedMb = (float) ($row->unused_space_mb ?? max(0, $totalMb - $usedMb));

                    $insertPayload[] = [
                        'domain_id' => $source->domain_id,
                        'database_source_id' => $source->id,
                        'database_name' => $source->database_name,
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
            $source->update([
                'last_synced_at' => $now,
                'last_sync_status' => 'synced',
                'last_sync_message' => "Berhasil memuat {$count} tabel dari {$spName}.",
            ]);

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
