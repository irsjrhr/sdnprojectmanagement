<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ErdController extends Controller
{
    /**
     * Menampilkan halaman diagram dan dokumentasi ERD (Entity Relationship Diagram) proyek.
     */
    public function index(): View
    {
        return view('workspace.documentation.erd.index');
    }
}
