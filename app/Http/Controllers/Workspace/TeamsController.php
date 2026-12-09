<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceProjectMember;
use App\Services\WorkspaceServices\FaceCade\TeamFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamsController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman manajemen anggota tim pada workspace beserta dropdown filter.
     */
    public function index(): View
    {
        $res = TeamFacade::execute('get_filters', recordLog: false);

        return view('workspace.teams.index', [
            'projects' => $res['data']['projects'] ?? collect(),
            'users' => $res['data']['users'] ?? collect(),
            'projectRoles' => $res['data']['projectRoles'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar anggota tim secara asynchronous dengan filter & paginasi.
     */
    public function indexAsync(Request $request): View
    {
        $res = TeamFacade::execute(
            'get_data',
            $request->only(['search', 'project_id', 'project_role', 'availability_status', 'per_page']),
            recordLog: false
        );

        $viewName = $request->query('mode') === 'cards'
            ? 'workspace.kanban-task.teams_async'
            : 'workspace.teams.index_async';

        return view($viewName, [
            'members' => $res['data']['members'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data tim.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menambahkan anggota tim baru melalui TeamFacade.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'user_id' => 'required|integer|exists:db_sdnprojectmanagement.users,id',
            'project_role' => 'required|string|max:80',
            'availability_status' => 'required|in:online,busy,offline',
        ]);

        $res = TeamFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'workspace.teams', 'Gagal menambahkan anggota tim.');
    }

    /**
     * Memvalidasi input dan memperbarui assignment anggota tim melalui TeamFacade.
     */
    public function update(Request $request, WorkspaceProjectMember $member): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'user_id' => 'required|integer|exists:db_sdnprojectmanagement.users,id',
            'project_role' => 'required|string|max:80',
            'availability_status' => 'required|in:online,busy,offline',
        ]);

        $validated['member_id'] = $member->id;
        $res = TeamFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'workspace.teams', 'Gagal memperbarui anggota tim.');
    }

    /**
     * Menghapus assignment anggota tim dari proyek melalui TeamFacade.
     */
    public function destroy(Request $request, WorkspaceProjectMember $member): RedirectResponse|JsonResponse
    {
        $res = TeamFacade::execute('destroy', ['member_id' => $member->id]);

        return $this->crudResponse($request, $res, 'workspace.teams', 'Gagal menghapus anggota tim.');
    }
}
