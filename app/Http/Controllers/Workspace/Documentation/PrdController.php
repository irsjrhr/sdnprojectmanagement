<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PrdController extends Controller
{
    /**
     * Menampilkan halaman dokumen PRD (Product Requirement Document) proyek.
     */
    public function index(): View
    {
        return view('workspace.documentation.prd.index');
    }
}
