<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TrackingVersionController extends Controller
{
    /**
     * Menampilkan halaman pelacakan riwayat versi dokumentasi proyek.
     */
    public function index(): View
    {
        return view('workspace.documentation.tracking-version.index');
    }
}
