<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceServices\FaceCade\TaskFacade;
use Illuminate\View\View;

class CalendarTimelineController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman kalender dan linimasa (timeline) jadwal proyek berbasis database.
     */
    public function index(): View
    {
        $res = TaskFacade::execute('get_timeline_events', recordLog: false);

        return view('workspace.calendar-timeline.index', [
            'projects' => $res['data']['projects'] ?? collect(),
            'tasks' => $res['data']['tasks'] ?? collect(),
        ]);
    }
}
