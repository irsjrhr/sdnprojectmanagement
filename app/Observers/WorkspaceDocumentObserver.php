<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentType;
use App\Services\WorkspaceServices\BusinessClass\DocumentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceDocumentObserver extends BaseAuditObserver
{
    public function creating(Model $model): void
    {
        if ($model instanceof WorkspaceDocument) {
            $this->syncDocumentTypeRelation($model);
        }
    }

    public function updating(Model $model): void
    {
        if ($model instanceof WorkspaceDocument) {
            $this->syncDocumentTypeRelation($model);
        }
    }

    /**
     * Menyelaraskan nilai doc_type menjadi ID FK workspace_document_type jika kolom sudah bertipe numerik.
     */
    protected function syncDocumentTypeRelation(WorkspaceDocument $document): void
    {
        $raw = trim((string) ($document->doc_type ?? ''));

        if (! DocumentService::isDocumentDocTypeNumericFk()) {
            if ($raw !== '' && ! is_numeric($raw)) {
                $document->doc_type = strtolower($raw);
            }
            return;
        }

        if (is_numeric($raw) && (int) $raw > 0) {
            $document->doc_type = (int) $raw;
            return;
        }

        $slug = strtolower($raw !== '' ? $raw : 'other');
        $typeId = WorkspaceDocumentType::where('slug', $slug)->value('id')
            ?? WorkspaceDocumentType::where('slug', 'other')->value('id');

        if ($typeId) {
            $document->doc_type = (int) $typeId;
        }
    }
    /**
     * Memastikan dokumen tidak dihapus jika masih memiliki riwayat versi rilis.
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        if ($model instanceof WorkspaceDocument && $model->versions()->exists()) {
            throw ValidationException::withMessages([
                'document' => ["Dokumen '{$model->title}' tidak dapat dihapus karena masih memiliki riwayat versi."],
            ]);
        }
    }
}
