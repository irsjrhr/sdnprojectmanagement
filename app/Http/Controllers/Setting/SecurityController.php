<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SecurityController extends Controller
{
    /**
     * Menampilkan halaman pengaturan kebijakan keamanan aplikasi.
     */
    public function index(): View
    {
        return view('setting.security.index');
    }
}
