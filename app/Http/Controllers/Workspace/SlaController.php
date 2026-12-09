<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceSlaPolicy;
use App\Services\WorkspaceServices\FaceCade\SlaFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SlaController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pemantauan dan konfigurasi SLA (Service Level Agreement).
     * @route GET /workspace/sla (workspace.sla)
     */
    public function index(): View
    {
        $res = SlaFacade::execute('get_filters', recordLog: false);

        return view('workspace.sla.index', [
            'projects' => $res['data']['projects'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML metrik kepatuhan SLA, matriks prioritas, dan watchlist task secara asynchronous.
     * @route GET /workspace/sla/async (workspace.sla.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = SlaFacade::execute(
            'get_data',
            $request->only(['project_id', 'priority', 'sla_state', 'search']),
            recordLog: false
        );

        $data = $res['data'] ?? [];

        return view('workspace.sla.index_async', [
            'policies' => $data['policies'] ?? collect(),
            'tasks' => $data['tasks'] ?? collect(),
            'tierMatrix' => $data['tierMatrix'] ?? [],
            'metrics' => $data['metrics'] ?? [
                'totalTasks' => 0,
                'compliantCount' => 0,
                'compliancePct' => 100.0,
                'breachedCount' => 0,
                'atRiskCount' => 0,
                'metCount' => 0,
                'onTrackCount' => 0,
                'avgMttrDays' => 0,
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data SLA.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan kebijakan SLA baru melalui SlaFacade.
     * @route POST /workspace/api-data/sla (workspace.sla.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'target_hours' => 'required|integer|min:1|max:8760',
            'at_risk_threshold_hours' => 'required|integer|min:1|max:720',
            'target_compliance_pct' => 'required|numeric|min:1|max:100',
        ]);

        $res = SlaFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'workspace.sla', 'Gagal menyimpan kebijakan SLA.');
    }

    /**
     * Memvalidasi input dan memperbarui kebijakan SLA melalui SlaFacade.
     * @route PUT /workspace/api-data/sla/{policy} (workspace.sla.update)
     */
    public function update(Request $request, WorkspaceSlaPolicy $policy): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'target_hours' => 'required|integer|min:1|max:8760',
            'at_risk_threshold_hours' => 'required|integer|min:1|max:720',
            'target_compliance_pct' => 'required|numeric|min:1|max:100',
        ]);

        $validated['policy_id'] = $policy->id;
        $res = SlaFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'workspace.sla', 'Gagal memperbarui kebijakan SLA.');
    }

    /**
     * Menghapus kebijakan SLA melalui SlaFacade.
     * @route DELETE /workspace/api-data/sla/{policy} (workspace.sla.destroy)
     */
    public function destroy(Request $request, WorkspaceSlaPolicy $policy): RedirectResponse|JsonResponse
    {
        $res = SlaFacade::execute('destroy', ['policy_id' => $policy->id]);

        return $this->crudResponse($request, $res, 'workspace.sla', 'Gagal menghapus kebijakan SLA.');
    }
}
