<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class BlueprintsController extends Controller
{
    /**
     * Menampilkan halaman dokumentasi arsitektur dan blueprint sistem proyek.
     */
    public function index(): View
    {
        return view('workspace.documentation.blueprints.index');
    }
}
