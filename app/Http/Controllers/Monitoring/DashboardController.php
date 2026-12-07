<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Monitoring sistem dan infrastruktur.
     */
    public function index(): View
    {
        return view('monitoring.dashboard.index');
    }
}
