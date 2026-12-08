<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceProject;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class WorkspaceDashboardService extends BaseBusinessService
{
    /**
     * Mengambil filter proyek untuk Workspace Dashboard.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter dashboard workspace dimuat.', [
            'projects' => WorkspaceProject::orderBy('title')->get(['id', 'code', 'title']),
        ]);
    }

    /**
     * Mengambil KPI dan dataset grafik Chart.js berbasis data proyek & task di database.
     */
    public function get_data(): array
    {
        $projectFilter = trim((string) $this->getPayloadValue('project_id', ''));
        $projectId = $projectFilter !== '' ? (int) $projectFilter : null;

        $projectsQuery = WorkspaceProject::query();
        if ($projectId !== null) {
            $projectsQuery->where('id', $projectId);
        }

        $projects = (clone $projectsQuery)->with('lead')->withCount([
            'tasks',
            'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'completed'),
        ])->orderBy('title')->get();

        $tasksQuery = WorkspaceTask::query();
        if ($projectId !== null) {
            $tasksQuery->where('project_id', $projectId);
        }

        $totalProjects = $projects->count();
        $totalTasks = (clone $tasksQuery)->count();
        $completedTasks = (clone $tasksQuery)->where('status', 'completed')->count();
        $inProgressTasks = (clone $tasksQuery)->where('status', 'in-progress')->count();
        $reviewTasks = (clone $tasksQuery)->where('status', 'review')->count();
        $todoTasks = (clone $tasksQuery)->where('status', 'todo')->count();
        $urgentTasks = (clone $tasksQuery)->whereIn('priority', ['Urgent', 'High'])->where('status', '!=', 'completed')->count();

        $avgProgress = $totalProjects > 0 ? (int) round((float) $projects->avg('progress')) : 0;

        $priorities = ['Urgent', 'High', 'Medium', 'Normal'];
        $priorityCounts = [];
        foreach ($priorities as $prio) {
            $priorityCounts[] = (clone $tasksQuery)->where('priority', $prio)->count();
        }

        return ResponseContract::success_ok('Data dashboard workspace dimuat.', [
            'projects' => $projects,
            'kpis' => [
                'totalProjects' => $totalProjects,
                'totalTasks' => $totalTasks,
                'completedTasks' => $completedTasks,
                'urgentTasks' => $urgentTasks,
                'avgProgress' => $avgProgress,
            ],
            'charts' => [
                'tasksByStatus' => [
                    'labels' => ['To Do', 'In Progress', 'Review', 'Completed'],
                    'counts' => [$todoTasks, $inProgressTasks, $reviewTasks, $completedTasks],
                ],
                'tasksByPriority' => [
                    'labels' => $priorities,
                    'counts' => $priorityCounts,
                ],
                'projectProgress' => [
                    'labels' => $projects->pluck('title')->values()->all(),
                    'progress' => $projects->pluck('progress')->map(fn ($p) => (int) $p)->values()->all(),
                ],
            ],
        ]);
    }
}
