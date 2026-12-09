<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceProjectPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectModuleObserver extends BaseAuditObserver
{
    /**
     * Memastikan modul proyek tidak dapat dihapus jika masih memiliki permission proyek aktif.
     */
    public function validateDeleteSoft(Model $model): void
    {
        $inUse = WorkspaceProjectPermission::where('project_module_id', $model->getKey())->exists();

        if ($inUse) {
            throw ValidationException::withMessages([
                'slug' => "Modul '{$model->getAttribute('name')}' masih memiliki permission aktif.",
            ]);
        }
    }
}
