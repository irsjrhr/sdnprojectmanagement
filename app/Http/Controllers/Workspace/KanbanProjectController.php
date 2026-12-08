<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceProject;
use App\Services\WorkspaceServices\FaceCade\ProjectFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KanbanProjectController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama papan Kanban proyek beserta daftar user untuk lead project.
     */
    public function index(): View
    {
        $res = ProjectFacade::execute('get_filters', recordLog: false);
        $users = $res['data']['users'] ?? collect();

        return view('workspace.kanban-project.index', compact('users'));
    }

    /**
     * Memuat partial HTML papan Kanban proyek secara asynchronous dengan filter pencarian, status, dan prioritas.
     */
    public function indexAsync(Request $request): View
    {
        $res = ProjectFacade::execute('get_data', $request->only(['search', 'status', 'priority']), recordLog: false);

        return view('workspace.kanban-project.index_async', [
            'projects' => $res['data']['projects'] ?? collect(),
            'grouped' => $res['data']['grouped'] ?? [],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data proyek.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan proyek baru melalui ProjectFacade.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:50|unique:db_sdnprojectmanagement.workspace_projects,code',
            'title' => 'required|string|max:150',
            'domain' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'status' => 'required|in:todo,in-progress,review,completed',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'lead_user_id' => 'nullable|integer|exists:db_sdnprojectmanagement.users,id',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
        ]);

        $res = ProjectFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'workspace.kanban-project', 'Gagal menambah proyek.');
    }

    /**
     * Memvalidasi input dan memperbarui data proyek melalui ProjectFacade.
     */
    public function update(Request $request, WorkspaceProject $project): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'domain' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'status' => 'required|in:todo,in-progress,review,completed',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'progress' => 'nullable|integer|min:0|max:100',
            'lead_user_id' => 'nullable|integer|exists:db_sdnprojectmanagement.users,id',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
        ]);

        $validated['project_id'] = $project->id;
        $res = ProjectFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'workspace.kanban-project', 'Gagal memperbarui proyek.');
    }

    /**
     * Memperbarui status kolom Kanban proyek melalui ProjectFacade.
     */
    public function updateStatus(Request $request, WorkspaceProject $project): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:todo,in-progress,review,completed',
        ]);

        $res = ProjectFacade::execute('updateStatus', [
            'project_id' => $project->id,
            'status' => $validated['status'],
        ]);

        return $this->crudResponse($request, $res, 'workspace.kanban-project', 'Gagal mengubah status proyek.');
    }

    /**
     * Menghapus proyek yang dipilih melalui ProjectFacade.
     */
    public function destroy(Request $request, WorkspaceProject $project): RedirectResponse|JsonResponse
    {
        $res = ProjectFacade::execute('destroy', ['project_id' => $project->id]);

        return $this->crudResponse($request, $res, 'workspace.kanban-project', 'Gagal menghapus proyek.');
    }
}
