<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\SlaTierFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SlaTierController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman Master SLA Tier.
     * @route GET /master/sla-tier (master.sla-tier)
     */
    public function index(): View
    {
        return view('master.sla-tier.index');
    }

    /**
     * Memuat partial HTML daftar Master SLA Tier secara asynchronous.
     * @route GET /master/sla-tier/async (master.sla-tier.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = SlaTierFacade::execute(
            'get_data',
            $request->only(['search', 'status', 'per_page', 'page']),
            recordLog: false
        );

        return view('master.sla-tier.index_async', [
            'tiers' => $res['data']['tiers'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat Master SLA Tier.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan Master SLA Tier baru melalui SlaTierFacade.
     * @route POST /master/api-data/sla-tier (master.sla-tier.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'required|string|max:30',
                'name' => 'required|string|max:50',
                'color_hex' => 'nullable|string|max:20',
                'badge_class' => 'nullable|string|max:120',
                'default_target_hours' => 'required|integer|min:1|max:8760',
                'default_at_risk_hours' => 'required|integer|min:1|max:720',
                'default_compliance_pct' => 'required|numeric|min:1|max:100',
                'sort_order' => 'nullable|integer|min:0|max:999',
                'is_active' => 'nullable|boolean',
            ]);
            $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

            $res = SlaTierFacade::execute('store', $validated);

            return $this->crudResponse($request, $res, 'master.sla-tier', 'Gagal menambahkan Master SLA Tier.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        }
    }

    /**
     * Memperbarui data Master SLA Tier melalui SlaTierFacade.
     * @route PUT /master/api-data/sla-tier/{id} (master.sla-tier.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'required|string|max:30',
                'name' => 'required|string|max:50',
                'color_hex' => 'nullable|string|max:20',
                'badge_class' => 'nullable|string|max:120',
                'default_target_hours' => 'required|integer|min:1|max:8760',
                'default_at_risk_hours' => 'required|integer|min:1|max:720',
                'default_compliance_pct' => 'required|numeric|min:1|max:100',
                'sort_order' => 'nullable|integer|min:0|max:999',
                'is_active' => 'nullable|boolean',
            ]);
            $validated['id'] = $id;
            $validated['is_active'] = $request->boolean('is_active');

            $res = SlaTierFacade::execute('update', $validated);

            return $this->crudResponse($request, $res, 'master.sla-tier', 'Gagal memperbarui Master SLA Tier.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        }
    }

    /**
     * Menghapus Master SLA Tier (Soft Delete) melalui SlaTierFacade.
     * @route DELETE /master/api-data/sla-tier/{id} (master.sla-tier.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = SlaTierFacade::execute('destroy', ['id' => $id]);

            return $this->crudResponse($request, $res, 'master.sla-tier', 'Gagal menghapus Master SLA Tier.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        }
    }

    /**
     * Memulihkan Master SLA Tier yang terkena Soft Delete.
     * @route POST /master/api-data/sla-tier/{id}/restore (master.sla-tier.restore)
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $res = SlaTierFacade::execute('restore', ['id' => $id]);

            return $this->crudResponse($request, $res, 'master.sla-tier', 'Gagal memulihkan Master SLA Tier.');
        } catch (ValidationException $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        } catch (Throwable $e) {
            return $this->crudResponse($request, ['success' => false, 'message' => $e->getMessage()], 'master.sla-tier', $e->getMessage());
        }
    }
}
