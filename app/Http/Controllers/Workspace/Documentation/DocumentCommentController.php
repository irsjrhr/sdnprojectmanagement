<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceCmsTemplate;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentComment;
use App\Models\WorkspaceDocumentTemplate;
use App\Services\WorkspaceServices\BusinessClass\DocumentService;
use App\Services\WorkspaceServices\FaceCade\DocumentCommentFacade;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DocumentCommentController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Partial HTML Async Komentar Dokumen & Template)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memuat partial HTML daftar komentar (root + threaded replies) secara asynchronous.
     * @route GET /workspace/documentation/comments/async (workspace.documentation.comments.async)
     */
    public function indexAsync(Request $request): View
    {
        $targetType = strtolower(trim((string) $request->input('target_type', 'document')));
        $targetId = (int) $request->input('target_id', 0);
        $status = strtolower(trim((string) $request->input('status', 'all')));

        $this->authorizeCommentAccess($request, $targetType, $targetId, 'view');

        $res = DocumentCommentFacade::execute('get_comments', [
            'target_type' => $targetType,
            'target_id' => $targetId,
            'status' => $status,
        ], recordLog: false);

        return view('workspace.documentation.partials.comments_list_async', [
            'comments' => $res['data']['comments'] ?? collect(),
            'counts' => $res['data']['counts'] ?? ['total' => 0, 'open' => 0, 'resolved' => 0],
            'tableReady' => (bool) ($res['data']['tableReady'] ?? false),
            'targetType' => $targetType,
            'targetId' => $targetId,
            'canCreate' => $this->checkPermission($request, $targetType, $targetId, 'create'),
            'canManage' => $this->checkPermission($request, $targetType, $targetId, 'manage'),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat komentar.'),
        ]);
    }

    /**
     * Memuat partial HTML untuk satu box komentar utama + balasannya (refresh parsial ringan).
     * @route GET /workspace/documentation/comments/{comment}/async (workspace.documentation.comments.item-async)
     */
    public function itemAsync(Request $request, WorkspaceDocumentComment $comment): View
    {
        $this->authorizeCommentAccess($request, $comment->target_type, (int) $comment->target_id, 'view');

        $res = DocumentCommentFacade::execute('get_comment_item', [
            'comment_id' => $comment->id,
        ], recordLog: false);

        $item = $res['data']['comment'] ?? null;
        if (! $item) {
            abort(404, 'Komentar tidak ditemukan.');
        }

        return view('workspace.documentation.partials.comment_item_async', [
            'comment' => $item,
            'canCreate' => $this->checkPermission($request, $item->target_type, (int) $item->target_id, 'create'),
            'canManage' => $this->checkPermission($request, $item->target_type, (int) $item->target_id, 'manage'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Komentar via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menyimpan komentar atau balasan komentar baru.
     * @route POST /workspace/documentation/api-data/comments (workspace.documentation.comments.store)
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'target_type' => ['required', 'string', 'in:document,template'],
                'target_id' => ['required', 'integer', 'min:1'],
                'parent_id' => ['nullable', 'integer', 'min:1'],
                'version_label' => ['nullable', 'string', 'max:30'],
                'body' => ['required', 'string', 'max:5000'],
            ]);

            $this->authorizeCommentAccess(
                $request,
                (string) $validated['target_type'],
                (int) $validated['target_id'],
                'create'
            );

            $res = DocumentCommentFacade::execute('store', array_merge($validated, [
                'user_id' => $request->user()?->id,
            ]));

            return response()->json([
                'success' => (bool) ($res['success'] ?? false),
                'message' => $res['message'] ?? 'Komentar berhasil disimpan.',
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

    /**
     * Memperbarui isi komentar.
     * @route PUT /workspace/documentation/api-data/comments/{comment} (workspace.documentation.comments.update)
     */
    public function update(Request $request, WorkspaceDocumentComment $comment): JsonResponse
    {
        try {
            $validated = $request->validate([
                'body' => ['required', 'string', 'max:5000'],
            ]);

            $this->authorizeCommentAccess($request, $comment->target_type, (int) $comment->target_id, 'create');

            $res = DocumentCommentFacade::execute('update', [
                'comment_id' => $comment->id,
                'body' => $validated['body'],
            ]);

            return response()->json([
                'success' => (bool) ($res['success'] ?? false),
                'message' => $res['message'] ?? 'Komentar diperbarui.',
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

    /**
     * Mengubah status resolved / reopen komentar utama.
     * @route PATCH /workspace/documentation/api-data/comments/{comment}/resolve (workspace.documentation.comments.resolve)
     */
    public function toggleResolve(Request $request, WorkspaceDocumentComment $comment): JsonResponse
    {
        try {
            $this->authorizeCommentAccess($request, $comment->target_type, (int) $comment->target_id, 'manage');

            $res = DocumentCommentFacade::execute('toggle_resolve', [
                'comment_id' => $comment->id,
            ]);

            return response()->json([
                'success' => (bool) ($res['success'] ?? false),
                'message' => $res['message'] ?? 'Status komentar diperbarui.',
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

    /**
     * Menghapus komentar beserta balasannya.
     * @route DELETE /workspace/documentation/api-data/comments/{comment} (workspace.documentation.comments.destroy)
     */
    public function destroy(Request $request, WorkspaceDocumentComment $comment): JsonResponse
    {
        try {
            $this->authorizeCommentAccess($request, $comment->target_type, (int) $comment->target_id, 'create');

            $res = DocumentCommentFacade::execute('destroy', [
                'comment_id' => $comment->id,
            ]);

            return response()->json([
                'success' => (bool) ($res['success'] ?? false),
                'message' => $res['message'] ?? 'Komentar dihapus.',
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

    /**
     * Memeriksa autorisasi level Aplikasi + Proyek berdasarkan target_type dan aksi.
     */
    protected function authorizeCommentAccess(Request $request, string $targetType, int $targetId, string $action): void
    {
        if (! $this->checkPermission($request, $targetType, $targetId, $action)) {
            abort(403, 'Anda tidak memiliki hak akses untuk fitur komentar dokumentasi ini.');
        }
    }

    protected function checkPermission(Request $request, string $targetType, int $targetId, string $action): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        $projAuth = app(ProjectAuthorizationService::class);
        if ($projAuth->isSuperAdmin($user)) {
            return true;
        }

        if ($targetType === WorkspaceDocumentComment::TARGET_TEMPLATE) {
            $template = DocumentService::hasCmsTemplateTables()
                ? WorkspaceCmsTemplate::find($targetId)
                : WorkspaceDocumentTemplate::find($targetId);
            if (! $template) {
                return false;
            }

            return match ($action) {
                'view' => $user->can('workspace.documentation.templates.view') || $user->can('workspace.documentation.comments.view'),
                'create' => $user->can('workspace.documentation.templates.manage') || $user->can('workspace.documentation.comments.create'),
                default => $user->can('workspace.documentation.templates.manage') || $user->can('workspace.documentation.comments.manage'),
            };
        }

        $doc = WorkspaceDocument::with('documentType:id,slug')->find($targetId);
        if (! $doc) {
            return false;
        }

        $docType = $doc->resolveDocTypeSlug();
        $appModuleKey = $docType === 'blueprint' ? 'blueprints' : $docType;
        $hasAppView = $user->can("workspace.documentation.{$appModuleKey}.view")
            || $user->can('workspace.documentation.comments.view')
            || $user->can('workspace.kanban-task.view');

        if (! $doc->project_id) {
            return $hasAppView;
        }

        $projectId = (int) $doc->project_id;
        return match ($action) {
            'view' => $hasAppView && $projAuth->canPermissionInProject($user, $projectId, 'documentation.view'),
            'create' => $projAuth->canPermissionInProject($user, $projectId, 'documentation.comment.create')
                || $projAuth->canPermissionInProject($user, $projectId, 'documentation.upload'),
            default => $projAuth->canPermissionInProject($user, $projectId, 'documentation.comment.manage')
                || $projAuth->canPermissionInProject($user, $projectId, 'documentation.upload'),
        };
    }
}
