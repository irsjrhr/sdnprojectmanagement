@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    @php
        $canManageSetting = auth()->user()?->canPermissionInProject((int) $project->id, 'setting.manage') ?? false;
        $canDeleteProject = (bool) (auth()->user()?->can('workspace.kanban-project.delete') && $canManageSetting);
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

    @if ($canDeleteProject)
        <div class="card shadow-sm border border-danger-subtle rounded-4 p-4 bg-white mt-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-danger-subtle text-danger rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-triangle-exclamation fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-danger mb-0">Danger Zone — Hapus Proyek</h5>
                        <span class="text-muted fs-7">Menghapus proyek akan menghapus task, SLA, anggota, dan konfigurasi GitHub proyek secara permanen, serta mengubah dokumen menjadi Workspace Global.</span>
                    </div>
                </div>
                <button type="button"
                    id="btnOpenSettingDeleteImpact"
                    class="btn btn-danger btn-sm px-4 py-2 rounded-3 fw-semibold fs-8"
                    data-impact-url="{{ route('workspace.kanban-project.delete-impact', $project->id) }}"
                    data-delete-url="{{ route('workspace.kanban-project.destroy', $project->id) }}"
                    data-bs-toggle="modal"
                    data-bs-target="#settingDeleteProjectImpactModal">
                    <i class="fa-solid fa-trash me-1"></i> Hapus Proyek Ini
                </button>
            </div>
        </div>

        <div class="modal fade" id="settingDeleteProjectImpactModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form id="settingDeleteProjectForm" method="POST" class="modal-content rounded-4 border-0 shadow-lg">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header border-bottom bg-danger-subtle bg-opacity-50 px-4 py-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-danger text-white p-2 rounded-3"><i class="fa-solid fa-triangle-exclamation"></i></span>
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0">Konfirmasi &amp; Dampak Hapus Proyek</h5>
                                <div class="fs-8 text-muted">{{ $project->code }} — {{ $project->title }}</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div id="stDelImpactLoading" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-danger mb-2" role="status"></div>
                            <div class="fs-7">Menganalisis dampak relasi data proyek...</div>
                        </div>
                        <div id="stDelImpactContent" class="d-none d-flex flex-column gap-3">
                            <div class="p-3 rounded-3 border border-danger-subtle bg-danger-subtle bg-opacity-25">
                                <div class="fw-bold text-danger fs-7 mb-2"><i class="fa-solid fa-trash-can me-1"></i> Ikut Terhapus (CASCADE)</div>
                                <ul class="list-unstyled mb-0 fs-8 d-flex flex-column gap-1.5">
                                    <li class="d-flex justify-content-between"><span>Task Kanban (<code>workspace_project_tasks</code>)</span><span class="badge bg-danger rounded-pill font-monospace" id="stImpTasks">0</span></li>
                                    <li class="d-flex justify-content-between"><span>Kebijakan SLA (<code>workspace_project_sla_tier</code>)</span><span class="badge bg-danger rounded-pill font-monospace" id="stImpSla">0</span></li>
                                    <li class="d-flex justify-content-between"><span>Member &amp; Role Proyek (<code>workspace_project_model_has_role</code>)</span><span class="badge bg-danger rounded-pill font-monospace" id="stImpMembers">0</span></li>
                                    <li class="d-flex justify-content-between"><span>Konfigurasi GitHub (<code>workspace_project_github_configs</code>)</span><span class="badge bg-danger rounded-pill font-monospace" id="stImpGithub">0</span></li>
                                </ul>
                            </div>
                            <div class="p-3 rounded-3 border border-warning-subtle bg-warning-subtle bg-opacity-25">
                                <div class="fw-bold text-dark fs-7 mb-2"><i class="fa-solid fa-link-slash text-warning me-1"></i> Dilepas / Menjadi Global (SET NULL)</div>
                                <ul class="list-unstyled mb-0 fs-8 d-flex flex-column gap-1.5">
                                    <li class="d-flex justify-content-between"><span>Dokumen (<code>workspace_documents</code> → <em>Workspace Global</em>)</span><span class="badge bg-warning text-dark rounded-pill font-monospace" id="stImpDocs">0</span></li>
                                    <li class="d-flex justify-content-between"><span>Pesan Diskusi (<code>workspace_messages</code>)</span><span class="badge bg-warning text-dark rounded-pill font-monospace" id="stImpMsgs">0</span></li>
                                    <li class="d-flex justify-content-between"><span>Tautan Whiteboard (<code>workspace_project_boards</code>)</span><span class="badge bg-warning text-dark rounded-pill font-monospace" id="stImpBoards">0</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="btnConfirmSettingDeleteProject" class="btn btn-danger rounded-3 px-4 fs-7 fw-semibold">
                            <i class="fa-solid fa-trash me-1"></i> Ya, Hapus Proyek
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            (function () {
                const btnOpen = document.getElementById('btnOpenSettingDeleteImpact');
                const form = document.getElementById('settingDeleteProjectForm');
                const btnConfirm = document.getElementById('btnConfirmSettingDeleteProject');
                if (!btnOpen || !form) return;

                btnOpen.addEventListener('click', function () {
                    const impactUrl = btnOpen.getAttribute('data-impact-url');
                    const deleteUrl = btnOpen.getAttribute('data-delete-url');
                    form.setAttribute('action', deleteUrl);

                    $('#stDelImpactLoading').removeClass('d-none');
                    $('#stDelImpactContent').addClass('d-none');
                    if (btnConfirm) btnConfirm.disabled = true;

                    $.getJSON(impactUrl)
                        .done(function (res) {
                            const d = res.data || {};
                            const c = d.cascade || {};
                            const det = d.detached || {};
                            $('#stImpTasks').text(c.tasks ?? 0);
                            $('#stImpSla').text(c.sla_policies ?? 0);
                            $('#stImpMembers').text(c.members ?? 0);
                            $('#stImpGithub').text(c.github_configs ?? 0);
                            $('#stImpDocs').text(det.documents ?? 0);
                            $('#stImpMsgs').text(det.messages ?? 0);
                            $('#stImpBoards').text(det.board_links ?? 0);
                            $('#stDelImpactLoading').addClass('d-none');
                            $('#stDelImpactContent').removeClass('d-none');
                            if (btnConfirm) btnConfirm.disabled = false;
                        })
                        .fail(function (xhr) {
                            $('#stDelImpactLoading').html('<span class="text-danger fs-7">' + (xhr.responseJSON?.message || 'Gagal memuat analisis dampak proyek.') + '</span>');
                        });
                });

                $(form).on('submit', function (e) {
                    e.preventDefault();
                    const orig = $(btnConfirm).html();
                    $(btnConfirm).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menghapus...');

                    $.ajax({
                        url: form.getAttribute('action'),
                        method: 'POST',
                        data: $(form).serialize(),
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function (res) {
                            if (window.showAppToast) window.showAppToast(res.message || 'Proyek berhasil dihapus.', 'success');
                            window.location.href = "{{ route('workspace.kanban-project') }}";
                        },
                        error: function (xhr) {
                            if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menghapus proyek.', 'error');
                            $(btnConfirm).prop('disabled', false).html(orig);
                        }
                    });
                });
            })();
        </script>
    @endif
@endif
