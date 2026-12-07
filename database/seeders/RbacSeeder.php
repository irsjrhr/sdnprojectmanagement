<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RbacSeeder extends Seeder
{
    /**
     * Seed default roles and permissions into db_sdnprojectmanagement.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Workspace
            'workspace.dashboard.view',
            'workspace.kanban-project.view',
            'workspace.kanban-project.manage',
            'workspace.kanban-task.view',
            'workspace.kanban-task.manage',
            'workspace.calendar-timeline.view',
            'workspace.teams.view',
            'workspace.sla.view',
            'workspace.board.view',
            'workspace.messages.view',
            'workspace.category-status.view',
            'workspace.setting.manage',

            // Workspace Documentation
            'workspace.documentation.view',
            'workspace.documentation.manage',

            // Monitoring
            'monitoring.dashboard.view',
            'monitoring.servers.view',
            'monitoring.traffic.view',
            'monitoring.database.view',
            'monitoring.domains.view',

            // Master
            'master.dashboard.view',
            'master.role.manage',
            'master.permission.manage',
            'master.users.manage',

            // Setting
            'setting.general.manage',
            'setting.account.manage',
            'setting.kanban.manage',
            'setting.notifications.manage',
            'setting.integrations.manage',
            'setting.security.manage',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super admin', 'guard_name' => 'web']);
        $pm = Role::firstOrCreate(['name' => 'Project Manager', 'guard_name' => 'web']);
        $dev = Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
        $devops = Role::firstOrCreate(['name' => 'DevOps', 'guard_name' => 'web']);

        $superAdmin->syncPermissions($permissions);

        $pm->syncPermissions([
            'workspace.dashboard.view',
            'workspace.kanban-project.view',
            'workspace.kanban-project.manage',
            'workspace.kanban-task.view',
            'workspace.kanban-task.manage',
            'workspace.calendar-timeline.view',
            'workspace.teams.view',
            'workspace.sla.view',
            'workspace.board.view',
            'workspace.messages.view',
            'workspace.category-status.view',
            'workspace.documentation.view',
            'workspace.documentation.manage',
            'setting.account.manage',
        ]);

        $dev->syncPermissions([
            'workspace.dashboard.view',
            'workspace.kanban-project.view',
            'workspace.kanban-task.view',
            'workspace.kanban-task.manage',
            'workspace.calendar-timeline.view',
            'workspace.board.view',
            'workspace.messages.view',
            'workspace.category-status.view',
            'workspace.documentation.view',
            'setting.account.manage',
        ]);

        $devops->syncPermissions([
            'workspace.dashboard.view',
            'monitoring.dashboard.view',
            'monitoring.servers.view',
            'monitoring.traffic.view',
            'monitoring.database.view',
            'monitoring.domains.view',
            'setting.account.manage',
        ]);
    }
}
