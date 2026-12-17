<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\LogLogin;
use App\Models\LogModel;
use App\Models\LogService;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringLogService extends BaseBusinessService
{
    /**
     * Mengambil data audit trail Model Observer dari tabel log_models beserta agregasi grafik.
     */
    public function get_model_logs(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('log_models')) {
            return ResponseContract::bad_request('Tabel log_models belum tersedia di database.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $event = trim((string) $this->getPayloadValue('event', ''));
        $perPage = $this->resolvePerPage();

        $baseQuery = LogModel::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('table_name', 'like', "%{$search}%")
                        ->orWhere('model_type', 'like', "%{$search}%")
                        ->orWhere('user_login', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%");
                });
            })
            ->when($event !== '', fn ($q) => $q->where('event', $event));

        $logs = (clone $baseQuery)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $byEvent = (clone $baseQuery)
            ->select('event as label', DB::raw('COUNT(*) as total'))
            ->groupBy('event')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        $byTable = (clone $baseQuery)
            ->select('table_name as label', DB::raw('COUNT(*) as total'))
            ->groupBy('table_name')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->toArray();

        return ResponseContract::success_ok('Data Log Model dimuat.', [
            'logs' => $logs,
            'charts' => [
                'byEvent' => $byEvent,
                'byTable' => $byTable,
            ],
        ]);
    }

    /**
     * Mengambil data log eksekusi pipeline dari tabel log_services beserta agregasi grafik.
     */
    public function get_service_logs(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('log_services')) {
            return ResponseContract::bad_request('Tabel log_services belum tersedia di database.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $perPage = $this->resolvePerPage();

        $baseQuery = LogService::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('service_name', 'like', "%{$search}%")
                        ->orWhere('method_active', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhere('user_login', 'like', "%{$search}%")
                        ->orWhere('endpoint_url', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status));

        $logs = (clone $baseQuery)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $byStatus = (clone $baseQuery)
            ->select('status as label', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        $byService = (clone $baseQuery)
            ->select('service_name', DB::raw('COUNT(*) as total'))
            ->groupBy('service_name')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'label' => class_basename((string) $row->service_name),
                'total' => (int) $row->total,
            ])
            ->values()
            ->toArray();

        return ResponseContract::success_ok('Data Log Services dimuat.', [
            'logs' => $logs,
            'charts' => [
                'byStatus' => $byStatus,
                'byService' => $byService,
            ],
        ]);
    }

    /**
     * Mengambil data log autentikasi (Login/Logout) dari tabel log_logins beserta agregasi grafik.
     */
    public function get_login_logs(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('log_logins')) {
            return ResponseContract::bad_request('Tabel log_logins belum tersedia di database. Jalankan SQL DDL 07_monitoring/db_sdnprojectmanagement_monitoring_logs_ddl.sql terlebih dahulu.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $event = trim((string) $this->getPayloadValue('event', ''));
        $provider = trim((string) $this->getPayloadValue('auth_provider', ''));
        $perPage = $this->resolvePerPage();

        $baseQuery = LogLogin::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('login_identifier', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->when($event !== '', fn ($q) => $q->where('event', $event))
            ->when($provider !== '', fn ($q) => $q->where('auth_provider', $provider));

        $logs = (clone $baseQuery)
            ->with('user:id,name,email')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $byEvent = (clone $baseQuery)
            ->select('event as label', DB::raw('COUNT(*) as total'))
            ->groupBy('event')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        $byProvider = (clone $baseQuery)
            ->select('auth_provider as label', DB::raw('COUNT(*) as total'))
            ->groupBy('auth_provider')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        return ResponseContract::success_ok('Data Log Login dimuat.', [
            'logs' => $logs,
            'charts' => [
                'byEvent' => $byEvent,
                'byProvider' => $byProvider,
            ],
        ]);
    }

    private function resolvePerPage(): int
    {
        $perPage = (int) $this->getPayloadValue('per_page', 15);
        return in_array($perPage, [15, 25, 50, 100], true) ? $perPage : 15;
    }
}
