@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

@php
    $compliancePct = (float) ($metrics['compliancePct'] ?? 100.0);
    $breachedCount = (int) ($metrics['breachedCount'] ?? 0);
    $atRiskCount = (int) ($metrics['atRiskCount'] ?? 0);
    $totalTasks = (int) ($metrics['totalTasks'] ?? 0);
    $compliantCount = (int) ($metrics['compliantCount'] ?? 0);
    $avgMttrDays = (float) ($metrics['avgMttrDays'] ?? 0);
@endphp

<!-- KPI Metric Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fs-8 fw-bold text-uppercase text-muted">SLA Compliance Rate</span>
                <span class="badge {{ $compliancePct >= 90 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} fs-8">Live DB</span>
            </div>
            <div class="d-flex align-items-baseline gap-2 mb-2">
                <h2 class="h3 fw-extrabold text-dark mb-0">{{ number_format($compliancePct, 1) }}%</h2>
                <span class="fs-8 text-muted">Target: &ge; 90.0%</span>
            </div>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar {{ $compliancePct >= 90 ? 'bg-success' : 'bg-warning' }}" style="width: {{ min(100, $compliancePct) }}%;"></div>
            </div>
            <span class="fs-9 text-muted mt-2 d-block">
                <i class="fa-solid fa-circle-check text-success me-1"></i>{{ $compliantCount }} of {{ $totalTasks }} tasks met SLA baseline.
            </span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fs-8 fw-bold text-uppercase text-muted">Breached / Overdue</span>
                <span class="badge bg-danger-subtle text-danger fs-8 fw-bold"><i class="fa-solid fa-circle-exclamation me-1"></i>Critical</span>
            </div>
            <div class="d-flex align-items-baseline gap-2 mb-2">
                <h2 class="h3 fw-extrabold text-danger mb-0">{{ $breachedCount }} Tasks</h2>
                <span class="fs-8 text-muted">Past Due Date</span>
            </div>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar bg-danger" style="width: {{ $totalTasks > 0 ? min(100, round(($breachedCount / $totalTasks) * 100)) : 0 }}%;"></div>
            </div>
            <span class="fs-9 text-danger mt-2 d-block fw-semibold">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $breachedCount > 0 ? 'Perlu eskalasi segera.' : 'Tidak ada pelanggaran SLA.' }}
            </span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fs-8 fw-bold text-uppercase text-muted">At Risk</span>
                <span class="badge bg-warning-subtle text-warning-emphasis fs-8 fw-bold"><i class="fa-solid fa-clock me-1"></i>Warning</span>
            </div>
            <div class="d-flex align-items-baseline gap-2 mb-2">
                <h2 class="h3 fw-extrabold text-warning-emphasis mb-0">{{ $atRiskCount }} Tasks</h2>
                <span class="fs-8 text-muted">Near Threshold</span>
            </div>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar bg-warning" style="width: {{ $totalTasks > 0 ? min(100, round(($atRiskCount / $totalTasks) * 100)) : 0 }}%;"></div>
            </div>
            <span class="fs-9 text-muted mt-2 d-block"><i class="fa-solid fa-bell text-warning me-1"></i>Mendekati batas tenggat kebijakan SLA.</span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fs-8 fw-bold text-uppercase text-muted">Avg. Est. Resolution</span>
                <span class="badge bg-primary-subtle text-primary fs-8">MTTR</span>
            </div>
            <div class="d-flex align-items-baseline gap-2 mb-2">
                <h2 class="h3 fw-extrabold text-dark mb-0">{{ number_format($avgMttrDays, 1) }} Days</h2>
                <span class="fs-8 text-muted">8h / workday</span>
            </div>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar bg-primary" style="width: {{ min(100, round($avgMttrDays * 20)) }}%;"></div>
            </div>
            <span class="fs-9 text-muted mt-2 d-block"><i class="fa-solid fa-gauge-high text-primary me-1"></i>Rata-rata estimasi penyelesaian task.</span>
        </div>
    </div>
</div>

<!-- Priority Tier Matrix -->
<div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
    <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="p-2 bg-primary-subtle text-primary rounded-3"><i class="fa-solid fa-layer-group fs-6"></i></span>
            <div>
                <h5 class="h6 fw-bold mb-0 text-dark">SLA Priority Tiers &amp; Active Policies</h5>
                <span class="fs-8 text-muted">Target jam penyelesaian dan ambang risiko per tingkat prioritas.</span>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fs-8 fw-semibold" data-bs-toggle="modal" data-bs-target="#addSlaPolicyModal">
            <i class="fa-solid fa-plus me-1"></i> Add SLA Policy
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4 py-3">Priority Tier</th>
                    <th class="py-3">Target Resolution</th>
                    <th class="py-3">At-Risk Threshold</th>
                    <th class="py-3">Target Compliance</th>
                    <th class="py-3">Tasks / Breached</th>
                    <th class="pe-4 py-3 text-end">Actual Compliance</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @foreach ($tierMatrix as $tier)
                    @php
                        $pColor = match ($tier['priority']) {
                            'Urgent' => 'bg-danger text-white',
                            'High' => 'bg-warning text-dark',
                            'Medium' => 'bg-info text-dark',
                            default => 'bg-secondary text-white',
                        };
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="badge {{ $pColor }} px-2 py-1">{{ $tier['priority'] }}</span>
                        </td>
                        <td class="py-3 fw-semibold">{{ $tier['target_hours'] }} Hours</td>
                        <td class="py-3 text-muted">&lt; {{ $tier['at_risk_threshold_hours'] }} Hours Left</td>
                        <td class="py-3">&ge; {{ number_format($tier['target_compliance_pct'], 1) }}%</td>
                        <td class="py-3">
                            <span class="fw-bold text-dark">{{ $tier['total_tasks'] }}</span> tasks
                            @if ($tier['breached_tasks'] > 0)
                                <span class="badge bg-danger-subtle text-danger ms-1">{{ $tier['breached_tasks'] }} breached</span>
                            @endif
                        </td>
                        <td class="pe-4 py-3 text-end">
                            <span class="badge {{ $tier['compliance_pct'] >= $tier['target_compliance_pct'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} px-2 py-1">
                                {{ number_format($tier['compliance_pct'], 1) }}%
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Saved Project SLA Policies -->
<div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="h6 fw-bold mb-0 text-dark"><i class="fa-solid fa-sliders text-primary me-2"></i>Configured Project SLA Policies</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Project</th>
                    <th>Master SLA Tier</th>
                    <th>Target Hours</th>
                    <th>At-Risk Threshold</th>
                    <th>Target Compliance</th>
                    <th class="text-center">Deleted</th>
                    <th class="pe-4 text-end">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($policies as $policy)
                    @php
                        $isTrashed = method_exists($policy, 'trashed') && $policy->trashed();
                        $tierName = $policy->slaTier->name ?? $policy->priority;
                        $tierBadge = $policy->slaTier->badge_class ?? 'bg-light text-dark border';
                    @endphp
                    <tr class="{{ $isTrashed ? 'opacity-60 bg-slate-50 dark:bg-slate-800/20' : '' }}">
                        <td class="ps-4 fw-semibold text-dark">{{ $policy->project->title ?? '-' }}</td>
                        <td><span class="badge {{ $tierBadge }}">{{ $tierName }}</span></td>
                        <td>{{ $policy->target_hours }}h</td>
                        <td>{{ $policy->at_risk_threshold_hours }}h</td>
                        <td>{{ number_format((float) $policy->target_compliance_pct, 1) }}%</td>
                        <td class="text-center">
                            @if ($isTrashed)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Deleted</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end">
                            <div class="btn-group btn-group-sm">
                                @if ($isTrashed)
                                    <form action="{{ route('workspace.sla.restore', $policy->id) }}" method="POST" class="d-inline form-restore-sla-async" data-confirm="Pulihkan kebijakan SLA ini?">
                                        @csrf
                                        <button type="submit" class="btn btn-light text-success border" title="Restore"><i class="fa-solid fa-rotate-left"></i></button>
                                    </form>
                                @else
                                    <button type="button"
                                        class="btn btn-light border btn-edit-sla-policy"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editSlaPolicyModal"
                                        data-id="{{ $policy->id }}"
                                        data-project-id="{{ $policy->project_id }}"
                                        data-tier-id="{{ $policy->sla_tier_id }}"
                                        data-priority="{{ $tierName }}"
                                        data-target-hours="{{ $policy->target_hours }}"
                                        data-at-risk-hours="{{ $policy->at_risk_threshold_hours }}"
                                        data-compliance="{{ $policy->target_compliance_pct }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('workspace.sla.destroy', $policy->id) }}" method="POST" class="d-inline form-delete-async" data-confirm="Hapus kebijakan SLA ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light text-danger border"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Belum ada kebijakan SLA khusus proyek (menggunakan standar Master SLA Tier).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Task SLA Watchlist -->
<div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
        <div>
            <h5 class="h6 fw-bold mb-0 text-dark"><i class="fa-solid fa-stopwatch text-danger me-2"></i>Live Task SLA Watchlist</h5>
            <span class="fs-8 text-muted">Menampilkan {{ $tasks->count() }} task sesuai filter aktif.</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Task</th>
                    <th>Project</th>
                    <th>Assignee</th>
                    <th>Priority</th>
                    <th>Due Date</th>
                    <th class="pe-4 text-end">SLA Status</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($tasks as $task)
                    @php
                        $stateBadge = match ($task->sla_state) {
                            'breached' => ['bg-danger-subtle text-danger border-danger-subtle', 'Breached'],
                            'at_risk' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'At Risk'],
                            'met' => ['bg-success-subtle text-success border-success-subtle', 'Met / Completed'],
                            default => ['bg-primary-subtle text-primary border-primary-subtle', 'On Track'],
                        };
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <span class="font-monospace fs-8 text-muted me-1">{{ $task->task_code }}</span>
                            <span class="fw-semibold text-dark">{{ $task->title }}</span>
                        </td>
                        <td>{{ $task->project->title ?? '-' }}</td>
                        <td>{{ $task->assignee->name ?? 'Unassigned' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $task->priority }}</span></td>
                        <td>{{ $task->due_date ? $task->due_date->format('d M Y') : '-' }}</td>
                        <td class="pe-4 text-end">
                            <span class="badge {{ $stateBadge[0] }} border px-2 py-1">
                                {{ $stateBadge[1] }}
                                @if (!is_null($task->sla_hours_left) && $task->sla_state !== 'met')
                                    ({{ $task->sla_hours_left >= 0 ? $task->sla_hours_left . 'h left' : abs($task->sla_hours_left) . 'h overdue' }})
                                @endif
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Tidak ada task yang sesuai dengan filter SLA.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
