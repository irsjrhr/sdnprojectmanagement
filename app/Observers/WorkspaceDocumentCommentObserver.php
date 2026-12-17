<?php

namespace App\Observers;

use App\Models\WorkspaceCmsTemplate;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentComment;
use App\Models\WorkspaceDocumentTemplate;
use App\Services\WorkspaceServices\BusinessClass\DocumentService;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceDocumentCommentObserver
{
    use Auditable;

    public function creating(WorkspaceDocumentComment $comment): void
    {
        $comment->target_type = strtolower(trim((string) $comment->target_type));
        $comment->body = trim((string) $comment->body);

        $this->validateTarget($comment);
        $this->validateBodyAndParent($comment);
    }

    public function created(WorkspaceDocumentComment $comment): void
    {
        $this->recordModelAudit($comment, 'CREATE', null, $comment->toArray());
    }

    public function updating(WorkspaceDocumentComment $comment): void
    {
        $comment->body = trim((string) $comment->body);

        if ($comment->body === '') {
            throw ValidationException::withMessages([
                'body' => 'Isi komentar tidak boleh kosong.',
            ]);
        }
    }

    public function updated(WorkspaceDocumentComment $comment): void
    {
        $this->recordModelAudit($comment, 'UPDATE', $comment->getOriginal(), $comment->getChanges());
    }

    public function deleting(WorkspaceDocumentComment $comment): void
    {
        $this->validateDeleteSoft($comment);
    }

    public function deleted(WorkspaceDocumentComment $comment): void
    {
        $this->recordModelAudit($comment, 'DELETE', $comment->toArray(), null);
    }

    public function restoring(WorkspaceDocumentComment $comment): void {}

    public function restored(WorkspaceDocumentComment $comment): void
    {
        $this->recordModelAudit($comment, 'RESTORE', null, $comment->toArray());
    }

    public function forceDeleting(WorkspaceDocumentComment $comment): void {}

    public function forceDeleted(WorkspaceDocumentComment $comment): void {}

    /**
     * Validasi sebelum menghapus komentar dokumen/template.
     */
    public function validateDeleteSoft(WorkspaceDocumentComment $comment): void
    {
        // Balasan (replies) akan dibersihkan bersama root comment pada layer service.
        if (! $comment->exists) {
            throw ValidationException::withMessages([
                'comment' => 'Komentar tidak ditemukan.',
            ]);
        }
    }

    protected function validateTarget(WorkspaceDocumentComment $comment): void
    {
        if (! in_array($comment->target_type, [
            WorkspaceDocumentComment::TARGET_DOCUMENT,
            WorkspaceDocumentComment::TARGET_TEMPLATE,
        ], true)) {
            throw ValidationException::withMessages([
                'target_type' => 'Tipe target komentar harus document atau template.',
            ]);
        }

        $exists = $comment->target_type === WorkspaceDocumentComment::TARGET_DOCUMENT
            ? WorkspaceDocument::where('id', $comment->target_id)->exists()
            : (DocumentService::hasCmsTemplateTables()
                ? WorkspaceCmsTemplate::where('id', $comment->target_id)->exists()
                : WorkspaceDocumentTemplate::where('id', $comment->target_id)->exists());

        if (! $exists) {
            throw ValidationException::withMessages([
                'target_id' => 'Dokumen atau template target komentar tidak ditemukan.',
            ]);
        }
    }

    protected function validateBodyAndParent(WorkspaceDocumentComment $comment): void
    {
        if ($comment->body === '') {
            throw ValidationException::withMessages([
                'body' => 'Isi komentar tidak boleh kosong.',
            ]);
        }

        if ($comment->parent_id !== null) {
            $parent = WorkspaceDocumentComment::find($comment->parent_id);
            if (! $parent) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Komentar induk yang dibalas tidak ditemukan.',
                ]);
            }

            if ($parent->target_type !== $comment->target_type || (int) $parent->target_id !== (int) $comment->target_id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Balasan komentar harus berada pada dokumen/template yang sama.',
                ]);
            }

            if ($parent->parent_id !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Balasan hanya didukung maksimal 1 tingkat dari komentar utama.',
                ]);
            }
        }
    }
}
