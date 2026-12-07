<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class CalendarTimelineController extends Controller
{
    public function index(): View
    {
        return view('workspace.calendar-timeline.index');
    }
}
