<?php

namespace App\Observers;

use App\Models\WorkspaceDocumentTemplate;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceDocumentTemplateObserver
{
    use Auditable;

    public function creating(WorkspaceDocumentTemplate $template): void
    {
        $template->doc_type = strtolower(trim((string) $template->doc_type));
        $template->template_code = strtoupper(trim((string) $template->template_code));

        $exists = WorkspaceDocumentTemplate::where('template_code', $template->template_code)->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'template_code' => 'Kode template dokumen sudah digunakan.',
            ]);
        }
    }

    public function created(WorkspaceDocumentTemplate $template): void
    {
        $this->recordModelAudit($template, 'CREATE', null, $template->toArray());
    }

    public function updating(WorkspaceDocumentTemplate $template): void
    {
        $template->doc_type = strtolower(trim((string) $template->doc_type));
        $template->template_code = strtoupper(trim((string) $template->template_code));

        $exists = WorkspaceDocumentTemplate::where('template_code', $template->template_code)
            ->where('id', '!=', $template->id)
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'template_code' => 'Kode template dokumen sudah digunakan.',
            ]);
        }
    }

    public function updated(WorkspaceDocumentTemplate $template): void
    {
        $this->recordModelAudit($template, 'UPDATE', $template->getOriginal(), $template->getChanges());
    }

    public function deleting(WorkspaceDocumentTemplate $template): void
    {
        $this->validateDeleteSoft($template);
    }

    public function deleted(WorkspaceDocumentTemplate $template): void
    {
        $this->recordModelAudit($template, 'DELETE', $template->toArray(), null);
    }

    public function restoring(WorkspaceDocumentTemplate $template): void {}

    public function restored(WorkspaceDocumentTemplate $template): void
    {
        $this->recordModelAudit($template, 'RESTORE', null, $template->toArray());
    }

    public function forceDeleting(WorkspaceDocumentTemplate $template): void {}

    public function forceDeleted(WorkspaceDocumentTemplate $template): void {}

    /**
     * Validasi sebelum soft-delete template dokumen.
     */
    public function validateDeleteSoft(WorkspaceDocumentTemplate $template): void
    {
        if ($template->is_default) {
            throw ValidationException::withMessages([
                'template' => 'Template default tidak dapat dihapus sebelum memindahkan status default ke template lain.',
            ]);
        }
    }
}
