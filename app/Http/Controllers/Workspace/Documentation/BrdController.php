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
        $validated = $request->validate([
            'project_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'title' => 'required|string|max:200',
            'latest_version' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
            'document_file' => 'required|file|max:102400',
        ]);

        $file = $request->file('document_file');
        $storedPath = $file->store('workspace/documents', 'public');
        $bytes = (int) $file->getSize();
        $sizeLabel = $bytes >= 1048576
            ? number_format($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';

        $res = DocumentFacade::execute('store', [
            'project_id' => $validated['project_id'] ?? null,
            'doc_type' => 'brd',
            'title' => $validated['title'],
            'latest_version' => $validated['latest_version'] ?? 'v1.0.0',
            'notes' => $validated['notes'] ?? '',
            'filename' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'size_bytes' => $bytes,
            'size_label' => $sizeLabel,
            'mime_type' => $file->getClientMimeType(),
            'author_id' => $request->user()?->id,
        ]);

        return $this->crudResponse($request, $res, 'workspace.documentation.brd', 'Gagal mengunggah dokumen BRD.');
    }

    /**
     * Memperbarui metadata atau berkas dokumen BRD melalui DocumentFacade.
     * @route PUT /workspace/documentation/api-data/brd/{document} (workspace.documentation.brd.update)
     */
    public function update(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'title' => 'required|string|max:200',
            'latest_version' => 'nullable|string|max:30',
            'status' => 'nullable|in:Draft,Published,Archived',
            'notes' => 'nullable|string|max:1000',
            'document_file' => 'nullable|file|max:102400',
        ]);

        $payload = [
            'document_id' => $document->id,
            'project_id' => $validated['project_id'] ?? $document->project_id,
            'title' => $validated['title'],
            'latest_version' => $validated['latest_version'] ?? $document->latest_version,
            'status' => $validated['status'] ?? $document->status,
            'notes' => $validated['notes'] ?? null,
            'author_id' => $request->user()?->id,
        ];

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $bytes = (int) $file->getSize();
            $payload['filename'] = $file->getClientOriginalName();
            $payload['file_path'] = $file->store('workspace/documents', 'public');
            $payload['size_bytes'] = $bytes;
            $payload['size_label'] = $bytes >= 1048576
                ? number_format($bytes / 1048576, 1) . ' MB'
                : max(1, (int) round($bytes / 1024)) . ' KB';
            $payload['mime_type'] = $file->getClientMimeType();
        }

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
