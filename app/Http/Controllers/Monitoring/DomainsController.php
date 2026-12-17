<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\MonitoringServices\FaceCade\MonitoringDomainFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DomainsController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman manajemen domain proyek dan sertifikat SSL.
     * @route GET /monitoring/domains (monitoring.domains)
     */
    public function index(): View
    {
        $res = MonitoringDomainFacade::execute('get_filters', recordLog: false);

        return view('monitoring.domains.index', [
            'domains' => $res['data']['domains'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar domain & SSL secara asynchronous.
     * @route GET /monitoring/domains/async (monitoring.domains.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = MonitoringDomainFacade::execute(
            'get_data',
            $request->only(['domain_slug', 'search']),
            recordLog: false
        );

        return view('monitoring.domains.index_async', [
            'domains' => $res['data']['domains'] ?? collect(),
            'metrics' => $res['data']['metrics'] ?? [
                'totalDomains' => 0,
                'validSslCount' => 0,
                'minSslDaysLeft' => 0,
                'onlineCount' => 0,
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data domain monitoring.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menyimpan domain monitoring baru melalui MonitoringDomainFacade.
     * @route POST /monitoring/api-data/domains (monitoring.domains.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'source_project_code' => 'nullable|string|max:50',
                'source_project_title' => 'nullable|string|max:150',
                'fqdn' => 'required|string|max:150',
                'slug' => 'nullable|string|max:60',
                'app_label' => 'nullable|string|max:120',
                'environment' => 'nullable|string|max:30',
                'gateway_type' => 'nullable|string|max:80',
                'tls_version' => 'nullable|string|max:20',
                'ssl_issuer' => 'nullable|string|max:120',
                'ssl_expires_at' => 'nullable|date',
                'waf_enabled' => 'nullable|boolean',
            ]);
            $validated['waf_enabled'] = $request->has('waf_enabled') ? $request->boolean('waf_enabled') : true;

            $res = MonitoringDomainFacade::execute('store', $validated);

            return $this->crudResponse($request, $res, 'monitoring.domains', 'Gagal menambahkan domain.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        }
    }

    /**
     * Memperbarui domain monitoring melalui MonitoringDomainFacade.
     * @route PUT /monitoring/api-data/domains/{id} (monitoring.domains.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'source_project_code' => 'nullable|string|max:50',
                'fqdn' => 'required|string|max:150',
                'app_label' => 'nullable|string|max:120',
                'environment' => 'nullable|string|max:30',
                'gateway_type' => 'nullable|string|max:80',
                'tls_version' => 'nullable|string|max:20',
                'ssl_issuer' => 'nullable|string|max:120',
                'ssl_expires_at' => 'nullable|date',
                'node_status' => 'nullable|in:online,degraded,offline',
                'waf_enabled' => 'nullable|boolean',
            ]);
            $validated['id'] = $id;
            $validated['waf_enabled'] = $request->boolean('waf_enabled');

            $res = MonitoringDomainFacade::execute('update', $validated);

            return $this->crudResponse($request, $res, 'monitoring.domains', 'Gagal memperbarui domain.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        }
    }

    /**
     * Mengambil analisis dampak penghapusan domain terhadap child resource.
     * @route GET /monitoring/api-data/domains/{id}/delete-impact (monitoring.domains.delete-impact)
     */
    public function deleteImpact(Request $request, int $id): JsonResponse
    {
        try {
            $res = MonitoringDomainFacade::execute('get_delete_impact', ['id' => $id], recordLog: false);

            return response()->json($res, ($res['success'] ?? false) ? 200 : 404);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Menghapus domain monitoring (Soft Delete + Cascade) melalui MonitoringDomainFacade.
     * @route DELETE /monitoring/api-data/domains/{id} (monitoring.domains.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDomainFacade::execute('destroy', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.domains', 'Gagal menghapus domain.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        }
    }

    /**
     * Memulihkan domain monitoring yang terkena Soft Delete.
     * @route POST /monitoring/api-data/domains/{id}/restore (monitoring.domains.restore)
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDomainFacade::execute('restore', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.domains', 'Gagal memulihkan domain.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        }
    }

    /**
     * Menjalankan live ping check pada domain.
     * @route POST /monitoring/api-data/domains/{id}/ping (monitoring.domains.ping)
     */
    public function ping(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDomainFacade::execute('ping', ['id' => $id]);

            return $this->crudResponse($request, $res, 'monitoring.domains', 'Gagal melakukan ping domain.');
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        }
    }

    /**
     * Memindai ulang status sertifikat SSL seluruh domain aktif.
     * @route POST /monitoring/api-data/domains/scan-ssl (monitoring.domains.scan-ssl)
     */
    public function scanSsl(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $res = MonitoringDomainFacade::execute('scan_ssl');

            return $this->crudResponse($request, $res, 'monitoring.domains', 'Gagal memindai SSL.');
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'monitoring.domains', $e->getMessage());
        }
    }
}
