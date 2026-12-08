<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectObserver extends BaseAuditObserver
{
    /**
     * Memastikan proyek tidak dihapus jika masih memiliki task aktif.
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        if ($model instanceof WorkspaceProject && $model->tasks()->exists()) {
            throw ValidationException::withMessages([
                'project' => ["Proyek '{$model->title}' tidak dapat dihapus karena masih memiliki task aktif."],
            ]);
        }
    }
}
