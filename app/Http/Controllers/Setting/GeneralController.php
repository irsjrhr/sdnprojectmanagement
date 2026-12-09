<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class GeneralController extends Controller
{
    /**
     * Menampilkan halaman pengaturan umum aplikasi.
     * @route GET /setting/general (setting.general)
     */
    public function index(): View
    {
        return view('setting.general.index');
    }
}
