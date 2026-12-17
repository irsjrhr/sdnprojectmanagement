<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceDocumentType;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceDocumentTypeObserver
{
    use Auditable;

    public function creating(WorkspaceDocumentType $docType): void
    {
        $docType->slug = strtolower(trim((string) $docType->slug));
        $docType->short_code = strtoupper(trim((string) $docType->short_code));

        if ($docType->slug === '') {
            throw ValidationException::withMessages([
                'slug' => 'Slug tipe dokumen wajib diisi.',
            ]);
        }

        if (WorkspaceDocumentType::where('slug', $docType->slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => "Slug tipe dokumen '{$docType->slug}' sudah digunakan.",
            ]);
        }
    }

    public function created(WorkspaceDocumentType $docType): void
    {
        $this->recordModelAudit($docType, 'CREATE', null, $docType->toArray());
    }

    public function updating(WorkspaceDocumentType $docType): void
    {
        $docType->slug = strtolower(trim((string) $docType->slug));
        $docType->short_code = strtoupper(trim((string) $docType->short_code));

        $exists = WorkspaceDocumentType::where('slug', $docType->slug)
            ->where('id', '!=', $docType->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'slug' => "Slug tipe dokumen '{$docType->slug}' sudah digunakan.",
            ]);
        }
    }

    public function updated(WorkspaceDocumentType $docType): void
    {
        $this->recordModelAudit($docType, 'UPDATE', $docType->getOriginal(), $docType->getChanges());
    }

    public function deleting(WorkspaceDocumentType $docType): void
    {
        $this->validateDeleteSoft($docType);
    }

    public function deleted(WorkspaceDocumentType $docType): void
    {
        $this->recordModelAudit($docType, 'DELETE', $docType->toArray(), null);
    }

    public function restoring(WorkspaceDocumentType $docType): void {}

    public function restored(WorkspaceDocumentType $docType): void
    {
        $this->recordModelAudit($docType, 'RESTORE', null, $docType->toArray());
    }

    public function forceDeleting(WorkspaceDocumentType $docType): void {}

    public function forceDeleted(WorkspaceDocumentType $docType): void {}

    /**
     * Memastikan master document type tidak dihapus jika masih dipakai dokumen atau template.
     */
    public function validateDeleteSoft(WorkspaceDocumentType $docType): void
    {
        if ($docType->documents()->exists()) {
            throw ValidationException::withMessages([
                'document_type' => "Tipe dokumen '{$docType->name}' tidak dapat dihapus karena masih digunakan oleh dokumen aktif.",
            ]);
        }

        if ($docType->templateLinks()->exists()) {
            throw ValidationException::withMessages([
                'document_type' => "Tipe dokumen '{$docType->name}' tidak dapat dihapus karena masih terhubung dengan CMS template.",
            ]);
        }
    }
}
