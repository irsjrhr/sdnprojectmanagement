<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class CalendarTimelineController extends Controller
{
    /**
     * Menampilkan halaman kalender dan linimasa (timeline) jadwal proyek.
     */
    public function index(): View
    {
        return view('workspace.calendar-timeline.index');
    }
}
