@extends('layouts.app')

@php
    $pageTitle = 'Kanban Project - Workspace - Syncboard';
    $currentPage = 'kanban-project';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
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
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addProjectModal">
            <i class="fa-solid fa-plus"></i> Add Project
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4" style="min-width: 0; overflow-x: hidden;">
    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat papan proyek...</div>
        </div>
    </div>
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

@push('scripts')
<script>
$(document).ready(function () {
    function loadProjectsAsync() {
        AppApi.loadHtml("{{ route('workspace.kanban-project.async') }}", {
            search: $('#filterSearch').val() || '',
            priority: $('#filterPriority').val() || ''
        }, '#asyncTableContainer', {
            button: $('#filterForm button[type="submit"]'),
            errorMessage: 'Gagal memuat data proyek.'
        });
    }

    $(document).on('submit', '#filterForm', function (e) {
        e.preventDefault();
        loadProjectsAsync();
    });

    $(document).on('click', '#btnResetFilter', function () {
        $('#filterSearch').val('');
        $('#filterPriority').val('');
        loadProjectsAsync();
    });

    $(document).on('click', '.btn-edit-project', function () {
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
        $('#editProjectDescription').val($(this).data('description') || '');
    });

    $(document).on('change', '.select-project-status', function () {
        const projectId = $(this).data('id');
        const newStatus = $(this).val();
        AppApi.patch("{{ url('workspace/api-data/kanban-project') }}/" + projectId + "/status", {
            status: newStatus
        }, {
            errorMessage: 'Gagal mengubah status proyek.',
            onSuccess: function () {
                loadProjectsAsync();
            }
        });
    });

    AppApi.bindKanbanDragDrop({
        statusUrlPrefix: "{{ url('workspace/api-data/kanban-project') }}",
        errorMessage: 'Gagal memindahkan proyek.',
        onReload: function () { loadProjectsAsync(); }
    });

    AppApi.bindCrud({
        addForm: '#addProjectModal form',
        editForm: '#editProjectForm',
        onReload: function () { loadProjectsAsync(); }
    });

    loadProjectsAsync();
});
</script>
@endpush
@endsection
