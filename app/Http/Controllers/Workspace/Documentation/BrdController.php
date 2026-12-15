<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceDocument;
use App\Services\WorkspaceServices\FaceCade\DocumentFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrdController extends Controller
{
    use HandlesDocumentUpload;
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman master daftar dokumen BRD (Business Requirement Document).
     * @route GET /workspace/documentation/brd (workspace.documentation.brd)
     */
    public function index(): View
    {
        $res = DocumentFacade::execute('get_filters', recordLog: false);

        return view('workspace.documentation.brd.index', [
            'projects' => $res['data']['projects'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar dokumen BRD secara asynchronous dengan pencarian, sort, dan paginasi.
     * @route GET /workspace/documentation/brd/async (workspace.documentation.brd.async)
     */
    public function indexAsync(Request $request): View
    {
        $payload = $request->only(['project_id', 'search', 'sort', 'per_page', 'page']);
        $payload['doc_type'] = 'brd';

        $res = DocumentFacade::execute('get_category_data', $payload, recordLog: false);

        return view('workspace.documentation.brd.index_async', [
            'documents' => $res['data']['documents'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat daftar dokumen BRD.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Mengunggah dokumen BRD baru ke database melalui DocumentFacade.
     * @route POST /workspace/documentation/api-data/brd (workspace.documentation.brd.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $payload = $this->validateAndBuildDocumentPayload($request, 'brd');
        $res = DocumentFacade::execute('store', $payload);

        return $this->crudResponse($request, $res, 'workspace.documentation.brd', 'Gagal mengunggah dokumen BRD.');
    }

    /**
     * Memperbarui metadata atau berkas dokumen BRD melalui DocumentFacade.
     * @route PUT /workspace/documentation/api-data/brd/{document} (workspace.documentation.brd.update)
     */
    public function update(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $payload = $this->validateAndBuildDocumentPayload($request, 'brd', $document);
        $res = DocumentFacade::execute('update', $payload);

        return $this->crudResponse($request, $res, 'workspace.documentation.brd', 'Gagal memperbarui dokumen BRD.');
    }

    /**
     * Menghapus dokumen BRD secara soft-delete melalui DocumentFacade.
     * @route DELETE /workspace/documentation/api-data/brd/{document} (workspace.documentation.brd.destroy)
     */
    public function destroy(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $res = DocumentFacade::execute('destroy', ['document_id' => $document->id]);

        return $this->crudResponse($request, $res, 'workspace.documentation.brd', 'Gagal menghapus dokumen BRD.');
    }
}
