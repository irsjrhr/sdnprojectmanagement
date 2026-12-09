<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices;

use App\Models\User;
use App\Models\WorkspaceBoard;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectMember;
use App\Models\WorkspaceProjectPermission;
use App\Models\WorkspaceProjectRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProjectAuthorizationService
{
    public const ALL_PERMISSIONS = [
        'kanban-board.view',
        'kanban-board.create',
        'kanban-board.update',
        'kanban-board.move_status',
        'kanban-board.delete',
        'board-list-view.view',
        'portofolio-dashboard.view',
        'sprint-analytics.view',
        'calendar-timeline.view',
        'calendar-timeline.schedule',
        'documentation.view',
        'documentation.upload',
        'documentation.delete',
        'teams.view',
        'teams.manage',
        'board-whiteboard.view',
        'board-whiteboard.manage',
        'setting.view',
        'setting.manage',
        'github-stream.view',
        'github-stream.sync',
        'overview.view',
    ];

    protected static ?bool $hasAuthTables = null;

    /**
     * Memeriksa apakah tabel autorisasi per-project sudah tersedia di db_sdnprojectmanagement.
     */
    public static function hasProjectAuthTables(): bool
    {
        if (self::$hasAuthTables === null) {
            $schema = Schema::connection('db_sdnprojectmanagement');
            self::$hasAuthTables = $schema->hasTable('workspace_project_permissions')
                && $schema->hasTable('workspace_project_role_has_permissions');
        }

        return self::$hasAuthTables;
    }

    /**
     * Menentukan apakah user adalah super admin global.
     */
    public function isSuperAdmin(?User $user): bool
    {
        return $user !== null && $user->hasRole('super admin');
    }

    /**
     * Mengembalikan daftar ID proyek yang dapat diakses oleh user, atau null jika akses penuh (super admin).
     *
     * @return array<int, int>|null
     */
    public function getAccessibleProjectIds(?User $user): ?array
    {
        if (! $user) {
            return [];
        }

        if ($this->isSuperAdmin($user)) {
            return null;
        }

        $leadIds = WorkspaceProject::where('lead_user_id', $user->id)
            ->pluck('id')
            ->all();

        $memberIds = WorkspaceProjectMember::where('user_id', $user->id)
            ->pluck('project_id')
            ->all();

        return array_values(array_unique(array_map('intval', array_merge($leadIds, $memberIds))));
    }

    /**
     * Memeriksa apakah user memiliki izin tertentu pada proyek tertentu.
     */
    public function canInProject(?User $user, int $projectId, string $permissionSlug): bool
    {
        if (! $user || $projectId <= 0) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $isLead = WorkspaceProject::where('id', $projectId)
            ->where('lead_user_id', $user->id)
            ->exists();

        if ($isLead) {
            return true;
        }

        $member = WorkspaceProjectMember::where('project_id', $projectId)
            ->where('user_id', $user->id)
            ->first();

        if (! $member) {
            return false;
        }

        if (! self::hasProjectAuthTables()) {
            return true;
        }

        $roleId = $this->resolveMemberRoleId($member);
        if (! $roleId) {
            return false;
        }

        return DB::connection('db_sdnprojectmanagement')
            ->table('workspace_project_role_has_permissions as prhp')
            ->join('workspace_project_permissions as pp', 'pp.id', '=', 'prhp.project_permission_id')
            ->where('prhp.project_role_id', $roleId)
            ->where('pp.slug', $permissionSlug)
            ->whereNull('pp.deleted_at')
            ->exists();
    }

    /**
     * Mengembalikan seluruh slug permission yang dimiliki user pada sebuah proyek.
     *
     * @return array<int, string>
     */
    public function getUserProjectPermissions(?User $user, int $projectId): array
    {
        if (! $user || $projectId <= 0) {
            return [];
        }

        if ($this->isSuperAdmin($user)) {
            return self::ALL_PERMISSIONS;
        }

        $isLead = WorkspaceProject::where('id', $projectId)
            ->where('lead_user_id', $user->id)
            ->exists();

        if ($isLead) {
            return self::ALL_PERMISSIONS;
        }

        $member = WorkspaceProjectMember::where('project_id', $projectId)
            ->where('user_id', $user->id)
            ->first();

        if (! $member) {
            return [];
        }

        if (! self::hasProjectAuthTables()) {
            return self::ALL_PERMISSIONS;
        }

        $roleId = $this->resolveMemberRoleId($member);
        if (! $roleId) {
            return [];
        }

        return WorkspaceProjectPermission::whereHas('roles', fn ($q) => $q->where('workspace_project_roles.id', $roleId))
            ->pluck('slug')
            ->all();
    }

    /**
     * Menyelesaikan project_role_id dari anggota proyek (fallback ke nama role jika kolom belum terisi).
     */
    protected function resolveMemberRoleId(WorkspaceProjectMember $member): ?int
    {
        if ($member->project_role_id) {
            return (int) $member->project_role_id;
        }

        $roleName = strtolower(trim((string) $member->project_role));
        if ($roleName === '') {
            return null;
        }

        $id = WorkspaceProjectRole::whereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [$roleName])->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * Mengambil project_id dari board whiteboard jika tertaut ke proyek.
     */
    public function resolveBoardProjectId(WorkspaceBoard $board): ?int
    {
        $projectId = $board->links()->whereNotNull('project_id')->value('project_id');

        return $projectId ? (int) $projectId : null;
    }
}
