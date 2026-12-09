<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceTask;
use App\Services\WorkspaceServices\FaceCade\BoardFacade;
use App\Services\WorkspaceServices\FaceCade\DocumentFacade;
use App\Services\WorkspaceServices\FaceCade\TaskFacade;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
        $projects = $res['data']['projects'] ?? collect();
        $selectedProjectId = (string) $request->query('project_id', '');
        $activeProjectId = $selectedProjectId !== ''
            ? (int) $selectedProjectId
            : (int) ($projects->first()->id ?? 0);

        $projectPermissions = $activeProjectId > 0
            ? app(ProjectAuthorizationService::class)->getUserProjectPermissions($request->user(), $activeProjectId)
            : [];

        return view('workspace.kanban-task.index', [
            'projects' => $projects,
            'users' => $res['data']['users'] ?? collect(),
            'projectRoles' => $res['data']['projectRoles'] ?? collect(),
            'selectedProjectId' => $selectedProjectId,
            'projectPermissions' => $projectPermissions,
        ]);
    }

    /**
     * Memuat partial HTML papan Kanban tugas secara asynchronous dengan filter pencarian, proyek, status, dan prioritas.
     */
    public function indexAsync(Request $request): View
    {
        $res = TaskFacade::execute('get_data', $request->only(['search', 'project_id', 'status', 'priority']), recordLog: false);
        $projectId = (int) $request->query('project_id', 0);
        $projectPermissions = $projectId > 0
            ? app(ProjectAuthorizationService::class)->getUserProjectPermissions($request->user(), $projectId)
            : ProjectAuthorizationService::ALL_PERMISSIONS;

        return view('workspace.kanban-task.index_async', [
            'tasks' => $res['data']['tasks'] ?? collect(),
            'grouped' => $res['data']['grouped'] ?? [],
            'projectPermissions' => $projectPermissions,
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

    /**
     * Memuat partial HTML daftar dokumen per kategori secara asynchronous dengan pencarian & paginasi.
     */
    public function documentsAsync(Request $request): View
    {
        $res = DocumentFacade::execute(
            'get_category_data',
            $request->only(['project_id', 'doc_type', 'search', 'per_page', 'page']),
            recordLog: false
        );

        $data = $res['data'] ?? [];
        $projectId = (int) $request->query('project_id', 0);
        $projectPermissions = $projectId > 0
            ? app(ProjectAuthorizationService::class)->getUserProjectPermissions($request->user(), $projectId)
            : ProjectAuthorizationService::ALL_PERMISSIONS;

        return view('workspace.kanban-task.document_category_async', [
            'docType' => $data['docType'] ?? $request->query('doc_type', 'brd'),
            'documents' => $data['documents'] ?? collect(),
            'projectPermissions' => $projectPermissions,
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat dokumen kategori.'),
        ]);
    }

    /**
     * Memuat partial HTML daftar whiteboard yang terhubung dengan proyek yang dibuka secara asynchronous.
     */
    public function boardsAsync(Request $request): View
    {
        $res = BoardFacade::execute(
            'get_data',
            $request->only(['project_id', 'search', 'per_page', 'page']),
            recordLog: false
        );
        $projectId = (int) $request->query('project_id', 0);
        $projectPermissions = $projectId > 0
            ? app(ProjectAuthorizationService::class)->getUserProjectPermissions($request->user(), $projectId)
            : ProjectAuthorizationService::ALL_PERMISSIONS;

        return view('workspace.kanban-task.boards_async', [
            'boards' => $res['data']['boards'] ?? collect(),
            'projectPermissions' => $projectPermissions,
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat daftar board proyek.'),
        ]);
    }

    /**
     * Mengunduh berkas dokumen yang tersimpan pada storage lokal atau ringkasan dokumen bila hanya metadata.
     */
    public function downloadDocument(WorkspaceDocument $document): BinaryFileResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $content = is_array($document->content_json) ? $document->content_json : [];
        $filePath = $content['file_path'] ?? null;
        $filename = $content['filename'] ?? ($document->doc_code . '.txt');

        if ($filePath && Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->download($filePath, $filename);
        }

        $summary = implode("\n", [
            'Document Code : ' . $document->doc_code,
            'Title         : ' . $document->title,
            'Category      : ' . strtoupper((string) $document->doc_type),
            'Version       : ' . $document->latest_version,
            'Status        : ' . $document->status,
            'Filename      : ' . $filename,
            'Notes         : ' . ($content['notes'] ?? '-'),
        ]) . "\n";

        $fallbackName = pathinfo($filename, PATHINFO_FILENAME) . '_summary.txt';

        return response()->streamDownload(function () use ($summary) {
            echo $summary;
        }, $fallbackName, ['Content-Type' => 'text/plain; charset=UTF-8']);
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

    /**
     * Mengunggah berkas dokumentasi proyek dan menyimpannya ke database melalui DocumentFacade.
     */
    public function storeDocument(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'doc_type' => 'required|in:brd,fsd,prd,erd,blueprint,assets,other',
            'title' => 'required|string|max:200',
            'latest_version' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
            'document_file' => 'required|file|max:102400',
        ]);

        $file = $request->file('document_file');
        $storedPath = $file->store('workspace/documents', 'public');
        $bytes = (int) $file->getSize();
        $sizeLabel = $bytes >= 1048576
            ? number_format($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';

        $res = DocumentFacade::execute('store', [
            'project_id' => $validated['project_id'] ?? null,
            'doc_type' => $validated['doc_type'],
            'title' => $validated['title'],
            'latest_version' => $validated['latest_version'] ?? 'v1.0.0',
            'notes' => $validated['notes'] ?? '',
            'filename' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'size_bytes' => $bytes,
            'size_label' => $sizeLabel,
            'mime_type' => $file->getClientMimeType(),
            'author_id' => $request->user()?->id,
        ]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal mengunggah dokumen.');
    }

    /**
     * Menghapus dokumen proyek dari database melalui DocumentFacade.
     */
    public function destroyDocument(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        $res = DocumentFacade::execute('destroy', ['document_id' => $document->id]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menghapus dokumen.');
    }
}
