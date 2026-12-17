<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceBoard;
use App\Services\WorkspaceServices\FaceCade\BoardFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman studio whiteboard kolaboratif beserta opsi relasi proyek dan task.
     * @route GET /workspace/board (workspace.board)
     */
    public function index(): View
    {
        $res = BoardFacade::execute('get_filters', recordLog: false);

        return view('workspace.board.index', [
            'projects' => $res['data']['projects'] ?? collect(),
            'tasks' => $res['data']['tasks'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar whiteboard dari database secara asynchronous.
     * @route GET /workspace/board/async (workspace.board.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = BoardFacade::execute('get_data', $request->only(['search', 'per_page']), recordLog: false);

        return view('workspace.board.index_async', [
            'boards' => $res['data']['boards'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data whiteboard.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menyimpan whiteboard baru ke database melalui BoardFacade.
     * @route POST /workspace/api-data/board (workspace.board.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:50|unique:db_sdnprojectmanagement.workspace_boards,code',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'bg_pattern' => 'nullable|string|max:40',
            'project_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'task_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_project_tasks,id',
            'sticky_notes_json' => 'nullable',
            'drawings_json' => 'nullable',
        ]);

        $validated['created_by'] = $request->user()?->id;
        $res = BoardFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'workspace.board', 'Gagal membuat whiteboard.');
    }

    /**
     * Memperbarui metadata atau kanvas whiteboard melalui BoardFacade.
     * @route PUT /workspace/api-data/board/{board} (workspace.board.update)
     */
    public function update(Request $request, WorkspaceBoard $board): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'bg_pattern' => 'nullable|string|max:40',
            'sticky_notes_json' => 'nullable',
            'drawings_json' => 'nullable',
        ]);

        $validated['board_id'] = $board->id;
        $res = BoardFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'workspace.board', 'Gagal memperbarui whiteboard.');
    }

    /**
     * Menghapus whiteboard secara soft-delete melalui BoardFacade.
     * @route DELETE /workspace/api-data/board/{board} (workspace.board.destroy)
     */
    public function destroy(Request $request, WorkspaceBoard $board): RedirectResponse|JsonResponse
    {
        $res = BoardFacade::execute('destroy', ['board_id' => $board->id]);

        return $this->crudResponse($request, $res, 'workspace.board', 'Gagal menghapus whiteboard.');
    }
}
