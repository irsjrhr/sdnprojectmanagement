<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceServices\FaceCade\ProjectFacade;
use App\Services\WorkspaceServices\FaceCade\TaskFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarTimelineController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman kalender dan linimasa (timeline) jadwal proyek berbasis database.
     * @route GET /workspace/calendar-timeline (workspace.calendar-timeline)
     */
    public function index(): View
    {
        $res = TaskFacade::execute('get_timeline_events', recordLog: false);

        return view('workspace.calendar-timeline.index', [
            'projects' => $res['data']['projects'] ?? collect(),
            'tasks' => $res['data']['tasks'] ?? collect(),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memperbarui jadwal (start_date, due_date, priority) proyek atau task dari Unified Timeline Scheduler.
     * @route PATCH /workspace/api-data/calendar-timeline/schedule (workspace.calendar-timeline.schedule)
     */
    public function updateSchedule(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'kind' => 'required|in:project,task',
            'id' => 'required|integer',
            'priority' => 'required|in:Urgent,High,Medium,Normal',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
        ]);

        if ($validated['kind'] === 'project') {
            $res = ProjectFacade::execute('updateSchedule', [
                'project_id' => $validated['id'],
                'priority' => $validated['priority'],
                'start_date' => $validated['start_date'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
            ]);
        } else {
            $res = TaskFacade::execute('updateSchedule', [
                'task_id' => $validated['id'],
                'priority' => $validated['priority'],
                'start_date' => $validated['start_date'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
            ]);
        }

        return $this->crudResponse($request, $res, 'workspace.calendar-timeline', 'Gagal memperbarui jadwal.');
    }
}
