<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class KanbanProjectController extends Controller
{
    /**
     * Menampilkan halaman daftar dan papan Kanban proyek.
     */
    public function index(): View
    {
        return view('workspace.kanban-project.index');
    }
}
