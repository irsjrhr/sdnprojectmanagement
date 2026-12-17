<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use App\Models\WorkspaceProjectModelHasRole;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectModelHasRoleObserver
{
    use Auditable;

    public function creating(WorkspaceProjectModelHasRole $member): void
    {
        if (empty($member->model_type)) {
            $member->model_type = User::class;
        }
        if (empty($member->availability_status)) {
            $member->availability_status = 'Available';
        }

        $exists = WorkspaceProjectModelHasRole::where('project_id', $member->project_id)
            ->where('model_id', $member->model_id)
            ->where('model_type', $member->model_type)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'user_id' => 'User sudah terdaftar pada proyek ini.',
            ]);
        }
    }

    public function created(WorkspaceProjectModelHasRole $member): void
    {
        $this->recordModelAudit($member, 'CREATE', null, $member->toArray());
    }

    public function updating(WorkspaceProjectModelHasRole $member): void
    {
        $exists = WorkspaceProjectModelHasRole::where('project_id', $member->project_id)
            ->where('model_id', $member->model_id)
            ->where('model_type', $member->model_type)
            ->where('id', '!=', $member->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'user_id' => 'User sudah terdaftar pada proyek ini.',
            ]);
        }
    }

    public function updated(WorkspaceProjectModelHasRole $member): void
    {
        $this->recordModelAudit($member, 'UPDATE', $member->getOriginal(), $member->getChanges());
    }

    public function deleting(WorkspaceProjectModelHasRole $member): void
    {
        $this->validateDeleteSoft($member);
    }

    public function deleted(WorkspaceProjectModelHasRole $member): void
    {
        $this->recordModelAudit($member, 'DELETE', $member->toArray(), null);
    }

    public function restoring(WorkspaceProjectModelHasRole $member): void {}

    public function restored(WorkspaceProjectModelHasRole $member): void
    {
        $this->recordModelAudit($member, 'RESTORE', null, $member->toArray());
    }

    public function forceDeleting(WorkspaceProjectModelHasRole $member): void {}

    public function forceDeleted(WorkspaceProjectModelHasRole $member): void {}

    public function validateDeleteSoft(WorkspaceProjectModelHasRole $member): void
    {
        // Keanggotaan proyek boleh dihapus jika tidak ada blokir tambahan.
    }
}
