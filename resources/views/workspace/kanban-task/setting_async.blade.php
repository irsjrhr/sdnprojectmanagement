@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    @php
        $canManageSetting = auth()->user()?->canPermissionInProject((int) $project->id, 'setting.manage') ?? false;
    @endphp

    <form id="kanbanTaskSettingForm" action="{{ route('workspace.kanban-project.update', $project->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-12 col-xl-6">
                <div class="card shadow-sm border rounded-4 p-4 bg-white h-100">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="p-3 bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="fa-solid fa-gear fs-4"></i>
                            </div>
                            <div>
                                <h2 class="h5 fw-bold mb-0 text-dark">Project Preferences</h2>
                                <span class="text-muted fs-7">Kelola metadata &amp; konfigurasi proyek aktif</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if (! $canManageSetting)
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-9">
                                    <i class="fa-solid fa-lock me-1"></i>Read-Only (setting.view)
                                </span>
                            @endif
                            <span class="badge bg-light text-dark border fs-8 px-2.5 py-1.5 rounded-3 font-monospace">{{ $project->code }}</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-8">
                            <label class="form-label fs-7 fw-semibold text-dark">Project Name <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" value="{{ $project->title }}" {{ $canManageSetting ? 'required' : 'readonly' }}>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label fs-7 fw-semibold text-dark">Project Key</label>
                            <input type="text" class="form-control fs-7 font-monospace bg-light" value="{{ $project->code }}" readonly>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Category</label>
                            <input type="text" name="category" list="settingCategoryDatalist" class="form-control fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" value="{{ $project->category ?? '' }}" placeholder="Contoh: AI & Finance Automation" {{ $canManageSetting ? '' : 'readonly' }}>
                            <datalist id="settingCategoryDatalist">
                                <option value="E-Commerce / API">
                                <option value="AI & Finance Automation">
                                <option value="Mobile Application">
                                <option value="Marketing Campaign">
                                <option value="Corporate Web">
                                <option value="DevOps & Data">
                                <option value="Internal Tool">
                            </datalist>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Project Lead</label>
                            <select name="lead_user_id" class="form-select fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" {{ $canManageSetting ? '' : 'disabled' }}>
                                <option value="">-- Pilih Project Lead --</option>
                                @foreach ($users ?? collect() as $u)
                                    <option value="{{ $u->id }}" @selected((int) $project->lead_user_id === (int) $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fs-7 fw-semibold text-dark">Description</label>
                        <textarea name="description" class="form-control fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" rows="3" {{ $canManageSetting ? '' : 'readonly' }}>{{ $project->description ?? '' }}</textarea>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top pt-3 mt-auto">
                        <a href="{{ route('workspace.kanban-project') }}" class="btn btn-outline-primary btn-sm px-3 py-2 fs-8 rounded-3 fw-semibold">
                            <i class="fa-solid fa-diagram-project me-1"></i> Kelola di Kanban Project
                        </a>
                        @if ($canManageSetting)
                            <button type="submit" class="btn btn-primary btn-sm px-4 py-2 fs-8 rounded-3 fw-semibold" id="btnSaveKanbanTaskSetting">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Pengaturan Proyek
                            </button>
                        @endif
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
                            <h2 class="h5 fw-bold mb-0 text-dark">Domain, Status &amp; Governance</h2>
                            <span class="text-muted fs-7">Integrasi domain produksi, status progres, jadwal, dan SLA</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-7 fw-semibold text-dark">Production Domain</label>
                        <input type="text" name="domain" class="form-control font-monospace fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" value="{{ $project->domain ?? '' }}" placeholder="https://app.domain.internal" {{ $canManageSetting ? '' : 'readonly' }}>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold text-dark">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" {{ $canManageSetting ? 'required' : 'disabled' }}>
                                <option value="todo" @selected($project->status === 'todo')>To Do</option>
                                <option value="in-progress" @selected($project->status === 'in-progress')>In Progress</option>
                                <option value="review" @selected($project->status === 'review')>Review</option>
                                <option value="completed" @selected($project->status === 'completed')>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold text-dark">Priority <span class="text-danger">*</span></label>
                            <select name="priority" class="form-select fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" {{ $canManageSetting ? 'required' : 'disabled' }}>
                                <option value="Urgent" @selected($project->priority === 'Urgent')>Urgent</option>
                                <option value="High" @selected($project->priority === 'High')>High</option>
                                <option value="Medium" @selected($project->priority === 'Medium')>Medium</option>
                                <option value="Normal" @selected($project->priority === 'Normal')>Normal</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold text-dark">Progress (%)</label>
                            <input type="number" name="progress" min="0" max="100" class="form-control fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" value="{{ (int) $project->progress }}" {{ $canManageSetting ? '' : 'readonly' }}>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Start Date</label>
                            <input type="date" name="start_date" class="form-control fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" value="{{ $project->start_date?->format('Y-m-d') ?? '' }}" {{ $canManageSetting ? '' : 'readonly' }}>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold text-dark">Due Date</label>
                            <input type="date" name="due_date" class="form-control fs-7 {{ $canManageSetting ? '' : 'bg-light' }}" value="{{ $project->due_date?->format('Y-m-d') ?? '' }}" {{ $canManageSetting ? '' : 'readonly' }}>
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
    </form>
@endif
