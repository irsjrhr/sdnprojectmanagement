<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceBoardLink;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceMessage;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectGithubConfig;
use App\Models\WorkspaceProjectModelHasRole;
use App\Models\WorkspaceSlaPolicy;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Str;

class ProjectService extends BaseBusinessService
{
    /**
     * Mengambil daftar user untuk dropdown lead project pada filter dan modal.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter project dimuat.', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    /**
     * Mengambil daftar project beserta jumlah task & progress untuk Kanban Project.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $priority = trim((string) $this->getPayloadValue('priority', ''));

        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

        $query = WorkspaceProject::with(['lead', 'members.user'])
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->when($accessibleIds !== null, fn ($q) => $q->whereIn('id', $accessibleIds ?: [0]))
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($priority !== '' && $priority !== 'all') {
            $query->where('priority', $priority);
        }

        $projects = $query->get();

        return ResponseContract::success_ok('Data project dimuat.', [
            'projects' => $projects,
            'grouped' => [
                'todo' => $projects->where('status', 'todo')->values(),
                'in-progress' => $projects->where('status', 'in-progress')->values(),
                'review' => $projects->where('status', 'review')->values(),
                'completed' => $projects->where('status', 'completed')->values(),
            ],
        ]);
    }

    /**
     * Payload Requirements:
     * - title (string)
     * - code (?string)
     * - domain, description, category, status, priority, lead_user_id, start_date, due_date
     */
    public function store(): array
    {
        $title = trim((string) $this->getPayloadValue('title'));
        $rawCode = trim((string) $this->getPayloadValue('code', ''));
        $code = $rawCode !== '' ? strtoupper($rawCode) : 'PRJ-' . strtoupper(Str::random(5));

        $project = WorkspaceProject::create([
            'code' => $code,
            'title' => $title,
            'domain' => $this->getPayloadValue('domain'),
            'description' => $this->getPayloadValue('description'),
            'category' => $this->getPayloadValue('category', 'General'),
            'badge_class' => 'badge-ecommerce',
            'icon' => 'fa-solid fa-folder-open',
            'status' => (string) $this->getPayloadValue('status', 'todo'),
            'progress' => (int) $this->getPayloadValue('progress', 0),
            'priority' => (string) $this->getPayloadValue('priority', 'Normal'),
            'lead_user_id' => $this->getPayloadValue('lead_user_id') ?: null,
            'start_date' => $this->getPayloadValue('start_date') ?: null,
            'due_date' => $this->getPayloadValue('due_date') ?: null,
        ]);

        return ResponseContract::created("Proyek '{$project->title}' berhasil ditambahkan.", $project);
    }

    /**
     * Payload Requirements:
     * - project_id (int)
     * - title, domain, description, category, status, priority, progress, lead_user_id, start_date, due_date
     */
    public function update(): array
    {
        $project = WorkspaceProject::find((int) $this->getPayloadValue('project_id'));

        if (! $project) {
            return ResponseContract::not_found('Proyek tidak ditemukan.');
        }

        $project->update([
            'title' => trim((string) $this->getPayloadValue('title', $project->title)),
            'domain' => $this->getPayloadValue('domain', $project->domain),
            'description' => $this->getPayloadValue('description', $project->description),
            'category' => $this->getPayloadValue('category', $project->category),
            'status' => (string) $this->getPayloadValue('status', $project->status),
            'priority' => (string) $this->getPayloadValue('priority', $project->priority),
            'progress' => (int) $this->getPayloadValue('progress', $project->progress),
            'lead_user_id' => $this->getPayloadValue('lead_user_id') ?: null,
            'start_date' => $this->getPayloadValue('start_date') ?: null,
            'due_date' => $this->getPayloadValue('due_date') ?: null,
        ]);

        return ResponseContract::success_ok("Proyek '{$project->title}' berhasil diperbarui.", $project);
    }

    /**
     * Memperbarui status kolom Kanban proyek (mis. saat pindah kolom).
     */
    public function updateStatus(): array
    {
        $project = WorkspaceProject::find((int) $this->getPayloadValue('project_id'));

        if (! $project) {
            return ResponseContract::not_found('Proyek tidak ditemukan.');
        }

        $status = (string) $this->getPayloadValue('status');
        $project->update([
            'status' => $status,
            'progress' => $status === 'completed' ? 100 : $project->progress,
        ]);

        return ResponseContract::success_ok("Status proyek '{$project->title}' diubah ke {$status}.", $project);
    }

    /**
     * Memperbarui jadwal (start_date, due_date, priority) proyek dari Unified Timeline Scheduler.
     */
    public function updateSchedule(): array
    {
        $project = WorkspaceProject::find((int) $this->getPayloadValue('project_id'));

        if (! $project) {
            return ResponseContract::not_found('Proyek tidak ditemukan.');
        }

        $project->update([
            'priority' => (string) $this->getPayloadValue('priority', $project->priority),
            'start_date' => $this->getPayloadValue('start_date') ?: null,
            'due_date' => $this->getPayloadValue('due_date') ?: null,
        ]);

        return ResponseContract::success_ok("Jadwal proyek '{$project->title}' berhasil diperbarui.", $project);
    }

    /**
     * Menghitung ringkasan dampak relasi (cascade delete & set null) sebelum proyek dihapus.
     */
    public function get_delete_impact(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $project = WorkspaceProject::find($projectId);

        if (! $project) {
            return ResponseContract::not_found('Proyek tidak ditemukan.');
        }

        $taskIds = WorkspaceTask::where('project_id', $projectId)->pluck('id')->all();

        $boardLinksCount = WorkspaceBoardLink::where('project_id', $projectId)
            ->when(! empty($taskIds), fn ($q) => $q->orWhereIn('task_id', $taskIds))
            ->count();

        $messagesCount = WorkspaceMessage::where('project_id', $projectId)
            ->when(! empty($taskIds), fn ($q) => $q->orWhereIn('task_id', $taskIds))
            ->count();

        $membersCount = ProjectAuthorizationService::hasModelHasRoleTable()
            ? WorkspaceProjectModelHasRole::where('project_id', $projectId)->count()
            : 0;

        $githubConfigsCount = ProjectAuthorizationService::hasProjectTable('workspace_project_github_configs')
            ? WorkspaceProjectGithubConfig::where('project_id', $projectId)->count()
            : 0;

        return ResponseContract::success_ok('Ringkasan dampak penghapusan proyek dimuat.', [
            'project' => [
                'id' => (int) $project->id,
                'code' => (string) $project->code,
                'title' => (string) $project->title,
            ],
            'cascade' => [
                'tasks' => count($taskIds),
                'sla_policies' => WorkspaceSlaPolicy::where('project_id', $projectId)->count(),
                'members' => $membersCount,
                'github_configs' => $githubConfigsCount,
            ],
            'detached' => [
                'documents' => WorkspaceDocument::where('project_id', $projectId)->count(),
                'messages' => $messagesCount,
                'board_links' => $boardLinksCount,
            ],
        ]);
    }

    /**
     * Menghapus proyek workspace dari database.
     */
    public function destroy(): array
    {
        $project = WorkspaceProject::find((int) $this->getPayloadValue('project_id'));

        if (! $project) {
            return ResponseContract::not_found('Proyek tidak ditemukan.');
        }

        $title = $project->title;
        $project->delete();

        return ResponseContract::success_ok("Proyek '{$title}' berhasil dihapus.");
    }
}
