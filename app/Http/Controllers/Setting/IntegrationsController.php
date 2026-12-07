<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class IntegrationsController extends Controller
{
    /**
     * Menampilkan halaman pengaturan integrasi layanan eksternal.
     */
    public function index(): View
    {
        return view('setting.integrations.index');
    }
}
