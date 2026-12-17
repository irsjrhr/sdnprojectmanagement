<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceCmsTemplate;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceCmsTemplateObserver
{
    use Auditable;

    public function creating(WorkspaceCmsTemplate $template): void
    {
        $template->template_code = strtoupper(trim((string) $template->template_code));

        if ($template->template_code === '') {
            throw ValidationException::withMessages([
                'template_code' => 'Kode CMS template wajib diisi.',
            ]);
        }

        if (WorkspaceCmsTemplate::where('template_code', $template->template_code)->exists()) {
            throw ValidationException::withMessages([
                'template_code' => 'Kode template CMS sudah digunakan.',
            ]);
        }
    }

    public function created(WorkspaceCmsTemplate $template): void
    {
        $this->recordModelAudit($template, 'CREATE', null, $template->toArray());
    }

    public function updating(WorkspaceCmsTemplate $template): void
    {
        $template->template_code = strtoupper(trim((string) $template->template_code));

        $exists = WorkspaceCmsTemplate::where('template_code', $template->template_code)
            ->where('id', '!=', $template->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'template_code' => 'Kode template CMS sudah digunakan.',
            ]);
        }
    }

    public function updated(WorkspaceCmsTemplate $template): void
    {
        $this->recordModelAudit($template, 'UPDATE', $template->getOriginal(), $template->getChanges());
    }

    public function deleting(WorkspaceCmsTemplate $template): void
    {
        $this->validateDeleteSoft($template);
    }

    public function deleted(WorkspaceCmsTemplate $template): void
    {
        $this->recordModelAudit($template, 'DELETE', $template->toArray(), null);
    }

    public function restoring(WorkspaceCmsTemplate $template): void {}

    public function restored(WorkspaceCmsTemplate $template): void
    {
        $this->recordModelAudit($template, 'RESTORE', null, $template->toArray());
    }

    public function forceDeleting(WorkspaceCmsTemplate $template): void {}

    public function forceDeleted(WorkspaceCmsTemplate $template): void {}

    /**
     * Memastikan template CMS yang masih berstatus default pada suatu doc_type tidak dihapus langsung.
     */
    public function validateDeleteSoft(WorkspaceCmsTemplate $template): void
    {
        if ($template->documentTypeLinks()->where('is_default', true)->exists()) {
            throw ValidationException::withMessages([
                'template' => 'Template default tidak dapat dihapus sebelum memindahkan status default ke template lain.',
            ]);
        }
    }
}
