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
        $projectId = (int) ($payload['project_id'] ?? 0);

        if (! app(ProjectAuthorizationService::class)->canDocumentAction($request->user(), $projectId, 'upload')) {
            return $this->denyProjectDocumentAction($request, 'Anda tidak memiliki izin proyek (documentation.upload) untuk mengunggah atau membuat dokumen pada proyek ini.');
        }

        $res = DocumentFacade::execute('store', $payload);

        return $this->crudResponse($request, $res, $this->routeName(), 'Gagal mengunggah dokumen.');
    }

    /**
     * Memperbarui metadata atau berkas dokumen melalui DocumentFacade.
     */
    public function update(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $projAuth = app(ProjectAuthorizationService::class);
        if (! $projAuth->canDocumentAction($request->user(), (int) $document->project_id, 'upload')) {
            return $this->denyProjectDocumentAction($request, 'Anda tidak memiliki izin proyek (documentation.upload) untuk mengubah dokumen ini.');
        }

        $payload = $this->validateAndBuildDocumentPayload($request, $this->docType(), $document);
        $targetProjectId = (int) ($payload['project_id'] ?? 0);
        if ($targetProjectId > 0 && $targetProjectId !== (int) $document->project_id
            && ! $projAuth->canDocumentAction($request->user(), $targetProjectId, 'upload')) {
            return $this->denyProjectDocumentAction($request, 'Anda tidak memiliki izin proyek (documentation.upload) pada proyek tujuan.');
        }

        $res = DocumentFacade::execute('update', $payload);

        return $this->crudResponse($request, $res, $this->routeName(), 'Gagal memperbarui dokumen.');
    }

    /**
     * Menghapus dokumen secara soft-delete melalui DocumentFacade.
     */
    public function destroy(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        if (! app(ProjectAuthorizationService::class)->canDocumentAction($request->user(), (int) $document->project_id, 'delete')) {
            return $this->denyProjectDocumentAction($request, 'Anda tidak memiliki izin proyek (documentation.delete) untuk menghapus dokumen ini.');
        }

        $res = DocumentFacade::execute('destroy', ['document_id' => $document->id]);

        return $this->crudResponse($request, $res, $this->routeName(), 'Gagal menghapus dokumen.');
    }

    /**
     * Mengembalikan respons HTTP 403 ketika user tidak memiliki izin proyek yang disyaratkan.
     */
    protected function denyProjectDocumentAction(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        return redirect()->back()->with('error', $message);
    }
}
