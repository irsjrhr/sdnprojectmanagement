<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class BoardController extends Controller
{
    /**
     * Menampilkan halaman papan kerja (board) proyek.
     */
    public function index(): View
    {
        return view('workspace.board.index');
    }
}
