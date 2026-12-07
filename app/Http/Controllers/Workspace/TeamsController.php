<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TeamsController extends Controller
{
    /**
     * Menampilkan halaman manajemen anggota tim pada workspace.
     */
    public function index(): View
    {
        return view('workspace.teams.index');
    }
}
