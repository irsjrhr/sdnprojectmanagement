@if (!empty($dbError))
    <div class="alert alert-warning rounded-3 fs-7 mb-4">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $dbError }}
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Sprint Velocity</span>
            <h3 class="h4 fw-extrabold text-primary mb-1">{{ $metrics['velocityPct'] ?? 0 }}%</h3>
            <span class="fs-8 text-muted">{{ $metrics['completedTasks'] ?? 0 }} dari {{ $metrics['totalTasks'] ?? 0 }} task selesai</span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Completed Effort</span>
            <h3 class="h4 fw-extrabold text-success mb-1">{{ $metrics['completedHours'] ?? 0 }}h</h3>
            <span class="fs-8 text-muted">Dari total estimasi {{ $metrics['totalHours'] ?? 0 }}h</span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Remaining Workload</span>
            <h3 class="h4 fw-extrabold text-warning mb-1">{{ $metrics['remainingHours'] ?? 0 }}h</h3>
            <span class="fs-8 text-muted">Sisa jam kerja aktif</span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Overdue Tasks</span>
            <h3 class="h4 fw-extrabold text-danger mb-1">{{ $metrics['overdueCount'] ?? 0 }}</h3>
            <span class="fs-8 text-muted">Melewati due date &amp; belum selesai</span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Task Status Distribution</h6>
                <span class="text-muted fs-8">Persentase jumlah task pada setiap kolom status</span>
            </div>
            <div class="card-body p-4 d-flex flex-column gap-3">
                @foreach ($statusDistribution as $dist)
                    <div>
                        <div class="d-flex justify-content-between align-items-center fs-7 mb-1">
                            <span class="fw-semibold text-dark">{{ $dist['label'] }}</span>
                            <span class="text-muted fs-8">{{ $dist['count'] }} {{ Str::plural('task', $dist['count']) }} ({{ $dist['pct'] }}%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-{{ $dist['color'] }}" style="width: {{ $dist['pct'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Recent Activity Feed</h6>
                <span class="text-muted fs-8">Riwayat pembaruan task terbaru dari audit log</span>
            </div>
            <div class="card-body p-4">
                <div class="d-flex flex-column gap-3">
                    @forelse ($recentActivities as $act)
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-{{ $act['color'] }}-subtle text-{{ $act['color'] }} d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                                <i class="{{ $act['icon'] }} fs-8"></i>
                            </div>
                            <div>
                                <div class="fw-semibold text-dark fs-7">{{ $act['message'] }}</div>
                                <div class="text-muted fs-8">{{ $act['time'] }} &bull; by {{ $act['actor'] }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted fs-7 py-3">Belum ada aktivitas pada sprint proyek ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Sprint Effort Breakdown (Hours)</h6>
                <span class="text-muted fs-8">Completed vs Remaining Estimate Hours</span>
            </div>
            <div class="card-body p-4 d-flex align-items-center justify-content-center" style="height: 280px;">
                <canvas id="chartSprintEffort"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0">Workload per Assignee (Hours)</h6>
                <span class="text-muted fs-8">Total estimasi jam kerja yang ditugaskan per anggota</span>
            </div>
            <div class="card-body p-4" style="height: 280px;">
                <canvas id="chartSprintWorkload"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <h6 class="fw-bold mb-0">Rincian Sprint Tasks</h6>
        <span class="text-muted fs-8">Estimasi jam, status, dan deadline setiap task pada sprint ini</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">Kode</th>
                    <th>Task</th>
                    <th>Assignee</th>
                    <th>Status</th>
                    <th>Estimate</th>
                    <th class="pe-4">Due Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tasks as $t)
                    <tr>
                        <td class="ps-4"><code>{{ $t->task_code }}</code></td>
                        <td class="fw-semibold text-dark">{{ $t->title }}</td>
                        <td class="text-secondary">{{ $t->assignee->name ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $t->status }}</span></td>
                        <td class="fw-semibold">{{ $t->estimate_hours }}h</td>
                        <td class="pe-4 text-secondary">{{ $t->due_date?->format('d M Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada task pada sprint proyek ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script type="application/json" id="sprintAnalyticsChartData">@json($charts)</script>
