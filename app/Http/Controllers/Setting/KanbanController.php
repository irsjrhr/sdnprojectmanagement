<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class KanbanController extends Controller
{
    /**
     * Menampilkan halaman konfigurasi default papan Kanban.
     * @route GET /setting/kanban (setting.kanban)
     */
    public function index(): View
    {
        return view('setting.kanban.index');
    }
}
