<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ServersController extends Controller
{
    /**
     * Menampilkan halaman pemantauan kesehatan dan utilisasi server.
     */
    public function index(): View
    {
        return view('monitoring.servers.index');
    }
}
