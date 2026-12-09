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
<link rel="stylesheet" href="{{ asset('assets/css/board.css') }}">
<style>
    .kanban-top-nav-scroll {
        max-width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }

    .kanban-top-nav-scroll::-webkit-scrollbar {
        height: 5px;
    }

    .kanban-top-nav-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }

    #kanbanProjectViewTabs {
        flex-wrap: nowrap;
        white-space: nowrap;
        width: max-content;
        min-width: 100%;
    }

    #kanbanProjectViewTabs .nav-link {
        white-space: nowrap;
    }
</style>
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
        @canPermissionInProject('kanban-board.create', $selectedProject?->id)
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addTaskModal">
            <i class="fa-solid fa-plus"></i> Add Task
        </button>
        @endcanPermissionInProject
    </div>
</section>

@if ($selectedProject)
<nav class="bg-white border-bottom px-4 pt-2 kanban-top-nav-scroll">
    <ul class="nav nav-tabs border-bottom-0 gap-1 fs-7 fw-semibold" id="kanbanProjectViewTabs">
        @canPermissionInProject(['kanban-board.view', 'kanban-board.create', 'kanban-board.update', 'kanban-board.move_status', 'kanban-board.delete'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link active text-primary border-bottom border-2 border-primary bg-transparent px-3 py-2 view-tab-btn" data-target="#viewBoard">
                <i class="fa-solid fa-table-columns text-primary me-1"></i> Kanban Board
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['board-list-view.view'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewList">
                <i class="fa-solid fa-list-check text-info me-1"></i> Board &amp; List View
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['portofolio-dashboard.view'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewPortfolio">
                <i class="fa-solid fa-chart-pie me-1" style="color: #6366f1;"></i> Portofolio Dashboard
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['sprint-analytics.view'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewSprintAnalytics">
                <i class="fa-solid fa-gauge-high text-success me-1"></i> Sprint Analytics
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['calendar-timeline.view', 'calendar-timeline.schedule'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewTimeline">
                <i class="fa-regular fa-calendar-days me-1" style="color: #0d9488;"></i> Calendar &amp; Timeline
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['documentation.view', 'documentation.upload', 'documentation.delete'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewDocumentation">
                <i class="fa-regular fa-folder-open text-warning me-1"></i> Documentation
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['teams.view', 'teams.manage'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewTeams">
                <i class="fa-solid fa-users me-1" style="color: #6366f1;"></i> Teams
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['board-whiteboard.view', 'board-whiteboard.manage'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewWhiteboard">
                <i class="fa-solid fa-chalkboard-user text-primary me-1"></i> Board (Whiteboard)
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['setting.view', 'setting.manage'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewSetting">
                <i class="fa-solid fa-gear text-secondary me-1"></i> Setting
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['github-stream.view', 'github-stream.sync'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewGithub">
                <i class="fa-brands fa-github text-dark me-1"></i> GitHub Stream
            </button>
        </li>
        @endcanPermissionInProject
        @canPermissionInProject(['overview.view'], $selectedProject?->id)
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewOverview">
                <i class="fa-solid fa-circle-info text-warning me-1"></i> Overview
            </button>
        </li>
        @endcanPermissionInProject
    </ul>
</nav>
@endif

<div class="view-wrapper flex-grow-1 p-4" style="min-width: 0; overflow-x: hidden;">
    @php
    $canViewKanbanBoard = auth()->user()?->canPermissionInProject((int) ($selectedProject?->id ?? 0), [
        'kanban-board.view', 'kanban-board.create', 'kanban-board.update', 'kanban-board.move_status', 'kanban-board.delete',
    ]) ?? false;
    @endphp
    <div id="viewBoard" class="view-content {{ $canViewKanbanBoard ? 'active' : '' }}" style="max-width: 100%; overflow-x: auto;">
        @if ($canViewKanbanBoard)
        <div id="asyncTableContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat papan tugas...</div>
            </div>
        </div>
        @endif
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
                    <div>Sun</div>
                    <div>Mon</div>
                    <div>Tue</div>
                    <div>Wed</div>
                    <div>Thu</div>
                    <div>Fri</div>
                    <div>Sat</div>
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

    <div id="viewDocumentation" class="view-content">
        <!-- Documentation Header Card -->
        <div class="card shadow-sm border rounded-4 p-4 bg-white mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-warning-subtle text-warning rounded-3 d-flex align-items-center justify-content-center shadow-xs" style="width: 52px; height: 52px;">
                        <i class="fa-solid fa-folder-open fs-3 text-warning"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2 class="h5 fw-bold mb-0 text-dark">Project Documentation &amp; Asset Repository</h2>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 px-2 py-0.5 rounded-2 fw-semibold">Synchronized Hub</span>
                        </div>
                        <span class="fs-8 text-muted mt-0.5 d-block">Pusat master spesifikasi BRD, FSD, PRD, ERD, Blueprint, UI/UX asset, serta arsip file dokumen terintegrasi langsung dengan Track Versioning.</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-primary rounded-3 d-flex align-items-center gap-2 px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadTaskDocModal">
                        <i class="fa-solid fa-cloud-arrow-up fs-6"></i>
                        <span>Upload File Dokumentasi</span>
                    </button>
                    <a href="{{ route('workspace.documentation.tracking-version') }}" class="btn btn-sm btn-outline-secondary rounded-3 d-flex align-items-center gap-1.5 px-3 py-2 fw-semibold">
                        <i class="fa-solid fa-timeline"></i> Track Versioning
                    </a>
                </div>
            </div>

            <!-- Quick Jump Module Pills -->
            <div class="d-flex flex-wrap align-items-center gap-2 pt-3 mt-3 border-top">
                <span class="fs-8 text-muted fw-bold text-uppercase me-1"><i class="fa-solid fa-bolt me-1 text-primary"></i> Master Specs:</span>
                <a href="{{ route('workspace.documentation.brd') }}" class="btn btn-xs btn-outline-primary rounded-pill fs-8 px-3 py-1 fw-semibold">
                    <i class="fa-solid fa-file-invoice me-1"></i> BRD
                </a>
                <a href="{{ route('workspace.documentation.fsd') }}" class="btn btn-xs btn-outline-success rounded-pill fs-8 px-3 py-1 fw-semibold">
                    <i class="fa-solid fa-file-code me-1"></i> FSD
                </a>
                <a href="{{ route('workspace.documentation.prd') }}" class="btn btn-xs btn-outline-info rounded-pill fs-8 px-3 py-1 fw-semibold">
                    <i class="fa-solid fa-rectangle-list me-1"></i> PRD
                </a>
                <a href="{{ route('workspace.documentation.erd') }}" class="btn btn-xs btn-outline-warning rounded-pill fs-8 px-3 py-1 fw-semibold">
                    <i class="fa-solid fa-diagram-project me-1"></i> ERD
                </a>
                <a href="{{ route('workspace.documentation.blueprints') }}" class="btn btn-xs btn-outline-danger rounded-pill fs-8 px-3 py-1 fw-semibold">
                    <i class="fa-solid fa-cubes-stacked me-1"></i> Blueprints
                </a>
            </div>
        </div>

        @canPermissionInProject('documentation.upload', $selectedProject?->id)
        <!-- Drag & Drop Upload Quick Zone -->
        <div class="card shadow-sm border rounded-4 p-4 bg-white mb-4">
            <div class="p-4 border-2 border-dashed rounded-4 text-center bg-light-subtle cursor-pointer doc-dropzone" id="quickTaskDocDropzone" style="border-style: dashed !important; border-color: #cbd5e1 !important;">
                <div class="d-flex flex-column align-items-center justify-content-center py-2">
                    <div class="p-3 bg-primary-subtle text-primary rounded-circle mb-3 d-flex align-items-center justify-content-center shadow-xs" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-cloud-arrow-up fs-3"></i>
                    </div>
                    <h5 class="fw-bold text-dark fs-6 mb-1">Drag &amp; drop berkas dokumentasi Anda ke sini</h5>
                    <p class="text-muted fs-8 mb-3">Mendukung semua format berkas: PDF, DOCX, XLSX, PPTX, PNG, JPG, SVG, ZIP, RAR, TXT, MD, DRAWIO, SQL (Maks. 100MB per file)</p>
                    <button type="button" class="btn btn-sm btn-primary rounded-3 px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#uploadTaskDocModal">
                        <i class="fa-solid fa-folder-open me-1.5"></i> Pilih Berkas untuk Diunggah
                    </button>
                </div>
            </div>
        </div>
        @endcanPermissionInProject

        @php
        $docCategories = [
        'brd' => [
        'title' => 'Business Requirements Document (BRD)',
        'desc' => 'Kebutuhan bisnis, scope baseline, dan kepatuhan enterprise',
        'icon' => 'fa-file-invoice',
        'iconClass' => 'bg-primary-subtle text-primary',
        'btnClass' => 'btn-outline-primary',
        'btnLabel' => 'Buka Master BRD',
        'route' => route('workspace.documentation.brd'),
        ],
        'fsd' => [
        'title' => 'Functional Specification Document (FSD)',
        'desc' => 'Spesifikasi logika teknis, arsitektur event, dan state machine',
        'icon' => 'fa-file-code',
        'iconClass' => 'bg-success-subtle text-success',
        'btnClass' => 'btn-outline-success',
        'btnLabel' => 'Buka Master FSD',
        'route' => route('workspace.documentation.fsd'),
        ],
        'prd' => [
        'title' => 'Product Requirements Document (PRD)',
        'desc' => 'Fitur produk, user journey, acceptance criteria, dan roadmap',
        'icon' => 'fa-rectangle-list',
        'iconClass' => 'bg-info-subtle text-info',
        'btnClass' => 'btn-outline-info',
        'btnLabel' => 'Buka Master PRD',
        'route' => route('workspace.documentation.prd'),
        ],
        'erd' => [
        'title' => 'Entity Relationship Diagram (ERD)',
        'desc' => 'Struktur relasi tabel database, foreign keys, dan indeks skema',
        'icon' => 'fa-diagram-project',
        'iconClass' => 'bg-warning-subtle text-warning',
        'btnClass' => 'btn-outline-warning',
        'btnLabel' => 'Buka Master ERD',
        'route' => route('workspace.documentation.erd'),
        ],
        'blueprint' => [
        'title' => 'Architecture & System Blueprints',
        'desc' => 'Diagram infrastruktur cloud, CI/CD pipeline, dan topologi jaringan',
        'icon' => 'fa-cubes-stacked',
        'iconClass' => 'bg-danger-subtle text-danger',
        'btnClass' => 'btn-outline-danger',
        'btnLabel' => 'Buka Master Blueprints',
        'route' => route('workspace.documentation.blueprints'),
        ],
        'assets' => [
        'title' => 'UI/UX Assets & Source Packages',
        'desc' => 'Paket desain UI/UX, komponen token, gambar, dan arsip source code',
        'icon' => 'fa-file-zipper',
        'iconClass' => 'bg-secondary-subtle text-dark',
        'btnClass' => 'btn-outline-secondary',
        'btnLabel' => 'Track Versioning',
        'route' => route('workspace.documentation.tracking-version'),
        ],
        'other' => [
        'title' => 'General & Other Documentation',
        'desc' => 'Dokumen QA checklist, SOP operasional, dan arsip pendukung lainnya',
        'icon' => 'fa-folder-open',
        'iconClass' => 'bg-light text-secondary border',
        'btnClass' => 'btn-outline-secondary',
        'btnLabel' => 'Track Versioning',
        'route' => route('workspace.documentation.tracking-version'),
        ],
        ];
        @endphp

        <!-- Category Boxes (Async Search & Pagination per Category) -->
        <div class="d-flex flex-column gap-4" id="docCategoryBoxesWrapper">
            @foreach ($docCategories as $catKey => $catBox)
            <div class="card shadow-sm border rounded-4 bg-white overflow-hidden" id="doc-{{ $catKey }}">
                <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="p-2.5 {{ $catBox['iconClass'] }} rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                            <i class="fa-solid {{ $catBox['icon'] }} fs-5"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="mb-0 fs-6 fw-bold text-dark">{{ $catBox['title'] }}</h5>
                                <span class="badge bg-light text-muted border font-monospace fs-8" id="docCount_{{ $catKey }}">0 Items</span>
                            </div>
                            <span class="fs-8 text-muted">{{ $catBox['desc'] }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <form class="d-flex flex-wrap align-items-center gap-1.5 doc-cat-filter-form" data-doc-type="{{ $catKey }}">
                            <div class="input-group input-group-sm" style="width: 195px;">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass fs-8"></i></span>
                                <input type="text" class="form-control border-start-0 fs-8 doc-cat-search" data-doc-type="{{ $catKey }}" id="docSearch_{{ $catKey }}" placeholder="Cari di {{ strtoupper($catKey) }}...">
                            </div>
                            <select class="form-select form-select-sm fs-8 w-auto doc-cat-per-page" data-doc-type="{{ $catKey }}" id="docPerPage_{{ $catKey }}">
                                <option value="5" selected>5 / hal</option>
                                <option value="10">10 / hal</option>
                                <option value="25">25 / hal</option>
                            </select>
                            <button type="submit" class="btn btn-outline-primary btn-sm fs-8 fw-semibold">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                            </button>
                            <button type="button" class="btn btn-light border btn-sm fs-8 btn-reset-doc-cat" data-doc-type="{{ $catKey }}" title="Reset Filter">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                        </form>
                        <a href="{{ $catBox['route'] }}" class="btn btn-sm {{ $catBox['btnClass'] }} rounded-3 fs-8 fw-semibold">
                            {{ $catBox['btnLabel'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div id="docCategoryContainer_{{ $catKey }}" class="doc-category-async-container" data-doc-type="{{ $catKey }}">
                    <div class="p-4 text-center text-muted fs-8">
                        <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
                        Memuat dokumen {{ strtoupper($catKey) }}...
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div id="viewTeams" class="view-content">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-users text-primary me-2"></i>Project Team Members</h5>
                <span class="text-muted fs-8">Daftar kolaborator dan assignee aktif pada proyek {{ $selectedProject->title }}.</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @canPermissionInProject('teams.manage', $selectedProject?->id)
                <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7 shadow-sm" data-bs-toggle="modal" data-bs-target="#addKanbanTeamModal">
                    <i class="fa-solid fa-user-plus"></i> Add Team Member
                </button>
                @endcanPermissionInProject
                <a href="{{ route('workspace.teams') }}" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7">
                    <i class="fa-solid fa-users"></i> Full Teams Hub
                </a>
            </div>
        </div>

        <div class="card shadow-sm border rounded-4 p-3 bg-white mb-4">
            <form id="kanbanTeamsFilterForm" class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" class="form-control border-start-0 fs-7" id="kanbanTeamsSearch" placeholder="Cari nama, email, atau peran...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select form-select-sm fs-7" id="kanbanTeamsRole">
                        <option value="">All Roles</option>
                        @foreach ($projectRoles as $pRole)
                        <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select class="form-select form-select-sm fs-7" id="kanbanTeamsStatus">
                        <option value="">All Statuses</option>
                        <option value="online">Online</option>
                        <option value="busy">Busy</option>
                        <option value="offline">Offline</option>
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex justify-content-end gap-1.5">
                    <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold px-3">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                    </button>
                    <button type="button" class="btn btn-light border btn-sm fs-7" id="btnResetKanbanTeamsFilter" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                </div>
            </form>
        </div>

        <div id="asyncKanbanTeamsContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat daftar anggota tim proyek...</div>
            </div>
        </div>
    </div>

    <div id="viewWhiteboard" class="view-content">
        <div class="board-container embedded-mode mb-4" id="projWhiteboardContainer">
            <div class="board-header-bar">
                <div class="board-header-info">
                    <div class="board-header-icon">
                        <i class="fa-solid fa-chalkboard"></i>
                    </div>
                    <span class="fw-bold text-dark fs-7 text-truncate" id="activeBoardTitle">{{ $selectedProject->title }} — Whiteboard</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-9 fw-semibold rounded-pill d-none d-xl-inline-flex align-items-center gap-1" id="activeBoardCodeBadge">
                        <i class="fa-solid fa-diagram-project"></i> New Board
                    </span>
                </div>

                <div class="board-header-controls">
                    <div class="board-theme-toggle-group shadow-2xs" role="group" aria-label="Warna Board">
                        <button type="button" class="btn-board-quick-theme active" data-pattern="bg-grid-dots" title="Papan Putih">
                            <i class="fa-regular fa-sun text-warning"></i>
                            <span class="d-none d-lg-inline">Putih</span>
                        </button>
                        <button type="button" class="btn-board-quick-theme" data-pattern="bg-darkboard" title="Papan Hitam">
                            <i class="fa-solid fa-moon text-dark"></i>
                            <span class="d-none d-lg-inline">Hitam</span>
                        </button>
                    </div>

                    @canPermissionInProject('board-whiteboard.manage', $selectedProject?->id)
                    <button type="button" id="btnNewTaskWhiteboard" class="btn btn-outline-primary btn-sm rounded-3 fs-8 fw-semibold d-inline-flex align-items-center gap-1 px-2.5"
                        title="Kanvas Board Baru">
                        <i class="fa-solid fa-plus"></i>
                        <span class="d-none d-xl-inline">Baru</span>
                    </button>

                    <button type="button" id="btnSaveTaskWhiteboard" class="btn btn-primary btn-sm rounded-3 fs-8 fw-semibold d-inline-flex align-items-center gap-1.5 px-3 shadow-sm" title="Simpan Whiteboard">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan</span>
                    </button>
                    @endcanPermissionInProject

                    <a href="{{ route('workspace.board') }}" class="btn btn-outline-secondary btn-sm rounded-3 fs-8 fw-semibold d-inline-flex align-items-center gap-1.5 px-2.5" title="Buka Full Whiteboard Studio">
                        <i class="fa-solid fa-up-right-from-square"></i>
                        <span class="d-none d-xl-inline">Studio</span>
                    </a>
                </div>
            </div>

            <div class="board-canvas-wrapper bg-grid-dots" id="projBoardCanvasWrapper" style="min-height: 460px;">
                <canvas id="projTaskWhiteboardCanvas" style="width: 100%; height: 460px; display: block; cursor: crosshair;"></canvas>

                <div class="board-floating-toolbar">
                    <button type="button" class="board-tool-btn active" data-tool="pen" title="Freehand Pen">
                        <i class="fa-solid fa-pen"></i>
                    </button>
                    <button type="button" class="board-tool-btn" data-tool="eraser" title="Penghapus">
                        <i class="fa-solid fa-eraser"></i>
                    </button>
                    <div class="board-tool-divider"></div>
                    <button type="button" class="color-swatch-btn active" data-color="#4f46e5" style="background-color: #4f46e5;" title="Indigo"></button>
                    <button type="button" class="color-swatch-btn" data-color="#0284c7" style="background-color: #0284c7;" title="Sky Blue"></button>
                    <button type="button" class="color-swatch-btn" data-color="#059669" style="background-color: #059669;" title="Emerald Green"></button>
                    <button type="button" class="color-swatch-btn" data-color="#dc2626" style="background-color: #dc2626;" title="Rose Red"></button>
                    <button type="button" class="color-swatch-btn" data-color="#ffffff" style="background-color: #ffffff; border: 1px solid #cbd5e1;" title="White"></button>
                    <div class="board-tool-divider"></div>
                    <button type="button" class="board-tool-btn text-danger" id="btnClearTaskWhiteboard" title="Clear Canvas">
                        <i class="fa-regular fa-trash-can"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Project Linked Whiteboards List -->
        <div class="card shadow-sm border rounded-4 bg-white p-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-3 border-bottom">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Daftar Board — {{ $selectedProject->title }}
                    </h5>
                    <p class="text-muted fs-8 mb-0">Whiteboard kolaboratif yang terhubung dengan proyek ini</p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form id="projBoardFilterForm" class="d-flex align-items-center gap-2">
                        <div class="input-group input-group-sm" style="width: 240px;">
                            <input type="text" id="projBoardSearchInput" class="form-control fs-8" placeholder="Cari kode atau nama board...">
                            <button type="submit" class="btn btn-primary fs-8 fw-semibold px-3">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </button>
                        </div>
                    </form>

                    <a href="{{ route('workspace.board') }}" class="btn btn-outline-secondary btn-sm rounded-3 fs-8 fw-semibold px-3">
                        <i class="fa-solid fa-up-right-from-square me-1"></i> Full Studio
                    </a>
                </div>
            </div>

            <div id="asyncProjectBoardsContainer">
                <div class="text-center py-4 text-muted fs-8">
                    <span class="spinner-border spinner-border-sm me-2"></span> Memuat daftar board proyek...
                </div>
            </div>
        </div>

        <!-- Modal New Project Board -->
        <div class="modal fade" id="modalNewProjectBoard" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg p-2">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Buat Board Proyek Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="formNewProjectBoard" action="{{ route('workspace.board.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                        <div class="modal-body d-flex flex-column gap-3">
                            <div>
                                <label class="form-label fs-7 fw-semibold">Nama Board <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control fs-7" placeholder="cth: Architecture & Flow Diagram" required>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Pola Latar</label>
                                <select name="bg_pattern" class="form-select fs-7">
                                    <option value="bg-grid-dots">Grid Putih (Dots)</option>
                                    <option value="bg-darkboard">Darkboard</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" class="form-control fs-7" rows="2" placeholder="Catatan singkat tujuan whiteboard..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-light rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan Board</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="viewSetting" class="view-content">
        <div class="row g-4">
            <div class="col-12 col-xl-6">
                <div class="card shadow-sm border rounded-4 p-4 bg-white h-100">
                    <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="p-3 bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="fa-solid fa-gear fs-4"></i>
                            </div>
                            <div>
                                <h2 class="h5 fw-bold mb-0 text-dark">Project Preferences</h2>
                                <span class="text-muted fs-7">Ringkasan informasi &amp; konfigurasi proyek aktif</span>
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border fs-8 px-2.5 py-1.5 rounded-3 font-monospace">{{ $selectedProject->code }}</span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-8">
                            <label class="form-label fs-7 fw-semibold text-dark">Project Name</label>
                            <input type="text" class="form-control fs-7 bg-light" value="{{ $selectedProject->title }}" readonly>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label fs-7 fw-semibold text-dark">Project Key</label>
                            <input type="text" class="form-control fs-7 font-monospace bg-light" value="{{ $selectedProject->code }}" readonly>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Category</label>
                            <input type="text" class="form-control fs-7 bg-light" value="{{ $selectedProject->category ?? '-' }}" readonly>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Project Lead</label>
                            <input type="text" class="form-control fs-7 bg-light" value="{{ $selectedProject->lead->name ?? '-' }}" readonly>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fs-7 fw-semibold text-dark">Description</label>
                        <textarea class="form-control fs-7 bg-light" rows="3" readonly>{{ $selectedProject->description ?? 'Belum ada deskripsi proyek.' }}</textarea>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-2 border-top pt-3 mt-auto">
                        <a href="{{ route('workspace.kanban-project') }}" class="btn btn-outline-primary px-3.5 fs-7 rounded-3 fw-semibold">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Kelola di Kanban Project
                        </a>
                        <a href="{{ route('workspace.setting') }}" class="btn btn-primary px-3.5 fs-7 rounded-3 fw-semibold">
                            <i class="fa-solid fa-sliders me-1"></i> Workspace Setting
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card shadow-sm border rounded-4 p-4 bg-white h-100">
                    <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
                        <div class="p-3 bg-dark text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fa-solid fa-shield-halved fs-4"></i>
                        </div>
                        <div>
                            <h2 class="h5 fw-bold mb-0 text-dark">Domain &amp; Governance Links</h2>
                            <span class="text-muted fs-7">Integrasi domain produksi, SLA policy, dan pengaturan workspace</span>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <div class="fs-8 text-muted mb-1">Production Domain</div>
                        <div class="fw-bold text-dark font-monospace fs-7">{{ $selectedProject->domain ?: 'Belum ditautkan' }}</div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-4">
                        <div class="fs-8 text-muted mb-1">Status &amp; Progress</div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $selectedProject->status }}</span>
                            <span class="fw-bold text-dark fs-7">{{ $selectedProject->progress }}% Completed</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-auto border-top pt-3">
                        <a href="{{ route('workspace.sla') }}" class="btn btn-outline-danger btn-sm px-3 rounded-3 fw-semibold">
                            <i class="fa-solid fa-stopwatch-20 me-1"></i> SLA Policies
                        </a>
                        <a href="{{ route('workspace.teams') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-3 fw-semibold">
                            <i class="fa-solid fa-users me-1"></i> Project Members
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="viewGithub" class="view-content">
        <div class="card shadow-sm border rounded-4 bg-white p-3 px-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-dark text-white p-2.5 d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                        <i class="fa-brands fa-github fs-3"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2 class="h6 fw-extrabold text-dark mb-0 font-monospace">sdn-enterprise / {{ \Illuminate\Support\Str::slug($selectedProject->title) }}</h2>
                            <span class="badge bg-light text-dark border px-2 py-0.5 fs-8 fw-bold"><i class="fa-solid fa-code-branch text-primary me-1"></i>main</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 fs-8 fw-semibold"><i class="fa-solid fa-circle text-success fs-9 me-1"></i>Connected</span>
                        </div>
                        <span class="text-muted fs-8">Historical commits, branch stream, and push events tracking for {{ $selectedProject->title }}.</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-primary rounded-3 fs-7 fw-semibold d-inline-flex align-items-center gap-1.5 px-3" id="btnRefreshGithub">
                        <i class="fa-solid fa-rotate"></i> Sync Data
                    </button>
                    <a href="https://github.com" target="_blank" class="btn btn-sm btn-dark rounded-3 fs-7 fw-semibold">
                        <i class="fa-brands fa-github me-1"></i> GitHub <i class="fa-solid fa-arrow-up-right-from-square fs-9 ms-0.5"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border rounded-4 bg-white p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 border-bottom mb-4">
                <div class="nav nav-pills gap-2" id="githubSubTabs">
                    <button type="button" class="nav-link active gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="commits">
                        <i class="fa-solid fa-code-commit me-1"></i> Commit History
                        <span class="badge bg-primary ms-1">4</span>
                    </button>
                    <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="pushes">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Push Activity &amp; Events
                    </button>
                    <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="compare">
                        <i class="fa-solid fa-code-compare me-1"></i> Compare Diff
                    </button>
                    <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="stats">
                        <i class="fa-solid fa-chart-line me-1"></i> Activity &amp; Contributors
                    </button>
                </div>

                <div class="input-group input-group-sm" style="width: 210px;">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-code-branch text-muted"></i></span>
                    <select class="form-select border-start-0 fs-7 fw-semibold" id="ghBranchSelect">
                        <option value="main" selected>branch: main</option>
                        <option value="develop">branch: develop</option>
                        <option value="release">branch: release</option>
                    </select>
                </div>
            </div>

            <div class="gh-subtab-content" id="ghContentCommits">
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="fw-bold text-dark fs-7">feat(workspace): integrasikan Board &amp; List View serta Sprint Analytics</div>
                            <div class="fs-8 text-muted">{{ $selectedProject->lead->name ?? 'Lead Developer' }} &bull; branch <code>main</code> &bull; 2 jam yang lalu</div>
                        </div>
                        <span class="badge bg-light text-dark border font-monospace">a84f21c</span>
                    </div>
                    <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="fw-bold text-dark fs-7">fix(sqlsrv): amankan query withCount dan paginasi dokumen per kategori</div>
                            <div class="fs-8 text-muted">{{ $selectedProject->lead->name ?? 'Lead Developer' }} &bull; branch <code>main</code> &bull; 5 jam yang lalu</div>
                        </div>
                        <span class="badge bg-light text-dark border font-monospace">c39d10e</span>
                    </div>
                    <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="fw-bold text-dark fs-7">feat(rbac): terapkan middleware permission workspace.kanban-task</div>
                            <div class="fs-8 text-muted">Backend Team &bull; branch <code>develop</code> &bull; Kemarin</div>
                        </div>
                        <span class="badge bg-light text-dark border font-monospace">7e12b9a</span>
                    </div>
                </div>
            </div>

            <div class="gh-subtab-content d-none" id="ghContentPushes">
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                        <div>
                            <strong class="text-dark fs-7">PushEvent ke <code>refs/heads/main</code></strong>
                            <div class="fs-8 text-muted">3 commits pushed oleh {{ $selectedProject->lead->name ?? 'Lead Developer' }}</div>
                        </div>
                        <span class="badge bg-success-subtle text-success">Verified</span>
                    </div>
                    <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                        <div>
                            <strong class="text-dark fs-7">PullRequestEvent #42 Merged</strong>
                            <div class="fs-8 text-muted">Merge branch <code>feature/documentation-hub</code> ke <code>main</code></div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary">Merged</span>
                    </div>
                </div>
            </div>

            <div class="gh-subtab-content d-none" id="ghContentCompare">
                <div class="text-center py-4 text-muted fs-7">
                    Pilih base branch dan head revision untuk membandingkan perubahan kode pada proyek <strong>{{ $selectedProject->title }}</strong>.
                </div>
            </div>

            <div class="gh-subtab-content d-none" id="ghContentStats">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="p-3 bg-light rounded-4 border h-100">
                            <h6 class="fw-bold mb-2 text-dark"><i class="fa-solid fa-chart-simple text-primary me-2"></i>Commit Frequency</h6>
                            <p class="fs-8 text-muted mb-0">Total 24 commits dalam 7 hari terakhir pada branch aktif.</p>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="p-3 bg-light rounded-4 border h-100">
                            <h6 class="fw-bold mb-2 text-dark"><i class="fa-solid fa-users text-success me-2"></i>Active Contributors</h6>
                            <p class="fs-8 text-muted mb-0">{{ $selectedProject->members->count() ?: 1 }} kontributor aktif terhubung pada repository ini.</p>
                        </div>
                    </div>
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
                            <option value="{{ $prj->id }}" @selected((string) $selectedProjectId===(string) $prj->id)>{{ $prj->title }}</option>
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

<!-- Modal: Upload File Dokumentasi -->
<div class="modal fade" id="uploadTaskDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="p-2.5 bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-cloud-arrow-up fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Upload File Dokumentasi</h5>
                        <span class="fs-8 text-muted">Unggah berkas spesifikasi, diagram, atau aset pendukung untuk project ini</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formUploadTaskDoc" action="{{ route('workspace.kanban-task.documents.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="project_id" value="{{ $selectedProject->id ?? '' }}">
                <div class="modal-body pt-3">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Kategori Dokumen *</label>
                            <select class="form-select fs-7" name="doc_type" id="uploadTaskDocCategory" required>
                                <option value="brd">BRD (Business Requirements Document)</option>
                                <option value="fsd">FSD (Functional Specification Document)</option>
                                <option value="prd">PRD (Product Requirements Document)</option>
                                <option value="erd">ERD (Entity Relationship Diagram / SQL)</option>
                                <option value="blueprint">Architecture / Blueprint Diagram</option>
                                <option value="assets">UI/UX Asset / Source Package</option>
                                <option value="other">Lainnya / General Documentation</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Versi Dokumen</label>
                            <input type="text" class="form-control fs-7 font-monospace" name="latest_version" id="uploadTaskDocVersion" value="v1.0.0" placeholder="e.g. v1.0.0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-semibold text-dark">Judul Dokumen *</label>
                        <input type="text" class="form-control fs-7" name="title" id="uploadTaskDocTitle" placeholder="e.g. Core Architecture & API Gateway Specifications" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-semibold text-dark">Pilih Berkas File *</label>
                        <input type="file" class="form-control fs-7" name="document_file" id="uploadTaskDocFileInput" accept="*/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.svg,.zip,.rar,.txt,.md,.drawio,.sql" required>
                        <span class="fs-8 text-muted mt-1 d-block">
                            <i class="fa-solid fa-circle-check text-success me-1"></i> Mendukung PDF, DOCX, XLSX, PPTX, PNG, JPG, SVG, ZIP, RAR, TXT, MD, DRAWIO, SQL.
                        </span>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fs-7 fw-semibold text-dark">Catatan / Ringkasan Perubahan</label>
                        <textarea class="form-control fs-7" name="notes" id="uploadTaskDocNotes" rows="2" placeholder="Tuliskan catatan rilis berkas atau changelog singkat..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary px-3.5 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold d-flex align-items-center gap-2">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Upload Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Preview Documentation File Details -->
<div class="modal fade" id="previewDocFileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-3">
            <div class="modal-header border-bottom pb-3">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="p-2.5 rounded-3 d-flex align-items-center justify-content-center text-white bg-primary" style="width: 44px; height: 44px;">
                        <i class="fa-solid fa-file fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="previewDocTitle">Document Title</h5>
                        <span class="fs-8 text-muted" id="previewDocSubtitle">Project Association</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <div class="p-3 bg-light rounded-3 mb-3 border">
                    <div class="row g-2 fs-8">
                        <div class="col-6">
                            <span class="text-muted d-block">Nama Berkas:</span>
                            <strong class="text-dark font-monospace" id="previewDocFilename">document.pdf</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Ukuran File:</span>
                            <strong class="text-dark" id="previewDocSize">2.4 MB</strong>
                        </div>
                        <div class="col-12 mt-2">
                            <span class="text-muted d-block">Kategori &amp; Versi:</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="previewDocCategory">BRD</span>
                            <span class="badge bg-light text-dark border font-monospace ms-1" id="previewDocVersion">v1.0.0</span>
                        </div>
                    </div>
                </div>
                <div class="mb-2">
                    <span class="fs-8 text-muted d-block fw-semibold mb-1">Catatan &amp; Deskripsi:</span>
                    <p class="fs-8 text-dark bg-light-subtle p-2.5 rounded-3 border mb-0" id="previewDocDesc">No description available.</p>
                </div>
            </div>
            <div class="modal-footer border-top pt-2.5 d-flex align-items-center justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 fs-8" data-bs-dismiss="modal">Tutup</button>
                <a href="{{ route('workspace.documentation.tracking-version') }}" class="btn btn-primary btn-sm px-3 fs-8 fw-semibold d-flex align-items-center gap-1.5">
                    <i class="fa-solid fa-timeline"></i> Track Versioning
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add Team Member (Kanban Task Teams Tab) -->
<div class="modal fade" id="addKanbanTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Add Team Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addKanbanTeamForm" action="{{ route('workspace.teams.store') }}" method="POST">
                @csrf
                <input type="hidden" name="project_id" value="{{ $selectedProject->id ?? '' }}">
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Team Member <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select fs-7" required>
                            <option value="">-- Pilih User --</option>
                            @foreach ($users as $usr)
                            <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label fs-7 fw-semibold">Project Role <span class="text-danger">*</span></label>
                            <select name="project_role" class="form-select fs-7" required>
                                <option value="">-- Pilih Role --</option>
                                @foreach ($projectRoles as $pRole)
                                <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fs-7 fw-semibold">Availability <span class="text-danger">*</span></label>
                            <select name="availability_status" class="form-select fs-7" required>
                                <option value="online">Online</option>
                                <option value="busy">Busy</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 fw-semibold px-4">Simpan Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Team Member (Kanban Task Teams Tab) -->
<div class="modal fade" id="editKanbanTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Team Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editKanbanTeamForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="project_id" id="editKanbanTeamProjectId" value="{{ $selectedProject->id ?? '' }}">
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Team Member <span class="text-danger">*</span></label>
                        <select name="user_id" id="editKanbanTeamUserId" class="form-select fs-7" required>
                            @foreach ($users as $usr)
                            <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label fs-7 fw-semibold">Project Role <span class="text-danger">*</span></label>
                            <select name="project_role" id="editKanbanTeamRole" class="form-select fs-7" required>
                                @foreach ($projectRoles as $pRole)
                                <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fs-7 fw-semibold">Availability <span class="text-danger">*</span></label>
                            <select name="availability_status" id="editKanbanTeamStatus" class="form-select fs-7" required>
                                <option value="online">Online</option>
                                <option value="busy">Busy</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 fw-semibold px-4">Update Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    $(document).ready(function() {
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
                subtasks.forEach(function(st, idx) {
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

            const prioClass = t.priority === 'Urgent' ?
                'badge-priority-urgent' :
                (t.priority === 'High' ? 'badge-priority-high' : (t.priority === 'Medium' ? 'badge-priority-medium' : 'badge-priority-low'));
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
                dayTasks.forEach(function(t) {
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
                    $row.find('.btn-cal-edit-task').on('click', function() {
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
            $('.edit-task-assignee-radio').each(function() {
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
                cells.push({
                    day: prevMonthDays - i,
                    inMonth: false,
                    dateStr: null
                });
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const mStr = String(month + 1).padStart(2, '0');
                const dStr = String(d).padStart(2, '0');
                cells.push({
                    day: d,
                    inMonth: true,
                    dateStr: `${year}-${mStr}-${dStr}`
                });
            }
            while (cells.length % 7 !== 0) {
                cells.push({
                    day: cells.length - (firstDayOfWeek + daysInMonth) + 1,
                    inMonth: false,
                    dateStr: null
                });
            }

            $grid.empty();
            cells.forEach(function(cell) {
                const dayTasks = cell.dateStr ?
                    tasks.filter(function(t) {
                        if (!t.due_date) return false;
                        const start = t.start_date || t.due_date;
                        return start <= cell.dateStr && cell.dateStr <= t.due_date;
                    }) :
                    [];
                const $cell = $('<div>').addClass('cal-cell' + (cell.inMonth ? '' : ' bg-light-subtle opacity-75'));
                const $header = $('<div>').addClass('cal-cell-header');
                $header.append($('<span>').addClass('cal-date-num').text(cell.day));
                if (cell.inMonth && cell.dateStr) {
                    const $addBtn = $('<button type="button" class="btn btn-sm btn-link text-decoration-none cal-cell-add-btn text-muted" title="Tambah Task pada tanggal ini"><i class="fa-solid fa-plus"></i></button>');
                    $addBtn.on('click', function(e) {
                        e.stopPropagation();
                        $('#addTaskModal input[name="due_date"]').val(cell.dateStr);
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('addTaskModal')).show();
                    });
                    $header.append($addBtn);
                }
                $cell.append($cellHeader = $header);

                dayTasks.slice(0, 3).forEach(function(t) {
                    const $pill = $('<div>')
                        .addClass('cal-task-pill ' + getStatusPillClass(t.status) + ' text-truncate d-flex align-items-center gap-1 shadow-2xs')
                        .attr('title', `${t.task_code}: ${t.title} (${t.start_date || '-'} s/d ${t.due_date || '-'})`)
                        .html(`<i class="fa-solid fa-check-double fs-9"></i> <span class="fw-semibold">${t.title}</span>`);
                    $pill.on('click', function(e) {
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
                    $more.on('click', function(e) {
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
                monthTasks.forEach(function(t) {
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
                    $row.on('click', function() {
                        openEditTaskFromData(t);
                    });
                    $ganttRows.append($row);
                });
            }
        }

        function destroyPortfolioCharts() {
            Object.keys(portfolioCharts).forEach(function(k) {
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
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 12,
                                    padding: 14
                                }
                            }
                        }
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
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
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
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                max: 100
                            }
                        }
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
                onSuccess: function() {
                    portfolioLoaded = true;
                    renderPortfolioCharts();
                }
            });
        }

        function destroySprintCharts() {
            Object.keys(sprintCharts).forEach(function(k) {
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
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 12,
                                    padding: 14
                                }
                            }
                        }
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
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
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
                onSuccess: function() {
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

            tasks.forEach(function(t) {
                const subs = Array.isArray(t.subtasks) ? t.subtasks : [];
                const doneSubs = subs.filter(s => Boolean(s.done)).length;
                const pct = subs.length > 0 ? Math.round((doneSubs / subs.length) * 100) : parseInt(t.progress || 0, 10);
                const checklistLabel = subs.length > 0 ? `Checklist ${doneSubs}/${subs.length} (${pct}%)` : `Progress (${pct}%)`;
                const subShort = subs.length > 0 ? `${doneSubs}/${subs.length}` : `${pct}%`;
                const prioClass = t.priority === 'Urgent' ?
                    'badge-priority-urgent' :
                    (t.priority === 'High' ? 'badge-priority-high' : (t.priority === 'Medium' ? 'badge-priority-medium' : 'badge-priority-low'));

                let durationDays = '1d';
                if (t.start_date && t.due_date) {
                    const diff = Math.max(1, Math.round((new Date(t.due_date) - new Date(t.start_date)) / 86400000) + 1);
                    durationDays = `${diff}d`;
                }

                const fmtShort = function(iso) {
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
                const initials = (t.assignee_name && t.assignee_name !== '-') ?
                    t.assignee_name.split(' ').map(w => w.charAt(0)).join('').slice(0, 2).toUpperCase() :
                    '?';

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
                $card.on('click', function() {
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

                $tr.find('.btn-list-open-detail').on('click', function(e) {
                    e.preventDefault();
                    openTaskDetailModal(t);
                });
                $tr.find('.btn-list-open-edit').on('click', function() {
                    openEditTaskFromData(t);
                });
                $tbody.append($tr);
            });
        }

        function loadTasksAsync() {
            return AppApi.loadHtml("{{ route('workspace.kanban-task.async') }}", {
                search: $('#filterSearch').val() || '',
                project_id: $('#filterProject').val() || '',
                priority: $('#filterPriority').val() || ''
            }, '#asyncTableContainer', {
                button: $('#filterForm button[type="submit"]'),
                errorMessage: 'Gagal memuat data task.',
                onSuccess: function() {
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

        $(document).on('submit', '#filterForm', function(e) {
            e.preventDefault();
            loadTasksAsync();
        });

        $(document).on('click', '#btnResetFilter', function() {
            $('#filterSearch').val('');
            @if($selectedProjectId === '')
            $('#filterProject').val('');
            @endif
            $('#filterPriority').val('');
            loadTasksAsync();
        });

        function renderEditSubtaskInputs(subtasks) {
            const $list = $('#editTaskSubtasksList');
            $list.empty();
            (subtasks || []).forEach(function(st) {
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
            $item.find('.btn-remove-subtask').on('click', function() {
                $item.remove();
                syncEditSubtasksJson();
            });
            $('#editTaskSubtasksList').append($item);
        }

        function syncEditSubtasksJson() {
            const items = [];
            $('#editTaskSubtasksList .edit-subtask-row').each(function() {
                const title = ($(this).find('.edit-subtask-title').val() || '').trim();
                const done = $(this).find('.edit-subtask-done').is(':checked');
                if (title) {
                    items.push({
                        title: title,
                        done: done
                    });
                }
            });
            $('#editTaskSubtasksJson').val(JSON.stringify(items));
        }

        $(document).on('input change', '#editTaskSubtasksList .edit-subtask-title, #editTaskSubtasksList .edit-subtask-done', function() {
            syncEditSubtasksJson();
        });

        $(document).on('change', '.detail-subtask-checkbox', function() {
            if (!activeDetailTask) return;
            const idx = $(this).data('index');
            const done = $(this).is(':checked');
            AppApi.patch("{{ url('workspace/api-data/kanban-task') }}/" + activeDetailTask.id + "/subtask", {
                index: idx,
                done: done ? 1 : 0
            }, {
                errorMessage: 'Gagal memperbarui checklist subtask.',
                onSuccess: function() {
                    if (Array.isArray(activeDetailTask.subtasks) && activeDetailTask.subtasks[idx]) {
                        activeDetailTask.subtasks[idx].done = done;
                        openTaskDetailModal(activeDetailTask);
                    }
                    loadTasksAsync();
                }
            });
        });

        $(document).on('click', '.btn-edit-task', function() {
            $('#editTaskForm').attr('action', "{{ url('workspace/api-data/kanban-task') }}/" + $(this).data('id'));
            $('#editTaskProjectId').val($(this).data('project-id'));
            $('#editTaskTitle').val($(this).data('title'));
            $('#editTaskProgress').val($(this).data('progress'));
            $('#editTaskStatus').val($(this).data('status'));
            $('#editTaskPriority').val($(this).data('priority'));
            const assigneeVal = String($(this).data('assignee-id') || '');
            $('.edit-task-assignee-radio').each(function() {
                $(this).prop('checked', $(this).val() === assigneeVal);
            });
            $('#editTaskEstimate').val($(this).data('estimate') || 0);
            $('#editTaskStartDate').val($(this).data('start-date') || '');
            $('#editTaskDueDate').val($(this).data('due-date') || '');
            $('#editTaskTags').val($(this).data('tags') || $(this).data('task-code') || '');
            $('#editTaskDescription').val($(this).data('description') || '');
            renderEditSubtaskInputs($(this).data('subtasks') || []);
        });

        $(document).on('click', '#btnAddEditSubtask', function() {
            appendEditSubtaskRow('', false);
        });

        $(document).on('change', '.select-task-status', function() {
            const taskId = $(this).data('id');
            const newStatus = $(this).val();
            AppApi.patch("{{ url('workspace/api-data/kanban-task') }}/" + taskId + "/status", {
                status: newStatus
            }, {
                errorMessage: 'Gagal mengubah status task.',
                onSuccess: function() {
                    loadTasksAsync();
                }
            });
        });

        AppApi.bindKanbanDragDrop({
            statusUrlPrefix: "{{ url('workspace/api-data/kanban-task') }}",
            errorMessage: 'Gagal memindahkan task.',
            onReload: function() {
                loadTasksAsync();
            }
        });

        AppApi.bindCrud({
            addForm: '#addTaskModal form',
            editForm: '#editTaskForm',
            onReload: function() {
                loadTasksAsync();
            }
        });

        $(document).on('click', '#calPrevMonth', function() {
            calendarMonthDate = new Date(calendarMonthDate.getFullYear(), calendarMonthDate.getMonth() - 1, 1);
            renderCalendarAndGantt();
        });

        $(document).on('click', '#calNextMonth', function() {
            calendarMonthDate = new Date(calendarMonthDate.getFullYear(), calendarMonthDate.getMonth() + 1, 1);
            renderCalendarAndGantt();
        });

        $(document).on('click', '#calTodayBtn', function() {
            const now = new Date();
            calendarMonthDate = new Date(now.getFullYear(), now.getMonth(), 1);
            renderCalendarAndGantt();
        });

        $(document).on('change', '#detailTaskStatusSelect', function() {
            if (!activeDetailTask) return;
            const newStatus = $(this).val();
            AppApi.patch("{{ url('workspace/api-data/kanban-task') }}/" + activeDetailTask.id + "/status", {
                status: newStatus
            }, {
                errorMessage: 'Gagal mengubah status task.',
                onSuccess: function() {
                    activeDetailTask.status = newStatus;
                    loadTasksAsync();
                }
            });
        });

        $(document).on('click', '#btnSaveDetailSchedule', function() {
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
                onSuccess: function() {
                    $('#detailTaskDueDateText').text(newDue || '-');
                    loadTasksAsync();
                }
            });
        });

        $(document).on('click', '#btnDetailOpenEditModal', function() {
            if (!activeDetailTask) return;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('taskDetailModal')).hide();
            openEditTaskFromData(activeDetailTask);
        });

        $(document).on('click', '#calModalQuickAddBtn', function() {
            const dateStr = $(this).data('date') || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarScheduleModal')).hide();
            $('#addTaskModal input[name="due_date"]').val(dateStr);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('addTaskModal')).show();
        });

        $(document).on('click', '#btnSubGridBoard', function() {
            $(this).addClass('active');
            $('#btnSubTableList').removeClass('active');
            $('#subviewGridBoard').addClass('active');
            $('#subviewTableList').removeClass('active');
        });

        $(document).on('click', '#btnSubTableList', function() {
            $(this).addClass('active');
            $('#btnSubGridBoard').removeClass('active');
            $('#subviewTableList').addClass('active');
            $('#subviewGridBoard').removeClass('active');
        });

        $(document).on('click', '#btnModeCalendar', function() {
            $(this).addClass('active');
            $('#btnModeGantt').removeClass('active');
            $('#calGridWrapper').removeClass('d-none');
            $('#ganttTimelineWrapper').addClass('d-none');
        });

        $(document).on('click', '#btnModeGantt', function() {
            $(this).addClass('active');
            $('#btnModeCalendar').removeClass('active');
            $('#ganttTimelineWrapper').removeClass('d-none');
            $('#calGridWrapper').addClass('d-none');
        });

        const activeTabStorageKey = 'sdn_kanban_active_tab_' + @json($selectedProjectId ? : 'all');

        $(document).on('click', '.view-tab-btn', function() {
            const target = $(this).data('target');
            try {
                if (target) {
                    localStorage.setItem(activeTabStorageKey, target);
                }
            } catch (e) {}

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
            } else if (target === '#viewDocumentation') {
                loadAllDocCategoriesAsync();
            } else if (target === '#viewTeams') {
                loadKanbanTeamsAsync();
            } else if (target === '#viewWhiteboard') {
                initTaskWhiteboardCanvas();
                loadProjectBoardsAsync();
            }
        });

        const projectBoardsAsyncUrl = "{{ route('workspace.kanban-task.boards.async') }}";

        function loadProjectBoardsAsync(pageUrl) {
            if (!$('#asyncProjectBoardsContainer').length) return;
            AppApi.loadHtml(
                pageUrl || projectBoardsAsyncUrl,
                pageUrl ? {} : {
                    project_id: "{{ $selectedProject?->id ?? '' }}",
                    search: $('#projBoardSearchInput').val() || '',
                    per_page: 10
                },
                '#asyncProjectBoardsContainer'
            );
        }

        $('#projBoardFilterForm').on('submit', function(e) {
            e.preventDefault();
            loadProjectBoardsAsync();
        });

        $(document).on('click', '#asyncProjectBoardsContainer .pagination a', function(e) {
            e.preventDefault();
            const href = $(this).attr('href');
            if (href) loadProjectBoardsAsync(href);
        });

        let activeBoardId = null;
        let activeBoardName = @json((optional($selectedProject)->title ?? 'Project') . ' — Whiteboard');
        let activeBoardPattern = 'bg-grid-dots';

        function setCanvasPattern(pattern) {
            activeBoardPattern = pattern || 'bg-grid-dots';
            $('#projBoardCanvasWrapper').removeClass('bg-grid-dots bg-darkboard').addClass(activeBoardPattern);
            $('#viewWhiteboard .btn-board-quick-theme').removeClass('active');
            $('#viewWhiteboard .btn-board-quick-theme[data-pattern="' + activeBoardPattern + '"]').addClass('active');
        }

        function loadBoardIntoCanvas(board) {
            initTaskWhiteboardCanvas();
            activeBoardId = board.id || null;
            activeBoardName = board.name || @json((optional($selectedProject)->title ?? 'Project') . ' — Whiteboard');
            $('#activeBoardTitle').text(activeBoardName);
            $('#activeBoardCodeBadge').html('<i class="fa-solid fa-diagram-project"></i> ' + (board.code || 'Project Board'));
            setCanvasPattern(board.bg_pattern || 'bg-grid-dots');

            const canvas = document.getElementById('projTaskWhiteboardCanvas');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                const imgData = board.drawings?.image_data || null;
                if (imgData) {
                    const img = new Image();
                    img.onload = function() {
                        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    };
                    img.src = imgData;
                }
            }
        }

        $(document).on('click', '.btn-open-project-board', function() {
            const btn = $(this);
            let drawings = btn.data('drawings');
            if (typeof drawings === 'string') {
                try {
                    drawings = JSON.parse(drawings);
                } catch (e) {
                    drawings = {};
                }
            }
            loadBoardIntoCanvas({
                id: btn.data('id'),
                code: btn.data('code'),
                name: btn.data('name'),
                bg_pattern: btn.data('bg-pattern'),
                drawings: drawings || {}
            });
            document.getElementById('projWhiteboardContainer')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });

        $('#btnNewTaskWhiteboard').on('click', function() {
            loadBoardIntoCanvas({
                id: null,
                code: 'New Board',
                name: @json((optional($selectedProject)->title ?? 'Project') . ' — Whiteboard'),
                bg_pattern: 'bg-grid-dots',
                drawings: {}
            });
            if (window.showAppToast) window.showAppToast('Kanvas baru siap digambar. Klik Simpan untuk menyimpan board.', 'info');
        });

        $('#btnSaveTaskWhiteboard').on('click', function() {
            initTaskWhiteboardCanvas();
            const canvas = document.getElementById('projTaskWhiteboardCanvas');
            const imageData = canvas ? canvas.toDataURL('image/png') : '';

            if (!activeBoardId) {
                $('#formNewProjectBoard [name="bg_pattern"]').val(activeBoardPattern);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNewProjectBoard')).show();
                return;
            }

            const $btn = $(this);
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: "{{ url('workspace/api-data/board') }}/" + activeBoardId,
                method: 'POST',
                data: {
                    _method: 'PUT',
                    name: activeBoardName,
                    bg_pattern: activeBoardPattern,
                    drawings_json: {
                        image_data: imageData
                    }
                },
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    loadProjectBoardsAsync();
                    if (window.showAppToast) window.showAppToast(res.message || 'Whiteboard berhasil disimpan.', 'success');
                },
                error: function(xhr) {
                    const msg = xhr.responseJSON?.message || 'Gagal menyimpan whiteboard.';
                    if (window.showAppToast) window.showAppToast(msg, 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        $('#formNewProjectBoard').on('submit', function(e) {
            e.preventDefault();
            initTaskWhiteboardCanvas();
            const formEl = this;
            const canvas = document.getElementById('projTaskWhiteboardCanvas');
            const $btn = $(formEl).find('button[type="submit"]').first();
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: $(formEl).attr('action'),
                method: 'POST',
                data: {
                    project_id: $(formEl).find('[name="project_id"]').val(),
                    name: $(formEl).find('[name="name"]').val(),
                    bg_pattern: $(formEl).find('[name="bg_pattern"]').val(),
                    description: $(formEl).find('[name="description"]').val(),
                    drawings_json: canvas ? {
                        image_data: canvas.toDataURL('image/png')
                    } : {}
                },
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNewProjectBoard')).hide();
                    formEl.reset();
                    if (res.data) {
                        loadBoardIntoCanvas({
                            id: res.data.id,
                            code: res.data.code,
                            name: res.data.name,
                            bg_pattern: res.data.bg_pattern,
                            drawings: res.data.drawings_json || {}
                        });
                    }
                    loadProjectBoardsAsync();
                    if (window.showAppToast) window.showAppToast(res.message || 'Board proyek berhasil dibuat.', 'success');
                },
                error: function(xhr) {
                    const msg = xhr.responseJSON?.message || 'Gagal membuat board proyek.';
                    if (window.showAppToast) window.showAppToast(msg, 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        AppApi.bindCrud({
            deleteForm: '.form-delete-project-board-async',
            onReload: function() {
                loadProjectBoardsAsync();
            }
        });

        let wbInitialized = false;

        function initTaskWhiteboardCanvas() {
            const canvas = document.getElementById('projTaskWhiteboardCanvas');
            if (!canvas) return;
            if (!wbInitialized) {
                canvas.width = canvas.offsetWidth || 960;
                canvas.height = 460;
                wbInitialized = true;

                const ctx = canvas.getContext('2d');
                let drawing = false;
                let tool = 'pen';
                let color = '#4f46e5';

                const getPos = (e) => {
                    const rect = canvas.getBoundingClientRect();
                    return {
                        x: (e.clientX - rect.left) * (canvas.width / rect.width),
                        y: (e.clientY - rect.top) * (canvas.height / rect.height)
                    };
                };

                canvas.addEventListener('mousedown', (e) => {
                    drawing = true;
                    const p = getPos(e);
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                });
                canvas.addEventListener('mousemove', (e) => {
                    if (!drawing) return;
                    const p = getPos(e);
                    ctx.lineWidth = tool === 'eraser' ? 18 : 3;
                    ctx.lineCap = 'round';
                    ctx.globalCompositeOperation = tool === 'eraser' ? 'destination-out' : 'source-over';
                    ctx.strokeStyle = color;
                    ctx.lineTo(p.x, p.y);
                    ctx.stroke();
                });
                window.addEventListener('mouseup', () => {
                    drawing = false;
                });

                $('#viewWhiteboard').on('click', '.board-tool-btn[data-tool]', function() {
                    $('#viewWhiteboard .board-tool-btn[data-tool]').removeClass('active');
                    $(this).addClass('active');
                    tool = $(this).data('tool');
                });

                $('#viewWhiteboard').on('click', '.color-swatch-btn', function() {
                    $('#viewWhiteboard .color-swatch-btn').removeClass('active');
                    $(this).addClass('active');
                    color = $(this).data('color');
                    tool = 'pen';
                });

                $('#btnClearTaskWhiteboard').on('click', function() {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                });

                $('#viewWhiteboard').on('click', '.btn-board-quick-theme', function() {
                    setCanvasPattern($(this).data('pattern'));
                });
            }
        }

        const docsAsyncUrl = "{{ route('workspace.kanban-task.documents.async') }}";

        function loadAllDocCategoriesAsync() {
            const cats = ['brd', 'fsd', 'prd', 'erd', 'blueprint', 'assets', 'other'];
            let idx = 0;

            function next() {
                if (idx >= cats.length) return;
                const cat = cats[idx++];
                const req = loadDocCategoryAsync(cat);
                if (req && typeof req.always === 'function') {
                    req.always(next);
                } else {
                    next();
                }
            }

            next();
        }

        function loadDocCategoryAsync(docType, pageUrl) {
            const container = '#docCategoryContainer_' + docType;
            if (!$(container).length) return null;

            return AppApi.loadHtml(
                pageUrl || docsAsyncUrl,
                pageUrl ? {} : {
                    project_id: $('#filterProject').val() || '',
                    doc_type: docType,
                    search: $('#docSearch_' + docType).val() || '',
                    per_page: $('#docPerPage_' + docType).val() || 5
                },
                container
            );
        }

        $(document).on('click', '.gh-subtab-btn', function() {
            const sub = $(this).data('subtab');
            $('.gh-subtab-btn').removeClass('active');
            $(this).addClass('active');
            $('.gh-subtab-content').addClass('d-none');
            if (sub === 'commits') $('#ghContentCommits').removeClass('d-none');
            if (sub === 'pushes') $('#ghContentPushes').removeClass('d-none');
            if (sub === 'compare') $('#ghContentCompare').removeClass('d-none');
            if (sub === 'stats') $('#ghContentStats').removeClass('d-none');
        });

        $(document).on('click', '#btnRefreshGithub', function() {
            if (window.showAppToast) window.showAppToast('success', 'Data GitHub Stream berhasil disinkronkan.');
        });

        function initTaskDocumentationRepo() {
            if (!$('#docCategoryBoxesWrapper').length) return;

            $(document).on('submit', '.doc-cat-filter-form', function(e) {
                e.preventDefault();
                const docType = $(this).data('doc-type');
                if (docType) {
                    loadDocCategoryAsync(docType);
                }
            });

            $(document).on('click', '.btn-reset-doc-cat', function() {
                const docType = $(this).data('doc-type');
                if (!docType) return;
                $('#docSearch_' + docType).val('');
                $('#docPerPage_' + docType).val('5');
                loadDocCategoryAsync(docType);
            });

            $(document).on('click', '.doc-category-async-container .pagination a', function(e) {
                e.preventDefault();
                const href = $(this).attr('href');
                const docType = $(this).closest('.doc-category-async-container').data('doc-type');
                if (href && docType) {
                    loadDocCategoryAsync(docType, href);
                }
            });

            const dropzone = document.getElementById('quickTaskDocDropzone');
            if (dropzone) {
                dropzone.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    dropzone.classList.add('border-primary', 'bg-primary-subtle');
                });
                dropzone.addEventListener('dragleave', () => {
                    dropzone.classList.remove('border-primary', 'bg-primary-subtle');
                });
                dropzone.addEventListener('drop', (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('border-primary', 'bg-primary-subtle');
                    const file = e.dataTransfer?.files?.[0];
                    if (file) {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        document.getElementById('uploadTaskDocFileInput').files = dt.files;
                        $('#uploadTaskDocTitle').val(file.name.replace(/\.[^/.]+$/, '').replace(/[_-]+/g, ' '));
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('uploadTaskDocModal')).show();
                    }
                });
            }

            $('#formUploadTaskDoc').on('submit', function(e) {
                e.preventDefault();
                const formEl = this;
                const uploadedCat = $('#uploadTaskDocCategory').val() || 'brd';
                const formData = new FormData(formEl);
                const submitBtn = $(formEl).find('button[type="submit"]');
                const origHtml = submitBtn.html();
                submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengunggah...');

                $.ajax({
                    url: $(formEl).attr('action'),
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('uploadTaskDocModal')).hide();
                        formEl.reset();
                        loadDocCategoryAsync(uploadedCat);
                        if (window.showAppToast) window.showAppToast('success', res.message || 'Dokumen berhasil diunggah ke database.');
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal mengunggah dokumen.';
                        if (window.showAppToast) window.showAppToast('danger', msg);
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).html(origHtml);
                    }
                });
            });

            $(document).on('click', '.btn-preview-doc', function() {
                const btn = $(this);
                $('#previewDocTitle').text(btn.data('title'));
                $('#previewDocSubtitle').text(btn.data('code') + ' • ' + btn.data('uploader'));
                $('#previewDocFilename').text(btn.data('filename'));
                $('#previewDocSize').text(btn.data('size'));
                $('#previewDocCategory').text(btn.data('category'));
                $('#previewDocVersion').text(btn.data('version'));
                $('#previewDocDesc').text(btn.data('notes') || 'Tidak ada catatan tambahan.');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('previewDocFileModal')).show();
            });

            $(document).on('submit', '.form-delete-doc-async', function(e) {
                e.preventDefault();
                const form = $(this);
                const docType = form.data('doc-type');
                const msg = form.data('confirm') || 'Hapus dokumen ini?';
                if (!confirm(msg)) return;

                AppApi.delete(form.attr('action'), {}, {
                    onSuccess: function(res) {
                        if (docType) loadDocCategoryAsync(docType);
                        if (window.showAppToast) window.showAppToast('success', res.message || 'Dokumen berhasil dihapus.');
                    }
                });
            });
        }

        function restoreLastActiveTab() {
            let savedTab = null;
            try {
                savedTab = localStorage.getItem(activeTabStorageKey);
            } catch (e) {}

            let $tabBtn = savedTab ? $('.view-tab-btn[data-target="' + savedTab + '"]') : $();
            if (!$tabBtn.length || !$(savedTab).length) {
                $tabBtn = $('#kanbanProjectViewTabs .view-tab-btn').first();
            }

            if ($tabBtn.length) {
                const target = $tabBtn.data('target');
                if (target !== '#viewBoard' || !$('#viewBoard').hasClass('active')) {
                    $tabBtn.trigger('click');
                }
                if (typeof $tabBtn[0].scrollIntoView === 'function') {
                    $tabBtn[0].scrollIntoView({
                        behavior: 'smooth',
                        inline: 'center',
                        block: 'nearest'
                    });
                }
            } else {
                $('.view-content').removeClass('active');
            }
        }

        const kanbanTeamsAsyncUrl = "{{ route('workspace.teams.async') }}";

        function loadKanbanTeamsAsync() {
            if (!$('#asyncKanbanTeamsContainer').length) return;

            AppApi.loadHtml(
                kanbanTeamsAsyncUrl, {
                    project_id: $('#filterProject').val() || '',
                    search: $('#kanbanTeamsSearch').val() || '',
                    project_role: $('#kanbanTeamsRole').val() || '',
                    availability_status: $('#kanbanTeamsStatus').val() || '',
                    per_page: 50,
                    mode: 'cards'
                },
                '#asyncKanbanTeamsContainer'
            );
        }

        $('#kanbanTeamsFilterForm').on('submit', function(e) {
            e.preventDefault();
            loadKanbanTeamsAsync();
        });

        $('#btnResetKanbanTeamsFilter').on('click', function() {
            $('#kanbanTeamsFilterForm')[0].reset();
            loadKanbanTeamsAsync();
        });

        $(document).on('click', '.btn-edit-kanban-team', function() {
            const btn = $(this);
            $('#editKanbanTeamForm').attr('action', "{{ url('workspace/api-data/teams') }}/" + btn.data('id'));
            $('#editKanbanTeamProjectId').val(btn.data('project-id'));
            $('#editKanbanTeamUserId').val(btn.data('user-id'));
            $('#editKanbanTeamRole').val(btn.data('project-role'));
            $('#editKanbanTeamStatus').val(btn.data('status'));
        });

        AppApi.bindCrud({
            addForm: '#addKanbanTeamForm',
            editForm: '#editKanbanTeamForm',
            deleteForm: '.form-delete-kanban-team-async',
            onReload: function() {
                loadKanbanTeamsAsync();
            }
        });

        initTaskDocumentationRepo();
        const initialTasksReq = loadTasksAsync();
        if (initialTasksReq && typeof initialTasksReq.always === 'function') {
            initialTasksReq.always(restoreLastActiveTab);
        } else {
            restoreLastActiveTab();
        }
    });
</script>
@endpush
@endsection