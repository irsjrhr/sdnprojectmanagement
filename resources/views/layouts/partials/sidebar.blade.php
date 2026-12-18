@php
$currentModule = strtolower($currentModule ?? 'workspace');
$currentPage = strtolower($currentPage ?? '');

$railMenu = [
[
'title' => 'Master',
'url' => route('master.dashboard'),
'icon' => 'fa-regular fa-compass fs-5',
'key' => 'master',
'active' => $currentModule === 'master',
],
[
'title' => 'Workspace',
'url' => route('workspace.kanban-project'),
'icon' => 'fa-solid fa-layer-group fs-5',
'key' => 'workspace',
'active' => $currentModule === 'workspace',
],
[
'title' => 'Monitoring',
'url' => route('monitoring.dashboard'),
'icon' => 'fa-solid fa-sliders fs-5',
'key' => 'monitoring',
'active' => $currentModule === 'monitoring',
],
];

$railBottomMenu = [
'title' => 'Settings',
'url' => route('setting.general'),
'icon' => 'fa-solid fa-gear fs-5',
'key' => 'setting',
'active' => $currentModule === 'setting',
];

switch ($currentModule) {
case 'master':
$sidebarMenu = [
'header' => [
'title' => 'Master Admin',
'subtitle' => 'System Control & Management',
],
'sections' => [

[
'section_title' => 'MASTER DATA',
'add_button' => false,
'items' => [
[
'title' => 'Dashboard',
'url' => route('master.dashboard'),
'icon' => 'fa-solid fa-dashboard',
'active' => in_array($currentPage, ['master-dashboard', 'dashboard']),
'permission' => 'master.dashboard.view',
],
],
],

[
'section_title' => 'RBAC Management',
'add_button' => false,
'items' => [

[
'title' => 'Role Management',
'url' => route('master.role'),
'icon' => 'fa-solid fa-user-shield',
'active' => in_array($currentPage, ['master-role', 'role']),
'permission' => 'master.role.view',
],
[
'title' => 'Permission',
'url' => route('master.permission'),
'icon' => 'fa-solid fa-key',
'active' => in_array($currentPage, ['master-permission', 'permission']),
'permission' => 'master.permission.view',
],
[
'title' => 'Module Management',
'url' => route('master.module'),
'icon' => 'fa-solid fa-cubes',
'active' => in_array($currentPage, ['master-module', 'module']),
'permission' => 'master.module.view',
],
[
'title' => 'App Management',
'url' => route('master.app'),
'icon' => 'fa-solid fa-layer-group',
'active' => in_array($currentPage, ['master-app', 'app']),
'permission' => 'master.app.view',
],
[
'title' => 'Users List',
'url' => route('master.users'),
'icon' => 'fa-solid fa-users-gear',
'active' => in_array($currentPage, ['master-users', 'users']),
'permission' => 'master.users.view',
],
[
'title' => 'Active Auth Matrix',
'url' => route('master.active-authorization'),
'icon' => 'fa-solid fa-table-cells',
'active' => in_array($currentPage, ['master-active-authorization', 'active-authorization']),
'permission' => 'master.active-authorization.view',
],
],
],
[
'section_title' => 'Project RBAC',
'items' => [
[
'title' => 'Project Role',
'url' => route('master.project-role'),
'icon' => 'fa-solid fa-user-shield',
'active' => in_array($currentPage, ['master-project-role', 'project-role']),
'permission' => 'master.project-role.view',
],
[
'title' => 'Project Module',
'url' => route('master.project-module'),
'icon' => 'fa-solid fa-cubes',
'active' => in_array($currentPage, ['master-project-module', 'project-module']),
'permission' => 'master.project-module.view',
],
[
'title' => 'Project Permission',
'url' => route('master.project-permission'),
'icon' => 'fa-solid fa-key',
'active' => in_array($currentPage, ['master-project-permission', 'project-permission']),
'permission' => 'master.project-permission.view',
],
[
'title' => 'Project Auth Matrix',
'url' => route('master.project-active-authorization'),
'icon' => 'fa-solid fa-diagram-project',
'active' => in_array($currentPage, ['master-project-active-authorization', 'project-active-authorization']),
'permission' => 'master.project-active-authorization.view',
],
],
],
[
'section_title' => 'Master Workspace',
'items' => [
[
'title' => 'Master SLA Tier',
'url' => route('master.sla-tier'),
'icon' => 'fa-solid fa-stopwatch-20',
'active' => in_array($currentPage, ['master-sla-tier', 'sla-tier']),
'permission' => 'master.sla-tier.view',
],
],
],
],
];
break;

case 'monitoring':
$sidebarMenu = [
'header' => [
'title' => 'Project Monitoring',
'subtitle' => 'Live Telemetry & Production',
],
'sections' => [
[
'section_title' => 'Live Infrastructure',
'add_button' => false,
'items' => [
[
'title' => 'Monitoring Overview',
'url' => route('monitoring.dashboard'),
'icon' => 'fa-solid fa-gauge-high',
'active' => in_array($currentPage, ['monitoring-dashboard', 'dashboard', 'overview']),
],
[
'title' => 'Server & Specs',
'url' => route('monitoring.servers'),
'icon' => 'fa-solid fa-server',
'active' => in_array($currentPage, ['monitoring-servers', 'servers']),
],
[
'title' => 'Traffic & Network',
'url' => route('monitoring.traffic'),
'icon' => 'fa-solid fa-chart-line',
'active' => in_array($currentPage, ['monitoring-traffic', 'traffic']),
],
],
],
[
'section_title' => 'Database & Domains',
'add_button' => false,
'items' => [
[
'title' => 'Production Tables',
'url' => '#',
'icon' => 'fa-solid fa-database',
'has_submenu' => true,
'open' => in_array($currentPage, ['monitoring-database', 'database', 'monitoring-database-dashboard', 'monitoring-database-connections', 'monitoring-database-sources', 'monitoring-database-sp-templates']),
'active' => in_array($currentPage, ['monitoring-database', 'database', 'monitoring-database-dashboard', 'monitoring-database-connections', 'monitoring-database-sources', 'monitoring-database-sp-templates']),
'submenu' => [
[
'title' => 'Monitoring Dashboard',
'url' => route('monitoring.database.dashboard'),
'icon' => 'fa-solid fa-chart-pie fs-7 text-primary',
'active' => in_array($currentPage, ['monitoring-database', 'database', 'monitoring-database-dashboard']),
'permission' => 'monitoring.database.view',
],
[
'title' => 'Konfig Koneksi',
'url' => route('monitoring.database.connections'),
'icon' => 'fa-solid fa-server fs-7 text-info',
'active' => $currentPage === 'monitoring-database-connections',
'permission' => 'monitoring.database.view',
],
[
'title' => 'Konfig Database',
'url' => route('monitoring.database.sources'),
'icon' => 'fa-solid fa-database fs-7 text-success',
'active' => $currentPage === 'monitoring-database-sources',
'permission' => 'monitoring.database.view',
],
[
'title' => 'Konfig SP',
'url' => route('monitoring.database.sp-templates'),
'icon' => 'fa-solid fa-code fs-7 text-warning',
'active' => $currentPage === 'monitoring-database-sp-templates',
'permission' => 'monitoring.database.view',
],
],
],
[
'title' => 'Domains & SSL',
'url' => route('monitoring.domains'),
'icon' => 'fa-solid fa-globe',
'active' => in_array($currentPage, ['monitoring-domains', 'domains']),
'permission' => 'monitoring.domains.view',
],
],
],
[
'section_title' => 'System & Audit Logs',
'add_button' => false,
'items' => [
[
'title' => 'Log Model',
'url' => route('monitoring.logs.models'),
'icon' => 'fa-solid fa-cubes-stacked',
'active' => $currentPage === 'monitoring-logs-models',
'permission' => 'monitoring.logs.models.view',
],
[
'title' => 'Log Services',
'url' => route('monitoring.logs.services'),
'icon' => 'fa-solid fa-gears',
'active' => $currentPage === 'monitoring-logs-services',
'permission' => 'monitoring.logs.services.view',
],
[
'title' => 'Log Login',
'url' => route('monitoring.logs.logins'),
'icon' => 'fa-solid fa-right-to-bracket',
'active' => $currentPage === 'monitoring-logs-logins',
'permission' => 'monitoring.logs.logins.view',
],
],
],
],
];
break;

case 'setting':
case 'settings':
$sidebarMenu = [
'header' => [
'title' => 'Master Settings',
'subtitle' => 'Global Workspace Configuration',
],
'sections' => [
[
'section_title' => 'Personal Account',
'add_button' => false,
'items' => [
[
'title' => 'Account Information',
'url' => route('setting.account'),
'icon' => 'fa-regular fa-id-badge',
'active' => in_array($currentPage, ['setting-account', 'account']),
],
[
'title' => 'Account Security',
'url' => route('setting.account-security'),
'icon' => 'fa-solid fa-user-shield',
'active' => in_array($currentPage, ['setting-account-security', 'account-security']),
],
],
],
[
'section_title' => 'General Settings',
'add_button' => false,
'items' => [
[
'title' => 'Workspace & Branding',
'url' => route('setting.general'),
'icon' => 'fa-solid fa-sliders',
'active' => in_array($currentPage, ['setting-general', 'general']),
],
[
'title' => 'Kanban & Workflows',
'url' => route('setting.kanban'),
'icon' => 'fa-solid fa-table-columns',
'active' => in_array($currentPage, ['setting-kanban', 'kanban']),
],
],
],
[
'section_title' => 'Communication & Alerts',
'add_button' => false,
'items' => [
[
'title' => 'Notifications & Webhooks',
'url' => route('setting.notifications'),
'icon' => 'fa-solid fa-bell',
'active' => in_array($currentPage, ['setting-notifications', 'notifications']),
],
[
'title' => 'Integrations & API',
'url' => route('setting.integrations'),
'icon' => 'fa-solid fa-plug',
'active' => in_array($currentPage, ['setting-integrations', 'integrations']),
],
],
],
[
'section_title' => 'Security & Governance',
'add_button' => false,
'items' => [
[
'title' => 'Security & Governance',
'url' => route('setting.security'),
'icon' => 'fa-solid fa-shield-halved',
'active' => in_array($currentPage, ['setting-security', 'security']),
],
],
],
],
];
break;

case 'workspace':
default:
$isDocActive = in_array($currentPage, ['brd', 'fsd', 'erd', 'prd', 'blueprints', 'documentation', 'tracking-version', 'version-tracking', 'document-templates']);
$isKanbanTaskActive = in_array($currentPage, ['kanban', 'kanban-task', 'project-company', 'project-middleware', 'project-landing']);
$statusFilter = request()->query('status');

$sidebarMenu = [
'header' => [
'title' => 'Team Workspace',
'subtitle' => 'Syncboard.Company',
],
'sections' => [
[
'section_title' => 'Navigate Project',
'add_button' => true,
'items' => [
[
'title' => 'Dashboard',
'url' => route('workspace.dashboard'),
'icon' => 'fa-solid fa-chart-pie',
'permission' => 'workspace.dashboard.view',
'active' => $currentPage === 'dashboard',
],
[
'title' => 'Kanban Project',
'url' => route('workspace.kanban-project'),
'icon' => 'fa-solid fa-layer-group',
'permission' => 'workspace.kanban-project.view',
'active' => in_array($currentPage, ['kanban-project', 'kanban-master']),
],
[
'title' => 'Kanban Task',
'url' => '#',
'icon' => 'fa-solid fa-table-columns',
'permission' => 'workspace.kanban-task.view',
'has_submenu' => true,
'open' => $isKanbanTaskActive,
'active' => $isKanbanTaskActive,
'submenu' => (function () use ($currentPage) {
    $items = [
        [
            'title' => 'All Tasks',
            'url' => route('workspace.kanban-task'),
            'badge_class' => 'badge-ecommerce',
            'badge_icon' => 'fa-solid fa-layer-group',
            'active' => $currentPage === 'kanban-task' && ! request()->filled('project_id'),
        ],
    ];

    try {
        $accessibleIds = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class)
            ->getAccessibleProjectIds(auth()->user());

        $sidebarProjects = \App\Models\WorkspaceProject::when($accessibleIds !== null, fn ($q) => $q->whereIn('id', $accessibleIds ?: [0]))
            ->orderBy('title')
            ->get(['id', 'title', 'badge_class', 'icon']);
        foreach ($sidebarProjects as $prj) {
            $items[] = [
                'title' => $prj->title,
                'url' => route('workspace.kanban-task', ['project_id' => $prj->id]),
                'badge_class' => $prj->badge_class ?: 'badge-company',
                'badge_icon' => $prj->icon ?: 'fa-solid fa-folder-open',
                'active' => $currentPage === 'kanban-task' && (string) request()->query('project_id') === (string) $prj->id,
            ];
        }
    } catch (\Throwable $e) {
        // Abaikan jika tabel workspace_projects belum dibuat di SQL Server
    }

    return $items;
})(),
],
[
'title' => 'Calendar & Timeline',
'url' => route('workspace.calendar-timeline'),
'icon' => 'fa-solid fa-calendar-days',
'permission' => 'workspace.calendar-timeline.view',
'active' => in_array($currentPage, ['calendar-timeline', 'timeline', 'calendar']),
],
[
'title' => 'Documentation',
'url' => '#',
'icon' => 'fa-solid fa-book-bookmark',
'has_submenu' => true,
'open' => $isDocActive,
'active' => $isDocActive,
'submenu' => [
[
'title' => 'BRD',
'url' => route('workspace.documentation.brd'),
'icon' => 'fa-solid fa-file-invoice fs-7 text-primary',
'permission' => 'workspace.documentation.brd.view',
'active' => $currentPage === 'brd',
],
[
'title' => 'FSD',
'url' => route('workspace.documentation.fsd'),
'icon' => 'fa-solid fa-file-code fs-7 text-success',
'permission' => 'workspace.documentation.fsd.view',
'active' => $currentPage === 'fsd',
],
[
'title' => 'PRD',
'url' => route('workspace.documentation.prd'),
'icon' => 'fa-solid fa-rectangle-list fs-7 text-info',
'permission' => 'workspace.documentation.prd.view',
'active' => $currentPage === 'prd',
],
[
'title' => 'ERD',
'url' => route('workspace.documentation.erd'),
'icon' => 'fa-solid fa-diagram-project fs-7 text-warning',
'permission' => 'workspace.documentation.erd.view',
'active' => $currentPage === 'erd',
],
[
'title' => 'Blueprints',
'url' => route('workspace.documentation.blueprints'),
'icon' => 'fa-solid fa-cubes-stacked fs-7 text-danger',
'permission' => 'workspace.documentation.blueprints.view',
'active' => $currentPage === 'blueprints',
],
[
'title' => 'Tracking Version',
'url' => route('workspace.documentation.tracking-version'),
'icon' => 'fa-solid fa-code-compare fs-7 text-primary',
'permission' => 'workspace.documentation.tracking-version.view',
'active' => in_array($currentPage, ['tracking-version', 'version-tracking']),
],
[
'title' => 'Document Templates',
'url' => route('workspace.documentation.document-templates'),
'icon' => 'fa-solid fa-wand-magic-sparkles fs-7 text-success',
'permission' => 'workspace.documentation.templates.view',
'active' => $currentPage === 'document-templates',
],
],
],
[
'title' => 'Teams',
'url' => route('workspace.teams'),
'icon' => 'fa-solid fa-user-group',
'permission' => 'workspace.teams.view',
'active' => $currentPage === 'teams',
],
[
'title' => 'SLA Tracking',
'url' => route('workspace.sla'),
'icon' => 'fa-solid fa-stopwatch-20',
'permission' => 'workspace.sla.view',
'active' => in_array($currentPage, ['sla', 'sla-tracking', 'sla-management']),
],
[
'title' => 'Whiteboard Studio',
'url' => route('workspace.board'),
'icon' => 'fa-solid fa-chalkboard-user',
'permission' => 'workspace.board.view',
'active' => in_array($currentPage, ['board', 'whiteboard', 'sketch']),
],
],
],
],
'categories' => (function () use ($currentPage, $statusFilter) {
    $counts = [];
    try {
        $accessibleIds = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class)
            ->getAccessibleProjectIds(auth()->user());

        $counts = \App\Models\WorkspaceTask::selectRaw('status, COUNT(*) as total')
            ->when($accessibleIds !== null, fn ($q) => $q->whereIn('project_id', $accessibleIds ?: [0]))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    } catch (\Throwable $e) {
        $counts = [];
    }

    return [
        ['name' => 'To Do', 'dot_class' => 'dot-todo', 'count' => (int) ($counts['todo'] ?? 0), 'filter' => 'todo', 'url' => route('workspace.category-status', ['status' => 'todo']), 'active' => ($currentPage === 'category-todo' || ($currentPage === 'category-status' && $statusFilter === 'todo'))],
        ['name' => 'In Progress', 'dot_class' => 'dot-progress', 'count' => (int) ($counts['in-progress'] ?? 0), 'filter' => 'in-progress', 'url' => route('workspace.category-status', ['status' => 'in-progress']), 'active' => ($currentPage === 'category-in-progress' || ($currentPage === 'category-status' && $statusFilter === 'in-progress'))],
        ['name' => 'Review', 'dot_class' => 'dot-review', 'count' => (int) ($counts['review'] ?? 0), 'filter' => 'review', 'url' => route('workspace.category-status', ['status' => 'review']), 'active' => ($currentPage === 'category-review' || ($currentPage === 'category-status' && $statusFilter === 'review'))],
        ['name' => 'Completed', 'dot_class' => 'dot-complete', 'count' => (int) ($counts['completed'] ?? 0), 'filter' => 'completed', 'url' => route('workspace.category-status', ['status' => 'completed']), 'active' => ($currentPage === 'category-completed' || ($currentPage === 'category-status' && $statusFilter === 'completed'))],
    ];
})(),
'messages' => (function () {
    $items = [];
    try {
        $currentUserId = auth()->id();
        $members = \App\Models\WorkspaceProjectModelHasRole::with('user:id,name,email')
            ->where('model_type', \App\Models\User::class)
            ->when($currentUserId, fn ($q) => $q->where('model_id', '!=', $currentUserId))
            ->orderByDesc('id')
            ->get()
            ->unique('model_id')
            ->take(5);

        foreach ($members as $m) {
            if (! $m->user) {
                continue;
            }
            $items[] = [
                'id' => $m->user->id,
                'name' => $m->user->name,
                'role' => $m->project_role ?: ($m->user->email ?: 'Team Member'),
                'status' => in_array($m->availability_status, ['online', 'busy', 'offline'], true) ? $m->availability_status : 'online',
                'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($m->user->name) . '&background=eef2ff&color=4f46e5&bold=true',
                'url' => route('workspace.messages', ['peer_id' => $m->user->id]),
            ];
        }

        if (empty($items)) {
            $users = \App\Models\User::when($currentUserId, fn ($q) => $q->where('id', '!=', $currentUserId))
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'email']);

            foreach ($users as $u) {
                $items[] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->email ?: 'Workspace User',
                    'status' => 'online',
                    'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($u->name) . '&background=eef2ff&color=4f46e5&bold=true',
                    'url' => route('workspace.messages', ['peer_id' => $u->id]),
                ];
            }
        }
    } catch (\Throwable $e) {
        $items = [];
    }

    return $items;
})(),
];
break;
}
@endphp

<!-- 1. Primary Far-Left Icon Rail Navigation -->
<aside class="sidebar-rail d-flex flex-column align-items-center justify-content-between py-3" id="sidebarRail">
    <div class="rail-top d-flex flex-column align-items-center gap-3 w-100">
        <!-- Brand Logo Icon Top -->
        <a href="{{ route('workspace.kanban-project') }}" class="rail-brand-icon d-flex align-items-center justify-content-center rounded-3 shadow-sm mb-1 text-decoration-none overflow-hidden" title="Syncboard App">
            <img src="{{ asset('assets/img/sdn.png') }}" alt="SDN Logo" class="w-100 h-100 object-fit-contain p-1" onerror="this.onerror=null; this.src='https://cdn-icons-png.flaticon.com/512/906/906338.png';">
        </a>

        <!-- Main Navigation Module Icons -->
        <nav class="rail-nav d-flex flex-column align-items-center gap-2 w-100 px-2">
            @foreach ($railMenu as $item)
            <a href="{{ $item['url'] }}"
                class="rail-item rounded-3 d-flex align-items-center justify-content-center {{ $item['active'] ? 'active' : '' }}"
                data-bs-toggle="tooltip"
                data-bs-placement="right"
                title="{{ $item['title'] }}">
                <i class="{{ $item['icon'] }}"></i>
            </a>
            @endforeach
        </nav>
    </div>

    <!-- Bottom Settings Icon Button -->
    <div class="rail-bottom d-flex flex-column align-items-center gap-2 w-100 px-2">
        <a href="{{ $railBottomMenu['url'] }}"
            class="rail-item rounded-3 d-flex align-items-center justify-content-center {{ $railBottomMenu['active'] ? 'active' : '' }}"
            id="btnRailSettings"
            data-bs-toggle="tooltip"
            data-bs-placement="right"
            title="{{ $railBottomMenu['title'] }}">
            <i class="{{ $railBottomMenu['icon'] }}"></i>
        </a>
    </div>
</aside>

<!-- 2. Secondary Panel Sidebar Navigation -->
<aside class="sidebar bg-white border-end d-flex flex-column" id="nav_project_sidebar">
    @if (isset($sidebarMenu['header']))
    <div class="sidebar-header p-3 border-bottom">
        <div class="dropdown">
            <div class="workspace-selector d-flex align-items-center justify-content-between p-2 rounded cursor-pointer" id="workspaceDropdownToggle" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="workspace-brand d-flex align-items-center gap-2">
                    <div class="brand-info d-flex flex-column">
                        <span class="workspace-title fw-bold">{{ $sidebarMenu['header']['title'] }}</span>
                        <span class="workspace-sub text-muted">{{ $sidebarMenu['header']['subtitle'] }}</span>
                    </div>
                </div>
                <i class="fa-solid fa-chevron-down dropdown-arrow text-muted fs-8"></i>
            </div>
            <ul class="dropdown-menu w-100 shadow-sm border" aria-labelledby="workspaceDropdownToggle">
                <li>
                    <h6 class="dropdown-header fs-8 text-uppercase">Switch Module</h6>
                </li>
                <li><a class="dropdown-item fs-7 fw-semibold {{ $currentModule === 'workspace' ? 'active' : '' }}" href="{{ route('workspace.kanban-project') }}"><i class="fa-solid fa-layer-group me-2 text-primary"></i> Team Workspace</a></li>
                <li><a class="dropdown-item fs-7 {{ $currentModule === 'master' ? 'active' : '' }}" href="{{ route('master.dashboard') }}"><i class="fa-regular fa-compass me-2 text-muted"></i> Master Management</a></li>
                <li><a class="dropdown-item fs-7 {{ $currentModule === 'monitoring' ? 'active' : '' }}" href="{{ route('monitoring.dashboard') }}"><i class="fa-solid fa-sliders me-2 text-muted"></i> Project Monitoring</a></li>
                <li><a class="dropdown-item fs-7 {{ $currentModule === 'setting' ? 'active' : '' }}" href="{{ route('setting.general') }}"><i class="fa-solid fa-gear me-2 text-muted"></i> Master Settings</a></li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item fs-7 text-primary" href="#"><i class="fa-solid fa-plus me-2"></i> Create Workspace</a></li>
            </ul>
        </div>
    </div>
    @endif

    <div class="sidebar-scrollable flex-grow-1 p-3 overflow-y-auto">
        @if (!empty($sidebarMenu['sections']))
        @foreach ($sidebarMenu['sections'] as $secIndex => $sec)
        <div class="sidebar-section mb-4">
            <div class="section-header d-flex align-items-center justify-content-between px-1 mb-2">
                <span class="section-title text-uppercase fw-bold text-muted fs-8">{{ $sec['section_title'] }}</span>
                @if (!empty($sec['add_button']))
                <button class="btn btn-sm btn-icon-xs text-muted p-0 border-0" title="Add Item" id="btnAddSectionItem_{{ $secIndex }}">
                    <i class="fa-solid fa-plus fs-7"></i>
                </button>
                @endif
            </div>

            @php
                $canAppPerm = static function (?string $perm): bool {
                    if (! $perm) {
                        return true;
                    }
                    $u = auth()->user();
                    return $u && ($u->hasRole('super admin') || $u->can($perm));
                };
            @endphp
            <ul class="nav flex-column nav-list">
                @foreach ($sec['items'] as $item)
                @continue(! $canAppPerm($item['permission'] ?? null))
                @if (!empty($item['has_submenu']))
                @php
                    $visibleSubmenu = array_values(array_filter($item['submenu'] ?? [], fn ($s) => $canAppPerm($s['permission'] ?? null)));
                @endphp
                @continue(empty($visibleSubmenu))
                <li class="nav-item has-submenu {{ !empty($item['open']) ? 'open' : '' }}">
                    <a href="#"
                        class="nav-link d-flex align-items-center justify-content-between px-2.5 py-2 rounded {{ !empty($item['active']) ? 'text-dark fw-semibold active' : 'text-secondary' }}"
                        onclick="event.preventDefault(); event.stopPropagation(); this.closest('.has-submenu').classList.toggle('open');">
                        <span class="d-flex align-items-center gap-3">
                            <i class="{{ $item['icon'] }} icon"></i>
                            <span class="nav-text">{{ $item['title'] }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-down submenu-arrow fs-8 text-muted"></i>
                    </a>
                    <ul class="submenu list-unstyled ps-4 my-1">
                        @foreach ($visibleSubmenu as $sub)
                        <li class="py-1">
                            <a href="{{ $sub['url'] }}"
                                class="submenu-link {{ !empty($sub['view']) ? 'nav-view-link' : '' }} d-flex align-items-center gap-2 px-2 py-1.5 {{ !empty($sub['active']) ? 'active text-dark fw-bold' : 'text-secondary' }} text-decoration-none rounded fs-7"
                                @if (!empty($sub['view'])) data-view="{{ $sub['view'] }}" @endif
                                @if (!empty($sub['subview'])) data-subview="{{ $sub['subview'] }}" @endif>
                                @if (!empty($sub['badge_class']))
                                <span class="badge-icon-sm {{ $sub['badge_class'] }}"><i class="{{ $sub['badge_icon'] ?? 'fa-solid fa-folder' }}"></i></span>
                                @elseif (!empty($sub['icon']))
                                <i class="{{ $sub['icon'] }} text-center" style="width: 16px;"></i>
                                @else
                                <i class="fa-regular fa-circle-dot fs-9 text-muted opacity-75 text-center" style="width: 16px;"></i>
                                @endif
                                <span>{{ $sub['title'] }}</span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </li>
                @else
                <li class="nav-item">
                    <a href="{{ $item['url'] }}"
                        class="nav-link {{ !empty($item['view']) ? 'nav-view-link' : '' }} d-flex align-items-center gap-3 px-2.5 py-2 rounded {{ !empty($item['active']) ? 'active text-dark fw-semibold' : 'text-secondary' }}"
                        @if (!empty($item['view'])) data-view="{{ $item['view'] }}" @endif>
                        <i class="{{ $item['icon'] }} icon"></i>
                        <span class="nav-text">{{ $item['title'] }}</span>
                    </a>
                </li>
                @endif
                @endforeach
            </ul>
        </div>
        @endforeach
        @endif

        @if (!empty($sidebarMenu['categories']) && (auth()->user()?->hasRole('super admin') || auth()->user()?->can('workspace.category-status.view')))
        <div class="sidebar-section mb-4">
            <div class="section-header px-1 mb-2 d-flex align-items-center justify-content-between">
                <span class="section-title text-uppercase fw-bold text-muted fs-8">Categories</span>
                <a href="{{ route('workspace.category-status', ['status' => 'all']) }}" class="fs-8 text-decoration-none text-muted" title="View All Category Statuses">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </div>
            <ul class="list-unstyled category-list d-flex flex-column gap-1 mb-0">
                @foreach ($sidebarMenu['categories'] as $cat)
                <li>
                    <a href="{{ $cat['url'] }}"
                        class="category-item d-flex align-items-center px-2.5 py-1.5 rounded text-decoration-none {{ !empty($cat['active']) ? 'bg-light text-dark fw-bold border' : '' }}"
                        data-filter-status="{{ $cat['filter'] }}">
                        <span class="dot {{ $cat['dot_class'] }} me-2"></span>
                        <span class="category-name flex-grow-1 fs-7 fw-medium {{ !empty($cat['active']) ? 'text-dark fw-bold' : 'text-secondary' }}">{{ $cat['name'] }}</span>
                        <span class="category-count badge rounded-pill bg-light text-dark fs-8 border">{{ $cat['count'] }}</span>
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        @if (!empty($sidebarMenu['messages']) && (auth()->user()?->hasRole('super admin') || auth()->user()?->can('workspace.messages.view')))
        <div class="sidebar-section mb-2">
            <div class="section-header px-1 mb-2 d-flex align-items-center justify-content-between">
                <span class="section-title text-uppercase fw-bold text-muted fs-8">Message</span>
                <a href="{{ route('workspace.messages') }}" class="fs-8 text-decoration-none text-muted" title="Open Team Messages Hub">
                    <i class="fa-solid fa-comments"></i>
                </a>
            </div>
            <ul class="list-unstyled team-list d-flex flex-column gap-1 mb-0">
                @foreach ($sidebarMenu['messages'] as $msg)
                <li>
                    <a href="{{ $msg['url'] }}"
                        class="team-item d-flex align-items-center gap-2.5 px-2.5 py-1.5 rounded text-decoration-none">
                        <div class="user-avatar-wrap position-relative">
                            <img src="{{ $msg['avatar'] }}" alt="{{ $msg['name'] }}" class="avatar-sm rounded-circle">
                            <span class="status-indicator {{ $msg['status'] }}"></span>
                        </div>
                        <div class="team-info d-flex flex-column">
                            <span class="team-name fw-semibold fs-7 text-dark">{{ $msg['name'] }}</span>
                            <span class="team-role text-muted fs-8">{{ $msg['role'] }}</span>
                        </div>
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
</aside>