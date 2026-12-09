<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ServersController extends Controller
{
    /**
     * Menampilkan halaman pemantauan kesehatan dan utilisasi server.
     * @route GET /monitoring/servers (monitoring.servers)
     */
    public function index(): View
    {
        return view('monitoring.servers.index');
    }
}
