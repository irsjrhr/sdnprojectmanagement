<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceDocumentTemplate;
use App\Services\WorkspaceServices\FaceCade\DocumentTemplateFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentTemplateController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell, Editor & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman master manajemen template dokumen CMS (BRD, PRD, FSD, ERD, Blueprints).
     * @route GET /workspace/documentation/document-templates (workspace.documentation.document-templates)
     */
    public function index(): View
    {
        $res = DocumentTemplateFacade::execute('get_filters', recordLog: false);

        return view('workspace.documentation.templates.index', [
            'docTypes' => $res['data']['docTypes'] ?? [],
        ]);
    }

    /**
     * Memuat partial HTML daftar template dokumen (termasuk soft-delete) secara asynchronous.
     * @route GET /workspace/documentation/document-templates/async (workspace.documentation.document-templates.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = DocumentTemplateFacade::execute(
            'get_data',
            $request->only(['search', 'doc_type', 'status', 'per_page', 'page']),
            recordLog: false
        );

        return view('workspace.documentation.templates.index_async', [
            'templates' => $res['data']['templates'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat daftar template dokumen.'),
        ]);
    }

    /**
     * Menampilkan halaman penuh Editor Template CMS (TinyMCE Full-Width + Live Preview).
     * @route GET /workspace/documentation/document-templates/{template}/editor (workspace.documentation.document-templates.editor)
     */
    public function editContent(int $template): View
    {
        $res = DocumentTemplateFacade::execute('get_detail', ['template_id' => $template], recordLog: false);
        $item = $res['data']['template'] ?? null;

        if (! $item) {
            abort(404, 'Template dokumen tidak ditemukan.');
        }

        return view('workspace.documentation.templates.editor', [
            'template' => $item,
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menyimpan template dokumen baru melalui DocumentTemplateFacade.
     * @route POST /workspace/documentation/api-data/document-templates (workspace.documentation.document-templates.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'doc_type' => 'required|in:brd,prd,fsd,erd,blueprint,other',
                'template_code' => 'nullable|string|max:50',
                'title' => 'required|string|max:200',
                'description' => 'nullable|string|max:500',
                'sort_order' => 'nullable|integer|min:0',
                'is_default' => 'nullable|boolean',
                'is_active' => 'nullable|boolean',
            ]);

            $validated['is_default'] = $request->boolean('is_default');
            $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
            $validated['user_id'] = $request->user()?->id;

            $res = DocumentTemplateFacade::execute('store', $validated);

            return $this->crudResponse($request, $res, 'workspace.documentation.document-templates', 'Gagal membuat template dokumen.');
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->validator->errors()->first() ?: $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Memperbarui metadata template dokumen melalui DocumentTemplateFacade.
     * @route PUT /workspace/documentation/api-data/document-templates/{template} (workspace.documentation.document-templates.update)
     */
    public function update(Request $request, WorkspaceDocumentTemplate $template): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'doc_type' => 'required|in:brd,prd,fsd,erd,blueprint,other',
                'template_code' => 'required|string|max:50',
                'title' => 'required|string|max:200',
                'description' => 'nullable|string|max:500',
                'sort_order' => 'nullable|integer|min:0',
                'is_default' => 'nullable|boolean',
                'is_active' => 'nullable|boolean',
            ]);

            $validated['template_id'] = $template->id;
            $validated['is_default'] = $request->boolean('is_default');
            $validated['is_active'] = $request->boolean('is_active');
            $validated['user_id'] = $request->user()?->id;

            $res = DocumentTemplateFacade::execute('update', $validated);

            return $this->crudResponse($request, $res, 'workspace.documentation.document-templates', 'Gagal memperbarui template dokumen.');
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->validator->errors()->first() ?: $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Memperbarui konten HTML template CMS dari halaman full-width Editor.
     * @route PUT /workspace/documentation/api-data/document-templates/{template}/content (workspace.documentation.document-templates.update-content)
     */
    public function updateContent(Request $request, WorkspaceDocumentTemplate $template): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'content_body' => 'required|string',
            ]);

            $res = DocumentTemplateFacade::execute('update', [
                'template_id' => $template->id,
                'content_body' => $validated['content_body'],
                'user_id' => $request->user()?->id,
            ]);

            return $this->crudResponse($request, $res, 'workspace.documentation.document-templates.editor', 'Gagal menyimpan konten template.', ['template' => $template->id]);
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->validator->errors()->first() ?: $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Menduplikasi template dokumen menjadi varian baru.
     * @route POST /workspace/documentation/api-data/document-templates/{template}/clone (workspace.documentation.document-templates.clone)
     */
    public function clone(Request $request, WorkspaceDocumentTemplate $template): RedirectResponse|JsonResponse
    {
        try {
            $res = DocumentTemplateFacade::execute('clone', [
                'template_id' => $template->id,
                'user_id' => $request->user()?->id,
            ]);

            return $this->crudResponse($request, $res, 'workspace.documentation.document-templates', 'Gagal menduplikasi template.');
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Menghapus template dokumen melalui DocumentTemplateFacade.
     * @route DELETE /workspace/documentation/api-data/document-templates/{template} (workspace.documentation.document-templates.destroy)
     */
    public function destroy(Request $request, WorkspaceDocumentTemplate $template): RedirectResponse|JsonResponse
    {
        try {
            $res = DocumentTemplateFacade::execute('destroy', ['template_id' => $template->id]);

            return $this->crudResponse($request, $res, 'workspace.documentation.document-templates', 'Gagal menghapus template dokumen.');
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
