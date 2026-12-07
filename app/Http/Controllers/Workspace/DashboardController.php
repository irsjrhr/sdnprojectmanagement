<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Workspace proyek.
     */
    public function index(): View
    {
        return view('workspace.dashboard.index');
    }
}
