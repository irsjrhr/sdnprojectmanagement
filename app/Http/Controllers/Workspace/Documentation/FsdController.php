<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class FsdController extends Controller
{
    /**
     * Menampilkan halaman dokumen FSD (Functional Specification Document) proyek.
     */
    public function index(): View
    {
        return view('workspace.documentation.fsd.index');
    }
}
