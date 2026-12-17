<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceMessage;
use App\Services\WorkspaceServices\FaceCade\MessageFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessagesController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pusat komunikasi dan pesan tim pada workspace.
     * @route GET /workspace/messages (workspace.messages)
     */
    public function index(): View
    {
        $res = MessageFacade::execute('get_filters', recordLog: false);

        return view('workspace.messages.index', [
            'users' => $res['data']['users'] ?? collect(),
            'projects' => $res['data']['projects'] ?? collect(),
            'tasks' => $res['data']['tasks'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML thread percakapan secara asynchronous dari database.
     * @route GET /workspace/messages/async (workspace.messages.async)
     */
    public function indexAsync(Request $request): View
    {
        $payload = $request->only(['project_id', 'peer_id', 'search']);
        $payload['current_user_id'] = $request->user()?->id;

        $res = MessageFacade::execute('get_data', $payload, recordLog: false);

        return view('workspace.messages.index_async', [
            'messages' => $res['data']['messages'] ?? collect(),
            'currentUserId' => $request->user()?->id,
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat pesan.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan mengirim pesan baru melalui MessageFacade.
     * @route POST /workspace/api-data/messages (workspace.messages.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'receiver_id' => 'nullable|integer|exists:db_sdnprojectmanagement.users,id',
            'project_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'task_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_project_tasks,id',
            'body' => 'required|string|max:4000',
        ]);

        $validated['sender_id'] = $request->user()?->id;
        $res = MessageFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'workspace.messages', 'Gagal mengirim pesan.');
    }

    /**
     * Menghapus pesan yang dipilih melalui MessageFacade.
     * @route DELETE /workspace/api-data/messages/{message} (workspace.messages.destroy)
     */
    public function destroy(Request $request, WorkspaceMessage $message): RedirectResponse|JsonResponse
    {
        $res = MessageFacade::execute('destroy', ['message_id' => $message->id]);

        return $this->crudResponse($request, $res, 'workspace.messages', 'Gagal menghapus pesan.');
    }
}
