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
        'board-list.view',
        'dashboard.view',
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

    protected static ?bool $hasModelRoleTable = null;

    /** @var array<string, array<int, string>> */
    protected static array $permissionCache = [];

    /** @var array<int, array<int, int>> */
    protected static array $userLeadProjectsCache = [];

    /** @var array<int, array<int, WorkspaceProjectMember>> */
    protected static array $userMembersCache = [];

    /** @var array<int, array<int, int>> */
    protected static array $userModelRolesCache = [];

    /** @var array<int, array<int, string>> */
    protected static array $rolePermissionsCache = [];

    /**
     * Memeriksa apakah tabel autorisasi per-project sudah tersedia di db_sdnprojectmanagement.
     */
    public static function hasProjectAuthTables(): bool
    {
        if (self::$hasAuthTables === null) {
            $schema = Schema::connection('db_sdnprojectmanagement');
            self::$hasAuthTables = $schema->hasTable('workspace_project_permissions')
                && $schema->hasTable('workspace_role_has_permission');
        }

        return self::$hasAuthTables;
    }

    /**
     * Memeriksa apakah tabel pivot workspace_model_has_role sudah tersedia di db_sdnprojectmanagement.
     */
    public static function hasModelHasRoleTable(): bool
    {
        if (self::$hasModelRoleTable === null) {
            self::$hasModelRoleTable = Schema::connection('db_sdnprojectmanagement')
                ->hasTable('workspace_model_has_role');
        }

        return self::$hasModelRoleTable;
    }

    /**
     * Menentukan apakah user adalah super admin global.
     */
    public function isSuperAdmin(?User $user): bool
    {
        return $user !== null && $user->hasRole('super admin');
    }

    /**
     * Memuat konteks keanggotaan, lead, dan role proyek milik user dalam 1 batch query per request.
     */
    protected function ensureUserContextLoaded(User $user): void
    {
        $uid = (int) $user->id;
        if (isset(self::$userLeadProjectsCache[$uid])) {
            return;
        }

        self::$userLeadProjectsCache[$uid] = array_map('intval', WorkspaceProject::where('lead_user_id', $uid)
            ->pluck('id')
            ->all());

        $members = [];
        foreach (WorkspaceProjectMember::where('user_id', $uid)->get() as $member) {
            $members[(int) $member->project_id] = $member;
        }
        self::$userMembersCache[$uid] = $members;

        $modelRoles = [];
        if (self::hasModelHasRoleTable()) {
            $rows = DB::connection('db_sdnprojectmanagement')
                ->table('workspace_model_has_role')
                ->where('model_id', $uid)
                ->where('model_type', User::class)
                ->pluck('project_role_id', 'project_id');
            foreach ($rows as $pid => $rid) {
                $modelRoles[(int) $pid] = (int) $rid;
            }
        }
        self::$userModelRolesCache[$uid] = $modelRoles;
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

        $this->ensureUserContextLoaded($user);
        $uid = (int) $user->id;

        return array_values(array_unique(array_merge(
            self::$userLeadProjectsCache[$uid],
            array_keys(self::$userMembersCache[$uid]),
            array_keys(self::$userModelRolesCache[$uid])
        )));
    }

    /**
     * Memeriksa apakah user memiliki satu atau beberapa izin pada proyek tertentu.
     *
     * @param  string|array<int, string>  $permissionSlug
     */
    public function canPermissionInProject(?User $user, int $projectId, string|array $permissionSlug, bool $requireAll = false): bool
    {
        $userPermissions = $this->getUserProjectPermissions($user, $projectId);

        if (is_string($permissionSlug)) {
            return in_array($permissionSlug, $userPermissions, true);
        }

        if (empty($permissionSlug)) {
            return false;
        }

        return $requireAll
            ? empty(array_diff($permissionSlug, $userPermissions))
            : ! empty(array_intersect($permissionSlug, $userPermissions));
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

        $cacheKey = $user->id . ':' . $projectId;
        if (isset(self::$permissionCache[$cacheKey])) {
            return self::$permissionCache[$cacheKey];
        }

        if ($this->isSuperAdmin($user)) {
            return self::$permissionCache[$cacheKey] = self::ALL_PERMISSIONS;
        }

        $this->ensureUserContextLoaded($user);
        $uid = (int) $user->id;

        if (in_array($projectId, self::$userLeadProjectsCache[$uid], true)) {
            return self::$permissionCache[$cacheKey] = self::ALL_PERMISSIONS;
        }

        $member = self::$userMembersCache[$uid][$projectId] ?? null;
        $roleId = self::$userModelRolesCache[$uid][$projectId]
            ?? ($member ? $this->resolveMemberRoleId($member) : null);

        if (! $roleId && ! $member) {
            return self::$permissionCache[$cacheKey] = [];
        }

        if (! self::hasProjectAuthTables()) {
            return self::$permissionCache[$cacheKey] = self::ALL_PERMISSIONS;
        }

        if (! $roleId) {
            return self::$permissionCache[$cacheKey] = [];
        }

        if (! isset(self::$rolePermissionsCache[$roleId])) {
            self::$rolePermissionsCache[$roleId] = WorkspaceProjectPermission::whereHas(
                'roles',
                fn ($q) => $q->where('workspace_project_roles.id', $roleId)
            )->pluck('slug')->all();
        }

        return self::$permissionCache[$cacheKey] = self::$rolePermissionsCache[$roleId];
    }

    /**
     * Mengembalikan informasi label role project milik user pada proyek tertentu.
     *
     * @return array{name: string, badge_class: string, source: string}
     */
    public function getUserProjectRoleInfo(?User $user, int $projectId): array
    {
        if (! $user || $projectId <= 0) {
            return ['name' => 'Guest', 'badge_class' => 'bg-light text-muted border', 'source' => 'none'];
        }

        $member = WorkspaceProjectMember::where('project_id', $projectId)
            ->where('user_id', $user->id)
            ->first();

        $roleId = $this->resolveUserProjectRoleId($user, $projectId, $member);
        if ($roleId && self::hasProjectAuthTables()) {
            $role = WorkspaceProjectRole::where('id', $roleId)->first(['name', 'badge_class']);
            if ($role) {
                return [
                    'name' => $role->name,
                    'badge_class' => $role->badge_class ?: 'bg-info-subtle text-info border border-info-subtle',
                    'source' => 'project_role',
                ];
            }
        }

        if ($member && trim((string) $member->project_role) !== '') {
            return [
                'name' => trim((string) $member->project_role),
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'source' => 'member',
            ];
        }

        $isLead = WorkspaceProject::where('id', $projectId)
            ->where('lead_user_id', $user->id)
            ->exists();

        if ($isLead) {
            return ['name' => 'Project Lead', 'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle', 'source' => 'lead'];
        }

        if ($this->isSuperAdmin($user)) {
            return ['name' => 'Super Admin (Global)', 'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle', 'source' => 'global'];
        }

        return ['name' => 'No Project Role', 'badge_class' => 'bg-light text-muted border', 'source' => 'none'];
    }

    /**
     * Menyelesaikan project_role_id milik user pada suatu proyek (dari workspace_model_has_role atau member).
     */
    protected function resolveUserProjectRoleId(User $user, int $projectId, ?WorkspaceProjectMember $member = null): ?int
    {
        if (self::hasModelHasRoleTable()) {
            $roleId = DB::connection('db_sdnprojectmanagement')
                ->table('workspace_model_has_role')
                ->where('project_id', $projectId)
                ->where('model_id', $user->id)
                ->where('model_type', User::class)
                ->value('project_role_id');

            if ($roleId) {
                return (int) $roleId;
            }
        }

        return $member ? $this->resolveMemberRoleId($member) : null;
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
