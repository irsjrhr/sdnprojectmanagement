<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceDocument;
use App\Services\WorkspaceServices\FaceCade\DocumentFacade;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingVersionController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pelacakan versi (Tracking Version) dokumen proyek.
     * @route GET /workspace/documentation/tracking-version (workspace.documentation.tracking-version)
     */
    public function index(Request $request): View
    {
        $res = DocumentFacade::execute('get_versions', [
            'doc' => $request->query('doc', ''),
            'view' => 'matrix',
            'per_page' => 10,
        ], recordLog: false);

        return view('workspace.documentation.tracking-version.index', [
            'documents' => $res['data']['documents'] ?? collect(),
            'projects' => $res['data']['projects'] ?? collect(),
            'typeCounts' => $res['data']['typeCounts'] ?? [],
            'kpis' => $res['data']['kpis'] ?? [],
            'selectedDocCode' => (string) $request->query('doc', ''),
        ]);
    }

    /**
     * Memuat partial HTML riwayat versi dokumen secara asynchronous (Matrix / Tree).
     * @route GET /workspace/documentation/tracking-version/async (workspace.documentation.tracking-version.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = DocumentFacade::execute(
            'get_versions',
            $request->only(['doc', 'doc_type', 'project_id', 'search', 'per_page', 'view', 'page']),
            recordLog: false
        );

        return view('workspace.documentation.tracking-version.index_async', [
            'viewMode' => $res['data']['viewMode'] ?? 'matrix',
            'versions' => $res['data']['versions'] ?? collect(),
            'matrixDocs' => $res['data']['matrixDocs'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat riwayat versi.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Merilis versi baru (semantic bump atau versi kustom) untuk sebuah dokumen melalui DocumentFacade.
     * @route POST /workspace/documentation/api-data/tracking-version/bump (workspace.documentation.tracking-version.bump)
     */
    public function bumpVersion(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'document_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_documents,id',
            'bump_type' => 'nullable|in:major,minor,patch',
            'version' => 'nullable|string|max:30',
            'changelog' => 'nullable|string|max:2000',
        ]);

        $doc = WorkspaceDocument::find((int) $validated['document_id']);
        if (! app(ProjectAuthorizationService::class)->canDocumentAction($request->user(), (int) ($doc?->project_id ?? 0), 'bump')) {
            $message = 'Anda tidak memiliki izin proyek (documentation.upload) untuk merilis versi dokumen ini.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        $validated['released_by'] = $request->user()?->id;
        $res = DocumentFacade::execute('bumpVersion', $validated);

        return $this->crudResponse($request, $res, 'workspace.documentation.tracking-version', 'Gagal merilis versi baru.');
    }
}
