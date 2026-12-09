<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DatabaseController extends Controller
{
    /**
     * Menampilkan halaman pemantauan status dan performa database.
     * @route GET /monitoring/database (monitoring.database)
     */
    public function index(): View
    {
        return view('monitoring.database.index');
    }
}
