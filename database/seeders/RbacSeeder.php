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
            // Workspace App (format: workspace.<module>.<fiture>)
            'workspace.dashboard.view',
            'workspace.kanban-project.view',
            'workspace.kanban-project.create',
            'workspace.kanban-project.update',
            'workspace.kanban-project.delete',
            'workspace.kanban-task.view',
            'workspace.kanban-task.create',
            'workspace.kanban-task.update',
            'workspace.kanban-task.delete',
            'workspace.calendar-timeline.view',
            'workspace.calendar-timeline.manage',
            'workspace.teams.view',
            'workspace.teams.manage',
            'workspace.sla.view',
            'workspace.sla.manage',
            'workspace.board.view',
            'workspace.board.manage',
            'workspace.messages.view',
            'workspace.messages.send',
            'workspace.category-status.view',
            'workspace.category-status.manage',
            'workspace.setting.view',
            'workspace.setting.manage',

            // Workspace Documentation
            'workspace.documentation.brd.view',
            'workspace.documentation.brd.manage',
            'workspace.documentation.fsd.view',
            'workspace.documentation.fsd.manage',
            'workspace.documentation.prd.view',
            'workspace.documentation.prd.manage',
            'workspace.documentation.erd.view',
            'workspace.documentation.erd.manage',
            'workspace.documentation.blueprints.view',
            'workspace.documentation.blueprints.manage',
            'workspace.documentation.tracking-version.view',
            'workspace.documentation.tracking-version.manage',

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
            'workspace.kanban-project.create',
            'workspace.kanban-project.update',
            'workspace.kanban-project.delete',
            'workspace.kanban-task.view',
            'workspace.kanban-task.create',
            'workspace.kanban-task.update',
            'workspace.kanban-task.delete',
            'workspace.calendar-timeline.view',
            'workspace.calendar-timeline.manage',
            'workspace.teams.view',
            'workspace.teams.manage',
            'workspace.sla.view',
            'workspace.sla.manage',
            'workspace.board.view',
            'workspace.board.manage',
            'workspace.messages.view',
            'workspace.messages.send',
            'workspace.category-status.view',
            'workspace.category-status.manage',
            'workspace.documentation.brd.view',
            'workspace.documentation.brd.manage',
            'workspace.documentation.fsd.view',
            'workspace.documentation.fsd.manage',
            'workspace.documentation.prd.view',
            'workspace.documentation.prd.manage',
            'workspace.documentation.erd.view',
            'workspace.documentation.erd.manage',
            'workspace.documentation.blueprints.view',
            'workspace.documentation.blueprints.manage',
            'workspace.documentation.tracking-version.view',
            'workspace.documentation.tracking-version.manage',
            'setting.account.manage',
        ]);

        $dev->syncPermissions([
            'workspace.dashboard.view',
            'workspace.kanban-project.view',
            'workspace.kanban-task.view',
            'workspace.kanban-task.create',
            'workspace.kanban-task.update',
            'workspace.calendar-timeline.view',
            'workspace.board.view',
            'workspace.messages.view',
            'workspace.messages.send',
            'workspace.category-status.view',
            'workspace.documentation.brd.view',
            'workspace.documentation.fsd.view',
            'workspace.documentation.prd.view',
            'workspace.documentation.erd.view',
            'workspace.documentation.blueprints.view',
            'workspace.documentation.tracking-version.view',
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
