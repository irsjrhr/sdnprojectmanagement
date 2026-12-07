<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class BrdController extends Controller
{
    /**
     * Menampilkan halaman dokumen BRD (Business Requirement Document) proyek.
     */
    public function index(): View
    {
        return view('workspace.documentation.brd.index');
    }
}
