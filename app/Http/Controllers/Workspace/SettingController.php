<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Menampilkan halaman pengaturan khusus workspace proyek.
     */
    public function index(): View
    {
        return view('workspace.setting.index');
    }
}
