<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceServices\FaceCade\TaskFacade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryStatusController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman manajemen kategori dan status tugas pada proyek workspace.
     * @route GET /workspace/category-status (workspace.category-status)
     */
    public function index(Request $request): View
    {
        $res = TaskFacade::execute('get_filters', recordLog: false);

        return view('workspace.category-status.index', [
            'projects' => $res['data']['projects'] ?? collect(),
            'activeStatus' => $request->query('status', 'all'),
        ]);
    }

    /**
     * Memuat partial HTML daftar tugas berdasarkan filter status, proyek, prioritas, dan pencarian secara async.
     * @route GET /workspace/category-status/async (workspace.category-status.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = TaskFacade::execute('get_data', $request->only(['search', 'project_id', 'status', 'priority']), recordLog: false);

        return view('workspace.category-status.index_async', [
            'tasks' => $res['data']['tasks'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data category status.'),
        ]);
    }
}
