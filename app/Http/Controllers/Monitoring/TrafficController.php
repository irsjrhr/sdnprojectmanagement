<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TrafficController extends Controller
{
    /**
     * Menampilkan halaman pemantauan traffic jaringan dan request aplikasi.
     * @route GET /monitoring/traffic (monitoring.traffic)
     */
    public function index(): View
    {
        return view('monitoring.traffic.index');
    }
}
