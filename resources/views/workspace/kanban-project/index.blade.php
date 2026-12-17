@extends('layouts.app')

@php
$pageTitle = 'Kanban Project - Workspace - Syncboard';
$currentPage = 'kanban-project';
$currentModule = 'workspace';
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/calendar.css') }}">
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

    #kanbanProjectMainTabs {
        flex-wrap: nowrap;
        white-space: nowrap;
        width: max-content;
        min-width: 100%;
    }

    #kanbanProjectMainTabs .nav-link {
        white-space: nowrap;
    }

    .blt-grid-projects {
        display: grid;
        grid-template-columns: repeat(4, minmax(260px, 1fr));
        gap: 1rem;
        min-width: 1080px;
    }
</style>
@endpush

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-table-columns fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Kanban Projects</h1>
            <span class="text-muted fs-7">Kelola daftar proyek aktif dan progres antar tahapan secara dinamis</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 210px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari judul / kode...">
            </div>
            <select class="form-select fs-7" id="filterPriority" style="width: 145px;">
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
        @can('workspace.kanban-project.create')
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addProjectModal">
            <i class="fa-solid fa-plus"></i> Add Project
        </button>
        @endcan
    </div>
</section>

<nav class="bg-white border-bottom px-4 pt-2 kanban-top-nav-scroll">
    <ul class="nav nav-tabs border-bottom-0 gap-1 fs-7 fw-semibold" id="kanbanProjectMainTabs">
        <li class="nav-item">
            <button type="button" class="nav-link active text-primary border-bottom border-2 border-primary bg-transparent px-3 py-2 view-tab-btn" data-target="#viewBoard" data-tab="kanban-board-async">
                <i class="fa-solid fa-table-columns text-primary me-1"></i> Kanban Board
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewList" data-tab="board-list-async">
                <i class="fa-solid fa-list-check text-info me-1"></i> Board &amp; List View
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewPortfolio" data-tab="dashboard-async">
                <i class="fa-solid fa-chart-pie me-1" style="color: #6366f1;"></i> Portofolio Dashboard
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewTimeline" data-tab="timeline-async">
                <i class="fa-regular fa-calendar-days me-1" style="color: #0d9488;"></i> Calendar &amp; Timeline
            </button>
        </li>
        @can('workspace.kanban-project.role-permission.view')
        <li class="nav-item">
            <button type="button" class="nav-link text-secondary border-0 bg-transparent px-3 py-2 view-tab-btn" data-target="#viewRolePermissions" data-tab="role-permissions-async">
                <i class="fa-solid fa-shield-halved me-1 text-primary"></i> Role &amp; Permission Project
            </button>
        </li>
        @endcan
    </ul>
</nav>

<div class="view-wrapper flex-grow-1 p-4" style="min-width: 0; overflow-x: hidden;">
    <div id="viewBoard" class="view-content active" style="max-width: 100%; overflow-x: auto;">
        <div id="asyncTableContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat papan proyek...</div>
            </div>
        </div>
    </div>

    <div id="viewList" class="view-content" style="max-width: 100%; overflow-x: auto;">
        <div id="boardListAsyncContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat Board &amp; List View proyek...</div>
            </div>
        </div>
    </div>

    <div id="viewPortfolio" class="view-content">
        <div id="portfolioAsyncContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat portofolio dashboard proyek...</div>
            </div>
        </div>
    </div>

    <div id="viewTimeline" class="view-content">
        <div id="timelineAsyncContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat Calendar &amp; Timeline proyek...</div>
            </div>
        </div>
    </div>

    @can('workspace.kanban-project.role-permission.view')
    <div id="viewRolePermissions" class="view-content">
        <div id="rolePermissionsHubAsyncContainer">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
                <div class="fs-7">Memuat Role &amp; Permission Project...</div>
            </div>
        </div>
    </div>
    @endcan
</div>

<!-- Add Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('workspace.kanban-project.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Project Code (Optional)</label>
                        <input type="text" name="code" class="form-control" placeholder="PRJ-XXX">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold fs-7">Project Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Category</label>
                        <input type="text" name="category" class="form-control" placeholder="e.g. Corporate Web">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Domain</label>
                        <input type="text" name="domain" class="form-control" placeholder="e.g. app.sdn.id">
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
                        <label class="form-label fw-semibold fs-7">Project Lead</label>
                        <select name="lead_user_id" class="form-select">
                            <option value="">-- Pilih Lead --</option>
                            @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Start Date</label>
                        <input type="date" name="start_date" class="form-control">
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
                <button type="submit" class="btn btn-primary">Save Project</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Project Modal -->
<div class="modal fade" id="editProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" id="editProjectForm" class="modal-content rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold fs-7">Project Title</label>
                        <input type="text" name="title" id="editProjectTitle" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Progress (%)</label>
                        <input type="number" name="progress" id="editProjectProgress" class="form-control" min="0" max="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Category</label>
                        <input type="text" name="category" id="editProjectCategory" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Domain</label>
                        <input type="text" name="domain" id="editProjectDomain" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Status</label>
                        <select name="status" id="editProjectStatus" class="form-select" required>
                            <option value="todo">To Do</option>
                            <option value="in-progress">In Progress</option>
                            <option value="review">Review</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Priority</label>
                        <select name="priority" id="editProjectPriority" class="form-select" required>
                            <option value="Normal">Normal</option>
                            <option value="Medium">Medium</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7">Project Lead</label>
                        <select name="lead_user_id" id="editProjectLeadId" class="form-select">
                            <option value="">-- Pilih Lead --</option>
                            @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Start Date</label>
                        <input type="date" name="start_date" id="editProjectStartDate" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7">Due Date</label>
                        <input type="date" name="due_date" id="editProjectDueDate" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-7">Description</label>
                        <textarea name="description" id="editProjectDescription" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Project</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Project Impact Confirmation Modal -->
<div class="modal fade" id="deleteProjectImpactModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="deleteProjectImpactForm" method="POST" class="modal-content rounded-4 border-0 shadow-lg">
            @csrf
            @method('DELETE')
            <div class="modal-header border-bottom bg-danger-subtle bg-opacity-50 px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-danger text-white p-2 rounded-3"><i class="fa-solid fa-triangle-exclamation"></i></span>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Konfirmasi &amp; Dampak Hapus Proyek</h5>
                        <div class="fs-8 text-muted" id="delPrjTargetLabel">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="delPrjImpactLoading" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-danger mb-2" role="status"></div>
                    <div class="fs-7">Menganalisis dampak relasi data proyek...</div>
                </div>

                <div id="delPrjImpactContent" class="d-none d-flex flex-column gap-3">
                    <div class="p-3 rounded-3 border border-danger-subtle bg-danger-subtle bg-opacity-25">
                        <div class="fw-bold text-danger fs-7 mb-2">
                            <i class="fa-solid fa-trash-can me-1"></i> Data yang Akan Ikut Terhapus (ON DELETE CASCADE)
                        </div>
                        <ul class="list-unstyled mb-0 fs-8 d-flex flex-column gap-1.5">
                            <li class="d-flex justify-content-between">
                                <span>Task Kanban (<code>workspace_project_tasks</code>)</span>
                                <span class="badge bg-danger rounded-pill font-monospace" id="impTasksCount">0</span>
                            </li>
                            <li class="d-flex justify-content-between">
                                <span>Kebijakan SLA (<code>workspace_project_sla_tier</code>)</span>
                                <span class="badge bg-danger rounded-pill font-monospace" id="impSlaCount">0</span>
                            </li>
                            <li class="d-flex justify-content-between">
                                <span>Member &amp; Role Proyek (<code>workspace_project_model_has_role</code>)</span>
                                <span class="badge bg-danger rounded-pill font-monospace" id="impMembersCount">0</span>
                            </li>
                            <li class="d-flex justify-content-between">
                                <span>Konfigurasi GitHub Stream (<code>workspace_project_github_configs</code>)</span>
                                <span class="badge bg-danger rounded-pill font-monospace" id="impGithubCount">0</span>
                            </li>
                        </ul>
                    </div>

                    <div class="p-3 rounded-3 border border-warning-subtle bg-warning-subtle bg-opacity-25">
                        <div class="fw-bold text-dark fs-7 mb-2">
                            <i class="fa-solid fa-link-slash text-warning me-1"></i> Data yang Dilepas / Menjadi Global (SET NULL)
                        </div>
                        <ul class="list-unstyled mb-0 fs-8 d-flex flex-column gap-1.5">
                            <li class="d-flex justify-content-between align-items-center">
                                <span>Dokumen (<code>workspace_documents</code> → <em>Workspace Global</em>)</span>
                                <span class="badge bg-warning text-dark rounded-pill font-monospace" id="impDocsCount">0</span>
                            </li>
                            <li class="d-flex justify-content-between align-items-center">
                                <span>Pesan Diskusi (<code>workspace_messages</code>)</span>
                                <span class="badge bg-warning text-dark rounded-pill font-monospace" id="impMsgsCount">0</span>
                            </li>
                            <li class="d-flex justify-content-between align-items-center">
                                <span>Tautan Whiteboard (<code>workspace_project_boards</code>)</span>
                                <span class="badge bg-warning text-dark rounded-pill font-monospace" id="impBoardsCount">0</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btnConfirmDeleteProject" class="btn btn-danger rounded-3 px-4 fs-7 fw-semibold">
                    <i class="fa-solid fa-trash me-1"></i> Ya, Hapus Proyek
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    $(document).ready(function() {
        let projectsData = [];
        let calendarMonthDate = new Date();
        const activeTabStorageKey = 'sdn_kanban_project_active_tab';

        function parseProjectsPayload() {
            const el = document.getElementById('projectsPayloadJson');
            if (!el) return [];
            try {
                const parsed = JSON.parse(el.textContent || '[]');
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function loadProjectsAsync() {
            return AppApi.loadHtml("{{ route('workspace.kanban-project.kanban-board.async') }}", {
                search: $('#filterSearch').val() || '',
                priority: $('#filterPriority').val() || ''
            }, '#asyncTableContainer', {
                button: $('#filterForm button[type="submit"]'),
                errorMessage: 'Gagal memuat data proyek.',
                onSuccess: function() {
                    projectsData = parseProjectsPayload();
                    if ($('#viewList').hasClass('active')) renderBoardListView();
                    if ($('#viewTimeline').hasClass('active')) renderCalendarAndGantt();
                }
            });
        }

        function renderBoardListView() {
            const $grid = $('#projectGridCardsContainer');
            const $tbody = $('#projectTableListBody');
            if (!$grid.length || !$tbody.length) return;

            if (!projectsData.length) {
                $grid.html('<div class="text-muted fs-7 p-4">Belum ada proyek sesuai filter.</div>');
                $tbody.html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada proyek sesuai filter.</td></tr>');
                return;
            }

            const escapeHtml = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            const buildActionsHtml = (p) => {
                let html = '';
                if (p.can_edit) {
                    html += `<button type="button" class="btn btn-sm btn-light border btn-edit-project"
                        data-id="${p.id}"
                        data-title="${escapeHtml(p.title)}"
                        data-progress="${p.progress}"
                        data-category="${escapeHtml(p.category)}"
                        data-domain="${escapeHtml(p.domain === '-' ? '' : p.domain)}"
                        data-status="${escapeHtml(p.status)}"
                        data-priority="${escapeHtml(p.priority)}"
                        data-lead-id="${p.lead_user_id || ''}"
                        data-start-date="${p.start_date || ''}"
                        data-due-date="${p.due_date || ''}"
                        data-description="${escapeHtml(p.description === '-' ? '' : p.description)}"
                        data-bs-toggle="modal"
                        data-bs-target="#editProjectModal"
                        title="Edit Project"><i class="fa-solid fa-pen"></i></button>`;
                }
                if (p.can_delete) {
                    html += `<button type="button" class="btn btn-sm btn-light text-danger border btn-delete-project-impact"
                        data-id="${p.id}"
                        data-code="${escapeHtml(p.code)}"
                        data-title="${escapeHtml(p.title)}"
                        data-impact-url="${escapeHtml(p.impact_url)}"
                        data-delete-url="${escapeHtml(p.delete_url)}"
                        data-bs-toggle="modal"
                        data-bs-target="#deleteProjectImpactModal"
                        title="Hapus Project"><i class="fa-solid fa-trash"></i></button>`;
                }
                return html;
            };

            const prioBadge = {
                Urgent: 'bg-danger-subtle text-danger',
                High: 'bg-warning-subtle text-warning-emphasis',
                Medium: 'bg-info-subtle text-info',
                Normal: 'bg-secondary-subtle text-secondary'
            };

            $grid.html(projectsData.map(function(p) {
                const barColor = p.progress >= 75 ? 'bg-success' : (p.progress >= 40 ? 'bg-primary' : 'bg-warning');
                const pb = prioBadge[p.priority] || prioBadge.Normal;
                return `
                <div class="card border rounded-4 p-3 shadow-xs bg-white d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary fs-8">${p.category}</span>
                            <span class="badge ${pb} fs-8">${p.priority}</span>
                        </div>
                        <h6 class="fw-bold mb-1"><a href="${p.url}" class="text-decoration-none text-dark">${p.title}</a></h6>
                        <p class="text-muted fs-8 mb-3">${p.description}</p>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between fs-8 text-muted mb-1">
                            <span>${p.done_tasks_count}/${p.tasks_count} Tasks</span>
                            <span class="fw-bold text-dark">${p.progress}%</span>
                        </div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar ${barColor}" style="width: ${p.progress}%"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center fs-8 text-muted pt-2 border-top gap-2">
                            <span><i class="fa-regular fa-user me-1"></i>${escapeHtml(p.lead_name)}</span>
                            <div class="d-flex align-items-center gap-1">
                                <span class="me-1">${p.due_date || '-'}</span>
                                ${buildActionsHtml(p)}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            }).join(''));

            $tbody.html(projectsData.map(function(p) {
                const pb = prioBadge[p.priority] || prioBadge.Normal;
                return `
                <tr>
                    <td class="font-monospace fs-8">${escapeHtml(p.code)}</td>
                    <td><a href="${p.url}" class="fw-bold text-dark text-decoration-none">${escapeHtml(p.title)}</a></td>
                    <td class="fs-8 text-muted">${escapeHtml(p.category)} &bull; ${escapeHtml(p.domain)}</td>
                    <td>${escapeHtml(p.lead_name)}</td>
                    <td><span class="badge bg-light text-dark border text-uppercase">${escapeHtml(p.status)}</span></td>
                    <td><span class="badge ${pb}">${escapeHtml(p.priority)}</span></td>
                    <td>${p.progress}%</td>
                    <td>${p.due_date || '-'}</td>
                    <td class="text-end"><div class="d-inline-flex gap-1">${buildActionsHtml(p)}</div></td>
                </tr>
            `;
            }).join(''));
        }

        const portfolioChartInstances = {};

        function renderPortfolioCharts() {
            const el = document.getElementById('workspaceDashboardChartData');
            if (!el || typeof Chart === 'undefined') return;

            let payload = {};
            try {
                payload = JSON.parse(el.textContent || '{}');
            } catch (e) {
                return;
            }

            Object.keys(portfolioChartInstances).forEach(function(k) {
                if (portfolioChartInstances[k]) {
                    portfolioChartInstances[k].destroy();
                    delete portfolioChartInstances[k];
                }
            });

            const statusCtx = document.getElementById('chartTasksByStatus');
            if (statusCtx && payload.tasksByStatus) {
                portfolioChartInstances.tasksByStatus = new Chart(statusCtx, {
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
                portfolioChartInstances.tasksByPriority = new Chart(prioCtx, {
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
                portfolioChartInstances.projectProgress = new Chart(progCtx, {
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
            AppApi.loadHtml("{{ route('workspace.kanban-project.dashboard.async') }}", {}, '#portfolioAsyncContainer', {
                errorMessage: 'Gagal memuat portofolio dashboard.',
                onSuccess: function() {
                    renderPortfolioCharts();
                }
            });
        }

        let calendarInitialized = false;

        function getStatusPillClass(status) {
            if (status === 'completed') return 'pill-done';
            if (status === 'review') return 'pill-review';
            if (status === 'in-progress') return 'pill-progress';
            return 'pill-todo';
        }

        function getTimelineBarClass(status) {
            if (status === 'completed') return 'bg-success';
            if (status === 'review') return 'bg-warning';
            if (status === 'in-progress') return 'bg-primary';
            return 'bg-danger';
        }

        function renderCalendarAndGantt() {
            const $grid = $('#calGridDays');
            if (!$grid.length) return;

            if (!calendarInitialized) {
                const firstDated = projectsData.find(p => p.due_date || p.start_date);
                if (firstDated) {
                    const refDate = firstDated.due_date || firstDated.start_date;
                    const parts = refDate.split('-');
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
                const dayProjects = cell.dateStr ?
                    projectsData.filter(function(p) {
                        if (!p.due_date && !p.start_date) return false;
                        const start = p.start_date || p.due_date;
                        const end = p.due_date || p.start_date;
                        return start <= cell.dateStr && cell.dateStr <= end;
                    }) : [];

                const $cell = $('<div>').addClass('cal-cell' + (cell.inMonth ? '' : ' bg-light-subtle opacity-75'));
                const $header = $('<div>').addClass('cal-cell-header');
                $header.append($('<span>').addClass('cal-date-num').text(cell.day));
                if (cell.inMonth && cell.dateStr) {
                    const $addBtn = $('<button type="button" class="btn btn-sm btn-link text-decoration-none cal-cell-add-btn text-muted" title="Tambah Project pada tanggal ini"><i class="fa-solid fa-plus"></i></button>');
                    $addBtn.on('click', function(e) {
                        e.stopPropagation();
                        $('#addProjectModal input[name="due_date"]').val(cell.dateStr);
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('addProjectModal')).show();
                    });
                    $header.append($addBtn);
                }
                $cell.append($header);

                dayProjects.slice(0, 3).forEach(function(p) {
                    const $pill = $('<a>')
                        .attr('href', p.url)
                        .addClass('cal-task-pill ' + getStatusPillClass(p.status) + ' text-truncate d-flex align-items-center gap-1 shadow-2xs text-decoration-none')
                        .attr('title', `${p.code}: ${p.title} (${p.start_date || '-'} s/d ${p.due_date || '-'})`)
                        .html(`<i class="fa-solid fa-folder-open fs-9"></i> <span class="fw-semibold">${p.title}</span>`);
                    $cell.append($pill);
                });

                if (dayProjects.length > 3) {
                    $cell.append($('<div>').addClass('fs-8 text-primary fw-bold px-1').text(`+${dayProjects.length - 3} more`));
                }

                $grid.append($cell);
            });

            const $ganttRows = $('#ganttTimelineRows');
            $ganttRows.empty();
            const monthPrefix = `${year}-${String(month + 1).padStart(2, '0')}-`;
            const monthProjects = projectsData.filter(p => (p.due_date && p.due_date.startsWith(monthPrefix)) || (p.start_date && p.start_date.startsWith(monthPrefix)));

            if (!monthProjects.length) {
                $ganttRows.html(`<div class="text-center text-muted fs-7 py-4">Tidak ada proyek terjadwal pada ${monthNames[month]} ${year}.</div>`);
            } else {
                monthProjects.forEach(function(p) {
                    const refDate = (p.due_date && p.due_date.startsWith(monthPrefix)) ? p.due_date : p.start_date;
                    const dueDay = parseInt(refDate.split('-')[2], 10);
                    const startPct = Math.max(0, Math.min(85, Math.round(((dueDay - 3) / daysInMonth) * 100)));
                    const widthPct = Math.max(14, Math.min(100 - startPct, Math.round((5 / daysInMonth) * 100)));

                    const $row = $(`
                    <a href="${p.url}" class="gantt-grid-row gantt-task-child-row gap-3 text-decoration-none">
                        <div>
                            <div class="fw-bold text-dark fs-7 text-truncate">${p.title}</div>
                            <div class="text-muted fs-8"><code>${p.code}</code> &bull; ${p.lead_name}</div>
                        </div>
                        <div class="timeline-bar-track">
                            <div class="timeline-bar-fill ${getTimelineBarClass(p.status)}" style="margin-left: ${startPct}%; width: ${widthPct}%;"></div>
                        </div>
                        <div class="text-end">
                            <span class="badge ${getStatusPillClass(p.status)} fs-8 mb-1">${p.status}</span>
                            <div class="text-muted fs-8">${p.due_date || p.start_date || '-'}</div>
                        </div>
                    </a>
                `);
                    $ganttRows.append($row);
                });
            }
        }

        $(document).on('click', '#btnSubGridBoard', function() {
            $(this).addClass('active');
            $('#btnSubTableList').removeClass('active');
            $('#subviewGridBoard').removeClass('d-none');
            $('#subviewTableList').addClass('d-none');
        });

        $(document).on('click', '#btnSubTableList', function() {
            $(this).addClass('active');
            $('#btnSubGridBoard').removeClass('active');
            $('#subviewTableList').removeClass('d-none');
            $('#subviewGridBoard').addClass('d-none');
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

        function syncTabUrlParam(tabSlug) {
            if (!tabSlug || typeof window.history?.replaceState !== 'function') return;
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabSlug);
                window.history.replaceState(null, '', url.toString());
            } catch (e) {}
        }

        $(document).on('click', '.view-tab-btn', function() {
            const target = $(this).data('target');
            const tabSlug = $(this).data('tab');
            try {
                if (target) localStorage.setItem(activeTabStorageKey, target);
            } catch (e) {}
            syncTabUrlParam(tabSlug);

            $('.view-tab-btn')
                .removeClass('active text-primary border-bottom border-2 border-primary')
                .addClass('text-secondary border-0');
            $(this)
                .addClass('active text-primary border-bottom border-2 border-primary')
                .removeClass('text-secondary border-0');

            $('.view-content').removeClass('active');
            $(target).addClass('active');

            if (target === '#viewBoard') {
                loadProjectsAsync();
            } else if (target === '#viewList') {
                loadBoardListViewAsync();
            } else if (target === '#viewPortfolio') {
                loadPortfolioDashboardAsync();
            } else if (target === '#viewTimeline') {
                loadTimelineViewAsync();
            } else if (target === '#viewRolePermissions') {
                loadRolePermissionsHubAsync();
            }
        });

        function loadBoardListViewAsync() {
            AppApi.loadHtml("{{ route('workspace.kanban-project.board-list.async') }}", {}, '#boardListAsyncContainer', {
                errorMessage: 'Gagal memuat Board & List View proyek.',
                onSuccess: function() {
                    renderBoardListView();
                }
            });
        }

        function loadTimelineViewAsync() {
            AppApi.loadHtml("{{ route('workspace.kanban-project.timeline.async') }}", {}, '#timelineAsyncContainer', {
                errorMessage: 'Gagal memuat Calendar & Timeline proyek.',
                onSuccess: function() {
                    renderCalendarAndGantt();
                }
            });
        }

        function loadRolePermissionsHubAsync() {
            if (!$('#rolePermissionsHubAsyncContainer').length) return;
            AppApi.loadHtml("{{ route('workspace.kanban-project.role-permissions.async') }}", {}, '#rolePermissionsHubAsyncContainer', {
                errorMessage: 'Gagal memuat Role & Permission Project.',
                onSuccess: function() {
                    loadKanbanProjectRolePermissionsAsync();
                }
            });
        }

        let selectedProjectRoleId = null;

        function syncSingleRoleMatrixControls() {
            const $all = $('.single-role-perm-chk');
            if (!$all.length) return;

            const checkedCount = $all.filter(':checked').length;
            $('#singleRoleAssignedCounter').text(`${checkedCount}/${$all.length} aktif`);

            $('.single-role-module-toggle').each(function() {
                const modKey = $(this).data('module-key');
                const $modChks = $(`.single-role-perm-chk[data-module-key="${modKey}"]`);
                const modTotal = $modChks.length;
                const modChecked = $modChks.filter(':checked').length;
                $(this).prop('checked', modTotal > 0 && modTotal === modChecked);
            });
        }

        function loadKanbanProjectRolePermissionsAsync(roleId = null) {
            selectedProjectRoleId = roleId ? Number(roleId) : null;
            const payload = selectedProjectRoleId
                ? { role_id: selectedProjectRoleId }
                : { view_mode: 'cards' };

            AppApi.loadHtml(
                "{{ route('workspace.teams.role-permissions.async') }}",
                payload,
                '#kanbanProjectRolePermissionsContainer',
                {
                    onSuccess: function() {
                        syncSingleRoleMatrixControls();
                    }
                }
            );
        }

        $(document).on('click', '#btnRefreshProjectRolePerms', function() {
            loadKanbanProjectRolePermissionsAsync(selectedProjectRoleId);
        });

        $(document).on('click', '.project-role-card', function() {
            const roleId = $(this).data('role-id');
            if (roleId) {
                loadKanbanProjectRolePermissionsAsync(roleId);
            }
        });

        $(document).on('click', '.btn-back-to-role-cards', function() {
            loadKanbanProjectRolePermissionsAsync(null);
        });

        $(document).on('input', '#searchProjectRoleCardDom', function() {
            const q = ($(this).val() || '').trim().toLowerCase();
            let visible = 0;
            $('.project-role-card-col').each(function() {
                const match = q === '' || (($(this).data('role-search') || '').toString().includes(q));
                this.classList.toggle('d-none', !match);
                if (match) visible++;
            });
            $('#projectRoleCardsVisibleCount').text(visible);
            $('#projectRoleCardsEmpty').toggleClass('d-none', visible > 0);
        });

        $(document).on('input', '#searchSingleRoleModulesDom', function() {
            const q = ($(this).val() || '').trim().toLowerCase();
            $('.single-role-module-col').each(function() {
                const modName = ($(this).data('module-name') || '').toString();
                const modMatches = q !== '' && modName.includes(q);
                let visibleRows = 0;

                $(this).find('.single-role-perm-row').each(function() {
                    const permSearch = ($(this).data('perm-search') || '').toString();
                    const match = q === '' || modMatches || permSearch.includes(q);
                    this.classList.toggle('d-none', !match);
                    if (match) visibleRows++;
                });

                this.classList.toggle('d-none', visibleRows === 0);
            });
        });

        $(document).on('input', '.single-role-card-perm-search', function() {
            const q = ($(this).val() || '').trim().toLowerCase();
            const $card = $(this).closest('.card');
            let visible = 0;
            $card.find('.single-role-perm-row').each(function() {
                const permSearch = ($(this).data('perm-search') || '').toString();
                const match = q === '' || permSearch.includes(q);
                this.classList.toggle('d-none', !match);
                if (match) visible++;
            });
            $card.find('.single-role-card-empty').toggleClass('d-none', visible > 0);
        });

        $(document).on('change', '.single-role-module-toggle', function() {
            const modKey = $(this).data('module-key');
            const checked = $(this).is(':checked');
            $(`.single-role-perm-chk[data-module-key="${modKey}"]`).prop('checked', checked);
            syncSingleRoleMatrixControls();
        });

        $(document).on('change', '.single-role-perm-chk', syncSingleRoleMatrixControls);

        $(document).on('click', '#btnSelectAllSingleRolePerms', function() {
            $('.single-role-perm-chk').prop('checked', true);
            syncSingleRoleMatrixControls();
        });

        $(document).on('click', '#btnClearAllSingleRolePerms', function() {
            $('.single-role-perm-chk').prop('checked', false);
            syncSingleRoleMatrixControls();
        });

        $(document).on('submit', '.form-sync-project-role-perm', function(e) {
            e.preventDefault();
            const formEl = this;
            const $btn = (e.originalEvent && e.originalEvent.submitter)
                ? $(e.originalEvent.submitter)
                : $(formEl).find('button[type="submit"]').first();
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: $(formEl).attr('action'),
                method: 'POST',
                data: $(formEl).serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    if (window.showAppToast) window.showAppToast(res.message || 'Permission role proyek berhasil diperbarui.', 'success');
                },
                error: function(xhr) {
                    const msg = xhr.responseJSON?.message || 'Gagal memperbarui permission role proyek.';
                    if (window.showAppToast) window.showAppToast(msg, 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        $(document).on('submit', '#filterForm', function(e) {
            e.preventDefault();
            loadProjectsAsync();
        });

        $(document).on('click', '#btnResetFilter', function() {
            $('#filterSearch').val('');
            $('#filterPriority').val('');
            loadProjectsAsync();
        });

        $(document).on('click', '.btn-edit-project', function() {
            $('#editProjectForm').attr('action', "{{ url('workspace/api-data/kanban-project') }}/" + $(this).data('id'));
            $('#editProjectTitle').val($(this).data('title'));
            $('#editProjectProgress').val($(this).data('progress'));
            $('#editProjectCategory').val($(this).data('category'));
            $('#editProjectDomain').val($(this).data('domain'));
            $('#editProjectStatus').val($(this).data('status'));
            $('#editProjectPriority').val($(this).data('priority'));
            $('#editProjectLeadId').val($(this).data('lead-id') || '');
            $('#editProjectStartDate').val($(this).data('start-date') || '');
            $('#editProjectDueDate').val($(this).data('due-date') || '');
        });

        $(document).on('click', '.btn-delete-project-impact', function() {
            const btn = $(this);
            const code = btn.data('code') || '';
            const title = btn.data('title') || '';
            const impactUrl = btn.data('impact-url');
            const deleteUrl = btn.data('delete-url');

            $('#deleteProjectImpactForm').attr('action', deleteUrl);
            $('#delPrjTargetLabel').text((code ? code + ' — ' : '') + title);
            $('#delPrjImpactLoading').removeClass('d-none');
            $('#delPrjImpactContent').addClass('d-none');
            $('#btnConfirmDeleteProject').prop('disabled', true);

            $.getJSON(impactUrl)
                .done(function(res) {
                    const data = res.data || {};
                    const cascade = data.cascade || {};
                    const detached = data.detached || {};
                    $('#impTasksCount').text(cascade.tasks ?? 0);
                    $('#impSlaCount').text(cascade.sla_policies ?? 0);
                    $('#impMembersCount').text(cascade.members ?? 0);
                    $('#impGithubCount').text(cascade.github_configs ?? 0);
                    $('#impDocsCount').text(detached.documents ?? 0);
                    $('#impMsgsCount').text(detached.messages ?? 0);
                    $('#impBoardsCount').text(detached.board_links ?? 0);
                    $('#delPrjImpactLoading').addClass('d-none');
                    $('#delPrjImpactContent').removeClass('d-none');
                    $('#btnConfirmDeleteProject').prop('disabled', false);
                })
                .fail(function(xhr) {
                    $('#delPrjImpactLoading').html('<span class="text-danger fs-7">' + (xhr.responseJSON?.message || 'Gagal memuat analisis dampak proyek.') + '</span>');
                });
        });

        $(document).on('submit', '#deleteProjectImpactForm', function(e) {
            e.preventDefault();
            const form = $(this);
            const btn = $('#btnConfirmDeleteProject');
            const origHtml = btn.html();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menghapus...');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    const modalEl = document.getElementById('deleteProjectImpactModal');
                    const modalInst = bootstrap.Modal.getInstance(modalEl);
                    if (modalInst) modalInst.hide();
                    loadProjectsAsync();
                    if (window.showAppToast) window.showAppToast(res.message || 'Proyek berhasil dihapus.', 'success');
                },
                error: function(xhr) {
                    if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menghapus proyek.', 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html(origHtml);
                }
            });
            $('#editProjectDescription').val($(this).data('description') || '');
        });

        $(document).on('change', '.select-project-status', function() {
            const projectId = $(this).data('id');
            const newStatus = $(this).val();
            AppApi.patch("{{ url('workspace/api-data/kanban-project') }}/" + projectId + "/status", {
                status: newStatus
            }, {
                errorMessage: 'Gagal mengubah status proyek.',
                onSuccess: function() {
                    loadProjectsAsync();
                }
            });
        });

        AppApi.bindKanbanDragDrop({
            statusUrlPrefix: "{{ url('workspace/api-data/kanban-project') }}",
            errorMessage: 'Gagal memindahkan proyek.',
            onReload: function() {
                loadProjectsAsync();
            }
        });

        AppApi.bindCrud({
            addForm: '#addProjectModal form',
            editForm: '#editProjectForm',
            onReload: function() {
                loadProjectsAsync();
            }
        });

        function restoreLastActiveTab() {
            let urlTab = null;
            try {
                urlTab = new URLSearchParams(window.location.search).get('tab');
            } catch (e) {}

            let $tabBtn = urlTab ? $('.view-tab-btn[data-tab="' + urlTab + '"]') : $();

            if (!$tabBtn.length) {
                let savedTab = null;
                try {
                    savedTab = localStorage.getItem(activeTabStorageKey);
                } catch (e) {}
                $tabBtn = savedTab ? $('.view-tab-btn[data-target="' + savedTab + '"]') : $();
            }

            if (!$tabBtn.length || !$($tabBtn.data('target')).length) {
                $tabBtn = $('#kanbanProjectMainTabs .view-tab-btn').first();
            }

            if ($tabBtn.length) {
                const target = $tabBtn.data('target');
                const tabSlug = $tabBtn.data('tab');
                syncTabUrlParam(tabSlug);
                if (target !== '#viewBoard' || !$('#viewBoard').hasClass('active')) {
                    $tabBtn.trigger('click');
                }
            }
        }

        const initialReq = loadProjectsAsync();
        if (initialReq && typeof initialReq.always === 'function') {
            initialReq.always(restoreLastActiveTab);
        } else {
            restoreLastActiveTab();
        }
    });
</script>
@endpush
@endsection