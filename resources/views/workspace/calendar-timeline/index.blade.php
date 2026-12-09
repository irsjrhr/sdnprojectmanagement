@extends('layouts.app')

@php
    $pageTitle = 'Master Calendar & Timeline - Workspace - Syncboard';
    $currentPage = 'calendar-timeline';
    $currentModule = 'workspace';

    $projectsPayload = $projects->map(function ($prj) {
        return [
            'id' => $prj->id,
            'kind' => 'project',
            'code' => $prj->code,
            'title' => $prj->title,
            'status' => $prj->status,
            'priority' => $prj->priority,
            'progress' => (int) ($prj->progress ?? 0),
            'lead_name' => $prj->lead->name ?? '-',
            'start_date' => $prj->start_date?->format('Y-m-d'),
            'due_date' => $prj->due_date?->format('Y-m-d'),
            'url' => route('workspace.kanban-task', ['project_id' => $prj->id]),
        ];
    })->values();

    $tasksPayload = $tasks->map(function ($task) {
        return [
            'id' => $task->id,
            'kind' => 'task',
            'project_id' => $task->project_id,
            'project_title' => $task->project->title ?? '-',
            'code' => $task->task_code,
            'title' => $task->title,
            'status' => $task->status,
            'priority' => $task->priority,
            'progress' => (int) ($task->progress ?? 0),
            'assignee_name' => $task->assignee->name ?? 'Unassigned',
            'start_date' => $task->start_date?->format('Y-m-d'),
            'due_date' => $task->due_date?->format('Y-m-d'),
            'url' => route('workspace.kanban-task', ['project_id' => $task->project_id]),
        ];
    })->values();
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/calendar.css') }}">
@endpush

@section('content')
<!-- Page Banner Header -->
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-calendar-days fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Master Calendar &amp; Timeline</h1>
            <span class="text-muted fs-7">Unified cross-project portfolio &amp; task-level schedule roadmap with live Gantt timeline</span>
        </div>
    </div>

    <div class="project-actions-area d-flex align-items-center gap-2 flex-wrap">
        <div class="input-group input-group-sm w-auto shadow-sm">
            <span class="input-group-text bg-white text-muted fs-8 fw-semibold"><i class="fa-solid fa-layer-group me-1 text-primary"></i> Scope</span>
            <select class="form-select form-select-sm fs-8 fw-semibold" id="selectMasterScope">
                <option value="all">All (Projects &amp; Tasks)</option>
                <option value="project">Projects Only (Portfolio)</option>
                <option value="task">Tasks Only</option>
            </select>
        </div>

        <div class="input-group input-group-sm w-auto shadow-sm">
            <span class="input-group-text bg-white text-muted fs-8 fw-semibold"><i class="fa-solid fa-filter me-1 text-primary"></i> Project</span>
            <select class="form-select form-select-sm fs-8 fw-semibold" id="selectMasterProject">
                <option value="all">All Projects</option>
                @foreach ($projects as $prj)
                    <option value="{{ $prj->id }}">{{ $prj->title }}</option>
                @endforeach
            </select>
        </div>

        <a href="{{ route('workspace.kanban-project') }}" class="btn btn-light border btn-sm px-3 py-1.5 fs-8 fw-semibold rounded-3">
            <i class="fa-solid fa-table-columns me-1"></i> Kanban Project
        </a>
        <a href="{{ route('workspace.kanban-task') }}" class="btn btn-primary btn-sm px-3 py-1.5 fs-8 fw-semibold rounded-3 shadow-sm">
            <i class="fa-solid fa-list-check me-1"></i> Kanban Task
        </a>
    </div>
</section>

<!-- Toolbar Navigation Tabs -->
<nav class="bg-white border-bottom px-4 pt-2">
    <ul class="nav nav-tabs border-bottom-0 gap-1 fs-7 fw-semibold" id="masterViewTabs">
        <li class="nav-item">
            <button type="button" class="nav-link active text-primary border-bottom border-2 border-primary bg-transparent px-3 py-2 master-tab-btn" data-target="#viewMasterCalendar">
                <i class="fa-regular fa-calendar-days text-primary me-1"></i> Calendar &amp; Timeline (Projects &amp; Tasks)
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 master-tab-btn" data-target="#viewDeliveryRoadmap">
                <i class="fa-solid fa-route text-success me-1"></i> Delivery Roadmap &amp; Milestones
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 master-tab-btn" data-target="#viewTimelineConfig">
                <i class="fa-solid fa-sliders text-warning me-1"></i> Lifecycle &amp; Milestone Config
            </button>
        </li>
    </ul>
</nav>

<!-- Main View Container -->
<div class="view-wrapper flex-grow-1 p-4" style="min-width: 0; overflow-x: hidden;">

    <!-- 1. UNIFIED CALENDAR & TIMELINE VIEW -->
    <div class="view-content active" id="viewMasterCalendar">
        <div class="card shadow-sm border rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <h2 class="h5 fw-extrabold mb-0" id="masterCalendarMonthLabel">-</h2>

                    <ul class="nav nav-pills bg-light p-1 rounded-3 calendar-subtabs fs-8 fw-semibold border" id="masterCalendarSubTabs">
                        <li class="nav-item">
                            <button type="button" class="nav-link active px-3 py-1.5 cal-subtab-btn" data-subview="grid">
                                <i class="fa-regular fa-calendar-days me-1"></i> View by Calendar
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link px-3 py-1.5 cal-subtab-btn" data-subview="timeline">
                                <i class="fa-solid fa-chart-gantt me-1"></i> View by Timeline (Gantt)
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link px-3 py-1.5 cal-subtab-btn" data-subview="schedule-manager">
                                <i class="fa-solid fa-sliders me-1"></i> Unified Timeline Scheduler
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="btnMasterPrevMonth" title="Previous Month"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="btn btn-outline-secondary fw-semibold" id="btnMasterToday">Today</button>
                        <button type="button" class="btn btn-outline-secondary" id="btnMasterNextMonth" title="Next Month"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>

            <!-- Subview: Calendar Grid -->
            <div id="subviewMasterGrid">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <span class="fs-8 text-muted fw-semibold">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        Menampilkan jadwal rentang Proyek &amp; deadline Task aktif dari database.
                    </span>
                    <div class="d-flex align-items-center gap-2 fs-8 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Project Portfolio</span>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">To Do</span>
                        <span class="badge bg-info-subtle text-info border border-info-subtle">In Progress</span>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Review</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Completed</span>
                    </div>
                </div>

                <div class="mb-2 text-center fw-bold fs-8 text-uppercase text-muted" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="masterCalendarGrid" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;"></div>
            </div>

            <!-- Subview: Gantt Timeline -->
            <div id="subviewMasterTimeline" class="d-none">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 p-2.5 bg-light-subtle rounded-3 border">
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fs-8 fw-bold text-uppercase text-muted">Status:</span>
                            <select class="form-select form-select-sm fs-8 w-auto py-1" id="masterTimelineStatusFilter">
                                <option value="all">All Statuses</option>
                                <option value="todo">To Do</option>
                                <option value="in-progress">In Progress</option>
                                <option value="review">Review</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fs-8 fw-bold text-uppercase text-muted">Grouping:</span>
                            <div class="btn-group btn-group-sm" id="ganttGroupingToggle">
                                <button type="button" class="btn btn-outline-secondary active fs-8 py-1" data-group="by-project">Group by Project</button>
                                <button type="button" class="btn btn-outline-secondary fs-8 py-1" data-group="flat">Flat List</button>
                            </div>
                        </div>
                    </div>
                    <div class="fs-8 text-muted">
                        <i class="fa-solid fa-arrows-left-right me-1 text-primary"></i> Multi-tier Gantt bars untuk Proyek &amp; Task
                    </div>
                </div>

                <div class="timeline-container p-1" style="overflow-x: auto;">
                    <div style="min-width: 880px;">
                        <div class="timeline-header d-flex align-items-center border-bottom pb-2 mb-3 fw-bold text-muted fs-8 text-uppercase">
                            <div style="width: 320px; flex-shrink: 0;">Scope, Title &amp; Priority</div>
                            <div class="flex-grow-1 d-flex justify-content-between text-center px-3" id="ganttWeekHeaders">
                                <span class="w-25">1 - 7</span>
                                <span class="w-25">8 - 14</span>
                                <span class="w-25">15 - 21</span>
                                <span class="w-25">22 - 30</span>
                            </div>
                            <div style="width: 170px; flex-shrink: 0;" class="text-end">Assignees &amp; Actions</div>
                        </div>
                        <div class="timeline-body d-flex flex-column gap-2" id="masterGanttRows"></div>
                    </div>
                </div>
            </div>

            <!-- Subview: Unified Timeline Scheduler (Projects & Tasks) -->
            <div id="subviewMasterScheduleManager" class="d-none">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 p-3 bg-primary-subtle rounded-3 border border-primary-subtle">
                    <div>
                        <h6 class="fw-bold text-primary mb-1"><i class="fa-solid fa-sliders me-1"></i> Master Project &amp; Task Timeline Scheduler</h6>
                        <p class="fs-8 text-secondary mb-0">Atur langsung Start Date, Due Date, durasi hari, dan prioritas untuk portfolio Proyek maupun individual Task di tabel ini.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-white text-primary border border-primary-subtle fs-8 px-2 py-1" id="schedulerCountSummary">0 Projects &bull; 0 Tasks</span>
                    </div>
                </div>

                <div class="table-responsive border rounded-3 bg-white">
                    <table class="table table-hover align-middle mb-0 timeline-schedule-table">
                        <thead>
                            <tr>
                                <th class="py-3 px-3" style="width: 100px;">Type</th>
                                <th class="py-3 px-2" style="min-width: 240px;">Item Title &amp; Project</th>
                                <th class="py-3 px-2" style="width: 110px;">Status</th>
                                <th class="py-3 px-2" style="width: 115px;">Priority</th>
                                <th class="py-3 px-2" style="min-width: 135px;">Start Date</th>
                                <th class="py-3 px-2" style="min-width: 135px;">Due Date</th>
                                <th class="py-3 px-2" style="width: 90px;">Duration</th>
                                <th class="py-3 px-2" style="min-width: 150px;">Quick Presets</th>
                                <th class="py-3 px-3 text-end" style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="masterTimelineSchedulerTableBody" class="fs-7"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. DELIVERY ROADMAP & MILESTONES VIEW -->
    <div class="view-content" id="viewDeliveryRoadmap">
        <div class="card shadow-sm border rounded-4 p-4 bg-white mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h2 class="h5 fw-bold mb-0">Cross-Project Delivery Roadmap</h2>
                    <span class="text-muted fs-7">Master project delivery milestones and timeline progression across all active teams</span>
                </div>
                <div class="btn-group btn-group-sm" id="roadmapScaleToggle">
                    <button type="button" class="btn btn-outline-secondary active" data-scale="weeks">Weeks</button>
                    <button type="button" class="btn btn-outline-secondary" data-scale="months">Months</button>
                    <button type="button" class="btn btn-outline-secondary" data-scale="quarters">Quarters</button>
                </div>
            </div>

            <div id="roadmapProjectsContainer" class="d-flex flex-column gap-3"></div>
        </div>
    </div>

    <!-- 3. LIFECYCLE & MILESTONE CONFIG VIEW -->
    <div class="view-content" id="viewTimelineConfig">
        <div class="row g-4">
            <div class="col-12 col-xl-8">
                <div class="card shadow-sm border rounded-4 bg-white overflow-hidden mb-4">
                    <div class="card-header bg-white p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 class="h6 fw-bold mb-0">Project Milestone Phases &amp; Delivery Roadmap</h2>
                            <span class="text-muted fs-8">Timeline phases sourced dynamically from active projects &amp; tasks in database</span>
                        </div>
                        <a href="{{ route('workspace.kanban-project') }}" class="btn btn-sm btn-primary rounded-3">
                            <i class="fa-solid fa-plus me-1"></i> Manage Projects
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 fs-7">
                            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                                <tr>
                                    <th class="ps-4" style="width: 40px;">#</th>
                                    <th>Milestone / Phase Name</th>
                                    <th>Date Range</th>
                                    <th>Deliverables</th>
                                    <th>Owner / Lead</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="lifecyclePhasesTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card shadow-sm border rounded-4 bg-white p-4">
                    <h2 class="h6 fw-bold mb-1 text-dark">Timeline Automation &amp; Dependencies</h2>
                    <p class="text-muted fs-7 mb-4">Set rules for auto-scheduling and milestone dependencies</p>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="ctAutoCascade" checked>
                                <label class="form-check-label fs-7 fw-bold" for="ctAutoCascade">Auto-Cascade Dependent Deadlines</label>
                            </div>
                            <p class="text-muted fs-8 mb-0">Push following milestones automatically if parent dates move.</p>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="ctCriticalPath" checked>
                                <label class="form-check-label fs-7 fw-bold" for="ctCriticalPath">Highlight Critical Path Bottlenecks</label>
                            </div>
                            <p class="text-muted fs-8 mb-0">Mark red warnings on dependent tasks with tight SLAs.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card shadow-sm border rounded-4 bg-white p-4 mb-4">
                    <h3 class="h6 fw-bold mb-3 text-dark"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Project Lifecycle Boundary</h3>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-bold">Project Kick-off Date</label>
                        <input type="date" class="form-control fs-7 rounded-3" id="cfgKickoffDate" value="{{ $projects->min('start_date')?->format('Y-m-d') ?? date('Y-m-d') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-bold">Target Hard Deadline / Go-Live</label>
                        <input type="date" class="form-control fs-7 rounded-3" id="cfgHardDeadline" value="{{ $projects->max('due_date')?->format('Y-m-d') ?? date('Y-m-d', strtotime('+90 days')) }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-bold">Milestone Cadence / Review</label>
                        <select class="form-select fs-7 rounded-3" id="cfgCadence">
                            <option value="1">Weekly Reviews</option>
                            <option value="2" selected>Bi-Weekly Milestones (Recommended)</option>
                            <option value="3">Monthly Milestones</option>
                            <option value="4">Quarterly Release Cadence</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-bold">Working Days Calendar</label>
                        <select class="form-select fs-7 rounded-3" id="cfgWorkDays">
                            <option value="5" selected>Monday - Friday (5 Business Days)</option>
                            <option value="6">Monday - Saturday (6 Days)</option>
                            <option value="7">All 7 Days (Continuous)</option>
                        </select>
                    </div>

                    <button type="button" class="btn btn-primary w-100 fs-7 rounded-3" id="btnSaveLifecycleConfig">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Timeline Configuration
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="masterProjectsJson">@json($projectsPayload)</script>
<script type="application/json" id="masterTasksJson">@json($tasksPayload)</script>

@push('scripts')
<script>
$(document).ready(function () {
    const allProjects = JSON.parse(document.getElementById('masterProjectsJson')?.textContent || '[]');
    const allTasks = JSON.parse(document.getElementById('masterTasksJson')?.textContent || '[]');
    let currentMonthDate = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    let ganttGrouping = 'by-project';

    const firstDated = allTasks.find(t => t.due_date) || allProjects.find(p => p.due_date || p.start_date);
    if (firstDated) {
        const ref = firstDated.due_date || firstDated.start_date;
        const parts = ref.split('-');
        currentMonthDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
    }

    function getStatusPillClass(item) {
        if (item.kind === 'project') return 'bg-primary-subtle text-primary border border-primary-subtle';
        if (item.status === 'completed') return 'pill-done';
        if (item.status === 'review') return 'pill-review';
        if (item.status === 'in-progress') return 'pill-progress';
        return 'pill-todo';
    }

    function getBarColor(item) {
        if (item.kind === 'project') return 'bg-primary';
        if (item.status === 'completed') return 'bg-success';
        if (item.status === 'review') return 'bg-warning';
        if (item.status === 'in-progress') return 'bg-info';
        return 'bg-danger';
    }

    function getFilteredItems() {
        const scope = $('#selectMasterScope').val() || 'all';
        const projectId = $('#selectMasterProject').val() || 'all';
        const statusFilter = $('#masterTimelineStatusFilter').val() || 'all';

        let items = [];
        if (scope === 'all' || scope === 'project') {
            items = items.concat(allProjects.filter(p => projectId === 'all' || String(p.id) === String(projectId)));
        }
        if (scope === 'all' || scope === 'task') {
            items = items.concat(allTasks.filter(t => projectId === 'all' || String(t.project_id) === String(projectId)));
        }
        if (statusFilter !== 'all') {
            items = items.filter(i => i.status === statusFilter);
        }
        return items;
    }

    function renderMasterCalendar() {
        const $grid = $('#masterCalendarGrid');
        const $gantt = $('#masterGanttRows');
        if (!$grid.length) return;

        const year = currentMonthDate.getFullYear();
        const month = currentMonthDate.getMonth();
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $('#masterCalendarMonthLabel').text(`${monthNames[month]} ${year}`);

        const items = getFilteredItems();
        const firstDayOfWeek = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const prevMonthDays = new Date(year, month, 0).getDate();

        const cells = [];
        for (let i = firstDayOfWeek - 1; i >= 0; i--) {
            cells.push({ day: prevMonthDays - i, inMonth: false, dateStr: null });
        }
        for (let d = 1; d <= daysInMonth; d++) {
            const mStr = String(month + 1).padStart(2, '0');
            const dStr = String(d).padStart(2, '0');
            cells.push({ day: d, inMonth: true, dateStr: `${year}-${mStr}-${dStr}` });
        }
        while (cells.length % 7 !== 0) {
            cells.push({ day: cells.length - (firstDayOfWeek + daysInMonth) + 1, inMonth: false, dateStr: null });
        }

        $grid.empty();
        cells.forEach(function (cell) {
            const dayItems = cell.dateStr
                ? items.filter(function (i) {
                    if (!i.due_date && !i.start_date) return false;
                    if (i.kind === 'project') {
                        const start = i.start_date || i.due_date;
                        const end = i.due_date || i.start_date;
                        return start <= cell.dateStr && cell.dateStr <= end;
                    }
                    return i.due_date === cell.dateStr;
                })
                : [];

            const $cell = $('<div>').addClass('cal-cell' + (cell.inMonth ? '' : ' bg-light-subtle opacity-75'));
            const $header = $('<div>').addClass('cal-cell-header');
            $header.append($('<span>').addClass('cal-date-num').text(cell.day));
            $cell.append($header);

            dayItems.slice(0, 3).forEach(function (item) {
                const icon = item.kind === 'project' ? 'fa-folder-open' : 'fa-check-double';
                const $pill = $('<a>')
                    .attr('href', item.url)
                    .addClass('cal-task-pill ' + getStatusPillClass(item) + ' text-truncate d-flex align-items-center gap-1 shadow-2xs text-decoration-none')
                    .attr('title', `${item.code}: ${item.title}`)
                    .html(`<i class="fa-solid ${icon} fs-9"></i> <span class="fw-semibold">${item.title}</span>`);
                $cell.append($pill);
            });

            if (dayItems.length > 3) {
                $cell.append($('<div>').addClass('fs-8 text-primary fw-bold px-1').text(`+${dayItems.length - 3} more`));
            }

            $grid.append($cell);
        });

        // Render Gantt Rows (Exact Template: Project Master Bar + Nested Child Task Rows)
        $gantt.empty();
        const shortMonthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const mShort = shortMonthNames[month];
        $('#ganttWeekHeaders').html(`
            <span class="w-25">${mShort} 1 - 7</span>
            <span class="w-25">${mShort} 8 - 14</span>
            <span class="w-25">${mShort} 15 - 21</span>
            <span class="w-25">${mShort} 22 - ${daysInMonth}</span>
        `);

        const scope = $('#selectMasterScope').val() || 'all';
        const selectedProjId = $('#selectMasterProject').val() || 'all';
        const statusFilter = $('#masterTimelineStatusFilter').val() || 'all';

        const formatShort = (dateStr) => {
            if (!dateStr) return '-';
            const p = dateStr.split('-');
            if (p.length !== 3) return dateStr;
            return `${shortMonthNames[parseInt(p[1], 10) - 1]} ${parseInt(p[2], 10)}`;
        };

        const calcDays = (startStr, dueStr) => {
            if (!startStr || !dueStr) return 5;
            const d = Math.round((new Date(dueStr) - new Date(startStr)) / 86400000) + 1;
            return Math.max(1, d);
        };

        const calcBarPos = (startStr, dueStr) => {
            const ref = startStr || dueStr;
            let startDay = 1;
            if (ref) {
                const p = ref.split('-');
                const refM = parseInt(p[1], 10) - 1;
                const refY = parseInt(p[0], 10);
                if (refY === year && refM === month) {
                    startDay = Math.min(daysInMonth, Math.max(1, parseInt(p[2], 10)));
                }
            }
            const duration = calcDays(startStr, dueStr);
            const leftPct = Math.max(0, Math.min(88, ((startDay - 1) / daysInMonth) * 100));
            const widthPct = Math.max(12, Math.min(100 - leftPct, (duration / daysInMonth) * 100));
            return { duration, leftPct, widthPct };
        };

        const initialsOf = (name) => (name || 'U').split(' ').map(s => s.charAt(0).toUpperCase()).slice(0, 2).join('');

        const statusBadgeMap = {
            todo: '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 fs-9 me-1">To Do</span>',
            'in-progress': '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5 fs-9 me-1">In Progress</span>',
            review: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5 fs-9 me-1">Review</span>',
            completed: '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 fs-9 me-1">Complete</span>'
        };

        if (ganttGrouping === 'by-project' && scope !== 'task') {
            const projs = allProjects.filter(p => {
                const matchProj = selectedProjId === 'all' || String(p.id) === String(selectedProjId);
                const matchStatus = statusFilter === 'all' || p.status === statusFilter;
                return matchProj && matchStatus;
            });

            if (!projs.length) {
                $gantt.html('<div class="text-center text-muted p-4 fs-7"><i class="fa-regular fa-folder-open me-2"></i> Tidak ada proyek sesuai filter.</div>');
                return;
            }

            projs.forEach(function (proj) {
                const pos = calcBarPos(proj.start_date, proj.due_date);
                $gantt.append(`
                    <div class="d-flex align-items-center gap-3 bg-light-subtle rounded-3 p-2.5 border border-primary-subtle shadow-2xs mb-1">
                        <div style="width: 310px; flex-shrink: 0; min-width: 0;">
                            <div class="d-flex align-items-center gap-1.5">
                                <span class="badge bg-primary fs-9 px-1.5 py-0.5">PROJECT</span>
                                <a href="${proj.url}" class="fw-extrabold fs-7 text-dark text-truncate text-decoration-none">${proj.title}</a>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 mt-1 flex-wrap">
                                <span class="badge bg-light text-dark border fs-9">${proj.code}</span>
                                <span class="fs-8 text-muted fw-semibold">${formatShort(proj.start_date)} - ${formatShort(proj.due_date)} (${pos.duration}d)</span>
                            </div>
                        </div>

                        <div class="flex-grow-1 px-2">
                            <div class="timeline-bar-track position-relative bg-secondary-subtle" style="height: 22px; border-radius: 999px;">
                                <div class="timeline-bar-fill bg-primary d-flex align-items-center justify-content-between text-white fs-9 fw-bold px-2 text-truncate"
                                     style="width: ${pos.widthPct}%; margin-left: ${pos.leftPct}%; height: 100%; border-radius: 999px;">
                                    <span>${pos.duration}d</span>
                                    <span class="badge bg-dark bg-opacity-25 fs-9 py-0.5 px-1.5 rounded-pill">${proj.progress}%</span>
                                </div>
                            </div>
                        </div>

                        <div style="width: 160px; flex-shrink: 0;" class="d-flex align-items-center justify-content-end gap-2">
                            <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center fs-9 border" style="width: 28px; height: 28px;" title="${proj.lead_name}">${initialsOf(proj.lead_name)}</span>
                            <a href="${proj.url}" class="btn btn-sm btn-light border py-0.5 px-2 fs-8" title="Open Project Board">
                                <i class="fa-solid fa-arrow-up-right-from-square text-primary"></i>
                            </a>
                        </div>
                    </div>
                `);

                if (scope === 'all') {
                    const childTasks = allTasks.filter(t => String(t.project_id) === String(proj.id) && (statusFilter === 'all' || t.status === statusFilter));
                    childTasks.forEach(function (task) {
                        const tPos = calcBarPos(task.start_date || task.due_date, task.due_date || task.start_date);
                        $gantt.append(`
                            <div class="d-flex align-items-center gap-3 ps-4 ms-3 mb-1 border-start border-3 border-primary bg-white rounded-end-3 py-2 pe-2 border-top border-bottom border-end">
                                <div style="width: 290px; flex-shrink: 0; min-width: 0;">
                                    <div class="d-flex align-items-center gap-1.5">
                                        <span class="badge bg-secondary-subtle text-dark fs-9 px-1.5 py-0.5"><i class="fa-solid fa-code-branch me-1 text-primary"></i>TASK</span>
                                        <a href="${task.url}" class="fw-bold fs-7 text-dark text-truncate text-decoration-none">${task.title}</a>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                        ${statusBadgeMap[task.status] || ''}
                                        <span class="fs-8 text-muted">${formatShort(task.start_date || task.due_date)} - ${formatShort(task.due_date)} (${tPos.duration}d)</span>
                                    </div>
                                </div>

                                <div class="flex-grow-1 px-2">
                                    <div class="timeline-bar-track position-relative bg-light border" style="height: 16px; border-radius: 999px;">
                                        <div class="timeline-bar-fill ${getBarColor(task)} d-flex align-items-center justify-content-center text-white fs-9 fw-bold px-2 text-truncate"
                                             style="width: ${tPos.widthPct}%; margin-left: ${tPos.leftPct}%; height: 100%; border-radius: 999px;">
                                            ${tPos.duration >= 3 ? `${tPos.duration}d` : ''}
                                        </div>
                                    </div>
                                </div>

                                <div style="width: 160px; flex-shrink: 0;" class="d-flex align-items-center justify-content-end gap-2">
                                    <span class="rounded-circle bg-light text-dark fw-bold d-inline-flex align-items-center justify-content-center fs-9 border" style="width: 26px; height: 26px;" title="${task.assignee_name}">${initialsOf(task.assignee_name)}</span>
                                    <a href="${task.url}" class="btn btn-sm btn-outline-secondary py-0.5 px-2 fs-8" title="Open Task Board">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </div>
                            </div>
                        `);
                    });
                }
            });
        } else {
            if (!items.length) {
                $gantt.html('<div class="text-center text-muted p-4 fs-7"><i class="fa-regular fa-folder-open me-2"></i> Tidak ada item timeline sesuai filter.</div>');
                return;
            }
            items.forEach(function (item) {
                const pos = calcBarPos(item.start_date || item.due_date, item.due_date || item.start_date);
                const person = item.kind === 'project' ? item.lead_name : item.assignee_name;
                $gantt.append(`
                    <div class="d-flex align-items-center gap-3 bg-white rounded-3 p-2.5 border shadow-2xs mb-1">
                        <div style="width: 310px; flex-shrink: 0; min-width: 0;">
                            <div class="d-flex align-items-center gap-1.5">
                                <span class="badge ${item.kind === 'project' ? 'bg-primary' : 'bg-secondary'} fs-9 px-1.5 py-0.5">${item.kind === 'project' ? 'PROJECT' : 'TASK'}</span>
                                <a href="${item.url}" class="fw-bold fs-7 text-dark text-truncate text-decoration-none">${item.title}</a>
                            </div>
                            <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                ${statusBadgeMap[item.status] || ''}
                                <span class="fs-8 text-muted">${formatShort(item.start_date || item.due_date)} - ${formatShort(item.due_date)} (${pos.duration}d)</span>
                            </div>
                        </div>
                        <div class="flex-grow-1 px-2">
                            <div class="timeline-bar-track position-relative bg-light border" style="height: 18px; border-radius: 999px;">
                                <div class="timeline-bar-fill ${getBarColor(item)} d-flex align-items-center justify-content-center text-white fs-9 fw-bold px-2 text-truncate"
                                     style="width: ${pos.widthPct}%; margin-left: ${pos.leftPct}%; height: 100%; border-radius: 999px;">
                                    ${pos.duration}d
                                </div>
                            </div>
                        </div>
                        <div style="width: 160px; flex-shrink: 0;" class="d-flex align-items-center justify-content-end gap-2">
                            <span class="rounded-circle bg-light text-dark fw-bold d-inline-flex align-items-center justify-content-center fs-9 border" style="width: 26px; height: 26px;" title="${person}">${initialsOf(person)}</span>
                            <a href="${item.url}" class="btn btn-sm btn-light border py-0.5 px-2 fs-8" title="Open Board">
                                <i class="fa-solid fa-arrow-up-right-from-square text-primary"></i>
                            </a>
                        </div>
                    </div>
                `);
            });
        }
    }

    function renderMasterTimelineSchedulerTable() {
        const $tbody = $('#masterTimelineSchedulerTableBody').empty();
        if (!$tbody.length) return;

        const items = getFilteredItems();
        $('#schedulerCountSummary').text(`${allProjects.length} Projects • ${allTasks.length} Tasks`);

        const statusBadgeMap = {
            todo: '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fs-8">To Do</span>',
            'in-progress': '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 fs-8">In Progress</span>',
            review: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-1 fs-8">Review</span>',
            completed: '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fs-8">Complete</span>'
        };

        if (!items.length) {
            $tbody.html('<tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada item jadwal sesuai filter.</td></tr>');
            return;
        }

        items.forEach(function (it) {
            const isProj = it.kind === 'project';
            const rowKey = `${it.kind}-${it.id}`;
            const startDateVal = it.start_date || it.due_date || '';
            const dueDateVal = it.due_date || it.start_date || '';
            const priorityVal = it.priority || 'Medium';
            const durationDays = (startDateVal && dueDateVal)
                ? Math.max(1, Math.round((new Date(dueDateVal) - new Date(startDateVal)) / 86400000) + 1)
                : 1;
            const person = isProj ? it.lead_name : it.assignee_name;
            const parentLabel = isProj ? 'Portfolio Project' : (it.project_title || '-');

            $tbody.append(`
                <tr id="row-master-sched-${rowKey}" class="${isProj ? 'table-light' : ''}">
                    <td class="py-2.5 px-3">
                        <span class="badge ${isProj ? 'bg-primary' : 'bg-secondary-subtle text-dark'} rounded-pill px-2 py-1 fs-8 fw-semibold">
                            ${isProj ? '<i class="fa-solid fa-layer-group me-1"></i> Project' : '<i class="fa-solid fa-check me-1"></i> Task'}
                        </span>
                    </td>
                    <td class="py-2.5 px-2">
                        <a href="${it.url}" class="fw-bold text-dark text-decoration-none d-block">${it.title}</a>
                        <span class="fs-8 text-muted"><code>${it.code}</code> &bull; ${parentLabel} &bull; ${person}</span>
                    </td>
                    <td class="py-2.5 px-2">${statusBadgeMap[it.status] || it.status}</td>
                    <td class="py-2.5 px-2">
                        <select class="form-select form-select-sm fs-8 py-1 master-sched-priority" data-row-key="${rowKey}">
                            <option value="Normal" ${priorityVal === 'Normal' ? 'selected' : ''}>Normal</option>
                            <option value="Medium" ${priorityVal === 'Medium' ? 'selected' : ''}>Medium</option>
                            <option value="High" ${priorityVal === 'High' ? 'selected' : ''}>High</option>
                            <option value="Urgent" ${priorityVal === 'Urgent' ? 'selected' : ''}>Urgent</option>
                        </select>
                    </td>
                    <td class="py-2.5 px-2">
                        <input type="date" class="form-control form-control-sm fs-8 py-1 master-sched-start" data-row-key="${rowKey}" value="${startDateVal}">
                    </td>
                    <td class="py-2.5 px-2">
                        <input type="date" class="form-control form-control-sm fs-8 py-1 master-sched-due" data-row-key="${rowKey}" value="${dueDateVal}">
                    </td>
                    <td class="py-2.5 px-2">
                        <span class="badge bg-white text-dark border fs-8 px-2 py-1" id="master-dur-${rowKey}">
                            <i class="fa-regular fa-clock me-1 text-primary"></i> ${durationDays}d
                        </span>
                    </td>
                    <td class="py-2.5 px-2">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary fs-9 py-0.5 px-1.5 btn-master-preset" data-row-key="${rowKey}" data-days="7" title="+1 Week">+1w</button>
                            <button type="button" class="btn btn-outline-secondary fs-9 py-0.5 px-1.5 btn-master-preset" data-row-key="${rowKey}" data-days="14" title="+2 Weeks">+2w</button>
                            <button type="button" class="btn btn-outline-secondary fs-9 py-0.5 px-1.5 btn-master-preset" data-row-key="${rowKey}" data-days="30" title="+1 Month">+1m</button>
                            <button type="button" class="btn btn-outline-primary fs-9 py-0.5 px-1.5 btn-master-preset" data-row-key="${rowKey}" data-days="90" title="+3 Months">Q4</button>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-end">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light border btn-save-master-sched" data-kind="${it.kind}" data-id="${it.id}" data-row-key="${rowKey}" title="Simpan ke Database">
                                <i class="fa-solid fa-check text-success"></i>
                            </button>
                            <a href="${it.url}" class="btn btn-light border" title="Buka Board">
                                <i class="fa-solid fa-arrow-up-right-from-square text-primary"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    function updateRowDurationBadge(rowKey) {
        const s = $(`.master-sched-start[data-row-key="${rowKey}"]`).val();
        const d = $(`.master-sched-due[data-row-key="${rowKey}"]`).val();
        const days = (s && d) ? Math.max(1, Math.round((new Date(d) - new Date(s)) / 86400000) + 1) : 1;
        $(`#master-dur-${rowKey}`).html(`<i class="fa-regular fa-clock me-1 text-primary"></i> ${days}d`);
    }

    $(document).on('change', '.master-sched-start, .master-sched-due', function () {
        updateRowDurationBadge($(this).data('row-key'));
    });

    $(document).on('click', '.btn-master-preset', function () {
        const rowKey = $(this).data('row-key');
        const addDays = parseInt($(this).data('days'), 10) || 7;
        const $start = $(`.master-sched-start[data-row-key="${rowKey}"]`);
        const $due = $(`.master-sched-due[data-row-key="${rowKey}"]`);
        const base = $start.val() ? new Date($start.val()) : new Date();
        if (!$start.val()) {
            $start.val(base.toISOString().slice(0, 10));
        }
        const newDue = new Date(base.getTime() + (addDays * 86400000));
        $due.val(newDue.toISOString().slice(0, 10));
        updateRowDurationBadge(rowKey);
    });

    $(document).on('click', '.btn-save-master-sched', function () {
        const btn = $(this);
        const kind = btn.data('kind');
        const id = btn.data('id');
        const rowKey = btn.data('row-key');
        const priority = $(`.master-sched-priority[data-row-key="${rowKey}"]`).val();
        const startDate = $(`.master-sched-start[data-row-key="${rowKey}"]`).val() || null;
        const dueDate = $(`.master-sched-due[data-row-key="${rowKey}"]`).val() || null;

        AppApi.patch("{{ route('workspace.calendar-timeline.schedule') }}", {
            kind: kind,
            id: id,
            priority: priority,
            start_date: startDate,
            due_date: dueDate
        }, {
            button: btn,
            errorMessage: 'Gagal menyimpan jadwal.',
            onSuccess: function () {
                const list = kind === 'project' ? allProjects : allTasks;
                const targetItem = list.find(x => String(x.id) === String(id));
                if (targetItem) {
                    targetItem.priority = priority;
                    targetItem.start_date = startDate;
                    targetItem.due_date = dueDate;
                }
                renderMasterCalendar();
            }
        });
    });

    $(document).on('click', '.master-tab-btn', function () {
        const target = $(this).data('target');
        $('.master-tab-btn').removeClass('active text-primary border-bottom border-2 border-primary').addClass('text-secondary border-0');
        $(this).addClass('active text-primary border-bottom border-2 border-primary').removeClass('text-secondary border-0');
        $('.view-content').removeClass('active');
        $(target).addClass('active');
    });

    $(document).on('click', '.cal-subtab-btn', function () {
        const sub = $(this).data('subview');
        $('.cal-subtab-btn').removeClass('active');
        $(this).addClass('active');
        $('#subviewMasterGrid, #subviewMasterTimeline, #subviewMasterScheduleManager').addClass('d-none');
        if (sub === 'grid') {
            $('#subviewMasterGrid').removeClass('d-none');
        } else if (sub === 'timeline') {
            $('#subviewMasterTimeline').removeClass('d-none');
        } else if (sub === 'schedule-manager') {
            $('#subviewMasterScheduleManager').removeClass('d-none');
            renderMasterTimelineSchedulerTable();
        }
    });

    $(document).on('click', '#btnMasterPrevMonth', function () {
        currentMonthDate = new Date(currentMonthDate.getFullYear(), currentMonthDate.getMonth() - 1, 1);
        renderMasterCalendar();
    });

    $(document).on('click', '#btnMasterNextMonth', function () {
        currentMonthDate = new Date(currentMonthDate.getFullYear(), currentMonthDate.getMonth() + 1, 1);
        renderMasterCalendar();
    });

    $(document).on('click', '#btnMasterToday', function () {
        currentMonthDate = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
        renderMasterCalendar();
    });

    $(document).on('click', '#ganttGroupingToggle button', function () {
        $('#ganttGroupingToggle button').removeClass('active');
        $(this).addClass('active');
        ganttGrouping = $(this).data('group') || 'by-project';
        renderMasterCalendar();
    });

    function renderRoadmapCards() {
        const $container = $('#roadmapProjectsContainer').empty();
        if (!$container.length) return;

        const projFilter = $('#selectMasterProject').val() || 'all';
        const filteredProjects = allProjects.filter(p => projFilter === 'all' || String(p.id) === String(projFilter));

        if (!filteredProjects.length) {
            $container.html('<div class="text-center text-muted py-4 fs-7">Belum ada proyek pada filter ini.</div>');
            return;
        }

        const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const fmtShort = (d) => {
            if (!d) return '-';
            const p = d.split('-');
            return p.length === 3 ? `${shortMonths[parseInt(p[1], 10) - 1]} ${parseInt(p[2], 10)}` : d;
        };

        filteredProjects.forEach(function (proj) {
            const childTasks = allTasks.filter(t => String(t.project_id) === String(proj.id));
            const doneCount = childTasks.filter(t => t.status === 'completed').length;
            const totalCount = childTasks.length;
            const isComplete = proj.status === 'completed' || proj.progress >= 100;

            $container.append(`
                <div class="p-3 border rounded-4 bg-light-subtle shadow-2xs">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="p-1.5 rounded-2 bg-primary-subtle text-primary"><i class="fa-solid fa-folder-tree"></i></span>
                            <a href="${proj.url}" class="fw-bold text-dark fs-6 text-decoration-none">${proj.title}</a>
                            <span class="badge bg-light text-muted border font-monospace fs-9">${proj.code}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <a href="${proj.url}" class="btn btn-sm btn-outline-primary fs-8 py-0.5 px-2 rounded-2" title="View Deliverables Breakdown">
                                <i class="fa-solid fa-list-check me-1"></i> Breakdown
                            </a>
                            <span class="badge ${isComplete ? 'bg-success' : 'bg-primary'}">${isComplete ? 'Delivered' : 'On Track'} (${proj.progress}%)</span>
                        </div>
                    </div>
                    <div class="progress mb-2" style="height: 10px;">
                        <div class="progress-bar ${isComplete ? 'bg-success' : 'bg-primary'}" style="width: ${proj.progress}%;"></div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between fs-8 text-muted">
                        <span><i class="fa-regular fa-calendar me-1"></i> ${fmtShort(proj.start_date)} - ${fmtShort(proj.due_date)}</span>
                        <span>Lead: ${proj.lead_name} &bull; <strong class="text-primary">${doneCount}/${totalCount} Tasks Complete</strong></span>
                    </div>
                </div>
            `);
        });
    }

    function renderLifecyclePhases() {
        const $tbody = $('#lifecyclePhasesTableBody').empty();
        if (!$tbody.length) return;

        const projFilter = $('#selectMasterProject').val() || 'all';
        const filteredProjects = allProjects.filter(p => projFilter === 'all' || String(p.id) === String(projFilter));

        if (!filteredProjects.length) {
            $tbody.html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada fase proyek di database.</td></tr>');
            return;
        }

        const initialsOf = (name) => (name || 'U').split(' ').map(s => s.charAt(0).toUpperCase()).slice(0, 2).join('');
        const statusInfo = {
            completed: ['bg-success', 'Completed'],
            'in-progress': ['bg-primary', 'In Progress'],
            review: ['bg-warning text-dark', 'Review'],
            todo: ['bg-secondary', 'Upcoming']
        };

        filteredProjects.forEach(function (proj, idx) {
            const childTasks = allTasks.filter(t => String(t.project_id) === String(proj.id));
            const days = (proj.start_date && proj.due_date)
                ? Math.max(1, Math.round((new Date(proj.due_date) - new Date(proj.start_date)) / 86400000) + 1)
                : 1;
            const st = statusInfo[proj.status] || statusInfo.todo;

            $tbody.append(`
                <tr>
                    <td class="ps-4 text-muted fw-bold">${idx + 1}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-circle p-1 ${st[0]}"></span>
                            <a href="${proj.url}" class="fw-bold text-dark text-decoration-none">Phase ${idx + 1}: ${proj.title}</a>
                        </div>
                        <span class="text-muted fs-8 font-monospace">${proj.code} &bull; Priority: ${proj.priority}</span>
                    </td>
                    <td><code>${proj.start_date || '-'} - ${proj.due_date || '-'}</code> <span class="badge bg-light text-muted border ms-1">${days}d</span></td>
                    <td><span class="badge bg-primary-subtle text-primary">${childTasks.length} Tasks</span></td>
                    <td>
                        <div class="d-flex align-items-center gap-1.5">
                            <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center fs-9" style="width: 24px; height: 24px;">${initialsOf(proj.lead_name)}</span>
                            <span class="fs-8">${proj.lead_name}</span>
                        </div>
                    </td>
                    <td><span class="badge ${st[0]}">${st[1]}</span></td>
                    <td class="pe-4 text-end">
                        <a href="${proj.url}" class="btn btn-sm btn-light border rounded-2" title="Buka Proyek"><i class="fa-solid fa-pen-to-square"></i></a>
                    </td>
                </tr>
            `);
        });
    }

    $(document).on('click', '#roadmapScaleToggle button', function () {
        $('#roadmapScaleToggle button').removeClass('active');
        $(this).addClass('active');
    });

    $(document).on('click', '#btnSaveLifecycleConfig', function () {
        try {
            localStorage.setItem('sdn_lifecycle_config', JSON.stringify({
                kickoff: $('#cfgKickoffDate').val(),
                deadline: $('#cfgHardDeadline').val(),
                cadence: $('#cfgCadence').val(),
                workDays: $('#cfgWorkDays').val(),
                autoCascade: $('#ctAutoCascade').is(':checked'),
                criticalPath: $('#ctCriticalPath').is(':checked')
            }));
        } catch (e) {}
        if (window.showAppToast) window.showAppToast('success', 'Konfigurasi lifecycle & milestone berhasil disimpan.');
    });

    $('#selectMasterScope, #selectMasterProject, #masterTimelineStatusFilter').on('change', function () {
        renderMasterCalendar();
        renderMasterTimelineSchedulerTable();
        renderRoadmapCards();
        renderLifecyclePhases();
    });

    renderMasterCalendar();
    renderMasterTimelineSchedulerTable();
    renderRoadmapCards();
    renderLifecyclePhases();
});
</script>
@endpush
@endsection
