@extends('layouts.app')

@php
    $selectedProject = $selectedProjectId !== ''
        ? $projects->firstWhere('id', (int) $selectedProjectId)
        : null;
    $pageTitle = ($selectedProject ? $selectedProject->title . ' — ' : '') . 'Kanban Task - Workspace - Syncboard';
    $currentPage = 'kanban-task';
    $currentModule = 'workspace';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/calendar.css') }}">
@endpush

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-info">
            <i class="fa-solid fa-list-check fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">
                Kanban Tasks{{ $selectedProject ? ' — ' . $selectedProject->title : '' }}
            </h1>
            <span class="text-muted fs-7">
                {{ $selectedProject ? 'Kode Proyek: ' . $selectedProject->code . ' • Kelola tugas khusus proyek ini' : 'Kelola daftar seluruh tugas proyek dan progres status secara dinamis' }}
            </span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 195px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari task / kode...">
            </div>
            @if ($selectedProjectId === '')
                <select class="form-select fs-7" id="filterProject" style="width: 185px;">
                    <option value="">Semua Proyek</option>
                    @foreach ($projects as $prj)
                        <option value="{{ $prj->id }}">{{ $prj->title }}</option>
                    @endforeach
                </select>
            @else
                <input type="hidden" id="filterProject" value="{{ $selectedProjectId }}">
            @endif
            <select class="form-select fs-7" id="filterPriority" style="width: 140px;">
                <option value="">Semua Prioritas</option>
                <option value="Urgent">Urgent</option>
                <option value="High">High</option>
                <option value="Medium">Medium</option>
                <option value="Normal">Normal</option>
            </select>
            <button type="submit" class="btn btn-outline-primary fs-7 fw-semibold">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
            </button>
            <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
                <i class="fa-solid fa-rotate-left"></i>
            </button>
        </form>
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addTaskModal">
            <i class="fa-solid fa-plus"></i> Add Task
        </button>
    </div>
</section>

@if ($selectedProject)
<nav class="bg-white border-bottom px-4 pt-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <ul class="nav nav-tabs border-bottom-0 gap-1 fs-7 fw-semibold" id="kanbanProjectViewTabs">
        <li class="nav-item">
            <button type="button" class="nav-link active text-primary border-bottom border-2 border-primary bg-transparent px-3 py-2 view-tab-btn" data-target="#viewBoard">
                <i class="fa-solid fa-table-columns text-primary me-1"></i> Kanban Board
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewList">
                <i class="fa-solid fa-list-check text-info me-1"></i> Board &amp; List View
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewPortfolio">
                <i class="fa-solid fa-chart-pie me-1" style="color: #6366f1;"></i> Portofolio Dashboard
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewSprintAnalytics">
                <i class="fa-solid fa-gauge-high text-success me-1"></i> Sprint Analytics
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewTimeline">
                <i class="fa-regular fa-calendar-days me-1" style="color: #0d9488;"></i> Calendar &amp; Timeline
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewOverview">
                <i class="fa-solid fa-circle-info text-warning me-1"></i> Overview
            </button>
        </li>
    </ul>
</nav>
@endif

<div class="view-wrapper flex-grow-1 p-4" style="min-width: 0; overflow-x: hidden;">
    <div id="viewBoard" class="view-content active" style="max-width: 100%; overflow-x: auto;">
        <div id="asyncTableContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat papan tugas...</div>
            </div>
        </div>
    </div>

    @if ($selectedProject)
    <div id="viewPortfolio" class="view-content">
        <div id="portfolioAsyncContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat portofolio dashboard proyek...</div>
            </div>
        </div>
    </div>

    <div id="viewSprintAnalytics" class="view-content">
        <div id="sprintAnalyticsAsyncContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat sprint analytics proyek...</div>
            </div>
        </div>
    </div>

    <div id="viewList" class="view-content" style="max-width: 100%; overflow-x: auto;">
        <div class="card shadow-sm border rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h5 class="fw-extrabold text-dark mb-0">Board &amp; List Tasks View</h5>
                    <span class="text-muted fs-8">Switch between interactive grid cards and structured tabular task data.</span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <ul class="nav nav-pills bg-light p-1 rounded-3 board-list-subtabs fs-8 fw-semibold">
                        <li class="nav-item">
                            <button type="button" class="nav-link active px-3 py-1.5" id="btnSubGridBoard">
                                <i class="fa-solid fa-grip me-1"></i> Grid Board
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link px-3 py-1.5" id="btnSubTableList">
                                <i class="fa-solid fa-table-list me-1"></i> Table List
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="subviewGridBoard" class="board-list-subview active">
                <div id="boardGridCardsContainer" style="display: grid; grid-template-columns: repeat(4, minmax(280px, 1fr)); gap: 1rem; min-width: 1168px;"></div>
            </div>

            <div id="subviewTableList" class="board-list-subview">
                <div class="table-responsive border rounded-3 overflow-hidden">
                    <table class="table table-hover align-middle mb-0 fs-7 timeline-schedule-table">
                        <thead>
                            <tr>
                                <th class="ps-3">Code</th>
                                <th>Task &amp; Tags</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th style="width: 150px;">Checklist / Progress</th>
                                <th>Assignee</th>
                                <th>Estimate</th>
                                <th>Due Date</th>
                                <th class="pe-3 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="boardListTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div id="viewTimeline" class="view-content">
        <div class="card shadow-sm border rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light border" id="calPrevMonth" title="Bulan Sebelumnya">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <h5 class="fw-extrabold mb-0 px-2" id="calMonthLabel">-</h5>
                    <button type="button" class="btn btn-sm btn-light border" id="calNextMonth" title="Bulan Berikutnya">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary ms-1 fs-8" id="calTodayBtn">Today</button>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2 fs-8">
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">To Do</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">In Progress</span>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Review</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Completed</span>
                    </div>
                    <ul class="nav nav-pills bg-light p-1 rounded-3 calendar-subtabs fs-8 fw-semibold" role="tablist">
                        <li class="nav-item">
                            <button type="button" class="nav-link active px-3 py-1.5" id="btnModeCalendar">
                                <i class="fa-regular fa-calendar me-1"></i> Calendar Grid
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link px-3 py-1.5" id="btnModeGantt">
                                <i class="fa-solid fa-bars-staggered me-1"></i> Gantt Timeline
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="text-muted fs-8 mb-3">
                <i class="fa-solid fa-circle-info text-primary me-1"></i>
                <strong>Schedule Manager</strong> &mdash; Klik pada task mana pun untuk melihat atau mengubah jadwal <em>due date</em>-nya.
            </div>

            <div id="calGridWrapper">
                <div class="mb-2 text-center fw-bold fs-8 text-uppercase text-muted" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="calGridDays" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;"></div>
            </div>

            <div id="ganttTimelineWrapper" class="d-none">
                <div class="border rounded-4 overflow-hidden bg-white">
                    <div class="gantt-grid-header">
                        <div>Task &amp; Assignee</div>
                        <div class="text-center">W1 (1-7)</div>
                        <div class="text-center">W2 (8-14)</div>
                        <div class="text-center">W3 (15-21)</div>
                        <div class="text-center">W4 (22-31)</div>
                        <div class="text-end">Status &amp; Due</div>
                    </div>
                    <div id="ganttTimelineRows" class="p-3 d-flex flex-column gap-2"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="viewOverview" class="view-content">
        <div class="card shadow-sm border rounded-4 p-4 bg-white">
            <h6 class="fw-bold mb-2">Project Overview — {{ $selectedProject->title }}</h6>
            <p class="text-secondary fs-7 mb-2">{{ $selectedProject->description ?? 'Belum ada deskripsi proyek.' }}</p>
            <div class="d-flex flex-wrap gap-3 fs-8 text-muted">
                <span><strong>Kode:</strong> {{ $selectedProject->code }}</span>
                <span><strong>Kategori:</strong> {{ $selectedProject->category ?? '-' }}</span>
                <span><strong>Status:</strong> {{ $selectedProject->status }}</span>
                <span><strong>Progress:</strong> {{ $selectedProject->progress }}%</span>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Task Detail Modal (Template 2-Column Layout) -->
<div class="modal fade" id="taskDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header bg-white border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary-subtle text-primary fw-bold fs-8 px-2.5 py-1 rounded-2" id="detailTaskCode">-</span>
                    <span class="badge bg-light text-dark border fs-8" id="detailTaskProjectTitle">-</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0">
                    <!-- Left Column: Title, Description, Progress & Activity -->
                    <div class="col-12 col-lg-8 p-4">
                        <h4 class="fw-extrabold text-dark mb-2" id="detailTaskTitle">-</h4>
                        <p class="text-secondary fs-7 mb-4" id="detailTaskDescription">-</p>

                        <div class="mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="fw-bold mb-0 fs-7 text-uppercase text-muted">
                                    <i class="fa-regular fa-square-check text-primary me-1"></i> Checklist Subtasks
                                </h6>
                                <span class="fs-8 fw-bold text-primary" id="detailTaskProgressLabel">0 of 0 completed</span>
                            </div>
                            <div class="progress rounded-pill mb-3" style="height: 8px;">
                                <div class="progress-bar bg-primary rounded-pill" id="detailTaskProgressBar" style="width: 0%"></div>
                            </div>
                            <div id="detailTaskSubtasksList" class="d-flex flex-column gap-2"></div>
                        </div>

                        <div>
                            <h6 class="fw-bold mb-3 fs-7 text-uppercase text-muted">
                                <i class="fa-regular fa-comments text-primary me-1"></i> Activity &amp; Info
                            </h6>
                            <div id="detailTaskActivityList" class="d-flex flex-column gap-3"></div>
                        </div>
                    </div>

                    <!-- Right Column: Status, Timeline Schedule, Priority & Assignees -->
                    <div class="col-12 col-lg-4 bg-light-subtle border-start p-4 d-flex flex-column gap-4">
                        <div>
                            <label class="fs-8 text-uppercase fw-bold text-muted d-block mb-2">Status</label>
                            <select id="detailTaskStatusSelect" class="form-select form-select-sm fw-semibold">
                                <option value="todo">To Do</option>
                                <option value="in-progress">In Progress</option>
                                <option value="review">Review</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>

                        <div class="p-3 bg-white border rounded-3">
                            <div class="fs-8 text-uppercase fw-bold text-muted mb-2">
                                <i class="fa-regular fa-calendar me-1"></i> Timeline Schedule
                            </div>
                            <div class="d-flex flex-column gap-1 fs-8 mb-3">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Start Date:</span>
                                    <span class="fw-semibold text-dark" id="detailTaskStartDate">-</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Due Date:</span>
                                    <span class="fw-semibold text-dark" id="detailTaskDueDateText">-</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Duration:</span>
                                    <span class="fw-bold text-primary" id="detailTaskDuration">-</span>
                                </div>
                            </div>
                            <label class="fs-8 fw-semibold text-muted mb-1">Ubah Due Date</label>
                            <div class="input-group input-group-sm">
                                <input type="date" id="detailTaskDueDateInput" class="form-control">
                                <button type="button" class="btn btn-primary" id="btnSaveDetailSchedule">Simpan</button>
                            </div>
                        </div>

                        <div>
                            <label class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Priority</label>
                            <span class="badge fs-8 px-2.5 py-1" id="detailTaskPriorityBadge">-</span>
                        </div>

                        <div>
                            <label class="fs-8 text-uppercase fw-bold text-muted d-block mb-2">Assignee</label>
                            <div class="d-flex align-items-center gap-2 p-2 bg-white border rounded-3">
                                <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" id="detailTaskAssigneeAvatar">?</div>
                                <div>
                                    <div class="fw-bold text-dark fs-7" id="detailTaskAssigneeName">-</div>
                                    <div class="text-muted fs-8">Assigned Member</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-auto pt-2 border-top d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm flex-grow-1 fw-semibold" id="btnDetailOpenEditModal">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Lengkap
                            </button>
                            <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Calendar Task Schedule Breakdown Modal (Template Style) -->
<div class="modal fade" id="calendarScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0">
                        <i class="fa-regular fa-calendar-check text-primary me-2"></i>
                        Schedule Breakdown — <span id="calModalDateLabel" class="text-primary"></span>
                    </h5>
                    <small class="text-muted fs-8">Klik status atau tombol Edit untuk mengubah jadwal maupun progres task secara langsung</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="calModalTaskList"></div>
            <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold" id="calModalQuickAddBtn">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Task di Tanggal Ini
                </button>
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('workspace.kanban-task.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Project</label>
                        <select name="project_id" class="form-select" required>
                            <option value="">-- Pilih Proyek --</option>
                            @foreach ($projects as $prj)
                                <option value="{{ $prj->id }}" @selected((string) $selectedProjectId === (string) $prj->id)>{{ $prj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Task Code (Optional)</label>
                        <input type="text" name="task_code" class="form-control" placeholder="TSK-XXX">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Task Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="todo">To Do</option>
                            <option value="in-progress">In Progress</option>
                            <option value="review">Review</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Priority</label>
                        <select name="priority" class="form-select" required>
                            <option value="Normal">Normal</option>
                            <option value="Medium">Medium</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Assignee</label>
                        <select name="assignee_id" class="form-select">
                            <option value="">-- Pilih Assignee --</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Estimate (Hours)</label>
                        <input type="number" name="estimate_hours" class="form-control" step="0.5" min="0" value="8">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Due Date</label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Task</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" id="editTaskForm" class="modal-content rounded-4 border-0 shadow-lg">
            @csrf
            @method('PUT')
            <input type="hidden" name="project_id" id="editTaskProjectId">
            <input type="hidden" name="progress" id="editTaskProgress">
            <input type="hidden" name="estimate_hours" id="editTaskEstimate">
            <input type="hidden" name="subtasks_json" id="editTaskSubtasksJson">

            <div class="modal-header bg-white border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Task
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Task Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="editTaskTitle" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Description</label>
                        <textarea name="description" id="editTaskDescription" class="form-control" rows="3" placeholder="Deskripsi detail task..."></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Status / Column</label>
                        <select name="status" id="editTaskStatus" class="form-select" required>
                            <option value="todo">To Do</option>
                            <option value="in-progress">In Progress</option>
                            <option value="review">Review</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Priority Level</label>
                        <select name="priority" id="editTaskPriority" class="form-select" required>
                            <option value="Normal">Normal</option>
                            <option value="Medium">Medium</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Start Date</label>
                        <input type="date" name="start_date" id="editTaskStartDate" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Due Date</label>
                        <input type="date" name="due_date" id="editTaskDueDate" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Tags <span class="text-muted fw-normal fs-8">(comma separated)</span></label>
                        <input type="text" name="tags" id="editTaskTags" class="form-control" placeholder="e.g. BackendAPI, Frontend, UI">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Assign Team Members</label>
                        <div class="border rounded-3 p-2.5 bg-light-subtle" style="max-height: 155px; overflow-y: auto;">
                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <label class="d-flex align-items-center gap-2 p-2 bg-white border rounded-3 cursor-pointer mb-0">
                                        <input type="radio" name="assignee_id" value="" class="form-check-input mt-0 edit-task-assignee-radio">
                                        <span class="fs-7 text-muted">Unassigned</span>
                                    </label>
                                </div>
                                @foreach ($users as $u)
                                    <div class="col-12 col-sm-6">
                                        <label class="d-flex align-items-center gap-2 p-2 bg-white border rounded-3 cursor-pointer mb-0">
                                            <input type="radio" name="assignee_id" value="{{ $u->id }}" class="form-check-input mt-0 edit-task-assignee-radio">
                                            <span class="fs-7 fw-semibold text-dark">{{ $u->name }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-semibold fs-7 mb-0">Subtasks</label>
                            <button type="button" class="btn btn-sm btn-outline-primary fs-8" id="btnAddEditSubtask">
                                <i class="fa-solid fa-plus me-1"></i> Tambah Subtask
                            </button>
                        </div>
                        <div id="editTaskSubtasksList" class="d-flex flex-column gap-2"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top px-4 py-3">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-semibold px-4">Update Task</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function () {
    const portfolioCharts = {};
    const sprintCharts = {};
    let portfolioLoaded = false;
    let sprintLoaded = false;
    let calendarMonthDate = new Date();
    let calendarInitialized = false;

    function getCurrentTasksFromDom() {
        const el = document.getElementById('kanbanTasksJson');
        if (!el) return [];
        try {
            return JSON.parse(el.textContent || '[]');
        } catch (e) {
            return [];
        }
    }

    function getStatusPillClass(status) {
        if (status === 'completed') return 'badge-complete';
        if (status === 'review') return 'badge-review';
        if (status === 'in-progress') return 'badge-progress';
        return 'badge-todo';
    }

    let activeDetailTask = null;

    function openTaskDetailModal(t) {
        activeDetailTask = t;
        $('#detailTaskCode').text(t.task_code || 'TSK');
        $('#detailTaskProjectTitle').text('{{ $selectedProject?->title ?? "Workspace" }}');
        $('#detailTaskTitle').text(t.title || '-');
        $('#detailTaskDescription').text(t.description || 'Belum ada deskripsi untuk task ini.');

        const subtasks = Array.isArray(t.subtasks) ? t.subtasks : [];
        const doneSub = subtasks.filter(s => Boolean(s.done)).length;
        const pct = subtasks.length > 0 ? Math.round((doneSub / subtasks.length) * 100) : parseInt(t.progress || 0, 10);
        $('#detailTaskProgressLabel').text(subtasks.length > 0 ? `${doneSub} of ${subtasks.length} completed` : `${pct}%`);
        $('#detailTaskProgressBar').css('width', pct + '%');

        const $subList = $('#detailTaskSubtasksList');
        $subList.empty();
        if (!subtasks.length) {
            $subList.html('<div class="text-muted fs-8">Belum ada subtask. Klik Edit Lengkap untuk menambahkan subtask.</div>');
        } else {
            subtasks.forEach(function (st, idx) {
                const $item = $(`
                    <label class="d-flex align-items-center gap-2 p-2 bg-light border rounded-3 cursor-pointer mb-0">
                        <input type="checkbox" class="form-check-input mt-0 detail-subtask-checkbox" data-index="${idx}" ${st.done ? 'checked' : ''}>
                        <span class="fs-7 ${st.done ? 'text-decoration-line-through text-muted' : 'text-dark fw-semibold'}">${st.title}</span>
                    </label>
                `);
                $subList.append($item);
            });
        }

        $('#detailTaskStatusSelect').val(t.status || 'todo');
        $('#detailTaskStartDate').text(t.start_date || '-');
        $('#detailTaskDueDateText').text(t.due_date || '-');
        $('#detailTaskDueDateInput').val(t.due_date || '');

        let durationText = (t.estimate_hours || 0) + ' Hours';
        if (t.start_date && t.due_date) {
            const diffMs = new Date(t.due_date) - new Date(t.start_date);
            const diffDays = Math.max(1, Math.round(diffMs / 86400000) + 1);
            durationText = `${diffDays} Days (${t.estimate_hours || 0}h)`;
        }
        $('#detailTaskDuration').text(durationText);

        const prioClass = t.priority === 'Urgent'
            ? 'badge-priority-urgent'
            : (t.priority === 'High' ? 'badge-priority-high' : (t.priority === 'Medium' ? 'badge-priority-medium' : 'badge-priority-low'));
        $('#detailTaskPriorityBadge').attr('class', 'badge fs-8 px-2.5 py-1 ' + prioClass).text((t.priority || 'NORMAL').toUpperCase());

        const assigneeName = t.assignee_name || 'Unassigned';
        $('#detailTaskAssigneeName').text(assigneeName);
        $('#detailTaskAssigneeAvatar').text(assigneeName.charAt(0).toUpperCase());

        $('#detailTaskActivityList').html(`
            <div class="d-flex align-items-start gap-2 p-2.5 bg-light rounded-3">
                <i class="fa-solid fa-circle-info text-primary mt-1 fs-8"></i>
                <div class="fs-8 text-secondary">
                    Task <strong>${t.task_code}</strong> saat ini berstatus <strong>${t.status}</strong> dengan estimasi <strong>${t.estimate_hours || 0} jam</strong>.
                </div>
            </div>
        `);

        bootstrap.Modal.getOrCreateInstance(document.getElementById('taskDetailModal')).show();
    }

    function getTimelineBarClass(status) {
        if (status === 'completed') return 'timeline-bar-complete';
        if (status === 'review') return 'timeline-bar-review';
        if (status === 'in-progress') return 'timeline-bar-progress';
        return 'timeline-bar-todo';
    }

    function openCalendarScheduleModal(dateStr, dayTasks) {
        $('#calModalDateLabel').text(dateStr);
        $('#calModalQuickAddBtn').data('date', dateStr);

        const $list = $('#calModalTaskList');
        $list.empty();

        if (!dayTasks.length) {
            $list.html('<div class="text-center text-muted fs-7 py-4">Tidak ada task terjadwal pada tanggal ini.</div>');
        } else {
            dayTasks.forEach(function (t) {
                const $row = $(`
                    <div class="timeline-row mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-light text-dark border fs-8">${t.task_code}</span>
                                <span class="badge ${getStatusPillClass(t.status)} fs-8">${t.status}</span>
                                <span class="fs-8 text-muted"><i class="fa-regular fa-user me-1"></i>${t.assignee_name}</span>
                            </div>
                            <div class="fw-bold text-dark fs-7">${t.title}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="timeline-duration-badge">${t.estimate_hours || 0}h &bull; ${t.progress || 0}%</span>
                            <button type="button" class="btn btn-sm btn-outline-primary timeline-quick-btn btn-cal-edit-task">
                                <i class="fa-solid fa-pen me-1"></i> Edit Jadwal
                            </button>
                        </div>
                    </div>
                `);
                $row.find('.btn-cal-edit-task').on('click', function () {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarScheduleModal')).hide();
                    openEditTaskFromData(t);
                });
                $list.append($row);
            });
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarScheduleModal')).show();
    }

    function openEditTaskFromData(t) {
        $('#editTaskForm').attr('action', "{{ url('workspace/api-data/kanban-task') }}/" + t.id);
        $('#editTaskProjectId').val(t.project_id);
        $('#editTaskTitle').val(t.title);
        $('#editTaskProgress').val(t.progress);
        $('#editTaskStatus').val(t.status);
        $('#editTaskPriority').val(t.priority);
        const assigneeVal = String(t.assignee_id || '');
        $('.edit-task-assignee-radio').each(function () {
            $(this).prop('checked', $(this).val() === assigneeVal);
        });
        $('#editTaskEstimate').val(t.estimate_hours || 0);
        $('#editTaskStartDate').val(t.start_date || '');
        $('#editTaskDueDate').val(t.due_date || '');
        $('#editTaskTags').val(t.tags || t.task_code || '');
        $('#editTaskDescription').val(t.description || '');
        renderEditSubtaskInputs(Array.isArray(t.subtasks) ? t.subtasks : []);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editTaskModal')).show();
    }

    function renderCalendarAndGantt() {
        const $grid = $('#calGridDays');
        if (!$grid.length) return;

        const tasks = getCurrentTasksFromDom();
        if (!calendarInitialized) {
            const firstDated = tasks.find(t => t.due_date);
            if (firstDated) {
                const parts = firstDated.due_date.split('-');
                calendarMonthDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
            } else {
                calendarMonthDate = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
            }
            calendarInitialized = true;
        }

        const year = calendarMonthDate.getFullYear();
        const month = calendarMonthDate.getMonth();
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $('#calMonthLabel').text(`${monthNames[month]} ${year}`);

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
            const dayTasks = cell.dateStr
                ? tasks.filter(function (t) {
                    if (!t.due_date) return false;
                    const start = t.start_date || t.due_date;
                    return start <= cell.dateStr && cell.dateStr <= t.due_date;
                })
                : [];
            const $cell = $('<div>').addClass('cal-cell' + (cell.inMonth ? '' : ' bg-light-subtle opacity-75'));
            const $header = $('<div>').addClass('cal-cell-header');
            $header.append($('<span>').addClass('cal-date-num').text(cell.day));
            if (cell.inMonth && cell.dateStr) {
                const $addBtn = $('<button type="button" class="btn btn-sm btn-link text-decoration-none cal-cell-add-btn text-muted" title="Tambah Task pada tanggal ini"><i class="fa-solid fa-plus"></i></button>');
                $addBtn.on('click', function (e) {
                    e.stopPropagation();
                    $('#addTaskModal input[name="due_date"]').val(cell.dateStr);
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addTaskModal')).show();
                });
                $header.append($addBtn);
            }
            $cell.append($cellHeader = $header);

            dayTasks.slice(0, 3).forEach(function (t) {
                const $pill = $('<div>')
                    .addClass('cal-task-pill ' + getStatusPillClass(t.status) + ' text-truncate d-flex align-items-center gap-1 shadow-2xs')
                    .attr('title', `${t.task_code}: ${t.title} (${t.start_date || '-'} s/d ${t.due_date || '-'})`)
                    .html(`<i class="fa-solid fa-check-double fs-9"></i> <span class="fw-semibold">${t.title}</span>`);
                $pill.on('click', function (e) {
                    e.stopPropagation();
                    openTaskDetailModal(t);
                });
                $cell.append($pill);
            });

            if (dayTasks.length > 3) {
                const $more = $('<div>')
                    .addClass('fs-8 text-primary fw-bold px-1')
                    .css('cursor', 'pointer')
                    .text(`+${dayTasks.length - 3} more`);
                $more.on('click', function (e) {
                    e.stopPropagation();
                    openCalendarScheduleModal(cell.dateStr, dayTasks);
                });
                $cell.append($more);
            }

            $grid.append($cell);
        });

        // Render Gantt Timeline Rows (.gantt-grid-row dari calendar.css)
        const $ganttRows = $('#ganttTimelineRows');
        $ganttRows.empty();
        const monthPrefix = `${year}-${String(month + 1).padStart(2, '0')}-`;
        const monthTasks = tasks.filter(t => t.due_date && t.due_date.startsWith(monthPrefix));

        if (!monthTasks.length) {
            $ganttRows.html(`<div class="text-center text-muted fs-7 py-4">Tidak ada task terjadwal pada ${monthNames[month]} ${year}.</div>`);
        } else {
            monthTasks.forEach(function (t) {
                const dueDay = parseInt(t.due_date.split('-')[2], 10);
                const startPct = Math.max(0, Math.min(85, Math.round(((dueDay - 3) / daysInMonth) * 100)));
                const widthPct = Math.max(12, Math.min(100 - startPct, Math.round((3 / daysInMonth) * 100)));

                const $row = $(`
                    <div class="gantt-grid-row gantt-task-child-row gap-3">
                        <div>
                            <div class="fw-bold text-dark fs-7 text-truncate">${t.title}</div>
                            <div class="text-muted fs-8"><code>${t.task_code}</code> &bull; ${t.assignee_name}</div>
                        </div>
                        <div class="timeline-bar-track">
                            <div class="timeline-bar-fill ${getTimelineBarClass(t.status)}" style="margin-left: ${startPct}%; width: ${widthPct}%;"></div>
                        </div>
                        <div class="text-end">
                            <span class="badge ${getStatusPillClass(t.status)} fs-8 mb-1">${t.status}</span>
                            <div class="text-muted fs-8">${t.due_date}</div>
                        </div>
                    </div>
                `);
                $row.on('click', function () { openEditTaskFromData(t); });
                $ganttRows.append($row);
            });
        }
    }

    function destroyPortfolioCharts() {
        Object.keys(portfolioCharts).forEach(function (k) {
            if (portfolioCharts[k]) {
                portfolioCharts[k].destroy();
                delete portfolioCharts[k];
            }
        });
    }

    function renderPortfolioCharts() {
        const el = document.getElementById('workspaceDashboardChartData');
        if (!el || typeof Chart === 'undefined') return;

        let payload = {};
        try {
            payload = JSON.parse(el.textContent || '{}');
        } catch (e) {
            return;
        }

        destroyPortfolioCharts();

        const statusCtx = document.getElementById('chartTasksByStatus');
        if (statusCtx && payload.tasksByStatus) {
            portfolioCharts.tasksByStatus = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: payload.tasksByStatus.labels || [],
                    datasets: [{
                        data: payload.tasksByStatus.counts || [],
                        backgroundColor: ['#64748b', '#3b82f6', '#f59e0b', '#10b981'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } } }
                }
            });
        }

        const prioCtx = document.getElementById('chartTasksByPriority');
        if (prioCtx && payload.tasksByPriority) {
            portfolioCharts.tasksByPriority = new Chart(prioCtx, {
                type: 'bar',
                data: {
                    labels: payload.tasksByPriority.labels || [],
                    datasets: [{
                        label: 'Jumlah Task',
                        data: payload.tasksByPriority.counts || [],
                        backgroundColor: ['#ef4444', '#f97316', '#f59e0b', '#0ea5e9'],
                        borderRadius: 8,
                        maxBarThickness: 42
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        const progCtx = document.getElementById('chartProjectProgress');
        if (progCtx && payload.projectProgress) {
            portfolioCharts.projectProgress = new Chart(progCtx, {
                type: 'bar',
                data: {
                    labels: payload.projectProgress.labels || [],
                    datasets: [{
                        label: 'Progress (%)',
                        data: payload.projectProgress.progress || [],
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, max: 100 } }
                }
            });
        }
    }

    function loadPortfolioDashboardAsync() {
        const projectId = $('#filterProject').val() || '';
        if (!projectId || !$('#portfolioAsyncContainer').length) return;

        AppApi.loadHtml("{{ route('workspace.dashboard.async') }}", {
            project_id: projectId
        }, '#portfolioAsyncContainer', {
            errorMessage: 'Gagal memuat portofolio dashboard proyek.',
            onSuccess: function () {
                portfolioLoaded = true;
                renderPortfolioCharts();
            }
        });
    }

    function destroySprintCharts() {
        Object.keys(sprintCharts).forEach(function (k) {
            if (sprintCharts[k]) {
                sprintCharts[k].destroy();
                delete sprintCharts[k];
            }
        });
    }

    function renderSprintCharts() {
        const el = document.getElementById('sprintAnalyticsChartData');
        if (!el || typeof Chart === 'undefined') return;

        let payload = {};
        try {
            payload = JSON.parse(el.textContent || '{}');
        } catch (e) {
            return;
        }

        destroySprintCharts();

        const effortCtx = document.getElementById('chartSprintEffort');
        if (effortCtx && payload.effortBreakdown) {
            sprintCharts.effort = new Chart(effortCtx, {
                type: 'doughnut',
                data: {
                    labels: payload.effortBreakdown.labels || [],
                    datasets: [{
                        data: payload.effortBreakdown.values || [],
                        backgroundColor: ['#10b981', '#f59e0b'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } } }
                }
            });
        }

        const workCtx = document.getElementById('chartSprintWorkload');
        if (workCtx && payload.workloadByAssignee) {
            sprintCharts.workload = new Chart(workCtx, {
                type: 'bar',
                data: {
                    labels: payload.workloadByAssignee.labels || [],
                    datasets: [{
                        label: 'Hours',
                        data: payload.workloadByAssignee.hours || [],
                        backgroundColor: 'rgba(14, 165, 233, 0.85)',
                        borderRadius: 8,
                        maxBarThickness: 42
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    }

    function loadSprintAnalyticsAsync() {
        const projectId = $('#filterProject').val() || '';
        if (!projectId || !$('#sprintAnalyticsAsyncContainer').length) return;

        AppApi.loadHtml("{{ route('workspace.kanban-task.sprint-analytics') }}", {
            project_id: projectId
        }, '#sprintAnalyticsAsyncContainer', {
            errorMessage: 'Gagal memuat sprint analytics proyek.',
            onSuccess: function () {
                sprintLoaded = true;
                renderSprintCharts();
            }
        });
    }

    function renderBoardListView() {
        const $gridCards = $('#boardGridCardsContainer');
        const $tbody = $('#boardListTableBody');
        if (!$gridCards.length || !$tbody.length) return;

        const tasks = getCurrentTasksFromDom();
        $gridCards.empty();
        $tbody.empty();

        if (!tasks.length) {
            $gridCards.html('<div class="col-12 text-center text-muted py-4 fs-7">Belum ada task pada proyek ini.</div>');
            $tbody.html('<tr><td colspan="9" class="text-center text-muted py-4">Belum ada task pada proyek ini.</td></tr>');
            return;
        }

        tasks.forEach(function (t) {
            const subs = Array.isArray(t.subtasks) ? t.subtasks : [];
            const doneSubs = subs.filter(s => Boolean(s.done)).length;
            const pct = subs.length > 0 ? Math.round((doneSubs / subs.length) * 100) : parseInt(t.progress || 0, 10);
            const checklistLabel = subs.length > 0 ? `Checklist ${doneSubs}/${subs.length} (${pct}%)` : `Progress (${pct}%)`;
            const subShort = subs.length > 0 ? `${doneSubs}/${subs.length}` : `${pct}%`;
            const prioClass = t.priority === 'Urgent'
                ? 'badge-priority-urgent'
                : (t.priority === 'High' ? 'badge-priority-high' : (t.priority === 'Medium' ? 'badge-priority-medium' : 'badge-priority-low'));

            let durationDays = '1d';
            if (t.start_date && t.due_date) {
                const diff = Math.max(1, Math.round((new Date(t.due_date) - new Date(t.start_date)) / 86400000) + 1);
                durationDays = `${diff}d`;
            }

            const fmtShort = function (iso) {
                if (!iso) return '-';
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const p = iso.split('-');
                return `${months[parseInt(p[1], 10) - 1]} ${p[2]}`;
            };
            const dateRange = `${fmtShort(t.start_date)} - ${fmtShort(t.due_date)}`;

            const rawTags = (t.tags || t.task_code || 'Task').split(',').map(s => s.trim()).filter(Boolean);
            const tagColors = ['bg-primary-subtle text-primary', 'bg-info-subtle text-info', 'bg-danger-subtle text-danger', 'bg-warning-subtle text-warning'];
            const tagsHtml = rawTags.slice(0, 2).map((tg, idx) =>
                `<span class="badge ${tagColors[idx % tagColors.length]} fs-8 fw-semibold px-2 py-1 rounded-2">${tg}</span>`
            ).join('');

            const barClass = t.status === 'completed' ? 'bg-success' : (t.status === 'review' ? 'bg-warning' : (t.status === 'in-progress' ? 'bg-primary' : 'bg-danger'));
            const checklistLeft = subs.length > 0 ? 'Checklist' : 'Progress';
            const checklistRight = subs.length > 0 ? `${doneSubs}/${subs.length} (${pct}%)` : `${pct}%`;
            const initials = (t.assignee_name && t.assignee_name !== '-')
                ? t.assignee_name.split(' ').map(w => w.charAt(0)).join('').slice(0, 2).toUpperCase()
                : '?';

            // 1. Grid Board Card (responsive min-width 290px matching screenshot)
            const $col = $('<div>');
            const $card = $(`
                <div class="card border rounded-4 bg-white p-3 h-100 timeline-schedule-card" style="cursor: pointer; box-shadow: 0 1px 2px rgba(15,23,42,0.03);">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex flex-wrap gap-1">${tagsHtml}</div>
                        <span class="badge ${prioClass} fs-8 fw-bold">${(t.priority || 'NORMAL').toUpperCase()}</span>
                    </div>
                    <h6 class="fw-bold text-dark mb-1" style="font-size: 14px;">${t.title}</h6>
                    <p class="text-muted fs-8 mb-3" style="line-height: 1.45;">${t.description || 'Belum ada deskripsi task.'}</p>

                    <div class="d-flex align-items-center justify-content-between fs-8 text-muted mb-2 mt-auto">
                        <span><i class="fa-regular fa-calendar text-primary me-1"></i>${dateRange}</span>
                        <span class="timeline-duration-badge">${durationDays}</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between fs-8 mb-1">
                            <span class="text-muted">${checklistLeft}</span>
                            <span class="fw-semibold text-dark">${checklistRight}</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 4px; background-color: #f1f5f9;">
                            <div class="progress-bar ${barClass} rounded-pill" style="width: ${pct}%"></div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between fs-8 text-muted">
                        <div class="d-flex align-items-center">
                            <span class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center border border-2 border-white shadow-xs" style="width: 26px; height: 26px; font-size: 10px;" title="${t.assignee_name || 'Unassigned'}">${initials}</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span title="Subtasks"><i class="fa-solid fa-folder text-secondary me-1"></i>${subs.length}</span>
                            <span title="Estimate"><i class="fa-regular fa-comment text-secondary me-1"></i>${Math.round(t.estimate_hours || 0)}</span>
                        </div>
                    </div>
                </div>
            `);
            $card.on('click', function () {
                openTaskDetailModal(t);
            });
            $col.append($card);
            $gridCards.append($col);

            // 2. Table List Row
            const $tr = $(`
                <tr>
                    <td class="ps-3"><code>${t.task_code}</code></td>
                    <td>
                        <a href="#" class="fw-bold text-dark text-decoration-none btn-list-open-detail">${t.title}</a>
                        ${t.tags ? `<div class="text-muted fs-8 mt-0.5"><i class="fa-solid fa-tag me-1 text-primary"></i>${t.tags}</div>` : ''}
                    </td>
                    <td><span class="badge ${getStatusPillClass(t.status)} fs-8">${t.status}</span></td>
                    <td><span class="badge ${prioClass} fs-8">${t.priority}</span></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height: 6px;">
                                <div class="progress-bar bg-primary" style="width: ${pct}%"></div>
                            </div>
                            <span class="fs-8 fw-bold text-dark">${subShort}</span>
                        </div>
                    </td>
                    <td class="text-secondary fs-8">${t.assignee_name || '-'}</td>
                    <td class="fw-semibold fs-8">${t.estimate_hours || 0}h</td>
                    <td class="text-secondary fs-8">${t.due_date || '-'}</td>
                    <td class="pe-3 text-end">
                        <button type="button" class="btn btn-sm btn-light border btn-list-open-detail" title="Detail Task">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-light border btn-list-open-edit" title="Edit Task">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                    </td>
                </tr>
            `);

            $tr.find('.btn-list-open-detail').on('click', function (e) {
                e.preventDefault();
                openTaskDetailModal(t);
            });
            $tr.find('.btn-list-open-edit').on('click', function () {
                openEditTaskFromData(t);
            });
            $tbody.append($tr);
        });
    }

    function loadTasksAsync() {
        AppApi.loadHtml("{{ route('workspace.kanban-task.async') }}", {
            search: $('#filterSearch').val() || '',
            project_id: $('#filterProject').val() || '',
            priority: $('#filterPriority').val() || ''
        }, '#asyncTableContainer', {
            button: $('#filterForm button[type="submit"]'),
            errorMessage: 'Gagal memuat data task.',
            onSuccess: function () {
                if (portfolioLoaded) {
                    loadPortfolioDashboardAsync();
                }
                if (sprintLoaded) {
                    loadSprintAnalyticsAsync();
                }
                renderCalendarAndGantt();
                renderBoardListView();
            }
        });
    }

    $(document).on('submit', '#filterForm', function (e) {
        e.preventDefault();
        loadTasksAsync();
    });

    $(document).on('click', '#btnResetFilter', function () {
        $('#filterSearch').val('');
        @if ($selectedProjectId === '')
            $('#filterProject').val('');
        @endif
        $('#filterPriority').val('');
        loadTasksAsync();
    });

    function renderEditSubtaskInputs(subtasks) {
        const $list = $('#editTaskSubtasksList');
        $list.empty();
        (subtasks || []).forEach(function (st) {
            appendEditSubtaskRow(st.title || '', Boolean(st.done));
        });
        syncEditSubtasksJson();
    }

    function appendEditSubtaskRow(title, done) {
        const $item = $(`
            <div class="input-group input-group-sm edit-subtask-row">
                <span class="input-group-text bg-white">
                    <input class="form-check-input mt-0 edit-subtask-done" type="checkbox" ${done ? 'checked' : ''}>
                </span>
                <input type="text" class="form-control edit-subtask-title" placeholder="Nama subtask...">
                <button type="button" class="btn btn-outline-danger btn-remove-subtask"><i class="fa-solid fa-xmark"></i></button>
            </div>
        `);
        $item.find('.edit-subtask-title').val(title || '');
        $item.find('.btn-remove-subtask').on('click', function () {
            $item.remove();
            syncEditSubtasksJson();
        });
        $('#editTaskSubtasksList').append($item);
    }

    function syncEditSubtasksJson() {
        const items = [];
        $('#editTaskSubtasksList .edit-subtask-row').each(function () {
            const title = ($(this).find('.edit-subtask-title').val() || '').trim();
            const done = $(this).find('.edit-subtask-done').is(':checked');
            if (title) {
                items.push({ title: title, done: done });
            }
        });
        $('#editTaskSubtasksJson').val(JSON.stringify(items));
    }

    $(document).on('input change', '#editTaskSubtasksList .edit-subtask-title, #editTaskSubtasksList .edit-subtask-done', function () {
        syncEditSubtasksJson();
    });

    $(document).on('change', '.detail-subtask-checkbox', function () {
        if (!activeDetailTask) return;
        const idx = $(this).data('index');
        const done = $(this).is(':checked');
        AppApi.patch("{{ url('workspace/api-data/kanban-task') }}/" + activeDetailTask.id + "/subtask", {
            index: idx,
            done: done ? 1 : 0
        }, {
            errorMessage: 'Gagal memperbarui checklist subtask.',
            onSuccess: function () {
                if (Array.isArray(activeDetailTask.subtasks) && activeDetailTask.subtasks[idx]) {
                    activeDetailTask.subtasks[idx].done = done;
                    openTaskDetailModal(activeDetailTask);
                }
                loadTasksAsync();
            }
        });
    });

    $(document).on('click', '.btn-edit-task', function () {
        $('#editTaskForm').attr('action', "{{ url('workspace/api-data/kanban-task') }}/" + $(this).data('id'));
        $('#editTaskProjectId').val($(this).data('project-id'));
        $('#editTaskTitle').val($(this).data('title'));
        $('#editTaskProgress').val($(this).data('progress'));
        $('#editTaskStatus').val($(this).data('status'));
        $('#editTaskPriority').val($(this).data('priority'));
        const assigneeVal = String($(this).data('assignee-id') || '');
        $('.edit-task-assignee-radio').each(function () {
            $(this).prop('checked', $(this).val() === assigneeVal);
        });
        $('#editTaskEstimate').val($(this).data('estimate') || 0);
        $('#editTaskStartDate').val($(this).data('start-date') || '');
        $('#editTaskDueDate').val($(this).data('due-date') || '');
        $('#editTaskTags').val($(this).data('tags') || $(this).data('task-code') || '');
        $('#editTaskDescription').val($(this).data('description') || '');
        renderEditSubtaskInputs($(this).data('subtasks') || []);
    });

    $(document).on('click', '#btnAddEditSubtask', function () {
        appendEditSubtaskRow('', false);
    });

    $(document).on('change', '.select-task-status', function () {
        const taskId = $(this).data('id');
        const newStatus = $(this).val();
        AppApi.patch("{{ url('workspace/api-data/kanban-task') }}/" + taskId + "/status", {
            status: newStatus
        }, {
            errorMessage: 'Gagal mengubah status task.',
            onSuccess: function () {
                loadTasksAsync();
            }
        });
    });

    AppApi.bindKanbanDragDrop({
        statusUrlPrefix: "{{ url('workspace/api-data/kanban-task') }}",
        errorMessage: 'Gagal memindahkan task.',
        onReload: function () { loadTasksAsync(); }
    });

    AppApi.bindCrud({
        addForm: '#addTaskModal form',
        editForm: '#editTaskForm',
        onReload: function () { loadTasksAsync(); }
    });

    $(document).on('click', '#calPrevMonth', function () {
        calendarMonthDate = new Date(calendarMonthDate.getFullYear(), calendarMonthDate.getMonth() - 1, 1);
        renderCalendarAndGantt();
    });

    $(document).on('click', '#calNextMonth', function () {
        calendarMonthDate = new Date(calendarMonthDate.getFullYear(), calendarMonthDate.getMonth() + 1, 1);
        renderCalendarAndGantt();
    });

    $(document).on('click', '#calTodayBtn', function () {
        const now = new Date();
        calendarMonthDate = new Date(now.getFullYear(), now.getMonth(), 1);
        renderCalendarAndGantt();
    });

    $(document).on('change', '#detailTaskStatusSelect', function () {
        if (!activeDetailTask) return;
        const newStatus = $(this).val();
        AppApi.patch("{{ url('workspace/api-data/kanban-task') }}/" + activeDetailTask.id + "/status", {
            status: newStatus
        }, {
            errorMessage: 'Gagal mengubah status task.',
            onSuccess: function () {
                activeDetailTask.status = newStatus;
                loadTasksAsync();
            }
        });
    });

    $(document).on('click', '#btnSaveDetailSchedule', function () {
        if (!activeDetailTask) return;
        const newDue = $('#detailTaskDueDateInput').val() || '';
        AppApi.put("{{ url('workspace/api-data/kanban-task') }}/" + activeDetailTask.id, {
            project_id: activeDetailTask.project_id,
            title: activeDetailTask.title,
            description: activeDetailTask.description,
            status: $('#detailTaskStatusSelect').val() || activeDetailTask.status,
            priority: activeDetailTask.priority,
            progress: activeDetailTask.progress,
            assignee_id: activeDetailTask.assignee_id || '',
            estimate_hours: activeDetailTask.estimate_hours || 0,
            due_date: newDue
        }, {
            button: this,
            loadingText: 'Menyimpan...',
            errorMessage: 'Gagal memperbarui jadwal task.',
            onSuccess: function () {
                $('#detailTaskDueDateText').text(newDue || '-');
                loadTasksAsync();
            }
        });
    });

    $(document).on('click', '#btnDetailOpenEditModal', function () {
        if (!activeDetailTask) return;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('taskDetailModal')).hide();
        openEditTaskFromData(activeDetailTask);
    });

    $(document).on('click', '#calModalQuickAddBtn', function () {
        const dateStr = $(this).data('date') || '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarScheduleModal')).hide();
        $('#addTaskModal input[name="due_date"]').val(dateStr);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('addTaskModal')).show();
    });

    $(document).on('click', '#btnSubGridBoard', function () {
        $(this).addClass('active');
        $('#btnSubTableList').removeClass('active');
        $('#subviewGridBoard').addClass('active');
        $('#subviewTableList').removeClass('active');
    });

    $(document).on('click', '#btnSubTableList', function () {
        $(this).addClass('active');
        $('#btnSubGridBoard').removeClass('active');
        $('#subviewTableList').addClass('active');
        $('#subviewGridBoard').removeClass('active');
    });

    $(document).on('click', '#btnModeCalendar', function () {
        $(this).addClass('active');
        $('#btnModeGantt').removeClass('active');
        $('#calGridWrapper').removeClass('d-none');
        $('#ganttTimelineWrapper').addClass('d-none');
    });

    $(document).on('click', '#btnModeGantt', function () {
        $(this).addClass('active');
        $('#btnModeCalendar').removeClass('active');
        $('#ganttTimelineWrapper').removeClass('d-none');
        $('#calGridWrapper').addClass('d-none');
    });

    $(document).on('click', '.view-tab-btn', function () {
        const target = $(this).data('target');
        $('.view-tab-btn')
            .removeClass('active text-primary border-bottom border-2 border-primary')
            .addClass('text-secondary border-0');
        $(this)
            .addClass('active text-primary border-bottom border-2 border-primary')
            .removeClass('text-secondary border-0');

        $('.view-content').removeClass('active');
        $(target).addClass('active');

        if (target === '#viewPortfolio') {
            loadPortfolioDashboardAsync();
        } else if (target === '#viewSprintAnalytics') {
            loadSprintAnalyticsAsync();
        } else if (target === '#viewTimeline') {
            renderCalendarAndGantt();
        } else if (target === '#viewList') {
            renderBoardListView();
        }
    });

    loadTasksAsync();
});
</script>
@endpush
@endsection
