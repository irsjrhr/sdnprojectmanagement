<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentComment;
use App\Models\WorkspaceDocumentTemplate;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DocumentCommentService extends BaseBusinessService
{
    protected static ?bool $hasCommentsTable = null;

    /**
     * Memeriksa apakah tabel workspace_document_comments sudah tersedia di database.
     */
    public static function hasCommentsTable(): bool
    {
        if (self::$hasCommentsTable === null) {
            try {
                self::$hasCommentsTable = Schema::connection('db_sdnprojectmanagement')
                    ->hasTable('workspace_document_comments');
            } catch (\Throwable) {
                self::$hasCommentsTable = false;
            }
        }

        return self::$hasCommentsTable;
    }

    /**
     * Mengambil daftar komentar (root + replies) untuk dokumen atau template tertentu.
     */
    public function get_comments(): array
    {
        if (! self::hasCommentsTable()) {
            return ResponseContract::success_ok('Tabel komentar belum tersedia di database.', [
                'comments' => collect(),
                'counts' => ['total' => 0, 'open' => 0, 'resolved' => 0],
                'tableReady' => false,
            ]);
        }

        $targetType = strtolower(trim((string) $this->getPayloadValue('target_type', 'document')));
        $targetId = (int) $this->getPayloadValue('target_id', 0);
        $statusFilter = strtolower(trim((string) $this->getPayloadValue('status', 'all')));

        if ($targetId <= 0 || ! in_array($targetType, [
            WorkspaceDocumentComment::TARGET_DOCUMENT,
            WorkspaceDocumentComment::TARGET_TEMPLATE,
        ], true)) {
            return ResponseContract::error_bad_request('Target komentar tidak valid.');
        }

        $baseQuery = WorkspaceDocumentComment::where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->whereNull('parent_id');

        $openCount = (clone $baseQuery)->where('is_resolved', false)->count();
        $resolvedCount = (clone $baseQuery)->where('is_resolved', true)->count();

        $comments = (clone $baseQuery)
            ->with(['user:id,name,email', 'resolvedBy:id,name', 'replies.user:id,name,email'])
            ->when($statusFilter === 'open', fn ($q) => $q->where('is_resolved', false))
            ->when($statusFilter === 'resolved', fn ($q) => $q->where('is_resolved', true))
            ->orderBy('is_resolved')
            ->orderByDesc('created_at')
            ->get();

        $totalCount = WorkspaceDocumentComment::where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->count();

        return ResponseContract::success_ok('Daftar komentar berhasil dimuat.', [
            'comments' => $comments,
            'counts' => [
                'total' => $totalCount,
                'root' => $openCount + $resolvedCount,
                'open' => $openCount,
                'resolved' => $resolvedCount,
            ],
            'tableReady' => true,
        ]);
    }

    /**
     * Mengambil satu box komentar utama beserta seluruh balasannya untuk refresh parsial ringan.
     */
    public function get_comment_item(): array
    {
        if (! self::hasCommentsTable()) {
            return ResponseContract::error_bad_request('Tabel komentar belum tersedia di database.');
        }

        $commentId = (int) $this->getPayloadValue('comment_id', 0);
        $comment = WorkspaceDocumentComment::find($commentId);
        if (! $comment) {
            return ResponseContract::error_not_found('Komentar tidak ditemukan.');
        }

        $rootId = $comment->parent_id ? (int) $comment->parent_id : (int) $comment->id;

        $rootComment = WorkspaceDocumentComment::with(['user:id,name,email', 'resolvedBy:id,name', 'replies.user:id,name,email'])
            ->find($rootId);

        if (! $rootComment) {
            return ResponseContract::error_not_found('Komentar utama tidak ditemukan.');
        }

        return ResponseContract::success_ok('Box komentar berhasil dimuat.', [
            'comment' => $rootComment,
        ]);
    }

    /**
     * Menambahkan komentar atau balasan komentar baru.
     */
    public function store(): array
    {
        if (! self::hasCommentsTable()) {
            return ResponseContract::error_bad_request('Tabel komentar (workspace_document_comments) belum tersedia di database.');
        }

        $targetType = strtolower(trim((string) $this->getPayloadValue('target_type', 'document')));
        $targetId = (int) $this->getPayloadValue('target_id', 0);
        $parentId = $this->getPayloadValue('parent_id');
        $parentId = ($parentId !== null && $parentId !== '') ? (int) $parentId : null;
        $versionLabel = trim((string) $this->getPayloadValue('version_label', ''));
        $body = trim((string) $this->getPayloadValue('body', ''));
        $userId = (int) ($this->getPayloadValue('user_id') ?? auth()->id());

        if ($versionLabel === '' && $targetType === WorkspaceDocumentComment::TARGET_DOCUMENT) {
            $doc = WorkspaceDocument::find($targetId);
            if ($doc) {
                $versionLabel = (string) ($doc->latest_version ?? '');
            }
        }

        $comment = WorkspaceDocumentComment::create([
            'target_type' => $targetType,
            'target_id' => $targetId,
            'parent_id' => $parentId,
            'user_id' => $userId,
            'version_label' => $versionLabel !== '' ? $versionLabel : null,
            'body' => $body,
            'is_resolved' => false,
        ]);

        $totalCount = WorkspaceDocumentComment::where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->count();

        return ResponseContract::success_ok('Komentar berhasil ditambahkan.', [
            'comment' => $comment->load('user:id,name,email'),
            'total_count' => $totalCount,
        ]);
    }

    /**
     * Memperbarui isi komentar.
     */
    public function update(): array
    {
        if (! self::hasCommentsTable()) {
            return ResponseContract::error_bad_request('Tabel komentar belum tersedia di database.');
        }

        $commentId = (int) $this->getPayloadValue('comment_id', 0);
        $body = trim((string) $this->getPayloadValue('body', ''));

        $comment = WorkspaceDocumentComment::find($commentId);
        if (! $comment) {
            return ResponseContract::error_not_found('Komentar tidak ditemukan.');
        }

        $this->assertCanModifyComment($comment, auth()->user());

        $comment->update(['body' => $body]);

        return ResponseContract::success_ok('Komentar berhasil diperbarui.', [
            'comment' => $comment->fresh(['user:id,name,email']),
        ]);
    }

    /**
     * Mengubah status resolved/reopen pada root comment.
     */
    public function toggle_resolve(): array
    {
        if (! self::hasCommentsTable()) {
            return ResponseContract::error_bad_request('Tabel komentar belum tersedia di database.');
        }

        $commentId = (int) $this->getPayloadValue('comment_id', 0);
        $comment = WorkspaceDocumentComment::find($commentId);
        if (! $comment) {
            return ResponseContract::error_not_found('Komentar tidak ditemukan.');
        }

        if ($comment->parent_id !== null) {
            throw ValidationException::withMessages([
                'comment' => 'Hanya komentar utama yang dapat ditandai resolved/reopen.',
            ]);
        }

        $nextResolved = ! (bool) $comment->is_resolved;

        $comment->update([
            'is_resolved' => $nextResolved,
            'resolved_by' => $nextResolved ? auth()->id() : null,
            'resolved_at' => $nextResolved ? now() : null,
        ]);

        return ResponseContract::success_ok(
            $nextResolved ? 'Komentar ditandai selesai (Resolved).' : 'Komentar dibuka kembali (Open).',
            ['comment' => $comment->fresh(['user:id,name,email', 'resolvedBy:id,name'])]
        );
    }

    /**
     * Menghapus komentar (dan seluruh balasannya jika root comment).
     */
    public function destroy(): array
    {
        if (! self::hasCommentsTable()) {
            return ResponseContract::error_bad_request('Tabel komentar belum tersedia di database.');
        }

        $commentId = (int) $this->getPayloadValue('comment_id', 0);
        $comment = WorkspaceDocumentComment::find($commentId);
        if (! $comment) {
            return ResponseContract::error_not_found('Komentar tidak ditemukan.');
        }

        $this->assertCanModifyComment($comment, auth()->user());

        $targetType = $comment->target_type;
        $targetId = (int) $comment->target_id;

        DB::connection('db_sdnprojectmanagement')->transaction(function () use ($comment) {
            foreach ($comment->replies()->get() as $reply) {
                $reply->delete();
            }
            $comment->delete();
        });

        $totalCount = WorkspaceDocumentComment::where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->count();

        return ResponseContract::success_ok('Komentar berhasil dihapus.', [
            'total_count' => $totalCount,
            'target_type' => $targetType,
            'target_id' => $targetId,
        ]);
    }

    /**
     * Memastikan hanya pemilik komentar atau pengguna berizin manage yang dapat mengubah/menghapus.
     */
    protected function assertCanModifyComment(WorkspaceDocumentComment $comment, ?User $user): void
    {
        if (! $user) {
            throw ValidationException::withMessages(['auth' => 'Sesi login tidak valid.']);
        }

        if ((int) $comment->user_id === (int) $user->id) {
            return;
        }

        $projAuth = app(ProjectAuthorizationService::class);
        if ($projAuth->isSuperAdmin($user) || $user->can('workspace.documentation.comments.manage')) {
            return;
        }

        if ($comment->target_type === WorkspaceDocumentComment::TARGET_DOCUMENT) {
            $doc = WorkspaceDocument::find($comment->target_id);
            if ($doc && $doc->project_id && $projAuth->canPermissionInProject($user, (int) $doc->project_id, 'documentation.comment.manage')) {
                return;
            }
        } elseif ($user->can('workspace.documentation.templates.manage')) {
            return;
        }

        throw ValidationException::withMessages([
            'permission' => 'Anda hanya dapat mengubah atau menghapus komentar milik sendiri.',
        ]);
    }
}
