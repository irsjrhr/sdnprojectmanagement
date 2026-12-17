<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceProjectModelHasRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectRoleObserver extends BaseAuditObserver
{
    /**
     * Memastikan peran proyek tidak dapat dihapus apabila masih digunakan oleh anggota proyek aktif.
     */
    public function validateDeleteSoft(Model $model): void
    {
        $inUse = WorkspaceProjectModelHasRole::where('project_role_id', $model->getKey())->exists();

        if ($inUse) {
            throw ValidationException::withMessages([
                'project_role' => "Peran '{$model->getAttribute('name')}' masih digunakan oleh anggota tim proyek.",
            ]);
        }
    }
}
