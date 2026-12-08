@if (!empty($dbError))
    <div class="alert alert-warning rounded-3 fs-7 mb-4">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $dbError }}
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Total Proyek</span>
                    <h3 class="h4 fw-extrabold text-primary mb-0">{{ $kpis['totalProjects'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary rounded-3 p-3">
                    <i class="fa-solid fa-folder-open fs-4"></i>
                </div>
            </div>
            <a href="{{ route('workspace.kanban-project') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kanban Project &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Task Selesai</span>
                    <h3 class="h4 fw-extrabold text-success mb-0">{{ $kpis['completedTasks'] ?? 0 }} / {{ $kpis['totalTasks'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-success-subtle text-success rounded-3 p-3">
                    <i class="fa-solid fa-list-check fs-4"></i>
                </div>
            </div>
            <a href="{{ route('workspace.kanban-task') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kanban Task &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Urgent / High Aktif</span>
                    <h3 class="h4 fw-extrabold text-danger mb-0">{{ $kpis['urgentTasks'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-danger-subtle text-danger rounded-3 p-3">
                    <i class="fa-solid fa-fire fs-4"></i>
                </div>
            </div>
            <a href="{{ route('workspace.category-status') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Category Status &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Rata-rata Progress</span>
                    <h3 class="h4 fw-extrabold text-info mb-0">{{ $kpis['avgProgress'] ?? 0 }}%</h3>
                </div>
                <div class="stat-icon bg-info-subtle text-info rounded-3 p-3">
                    <i class="fa-solid fa-gauge-high fs-4"></i>
                </div>
            </div>
            <a href="{{ route('workspace.calendar-timeline') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Calendar Timeline &rarr;</a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Distribusi Status Task</h6>
                <span class="text-muted fs-8">To Do, In Progress, Review, Completed</span>
            </div>
            <div class="card-body p-4 d-flex align-items-center justify-content-center" style="height: 290px;">
                <canvas id="chartTasksByStatus"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Beban Task per Prioritas</h6>
                <span class="text-muted fs-8">Urgent, High, Medium, Normal</span>
            </div>
            <div class="card-body p-4" style="height: 290px;">
                <canvas id="chartTasksByPriority"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card shadow-sm border rounded-4 bg-white">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Progress Penyelesaian per Proyek (%)</h6>
                <span class="text-muted fs-8">Dihitung otomatis dari rasio task berstatus Completed</span>
            </div>
            <div class="card-body p-4" style="height: 300px;">
                <canvas id="chartProjectProgress"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Portofolio Proyek</h6>
                    <span class="text-muted fs-8">Ringkasan seluruh proyek aktif, lead, status, dan progres task</span>
                </div>
                <a href="{{ route('workspace.kanban-project') }}" class="btn btn-sm btn-light border fs-8">Kelola Proyek</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 fs-7">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted">
                            <th class="ps-4">Kode</th>
                            <th>Nama Proyek</th>
                            <th>Kategori &amp; Lead</th>
                            <th>Status</th>
                            <th>Prioritas</th>
                            <th>Tasks</th>
                            <th style="width: 170px;">Progress</th>
                            <th class="pe-4">Target Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projects as $prj)
                            <tr>
                                <td class="ps-4"><code>{{ $prj->code }}</code></td>
                                <td class="fw-bold">
                                    <a href="{{ route('workspace.kanban-task', ['project_id' => $prj->id]) }}" class="text-decoration-none text-dark">
                                        {{ $prj->title }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark fs-8">{{ $prj->category ?? '-' }}</div>
                                    <div class="text-muted fs-8">{{ $prj->lead->name ?? '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $prj->status === 'completed' ? 'success' : ($prj->status === 'review' ? 'warning' : ($prj->status === 'in-progress' ? 'primary' : 'secondary')) }}-subtle text-{{ $prj->status === 'completed' ? 'success' : ($prj->status === 'review' ? 'warning' : ($prj->status === 'in-progress' ? 'primary' : 'secondary')) }}">
                                        {{ $prj->status }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $prj->priority === 'Urgent' ? 'danger' : ($prj->priority === 'High' ? 'warning' : 'info') }}-subtle text-{{ $prj->priority === 'Urgent' ? 'danger' : ($prj->priority === 'High' ? 'warning' : 'info') }}">
                                        {{ $prj->priority }}
                                    </span>
                                </td>
                                <td class="fw-semibold">{{ $prj->done_tasks_count ?? 0 }} / {{ $prj->tasks_count ?? 0 }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: {{ $prj->progress }}%"></div>
                                        </div>
                                        <span class="fs-8 fw-bold">{{ $prj->progress }}%</span>
                                    </div>
                                </td>
                                <td class="pe-4 text-secondary">{{ $prj->due_date?->format('d M Y') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Belum ada data proyek di database.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="workspaceDashboardChartData">@json($charts)</script>
