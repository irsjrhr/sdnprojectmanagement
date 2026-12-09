<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectPermissionObserver extends BaseAuditObserver
{
    /**
     * Memastikan permission proyek tidak dihapus jika masih terpasang pada role proyek aktif.
     */
    public function validateDeleteSoft(Model $model): void
    {
        $inUse = DB::connection('db_sdnprojectmanagement')
            ->table('workspace_project_role_has_permissions')
            ->where('project_permission_id', $model->getKey())
            ->exists();

        if ($inUse) {
            throw ValidationException::withMessages([
                'slug' => "Permission '{$model->getAttribute('slug')}' masih digunakan oleh peran proyek.",
            ]);
        }
    }
}
