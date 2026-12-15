<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceDocument;
use App\Services\WorkspaceServices\FaceCade\DocumentFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class BaseDocCategoryController extends Controller
{
    use HandlesDocumentUpload;
    abstract protected function docType(): string;

    abstract protected function viewPrefix(): string;

    abstract protected function routeName(): string;

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman master daftar dokumen kategori terkait.
     */
    public function index(): View
    {
        $res = DocumentFacade::execute('get_filters', recordLog: false);

        return view($this->viewPrefix() . '.index', [
            'projects' => $res['data']['projects'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar dokumen kategori terkait secara asynchronous.
     */
    public function indexAsync(Request $request): View
    {
        $payload = $request->only(['project_id', 'search', 'sort', 'per_page', 'page']);
        $payload['doc_type'] = $this->docType();

        $res = DocumentFacade::execute('get_category_data', $payload, recordLog: false);

        return view('workspace.documentation.partials.category_async', [
            'documents' => $res['data']['documents'] ?? collect(),
            'docType' => $this->docType(),
            'routeName' => $this->routeName(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data dokumen.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Mengunggah dokumen baru ke database melalui DocumentFacade.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $payload = $this->validateAndBuildDocumentPayload($request, $this->docType());
        $res = DocumentFacade::execute('store', $payload);

        return $this->crudResponse($request, $res, $this->routeName(), 'Gagal mengunggah dokumen.');
    }

    /**
     * Memperbarui metadata atau berkas dokumen melalui DocumentFacade.
     */
    public function update(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $payload = $this->validateAndBuildDocumentPayload($request, $this->docType(), $document);
        $res = DocumentFacade::execute('update', $payload);

        return $this->crudResponse($request, $res, $this->routeName(), 'Gagal memperbarui dokumen.');
    }

    /**
     * Menghapus dokumen secara soft-delete melalui DocumentFacade.
     */
    public function destroy(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $res = DocumentFacade::execute('destroy', ['document_id' => $document->id]);

        return $this->crudResponse($request, $res, $this->routeName(), 'Gagal menghapus dokumen.');
    }
}
