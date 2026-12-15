<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceServices\BusinessClass\CmsService;
use App\Services\WorkspaceServices\FaceCade\CmsFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Throwable;

class CmsController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Unified CMS Editor Standalone & Iframe Embed)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman Unified CMS Editor untuk semua sumber tabel & tipe dokumen.
     * @route GET /workspace/cms/{doc_source}/{doc_type} (workspace.cms.editor)
     */
    public function editor(Request $request, string $docSource, string $docType): Response
    {
        $id = (int) $request->query('id', 0);
        $isEmbed = $request->boolean('embed');

        if (! CmsService::authorizeForUser($request->user(), $docSource, $docType, $id, requireEdit: true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit konten CMS pada dokumen ini.');
        }

        $res = CmsFacade::execute('get_editor_data', [
            'doc_source' => $docSource,
            'doc_type' => $docType,
            'id' => $id,
        ], recordLog: false);

        if (! ($res['success'] ?? false)) {
            abort(404, $res['message'] ?? 'Dokumen CMS tidak ditemukan.');
        }

        $data = $res['data'] ?? [];

        return response()
            ->view('workspace.cms.editor', array_merge($data, [
                'isEmbed' => $isEmbed,
            ]))
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Simpan Konten CMS via 3-Tier Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menyimpan perubahan konten HTML CMS ke tabel sumber terkait.
     * @route PUT /workspace/cms/api-data/{doc_source}/{doc_type}/content (workspace.cms.update-content)
     */
    public function updateContent(Request $request, string $docSource, string $docType): JsonResponse
    {
        try {
            $validated = $request->validate([
                'id' => ['required', 'integer', 'min:1'],
                'content_body' => ['nullable', 'string'],
            ]);

            $id = (int) $validated['id'];

            if (! CmsService::authorizeForUser($request->user(), $docSource, $docType, $id, requireEdit: true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menyimpan konten CMS dokumen ini.',
                ], 403);
            }

            $res = CmsFacade::execute('update_content', [
                'doc_source' => $docSource,
                'doc_type' => $docType,
                'id' => $id,
                'content_body' => (string) ($validated['content_body'] ?? ''),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'success' => (bool) ($res['success'] ?? false),
                'message' => $res['message'] ?? 'Konten CMS berhasil disimpan.',
                'data' => $res['data'] ?? [],
            ], ($res['success'] ?? false) ? 200 : 422);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
