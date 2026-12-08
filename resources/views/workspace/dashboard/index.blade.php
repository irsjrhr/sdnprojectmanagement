@extends('layouts.app')

@php
    $pageTitle = 'Workspace Dashboard - Syncboard';
    $currentPage = 'dashboard';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-chart-line fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Workspace Dashboard</h1>
            <span class="text-muted fs-7">Ringkasan progres proyek, distribusi task, dan beban prioritas secara dinamis</span>
        </div>
    </div>

    <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
        <select class="form-select fs-7" id="filterProject" style="width: 230px;">
            <option value="">Semua Proyek</option>
            @foreach ($projects as $prj)
                <option value="{{ $prj->id }}">{{ $prj->code }} — {{ $prj->title }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary fs-7 fw-semibold" title="Terapkan Filter">
            <i class="fa-solid fa-filter me-1"></i> Filter
        </button>
        <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
    </form>
</section>

<div class="view-wrapper flex-grow-1 p-4" id="asyncContainer">
    <div class="text-center py-5 text-muted">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <div class="fs-7">Memuat data dashboard workspace...</div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function () {
    const chartInstances = {};

    function destroyCharts() {
        Object.keys(chartInstances).forEach(function (k) {
            if (chartInstances[k]) {
                chartInstances[k].destroy();
                delete chartInstances[k];
            }
        });
    }

    function renderWorkspaceCharts() {
        const el = document.getElementById('workspaceDashboardChartData');
        if (!el || typeof Chart === 'undefined') return;

        let payload = {};
        try {
            payload = JSON.parse(el.textContent || '{}');
        } catch (e) {
            return;
        }

        destroyCharts();

        const statusCtx = document.getElementById('chartTasksByStatus');
        if (statusCtx && payload.tasksByStatus) {
            chartInstances.tasksByStatus = new Chart(statusCtx, {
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
            chartInstances.tasksByPriority = new Chart(prioCtx, {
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
            chartInstances.projectProgress = new Chart(progCtx, {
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

    function loadDashboardAsync() {
        AppApi.loadHtml("{{ route('workspace.dashboard.async') }}", {
            project_id: $('#filterProject').val() || ''
        }, '#asyncContainer', {
            button: $('#filterForm button[type="submit"]'),
            errorMessage: 'Gagal memuat data dashboard workspace.',
            onSuccess: function () {
                renderWorkspaceCharts();
            }
        });
    }

    $(document).on('submit', '#filterForm', function (e) {
        e.preventDefault();
        loadDashboardAsync();
    });

    $(document).on('click', '#btnResetFilter', function () {
        $('#filterProject').val('');
        loadDashboardAsync();
    });

    loadDashboardAsync();
});
</script>
@endpush
@endsection
