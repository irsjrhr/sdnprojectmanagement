<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceDocumentTypeHasTemplate;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceDocumentTypeHasTemplateObserver
{
    use Auditable;

    public function creating(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $exists = WorkspaceDocumentTypeHasTemplate::where('document_type_id', $pivot->document_type_id)
            ->where('cms_template_id', $pivot->cms_template_id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'cms_template_id' => 'Relasi antara tipe dokumen dan CMS template ini sudah ada.',
            ]);
        }
    }

    public function created(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $this->recordModelAudit($pivot, 'CREATE', null, $pivot->toArray());
    }

    public function updating(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $exists = WorkspaceDocumentTypeHasTemplate::where('document_type_id', $pivot->document_type_id)
            ->where('cms_template_id', $pivot->cms_template_id)
            ->where('id', '!=', $pivot->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'cms_template_id' => 'Relasi antara tipe dokumen dan CMS template ini sudah ada.',
            ]);
        }
    }

    public function updated(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $this->recordModelAudit($pivot, 'UPDATE', $pivot->getOriginal(), $pivot->getChanges());
    }

    public function deleting(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $this->validateDeleteSoft($pivot);
    }

    public function deleted(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $this->recordModelAudit($pivot, 'DELETE', $pivot->toArray(), null);
    }

    public function restoring(WorkspaceDocumentTypeHasTemplate $pivot): void {}

    public function restored(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        $this->recordModelAudit($pivot, 'RESTORE', null, $pivot->toArray());
    }

    public function forceDeleting(WorkspaceDocumentTypeHasTemplate $pivot): void {}

    public function forceDeleted(WorkspaceDocumentTypeHasTemplate $pivot): void {}

    public function validateDeleteSoft(WorkspaceDocumentTypeHasTemplate $pivot): void
    {
        // Tidak ada blokir relasi tambahan pada pivot penghubung.
    }
}
