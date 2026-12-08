<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceTask;
use App\Services\WorkspaceServices\FaceCade\TaskFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KanbanTaskController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman papan Kanban tugas beserta filter proyek dan daftar user assignee.
     */
    public function index(Request $request): View
    {
        $res = TaskFacade::execute('get_filters', recordLog: false);

        return view('workspace.kanban-task.index', [
            'projects' => $res['data']['projects'] ?? collect(),
            'users' => $res['data']['users'] ?? collect(),
            'selectedProjectId' => $request->query('project_id', ''),
        ]);
    }

    /**
     * Memuat partial HTML papan Kanban tugas secara asynchronous dengan filter pencarian, proyek, status, dan prioritas.
     */
    public function indexAsync(Request $request): View
    {
        $res = TaskFacade::execute('get_data', $request->only(['search', 'project_id', 'status', 'priority']), recordLog: false);

        return view('workspace.kanban-task.index_async', [
            'tasks' => $res['data']['tasks'] ?? collect(),
            'grouped' => $res['data']['grouped'] ?? [],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data task.'),
        ]);
    }

    /**
     * Memuat partial HTML Sprint Analytics (estimasi jam, velocity, beban assignee) secara asynchronous.
     */
    public function sprintAnalyticsAsync(Request $request): View
    {
        $res = TaskFacade::execute('get_sprint_analytics', $request->only(['project_id']), recordLog: false);
        $data = $res['data'] ?? [];

        return view('workspace.kanban-task.sprint_analytics_async', [
            'tasks' => $data['tasks'] ?? collect(),
            'statusDistribution' => $data['statusDistribution'] ?? [],
            'recentActivities' => $data['recentActivities'] ?? [],
            'metrics' => $data['metrics'] ?? [
                'totalTasks' => 0,
                'completedTasks' => 0,
                'totalHours' => 0,
                'completedHours' => 0,
                'remainingHours' => 0,
                'velocityPct' => 0,
                'overdueCount' => 0,
            ],
            'charts' => $data['charts'] ?? [
                'effortBreakdown' => ['labels' => [], 'values' => []],
                'workloadByAssignee' => ['labels' => [], 'hours' => []],
            ],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data sprint analytics.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan task baru melalui TaskFacade.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'task_code' => 'nullable|string|max:50|unique:db_sdnprojectmanagement.workspace_tasks,task_code',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'status' => 'required|in:todo,in-progress,review,completed',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'assignee_id' => 'nullable|integer|exists:db_sdnprojectmanagement.users,id',
            'estimate_hours' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'tags' => 'nullable|string|max:255',
            'subtasks_json' => 'nullable',
        ]);

        $res = TaskFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menambah task.');
    }

    /**
     * Memvalidasi input dan memperbarui data task melalui TaskFacade.
     */
    public function update(Request $request, WorkspaceTask $task): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'status' => 'required|in:todo,in-progress,review,completed',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'progress' => 'nullable|integer|min:0|max:100',
            'assignee_id' => 'nullable|integer|exists:db_sdnprojectmanagement.users,id',
            'estimate_hours' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'tags' => 'nullable|string|max:255',
            'subtasks_json' => 'nullable',
        ]);

        $validated['task_id'] = $task->id;
        $res = TaskFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal memperbarui task.');
    }

    /**
     * Memperbarui status kolom Kanban task melalui TaskFacade.
     */
    public function updateStatus(Request $request, WorkspaceTask $task): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:todo,in-progress,review,completed',
        ]);

        $res = TaskFacade::execute('updateStatus', [
            'task_id' => $task->id,
            'status' => $validated['status'],
        ]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal mengubah status task.');
    }

    /**
     * Mengubah status centang salah satu subtask melalui TaskFacade.
     */
    public function toggleSubtask(Request $request, WorkspaceTask $task): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'index' => 'required|integer|min:0',
            'done' => 'required|boolean',
        ]);

        $res = TaskFacade::execute('toggleSubtask', [
            'task_id' => $task->id,
            'index' => $validated['index'],
            'done' => (bool) $validated['done'],
        ]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal memperbarui subtask.');
    }

    /**
     * Menghapus task yang dipilih melalui TaskFacade.
     */
    public function destroy(Request $request, WorkspaceTask $task): RedirectResponse|JsonResponse
    {
        $res = TaskFacade::execute('destroy', ['task_id' => $task->id]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menghapus task.');
    }
}
