<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KanbanTaskController extends Controller
{
    /**
     * Menampilkan halaman papan Kanban tugas berdasarkan proyek yang dipilih.
     */
    public function index(Request $request): View
    {
        return view('workspace.kanban-task.index', [
            'project' => $request->query('project', 'middleware'),
        ]);
    }
}
