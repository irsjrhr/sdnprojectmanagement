<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceDocumentType;
use App\Services\WorkspaceServices\BusinessClass\DocumentService;
use App\Services\WorkspaceServices\FaceCade\DocumentTemplateFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            $allowedSlugs = $this->allowedDocTypeSlugs();

            $validated = $request->validate([
                'doc_type' => ['required_without:doc_types', 'nullable', 'string', Rule::in($allowedSlugs)],
                'doc_types' => ['required_without:doc_type', 'nullable', 'array', 'min:1'],
                'doc_types.*' => ['string', Rule::in($allowedSlugs)],
                'template_code' => 'nullable|string|max:60',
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
    public function update(Request $request, int|string $template): RedirectResponse|JsonResponse
    {
        try {
            $allowedSlugs = $this->allowedDocTypeSlugs();

            $validated = $request->validate([
                'doc_type' => ['required_without:doc_types', 'nullable', 'string', Rule::in($allowedSlugs)],
                'doc_types' => ['required_without:doc_type', 'nullable', 'array', 'min:1'],
                'doc_types.*' => ['string', Rule::in($allowedSlugs)],
                'template_code' => 'required|string|max:60',
                'title' => 'required|string|max:200',
                'description' => 'nullable|string|max:500',
                'sort_order' => 'nullable|integer|min:0',
                'is_default' => 'nullable|boolean',
                'is_active' => 'nullable|boolean',
            ]);

            $validated['template_id'] = (int) $template;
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
     * Menduplikasi template dokumen menjadi varian baru.
     * @route POST /workspace/documentation/api-data/document-templates/{template}/clone (workspace.documentation.document-templates.clone)
     */
    public function clone(Request $request, int|string $template): RedirectResponse|JsonResponse
    {
        try {
            $res = DocumentTemplateFacade::execute('clone', [
                'template_id' => (int) $template,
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
    public function destroy(Request $request, int|string $template): RedirectResponse|JsonResponse
    {
        try {
            $res = DocumentTemplateFacade::execute('destroy', ['template_id' => (int) $template]);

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

    /**
     * Mengambil daftar slug document_type yang valid (dinamis dari DB atau fallback).
     *
     * @return array<int, string>
     */
    protected function allowedDocTypeSlugs(): array
    {
        if (DocumentService::hasMasterDocTypeTable()) {
            $slugs = WorkspaceDocumentType::where('is_active', true)->pluck('slug')->all();
            if (! empty($slugs)) {
                return $slugs;
            }
        }

        return ['brd', 'prd', 'fsd', 'erd', 'blueprint', 'overview', 'assets', 'other'];
    }
}
