<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceBoardLink;
use App\Models\WorkspaceMessage;
use App\Models\WorkspaceProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectObserver extends BaseAuditObserver
{
    public function deleting(Model $model): void
    {
        parent::deleting($model);

        if ($model instanceof WorkspaceProject) {
            WorkspaceBoardLink::where('project_id', $model->id)->update(['project_id' => null]);

            $taskIds = $model->tasks()->pluck('id')->all();
            if (! empty($taskIds)) {
                WorkspaceBoardLink::whereIn('task_id', $taskIds)->update(['task_id' => null]);
                WorkspaceMessage::whereIn('task_id', $taskIds)->update(['task_id' => null]);
            }
        }
    }

    /**
     * Validasi sebelum penghapusan proyek (task ikut terhapus cascade sesuai relasi DB).
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Tidak memblokir hapus proyek meskipun masih memiliki task aktif (ON DELETE CASCADE).
    }
}
