<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceDocumentObserver extends BaseAuditObserver
{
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
