<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\LogModel;
use App\Models\User;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectRole;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TaskService extends BaseBusinessService
{
    /**
     * Mengambil daftar project dan user untuk dropdown filter & form task.
     */
    public function get_filters(): array
    {
        $projectRoles = Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_project_roles')
            ? WorkspaceProjectRole::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'badge_class'])
            : collect([
                (object) ['name' => 'Project Lead'],
                (object) ['name' => 'Project Manager'],
                (object) ['name' => 'Lead Backend'],
                (object) ['name' => 'Frontend Developer'],
                (object) ['name' => 'Fullstack Developer'],
                (object) ['name' => 'UI/UX Designer'],
                (object) ['name' => 'QA Engineer'],
                (object) ['name' => 'DevOps Engineer'],
                (object) ['name' => 'System Analyst'],
            ]);

        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

        return ResponseContract::success_ok('Filter task dimuat.', [
            'projects' => WorkspaceProject::with([
                'lead',
                'members.user',
                'tasks' => fn ($q) => $q->with('assignee')->orderBy('due_date'),
            ])
                ->withCount([
                    'tasks',
                    'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'completed'),
                ])
                ->when($accessibleIds !== null, fn ($q) => $q->whereIn('id', $accessibleIds ?: [0]))
                ->orderBy('title')
                ->get(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'projectRoles' => $projectRoles,
        ]);
    }

    /**
     * Mengambil daftar task terkelompok per status (untuk Kanban Task & Category Status).
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $priority = trim((string) $this->getPayloadValue('priority', ''));

        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

        $query = WorkspaceTask::with(['project', 'assignee'])
            ->when($accessibleIds !== null, fn ($q) => $q->whereIn('project_id', $accessibleIds ?: [0]))
            ->orderBy('sort_order')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('task_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($projectId !== '' && $projectId !== 'all') {
            $query->where('project_id', (int) $projectId);
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($priority !== '' && $priority !== 'all') {
            $query->where('priority', $priority);
        }

        $tasks = $query->get();

        return ResponseContract::success_ok('Data task dimuat.', [
            'tasks' => $tasks,
            'grouped' => [
                'todo' => $tasks->where('status', 'todo')->values(),
                'in-progress' => $tasks->where('status', 'in-progress')->values(),
                'review' => $tasks->where('status', 'review')->values(),
                'completed' => $tasks->where('status', 'completed')->values(),
            ],
        ]);
    }

    /**
     * Mengambil event jadwal project & task untuk Calendar Timeline.
     */
    public function get_timeline_events(): array
    {
        $projects = WorkspaceProject::with('lead')
            ->orderBy('start_date')
            ->orderBy('title')
            ->get();

        $tasks = WorkspaceTask::with(['project', 'assignee'])
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->get();

        return ResponseContract::success_ok('Data timeline dimuat.', [
            'projects' => $projects,
            'tasks' => $tasks,
        ]);
    }

    /**
     * Menghitung metrik Sprint Analytics (estimasi jam, velocity, overdue, status distribution, dan activity feed).
     */
    public function get_sprint_analytics(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id', 0);

        $tasks = WorkspaceTask::with('assignee')
            ->when($projectId > 0, fn ($q) => $q->where('project_id', $projectId))
            ->orderBy('due_date')
            ->get();

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('status', 'completed')->count();
        $totalHours = round((float) $tasks->sum('estimate_hours'), 1);
        $completedHours = round((float) $tasks->where('status', 'completed')->sum('estimate_hours'), 1);
        $remainingHours = max(0, round($totalHours - $completedHours, 1));
        $velocityPct = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $today = now()->startOfDay();
        $overdueCount = $tasks->filter(fn ($t) => $t->status !== 'completed' && $t->due_date && $t->due_date->lt($today))->count();

        $workload = $tasks->groupBy(fn ($t) => $t->assignee->name ?? 'Unassigned')
            ->map(fn ($group) => [
                'tasks' => $group->count(),
                'hours' => round((float) $group->sum('estimate_hours'), 1),
                'done' => $group->where('status', 'completed')->count(),
            ]);

        $statusMeta = [
            'todo' => ['label' => 'To Do', 'color' => 'secondary'],
            'in-progress' => ['label' => 'In Progress', 'color' => 'primary'],
            'review' => ['label' => 'Review', 'color' => 'warning'],
            'completed' => ['label' => 'Completed', 'color' => 'success'],
        ];

        $statusDistribution = [];
        foreach ($statusMeta as $key => $meta) {
            $count = $tasks->where('status', $key)->count();
            $pct = $totalTasks > 0 ? (int) round(($count / $totalTasks) * 100) : 0;
            $statusDistribution[] = [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => $count,
                'pct' => $pct,
            ];
        }

        $recentActivities = $this->buildRecentTaskActivities($tasks, $statusMeta);

        return ResponseContract::success_ok('Data sprint analytics dimuat.', [
            'tasks' => $tasks,
            'statusDistribution' => $statusDistribution,
            'recentActivities' => $recentActivities,
            'metrics' => [
                'totalTasks' => $totalTasks,
                'completedTasks' => $completedTasks,
                'totalHours' => $totalHours,
                'completedHours' => $completedHours,
                'remainingHours' => $remainingHours,
                'velocityPct' => $velocityPct,
                'overdueCount' => $overdueCount,
            ],
            'charts' => [
                'effortBreakdown' => [
                    'labels' => ['Completed Hours', 'Remaining Hours'],
                    'values' => [$completedHours, $remainingHours],
                ],
                'workloadByAssignee' => [
                    'labels' => $workload->keys()->values()->all(),
                    'hours' => $workload->pluck('hours')->values()->all(),
                ],
            ],
        ]);
    }

    /**
     * Payload Requirements:
     * - project_id (int), title (string), task_code (?string), description, status, priority, assignee_id, estimate_hours, due_date
     */
    public function store(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id');
        $rawCode = trim((string) $this->getPayloadValue('task_code', ''));
        $taskCode = $rawCode !== '' ? strtoupper($rawCode) : 'TSK-' . strtoupper(Str::random(5));

        $status = (string) $this->getPayloadValue('status', 'todo');
        $subtasks = $this->normalizeSubtasks($this->getPayloadValue('subtasks_json', []));
        $progress = $this->resolveProgressFromSubtasks($subtasks, $status, (int) $this->getPayloadValue('progress', 0));

        $attributes = [
            'project_id' => $projectId,
            'task_code' => $taskCode,
            'title' => trim((string) $this->getPayloadValue('title')),
            'description' => $this->getPayloadValue('description'),
            'status' => $status,
            'priority' => (string) $this->getPayloadValue('priority', 'Normal'),
            'assignee_id' => $this->getPayloadValue('assignee_id') ?: null,
            'estimate_hours' => (float) $this->getPayloadValue('estimate_hours', 0),
            'due_date' => $this->getPayloadValue('due_date') ?: null,
            'progress' => $progress,
        ];

        if ($this->hasExtendedTaskColumns()) {
            $attributes['start_date'] = $this->getPayloadValue('start_date') ?: null;
            $attributes['tags'] = $this->getPayloadValue('tags');
            $attributes['subtasks_json'] = $subtasks;
        }

        $task = WorkspaceTask::create($attributes);

        $this->recalculateProjectProgress($projectId);

        return ResponseContract::created("Task '{$task->title}' berhasil ditambahkan.", $task);
    }

    /**
     * Payload Requirements:
     * - task_id (int), project_id, title, description, status, priority, assignee_id, estimate_hours, due_date, progress
     */
    public function update(): array
    {
        $task = WorkspaceTask::find((int) $this->getPayloadValue('task_id'));

        if (! $task) {
            return ResponseContract::not_found('Task tidak ditemukan.');
        }

        $status = (string) $this->getPayloadValue('status', $task->status);
        $subtasks = $this->normalizeSubtasks($this->getPayloadValue('subtasks_json', $task->subtasks_json));
        $progress = $this->resolveProgressFromSubtasks($subtasks, $status, (int) $this->getPayloadValue('progress', $task->progress));

        $attributes = [
            'project_id' => (int) $this->getPayloadValue('project_id', $task->project_id),
            'title' => trim((string) $this->getPayloadValue('title', $task->title)),
            'description' => $this->getPayloadValue('description', $task->description),
            'status' => $status,
            'priority' => (string) $this->getPayloadValue('priority', $task->priority),
            'assignee_id' => $this->getPayloadValue('assignee_id') ?: null,
            'estimate_hours' => (float) $this->getPayloadValue('estimate_hours', $task->estimate_hours),
            'due_date' => $this->getPayloadValue('due_date') ?: null,
            'progress' => $progress,
        ];

        if ($this->hasExtendedTaskColumns()) {
            $attributes['start_date'] = $this->getPayloadValue('start_date') ?: $task->start_date;
            $attributes['tags'] = $this->getPayloadValue('tags', $task->tags);
            $attributes['subtasks_json'] = $subtasks;
        }

        $task->update($attributes);

        $this->recalculateProjectProgress((int) $task->project_id);

        return ResponseContract::success_ok("Task '{$task->title}' berhasil diperbarui.", $task);
    }

    /**
     * Memperbarui status kolom Kanban task dan menghitung ulang progress proyek induk.
     */
    public function updateStatus(): array
    {
        $task = WorkspaceTask::find((int) $this->getPayloadValue('task_id'));

        if (! $task) {
            return ResponseContract::not_found('Task tidak ditemukan.');
        }

        $status = (string) $this->getPayloadValue('status');
        $task->update([
            'status' => $status,
            'progress' => $status === 'completed' ? 100 : ($status === 'todo' ? 0 : max(25, $task->progress)),
        ]);

        $this->recalculateProjectProgress((int) $task->project_id);

        return ResponseContract::success_ok("Status task '{$task->task_code}' diubah ke {$status}.", $task);
    }

    /**
     * Mengubah status centang salah satu subtask pada task.
     */
    public function toggleSubtask(): array
    {
        $task = WorkspaceTask::find((int) $this->getPayloadValue('task_id'));

        if (! $task) {
            return ResponseContract::not_found('Task tidak ditemukan.');
        }

        $index = (int) $this->getPayloadValue('index', -1);
        $subtasks = is_array($task->subtasks_json) ? $task->subtasks_json : [];

        if (! isset($subtasks[$index])) {
            return ResponseContract::bad_request('Subtask tidak ditemukan.');
        }

        $subtasks[$index]['done'] = (bool) $this->getPayloadValue('done', ! ($subtasks[$index]['done'] ?? false));
        $progress = $this->resolveProgressFromSubtasks($subtasks, $task->status, $task->progress);

        $task->update([
            'subtasks_json' => $subtasks,
            'progress' => $progress,
        ]);

        $this->recalculateProjectProgress((int) $task->project_id);

        return ResponseContract::success_ok('Checklist subtask diperbarui.', $task);
    }

    /**
     * Menghapus (Soft Delete) task dan menghitung ulang progress proyek induk.
     */
    public function destroy(): array
    {
        $task = WorkspaceTask::find((int) $this->getPayloadValue('task_id'));

        if (! $task) {
            return ResponseContract::not_found('Task tidak ditemukan.');
        }

        $projectId = (int) $task->project_id;
        $title = $task->title;
        $task->delete();

        $this->recalculateProjectProgress($projectId);

        return ResponseContract::success_ok("Task '{$title}' berhasil dihapus.");
    }

    /**
     * Menghitung ulang persentase progress proyek berdasarkan rasio task berstatus completed.
     */
    private function recalculateProjectProgress(int $projectId): void
    {
        $project = WorkspaceProject::find($projectId);
        if (! $project) {
            return;
        }

        $total = WorkspaceTask::where('project_id', $projectId)->count();
        if ($total === 0) {
            $project->update(['progress' => 0]);

            return;
        }

        $done = WorkspaceTask::where('project_id', $projectId)->where('status', 'completed')->count();
        $project->update(['progress' => (int) round(($done / $total) * 100)]);
    }

    /**
     * Memeriksa apakah kolom tambahan (start_date, tags, subtasks_json) sudah ada di tabel workspace_project_tasks.
     */
    private function hasExtendedTaskColumns(): bool
    {
        try {
            return Schema::connection('db_sdnprojectmanagement')
                ->hasColumns('workspace_project_tasks', ['start_date', 'tags', 'subtasks_json']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Menormalkan array/JSON subtasks menjadi [['title' => string, 'done' => bool]].
     *
     * @return array<int, array{title: string, done: bool}>
     */
    private function normalizeSubtasks(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $clean[] = [
                'title' => $title,
                'done' => (bool) ($item['done'] ?? false),
            ];
        }

        return $clean;
    }

    /**
     * Menghitung progress task otomatis dari subtask jika subtasks tersedia.
     *
     * @param  array<int, array{title: string, done: bool}>  $subtasks
     */
    private function resolveProgressFromSubtasks(array $subtasks, string $status, int $fallback): int
    {
        if ($status === 'completed') {
            return 100;
        }

        if (count($subtasks) > 0) {
            $doneCount = count(array_filter($subtasks, fn ($s) => ! empty($s['done'])));

            return (int) round(($doneCount / count($subtasks)) * 100);
        }

        return $fallback;
    }

    /**
     * Menyusun Recent Activity Feed dinamis dari log_models (atau fallback dari pembaruan task terbaru).
     *
     * @param  \Illuminate\Support\Collection<int, WorkspaceTask>  $tasks
     * @param  array<string, array{label: string, color: string}>  $statusMeta
     * @return array<int, array{message: string, time: string, actor: string, color: string, icon: string}>
     */
    private function buildRecentTaskActivities($tasks, array $statusMeta): array
    {
        $taskMap = $tasks->keyBy('id');
        $taskIds = $taskMap->keys()->all();

        $activities = [];

        if (! empty($taskIds)) {
            try {
                $logs = LogModel::where('model_type', WorkspaceTask::class)
                    ->whereIn('model_id', $taskIds)
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();

                $actorNames = User::whereIn('id', $logs->pluck('user_id')->filter()->unique()->all())
                    ->pluck('name', 'id');

                foreach ($logs as $log) {
                    $task = $taskMap->get($log->model_id);
                    $title = $task?->title ?? ($log->new_values['title'] ?? ($log->old_values['title'] ?? 'Task #' . $log->model_id));
                    $actor = $actorNames->get($log->user_id) ?? ($log->user_login ?: 'System');
                    $newStatus = $log->new_values['status'] ?? null;

                    if ($log->event === 'CREATE') {
                        $message = "{$title} created.";
                        $color = 'primary';
                        $icon = 'fa-solid fa-plus';
                    } elseif ($newStatus === 'completed') {
                        $message = "{$title} marked complete.";
                        $color = 'success';
                        $icon = 'fa-solid fa-check';
                    } elseif ($newStatus && isset($statusMeta[$newStatus])) {
                        $message = "{$title} status moved to {$statusMeta[$newStatus]['label']}.";
                        $color = $statusMeta[$newStatus]['color'];
                        $icon = 'fa-solid fa-arrows-left-right';
                    } else {
                        $message = "{$title} updated.";
                        $color = 'info';
                        $icon = 'fa-solid fa-pen';
                    }

                    $activities[] = [
                        'message' => $message,
                        'time' => $log->created_at?->diffForHumans() ?? 'Baru saja',
                        'actor' => $actor,
                        'color' => $color,
                        'icon' => $icon,
                    ];
                }
            } catch (\Throwable $e) {
                // Fallback ke data task terbaru jika log_models belum tersedia
            }
        }

        if (empty($activities)) {
            foreach ($tasks->sortByDesc('updated_at')->take(5) as $task) {
                $meta = $statusMeta[$task->status] ?? ['label' => $task->status, 'color' => 'secondary'];
                $msg = $task->status === 'completed'
                    ? "{$task->title} marked complete."
                    : "{$task->title} status in {$meta['label']}.";

                $activities[] = [
                    'message' => $msg,
                    'time' => $task->updated_at?->diffForHumans() ?? '-',
                    'actor' => $task->assignee->name ?? 'Team',
                    'color' => $meta['color'],
                    'icon' => $task->status === 'completed' ? 'fa-solid fa-check' : 'fa-regular fa-clock',
                ];
            }
        }

        return $activities;
    }

    /**
     * Memperbarui jadwal (start_date, due_date, priority) task dari Unified Timeline Scheduler.
     */
    public function updateSchedule(): array
    {
        $task = WorkspaceTask::find((int) $this->getPayloadValue('task_id'));

        if (! $task) {
            return ResponseContract::not_found('Task tidak ditemukan.');
        }

        $attributes = [
            'priority' => (string) $this->getPayloadValue('priority', $task->priority),
            'due_date' => $this->getPayloadValue('due_date') ?: null,
        ];

        if ($this->hasExtendedTaskColumns()) {
            $attributes['start_date'] = $this->getPayloadValue('start_date') ?: $task->start_date;
        }

        $task->update($attributes);

        return ResponseContract::success_ok("Jadwal task '{$task->task_code}' berhasil diperbarui.", $task);
    }
}
