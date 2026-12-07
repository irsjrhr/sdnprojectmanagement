<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class KanbanProjectController extends Controller
{
    public function index(): View
    {
        return view('workspace.kanban-project.index');
    }
}
