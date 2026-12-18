<?php

namespace App\Providers;

use App\Models\App;
use App\Models\Module;
use App\Models\MonitoringDatabase;
use App\Models\MonitoringDatabaseServer;
use App\Models\MonitoringDatabaseSource;
use App\Models\MonitoringDatabaseSpTemplate;
use App\Models\MonitoringDatabaseType;
use App\Models\MonitoringDomain;
use App\Models\MonitoringServer;
use App\Models\MonitoringTrafficEndpoint;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceBoard;
use App\Models\WorkspaceBoardLink;
use App\Models\WorkspaceCmsTemplate;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentComment;
use App\Models\WorkspaceDocumentTemplate;
use App\Models\WorkspaceDocumentType;
use App\Models\WorkspaceDocumentTypeHasTemplate;
use App\Models\WorkspaceDocumentVersion;
use App\Models\WorkspaceMessage;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectGithubConfig;
use App\Models\WorkspaceProjectModelHasRole;
use App\Models\WorkspaceProjectModule;
use App\Models\WorkspaceProjectPermission;
use App\Models\WorkspaceProjectRole;
use App\Models\WorkspaceSetting;
use App\Models\WorkspaceSlaPolicy;
use App\Models\WorkspaceSlaTier;
use App\Models\WorkspaceTask;
use App\Observers\AppObserver;
use App\Observers\ModuleObserver;
use App\Observers\MonitoringDatabaseObserver;
use App\Observers\MonitoringDatabaseServerObserver;
use App\Observers\MonitoringDatabaseSourceObserver;
use App\Observers\MonitoringDatabaseSpTemplateObserver;
use App\Observers\MonitoringDatabaseTypeObserver;
use App\Observers\MonitoringDomainObserver;
use App\Observers\MonitoringServerObserver;
use App\Observers\MonitoringTrafficEndpointObserver;
use App\Observers\PermissionObserver;
use App\Observers\RoleObserver;
use App\Observers\UserObserver;
use App\Observers\WorkspaceBoardLinkObserver;
use App\Observers\WorkspaceBoardObserver;
use App\Observers\WorkspaceCmsTemplateObserver;
use App\Observers\WorkspaceDocumentObserver;
use App\Observers\WorkspaceDocumentCommentObserver;
use App\Observers\WorkspaceDocumentTemplateObserver;
use App\Observers\WorkspaceDocumentTypeHasTemplateObserver;
use App\Observers\WorkspaceDocumentTypeObserver;
use App\Observers\WorkspaceDocumentVersionObserver;
use App\Observers\WorkspaceMessageObserver;
use App\Observers\WorkspaceProjectModelHasRoleObserver;
use App\Observers\WorkspaceProjectModuleObserver;
use App\Observers\WorkspaceProjectObserver;
use App\Observers\WorkspaceProjectGithubConfigObserver;
use App\Observers\WorkspaceProjectPermissionObserver;
use App\Observers\WorkspaceProjectRoleObserver;
use App\Observers\WorkspaceSettingObserver;
use App\Observers\WorkspaceSlaPolicyObserver;
use App\Observers\WorkspaceSlaTierObserver;
use App\Observers\WorkspaceTaskObserver;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Daftarkan Observer wajib per Model untuk pencatatan CRUD ke log_models
        App::observe(AppObserver::class);
        User::observe(UserObserver::class);
        Role::observe(RoleObserver::class);
        Permission::observe(PermissionObserver::class);
        Module::observe(ModuleObserver::class);

        // Workspace Fase 2 Observers
        WorkspaceProject::observe(WorkspaceProjectObserver::class);
        WorkspaceProjectGithubConfig::observe(WorkspaceProjectGithubConfigObserver::class);
        WorkspaceProjectModelHasRole::observe(WorkspaceProjectModelHasRoleObserver::class);
        WorkspaceProjectRole::observe(WorkspaceProjectRoleObserver::class);
        WorkspaceProjectModule::observe(WorkspaceProjectModuleObserver::class);
        WorkspaceProjectPermission::observe(WorkspaceProjectPermissionObserver::class);
        WorkspaceTask::observe(WorkspaceTaskObserver::class);
        WorkspaceSlaTier::observe(WorkspaceSlaTierObserver::class);
        WorkspaceSlaPolicy::observe(WorkspaceSlaPolicyObserver::class);
        WorkspaceBoard::observe(WorkspaceBoardObserver::class);
        WorkspaceBoardLink::observe(WorkspaceBoardLinkObserver::class);
        WorkspaceMessage::observe(WorkspaceMessageObserver::class);
        WorkspaceDocument::observe(WorkspaceDocumentObserver::class);
        WorkspaceDocumentType::observe(WorkspaceDocumentTypeObserver::class);
        WorkspaceCmsTemplate::observe(WorkspaceCmsTemplateObserver::class);
        WorkspaceDocumentTypeHasTemplate::observe(WorkspaceDocumentTypeHasTemplateObserver::class);
        WorkspaceDocumentComment::observe(WorkspaceDocumentCommentObserver::class);
        WorkspaceDocumentTemplate::observe(WorkspaceDocumentTemplateObserver::class);
        WorkspaceDocumentVersion::observe(WorkspaceDocumentVersionObserver::class);
        WorkspaceSetting::observe(WorkspaceSettingObserver::class);

        // App Monitoring Observers
        MonitoringDomain::observe(MonitoringDomainObserver::class);
        MonitoringServer::observe(MonitoringServerObserver::class);
        MonitoringDatabase::observe(MonitoringDatabaseObserver::class);
        MonitoringDatabaseServer::observe(MonitoringDatabaseServerObserver::class);
        MonitoringDatabaseSource::observe(MonitoringDatabaseSourceObserver::class);
        MonitoringDatabaseSpTemplate::observe(MonitoringDatabaseSpTemplateObserver::class);
        MonitoringDatabaseType::observe(MonitoringDatabaseTypeObserver::class);
        MonitoringTrafficEndpoint::observe(MonitoringTrafficEndpointObserver::class);

        // Implicitly grant "super admin" role all permissions (matching sdnportal)
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super admin') ? true : null;
        });

        // Custom Blade directive: @canPermissionInProject('perm'|['perm1','perm2'], $projectId, $requireAll = false)
        Blade::if('canPermissionInProject', function (string|array $permissions, int|string|null $projectId = null, bool $requireAll = false) {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            $pid = (int) ($projectId ?? request()->query('project_id', 0));

            return app(ProjectAuthorizationService::class)->canPermissionInProject($user, $pid, $permissions, $requireAll);
        });
    }
}
