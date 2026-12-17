<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectRole;
use App\Models\WorkspaceTask;
use App\Services\WorkspaceServices\BusinessClass\CmsService;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use App\Services\WorkspaceServices\FaceCade\BoardFacade;
use App\Services\WorkspaceServices\FaceCade\DocumentFacade;
use App\Services\WorkspaceServices\FaceCade\GithubFacade;
use App\Services\WorkspaceServices\FaceCade\TaskFacade;
use App\Services\WorkspaceServices\FaceCade\WorkspaceDashboardFacade;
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
     * @route GET /workspace/kanban-task (workspace.kanban-task)
     */
    public function index(Request $request): View
    {
        $res = TaskFacade::execute('get_filters', recordLog: false);
        $projects = $res['data']['projects'] ?? collect();
        $selectedProjectId = (string) $request->query('project_id', '');

        return view('workspace.kanban-task.index', [
            'projects' => $projects,
            'users' => $res['data']['users'] ?? collect(),
            'projectRoles' => $res['data']['projectRoles'] ?? collect(),
            'selectedProjectId' => $selectedProjectId,
        ]);
    }

    /**
     * Memuat partial HTML papan Kanban Board tugas proyek secara asynchronous dengan filter pencarian, proyek, status, dan prioritas.
     * @route GET /workspace/kanban-task/kanban-board-async (workspace.kanban-task.kanban-board.async)
     */
    public function kanbanBoardAsync(Request $request): View
    {
        $res = TaskFacade::execute('get_data', $request->only(['search', 'project_id', 'status', 'priority']), recordLog: true);

        return view('workspace.kanban-task.kanban_board_async', [
            'tasks' => $res['data']['tasks'] ?? collect(),
            'grouped' => $res['data']['grouped'] ?? [],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data task.'),
        ]);
    }

    /**
     * Memuat partial HTML Portofolio Dashboard khusus proyek secara asynchronous.
     * @route GET /workspace/kanban-task/dashboard-async (workspace.kanban-task.dashboard.async)
     */
    public function dashboardAsync(Request $request): View
    {
        $res = WorkspaceDashboardFacade::execute('get_data', $request->only(['project_id']), recordLog: false);
        $data = $res['data'] ?? [];
        $dbError = ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat portofolio dashboard proyek.');

        return view('workspace.kanban-task.dashboard_async', [
            'projects' => $data['projects'] ?? collect(),
            'kpis' => $data['kpis'] ?? [
                'totalProjects' => 0,
                'totalTasks' => 0,
                'completedTasks' => 0,
                'urgentTasks' => 0,
                'avgProgress' => 0,
            ],
            'charts' => $data['charts'] ?? [
                'tasksByStatus' => ['labels' => [], 'counts' => []],
                'tasksByPriority' => ['labels' => [], 'counts' => []],
                'projectProgress' => ['labels' => [], 'progress' => []],
            ],
            'dbError' => $dbError,
        ]);
    }

    /**
     * Memuat partial HTML Sprint Analytics (estimasi jam, velocity, beban assignee) secara asynchronous.
     * @route GET /workspace/kanban-task/sprint-analytics (workspace.kanban-task.sprint-analytics)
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
     * @route GET /workspace/kanban-task/documents-async (workspace.kanban-task.documents.async)
     */
    public function documentsAsync(Request $request): View
    {
        $res = DocumentFacade::execute(
            'get_category_data',
            $request->only(['project_id', 'doc_type', 'search', 'per_page', 'page']),
            recordLog: false
        );

        $data = $res['data'] ?? [];

        return view('workspace.kanban-task.document_category_async', [
            'docType' => $data['docType'] ?? $request->query('doc_type', 'brd'),
            'documents' => $data['documents'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat dokumen kategori.'),
        ]);
    }

    /**
     * Memuat partial HTML shell Documentation Hub (header, dropzone & 7 kategori) secara asynchronous.
     * @route GET /workspace/kanban-task/documentation-hub-async (workspace.kanban-task.documentation-hub.async)
     */
    public function documentationHubAsync(Request $request): View
    {
        $selectedProject = WorkspaceProject::find((int) $request->query('project_id'));

        return view('workspace.kanban-task.documentation_hub_async', compact('selectedProject'));
    }

    /**
     * Memuat partial HTML daftar whiteboard yang terhubung dengan proyek yang dibuka secara asynchronous.
     * @route GET /workspace/kanban-task/boards-async (workspace.kanban-task.boards.async)
     */
    public function boardsAsync(Request $request): View
    {
        $res = BoardFacade::execute(
            'get_data',
            $request->only(['project_id', 'search', 'per_page', 'page']),
            recordLog: false
        );

        return view('workspace.kanban-task.boards_async', [
            'boards' => $res['data']['boards'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat daftar board proyek.'),
        ]);
    }

    /**
     * Memuat partial HTML Board & List View secara asynchronous.
     * @route GET /workspace/kanban-task/board-list-async (workspace.kanban-task.board-list.async)
     */
    public function boardListAsync(Request $request): View
    {
        return view('workspace.kanban-task.board_list_async');
    }

    /**
     * Memuat partial HTML Calendar & Timeline secara asynchronous.
     * @route GET /workspace/kanban-task/timeline-async (workspace.kanban-task.timeline.async)
     */
    public function timelineAsync(Request $request): View
    {
        return view('workspace.kanban-task.timeline_async');
    }

    /**
     * Memuat partial HTML shell Teams Hub (header, filter & container anggota proyek) secara asynchronous.
     * @route GET /workspace/kanban-task/teams-hub-async (workspace.kanban-task.teams-hub.async)
     */
    public function teamsHubAsync(Request $request): View
    {
        $selectedProject = WorkspaceProject::find((int) $request->query('project_id'));
        $projectRoles = ProjectAuthorizationService::hasProjectAuthTables()
            ? WorkspaceProjectRole::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('workspace.kanban-task.teams_hub_async', compact('selectedProject', 'projectRoles'));
    }

    /**
     * Memuat partial HTML shell Whiteboard Hub (kanvas, toolbar & daftar board) secara asynchronous.
     * @route GET /workspace/kanban-task/whiteboard-hub-async (workspace.kanban-task.whiteboard-hub.async)
     */
    public function whiteboardHubAsync(Request $request): View
    {
        $selectedProject = WorkspaceProject::find((int) $request->query('project_id'));

        return view('workspace.kanban-task.whiteboard_hub_async', compact('selectedProject'));
    }

    /**
     * Memuat partial HTML Setting proyek secara asynchronous.
     * @route GET /workspace/kanban-task/setting-async (workspace.kanban-task.setting.async)
     */
    public function settingAsync(Request $request): View
    {
        $project = WorkspaceProject::with('lead')->find((int) $request->query('project_id'));
        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('workspace.kanban-task.setting_async', compact('project', 'users'));
    }

    /**
     * Memuat partial HTML GitHub Stream proyek secara asynchronous.
     * @route GET /workspace/kanban-task/github-async (workspace.kanban-task.github.async)
     */
    public function githubAsync(Request $request): View
    {
        $res = GithubFacade::execute('get_stream_data', [
            'project_id' => $request->query('project_id'),
            'branch' => $request->query('branch', ''),
            'compare_base' => $request->query('compare_base', ''),
            'compare_head' => $request->query('compare_head', ''),
        ], recordLog: false);

        $data = $res['data'] ?? [];

        return view('workspace.kanban-task.github_async', [
            'project' => $data['project'] ?? WorkspaceProject::find((int) $request->query('project_id')),
            'tableReady' => (bool) ($data['tableReady'] ?? false),
            'configured' => (bool) ($data['configured'] ?? false),
            'config' => $data['config'] ?? null,
            'activeBranch' => $data['activeBranch'] ?? 'main',
            'stream' => $data['stream'] ?? [],
        ]);
    }

    /**
     * Memuat partial HTML Overview proyek secara asynchronous.
     * @route GET /workspace/kanban-task/overview-async (workspace.kanban-task.overview.async)
     */
    public function overviewAsync(Request $request): View
    {
        $projectId = (int) $request->query('project_id');
        $project = WorkspaceProject::with('lead:id,name')->find($projectId);

        $canManageOverview = false;
        $hasOverviewColumn = CmsService::hasProjectOverviewColumn();
        $cmsEditorUrl = '';
        $cmsStandaloneUrl = '';
        $overviewBody = '';

        if ($project) {
            $user = $request->user();
            $projAuth = app(ProjectAuthorizationService::class);
            $canManageOverview = $projAuth->canPermissionInProject($user, (int) $project->id, ['overview.manage', 'setting.manage']);
            $cmsEditorUrl = route('workspace.cms.editor', [
                'doc_source' => CmsService::SOURCE_PROJECTS,
                'doc_type' => 'overview',
                'id' => $project->id,
                'embed' => 1,
            ]);
            $cmsStandaloneUrl = route('workspace.cms.editor', [
                'doc_source' => CmsService::SOURCE_PROJECTS,
                'doc_type' => 'overview',
                'id' => $project->id,
            ]);
            $overviewBody = $project->resolveOverviewBody();
        }

        return view('workspace.kanban-task.overview_async', compact(
            'project',
            'canManageOverview',
            'hasOverviewColumn',
            'cmsEditorUrl',
            'cmsStandaloneUrl',
            'overviewBody'
        ));
    }

    /**
     * Mengunduh berkas dokumen yang tersimpan pada storage lokal atau ringkasan dokumen bila hanya metadata.
     * @route GET /workspace/kanban-task/documents/{document}/download (workspace.kanban-task.documents.download)
     */
    public function downloadDocument(WorkspaceDocument $document): BinaryFileResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(
            app(ProjectAuthorizationService::class)->canDocumentAction(request()->user(), (int) $document->project_id, 'view'),
            403,
            'Anda tidak memiliki izin proyek (documentation.view) untuk mengunduh dokumen ini.'
        );

        $content = is_array($document->content_json) ? $document->content_json : [];
        $filePath = $document->file_path ?: ($content['file_path'] ?? null);
        $filename = $document->filename ?: ($content['filename'] ?? ($document->doc_code . '.txt'));

        if ($filePath && Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->download($filePath, $filename);
        }

        $summary = implode("\n", [
            'Document Code : ' . $document->doc_code,
            'Title         : ' . $document->title,
            'Category      : ' . strtoupper($document->resolveDocTypeSlug()),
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

    /**
     * Menampilkan berkas dokumen secara inline (PDF, gambar, video, teks/kode) atau ringkasan metadata untuk modal preview.
     * @route GET /workspace/kanban-task/documents/{document}/preview (workspace.kanban-task.documents.preview)
     */
    public function previewDocument(WorkspaceDocument $document): BinaryFileResponse|\Symfony\Component\HttpFoundation\Response
    {
        abort_unless(
            app(ProjectAuthorizationService::class)->canDocumentAction(request()->user(), (int) $document->project_id, 'view'),
            403,
            'Anda tidak memiliki izin proyek (documentation.view) untuk melihat pratinjau dokumen ini.'
        );

        $content = is_array($document->content_json) ? $document->content_json : [];
        $filePath = $document->file_path ?: ($content['file_path'] ?? null);
        $filename = $document->filename ?: ($content['filename'] ?? ($document->doc_code . '.txt'));

        if ($filePath && Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->response($filePath, $filename);
        }

        $summary = implode("\n", [
            'Document Code : ' . $document->doc_code,
            'Title         : ' . $document->title,
            'Category      : ' . strtoupper($document->resolveDocTypeSlug()),
            'Version       : ' . $document->latest_version,
            'Status        : ' . $document->status,
            'Filename      : ' . $filename,
            'Notes         : ' . ($content['notes'] ?? '-'),
        ]) . "\n";

        return response($summary, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Mengambil daftar seluruh dokumen (BRD, FSD, PRD, ERD, Blueprints, Assets, Other) dalam format JSON untuk Asset File Explorer Modal.
     * @route GET /workspace/documentation/asset-modal-files (workspace.documentation.asset-modal-files)
     */
    public function assetModalFiles(Request $request): JsonResponse
    {
        $res = DocumentFacade::execute('get_data', $request->only(['project_id', 'doc_type', 'search']), recordLog: false);
        $documents = $res['data']['documents'] ?? collect();

        $items = $documents->map(function (WorkspaceDocument $doc) {
            $content = is_array($doc->content_json) ? $doc->content_json : [];
            $filename = $doc->filename ?: ($content['filename'] ?? ($doc->doc_code . '.pdf'));
            $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION)) ?: 'file';

            return [
                'id' => $doc->id,
                'doc_code' => $doc->doc_code,
                'title' => $doc->title,
                'doc_type' => $doc->resolveDocTypeSlug(),
                'project_title' => $doc->project->title ?? ($doc->author->name ?? 'Workspace'),
                'latest_version' => $doc->latest_version ?? 'v1.0.0',
                'filename' => $filename,
                'ext' => $ext,
                'size_label' => $doc->size_label ?: ($content['size_label'] ?? '-'),
                'mime_type' => $content['mime_type'] ?? 'application/octet-stream',
                'notes' => $content['notes'] ?? '',
                'content_mode' => $doc->resolveContentMode(),
                'has_cms' => $doc->resolveContentBody() !== '',
                'cms_url' => route('workspace.documentation.documents.show', $doc->id),
                'preview_url' => route('workspace.kanban-task.documents.preview', $doc->id),
                'download_url' => route('workspace.kanban-task.documents.download', $doc->id),
                'updated_at' => $doc->updated_at ? $doc->updated_at->format('d M Y') : '-',
            ];
        })->values();

        return response()->json([
            'success' => (bool) ($res['success'] ?? true),
            'data' => $items,
        ]);
    }

    /**
     * Mengambil daftar template CMS aktif dari workspace_documents_template berdasarkan doc_type.
     * @route GET /workspace/documentation/templates (workspace.documentation.templates)
     */
    public function documentTemplates(Request $request): JsonResponse
    {
        $res = DocumentFacade::execute('get_templates', $request->only(['doc_type']), recordLog: false);

        return response()->json([
            'success' => (bool) ($res['success'] ?? true),
            'data' => $res['data']['templates'] ?? [],
        ]);
    }

    /**
     * Menampilkan halaman view CMS lengkap untuk dokumen BRD, FSD, PRD, ERD, Blueprints beserta lampiran file & riwayat versi.
     * @route GET /workspace/documentation/documents/{document}/view (workspace.documentation.documents.show)
     */
    public function showDocument(WorkspaceDocument $document): View
    {
        $projAuth = app(ProjectAuthorizationService::class);
        $user = request()->user();
        abort_unless(
            $projAuth->canDocumentAction($user, (int) $document->project_id, 'view'),
            403,
            'Anda tidak memiliki izin proyek (documentation.view) untuk melihat dokumen ini.'
        );

        $res = DocumentFacade::execute('get_detail', ['document_id' => $document->id], recordLog: false);
        $doc = $res['data']['document'] ?? $document->load(['project:id,code,title', 'author:id,name,email', 'versions.releaser:id,name']);

        return view('workspace.documentation.show_cms', [
            'document' => $doc,
            'contentMode' => $doc->resolveContentMode(),
            'cmsBody' => $doc->resolveContentBody(),
            'canEditDoc' => $projAuth->canDocumentAction($user, (int) $doc->project_id, 'upload'),
            'canDeleteDoc' => $projAuth->canDocumentAction($user, (int) $doc->project_id, 'delete'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memaksa sinkronisasi ulang GitHub Stream proyek dan memperbarui last_synced_at.
     * @route POST /workspace/api-data/kanban-task/github/sync (workspace.kanban-task.github.sync)
     */
    public function syncGithubStream(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'branch' => 'nullable|string|max:80',
        ]);

        $res = GithubFacade::execute('sync_stream', $validated);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menyinkronkan GitHub Stream.', [
            'project_id' => $validated['project_id'],
        ]);
    }

    /**
     * Menyimpan konfigurasi repository GitHub untuk proyek aktif.
     * @route POST /workspace/api-data/kanban-task/github/config (workspace.kanban-task.github.config)
     */
    public function saveGithubConfig(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'repository' => 'required|string|max:255',
            'default_branch' => 'nullable|string|max:80',
            'access_token' => 'nullable|string|max:255',
        ]);

        $res = GithubFacade::execute('save_config', $validated);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menyimpan konfigurasi GitHub.', [
            'project_id' => $validated['project_id'],
        ]);
    }

    /**
     * Memvalidasi input dan menyimpan task baru melalui TaskFacade.
     * @route POST /workspace/api-data/kanban-task (workspace.kanban-task.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'task_code' => 'nullable|string|max:50|unique:db_sdnprojectmanagement.workspace_project_tasks,task_code',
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
     * @route PUT /workspace/api-data/kanban-task/{task} (workspace.kanban-task.update)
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
     * @route PATCH /workspace/api-data/kanban-task/{task}/status (workspace.kanban-task.status)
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
     * @route PATCH /workspace/api-data/kanban-task/{task}/subtask (workspace.kanban-task.subtask)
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
     * @route DELETE /workspace/api-data/kanban-task/{task} (workspace.kanban-task.destroy)
     */
    public function destroy(Request $request, WorkspaceTask $task): RedirectResponse|JsonResponse
    {
        $res = TaskFacade::execute('destroy', ['task_id' => $task->id]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menghapus task.');
    }

    /**
     * Memperbarui konten CMS dan/atau berkas lampiran dokumen secara terpisah dari halaman Document Studio.
     * @route PUT /workspace/documentation/api-data/documents/{document}/content (workspace.documentation.documents.update-content)
     */
    public function updateDocumentContent(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        if (! app(ProjectAuthorizationService::class)->canDocumentAction($request->user(), (int) $document->project_id, 'upload')) {
            $msg = 'Anda tidak memiliki izin proyek (documentation.upload) untuk mengubah konten atau berkas dokumen ini.';
            return ($request->expectsJson() || $request->ajax())
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : redirect()->back()->with('error', $msg);
        }

        $validated = $request->validate([
            'content_body' => 'nullable|string',
            'latest_version' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
            'document_file' => 'nullable|file|max:102400',
        ]);

        $payload = [
            'document_id' => $document->id,
            'project_id' => $document->project_id,
            'title' => $document->title,
            'latest_version' => $validated['latest_version'] ?? $document->latest_version,
            'status' => $document->status,
            'notes' => $validated['notes'] ?? null,
            'author_id' => $request->user()?->id,
        ];

        if (array_key_exists('content_body', $validated) && $validated['content_body'] !== null) {
            $payload['content_body'] = $validated['content_body'];
        }

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $bytes = (int) $file->getSize();
            $payload['filename'] = $file->getClientOriginalName();
            $payload['file_path'] = $file->store('workspace/documents', 'public');
            $payload['size_bytes'] = $bytes;
            $payload['size_label'] = $bytes >= 1048576
                ? number_format($bytes / 1048576, 1) . ' MB'
                : max(1, (int) round($bytes / 1024)) . ' KB';
            $payload['mime_type'] = $file->getClientMimeType();
        }

        $res = DocumentFacade::execute('update', $payload);

        return $this->crudResponse($request, $res, 'workspace.documentation.documents.show', 'Gagal memperbarui konten/berkas dokumen.', ['document' => $document->id]);
    }

    /**
     * Mengunggah berkas dokumentasi proyek dan menyimpannya ke database melalui DocumentFacade.
     * @route POST /workspace/api-data/kanban-task/documents (workspace.kanban-task.documents.store)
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

        if (! app(ProjectAuthorizationService::class)->canDocumentAction($request->user(), (int) ($validated['project_id'] ?? 0), 'upload')) {
            $msg = 'Anda tidak memiliki izin proyek (documentation.upload) untuk mengunggah dokumen pada proyek ini.';
            return ($request->expectsJson() || $request->ajax())
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : redirect()->back()->with('error', $msg);
        }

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
     * @route DELETE /workspace/api-data/kanban-task/documents/{document} (workspace.kanban-task.documents.destroy)
     */
    public function destroyDocument(Request $request, WorkspaceDocument $document): RedirectResponse|JsonResponse
    {
        if (! app(ProjectAuthorizationService::class)->canDocumentAction($request->user(), (int) $document->project_id, 'delete')) {
            $msg = 'Anda tidak memiliki izin proyek (documentation.delete) untuk menghapus dokumen ini.';
            return ($request->expectsJson() || $request->ajax())
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : redirect()->back()->with('error', $msg);
        }

        $res = DocumentFacade::execute('destroy', ['document_id' => $document->id]);

        return $this->crudResponse($request, $res, 'workspace.kanban-task', 'Gagal menghapus dokumen.');
    }
}
