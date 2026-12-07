@extends('layouts.app')

@php
    $pageTitle = 'Master Dashboard - Syncboard';
    $currentPage = 'dashboard';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-dark">
            <i class="fa-solid fa-chart-pie fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Master Administration</h1>
            <span class="text-muted fs-7">Analitik &amp; visualisasi master data App, Module, dan RBAC (db_sdnprojectmanagement)</span>
        </div>
    </div>

    <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
        <select class="form-select fs-7" id="filterApp" style="width: 190px;">
            <option value="">Semua App</option>
            @foreach ($apps as $app)
                <option value="{{ $app->id }}">{{ $app->name }}</option>
            @endforeach
        </select>
        <select class="form-select fs-7" id="filterRole" style="width: 190px;">
            <option value="">Semua Role</option>
            @foreach ($roles as $r)
                <option value="{{ $r->name }}">{{ $r->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary fs-7 fw-semibold" title="Terapkan Filter Grafik">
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
        <div class="fs-7">Memuat grafik master data...</div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function () {
    const chartInstances = {};

    function destroyCharts() {
        Object.keys(chartInstances).forEach(function (key) {
            if (chartInstances[key]) {
                chartInstances[key].destroy();
                delete chartInstances[key];
            }
        });
    }

    function buildPalette(count) {
        const base = [
            '#4f46e5', '#0ea5e9', '#10b981', '#f59e0b',
            '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6',
            '#6366f1', '#f97316'
        ];
        const colors = [];
        for (let i = 0; i < count; i++) {
            colors.push(base[i % base.length]);
        }
        return colors;
    }

    function renderMasterDashboardCharts() {
        const dataEl = document.getElementById('masterDashboardChartData');
        if (!dataEl || typeof Chart === 'undefined') {
            return;
        }

        let payload = {};
        try {
            payload = JSON.parse(dataEl.textContent || '{}');
        } catch (e) {
            return;
        }

        destroyCharts();

        // 1. Grafik Distribusi User per Role (Bar)
        const usersRoleCtx = document.getElementById('chartUsersPerRole');
        if (usersRoleCtx && payload.usersPerRole) {
            chartInstances.usersPerRole = new Chart(usersRoleCtx, {
                type: 'bar',
                data: {
                    labels: payload.usersPerRole.labels || [],
                    datasets: [{
                        label: 'Jumlah User',
                        data: payload.usersPerRole.counts || [],
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderColor: '#4f46e5',
                        borderWidth: 1,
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

        // 2. Grafik Komposisi Tipe Akun (Doughnut)
        const compCtx = document.getElementById('chartUserComposition');
        if (compCtx && payload.userComposition) {
            chartInstances.userComposition = new Chart(compCtx, {
                type: 'doughnut',
                data: {
                    labels: payload.userComposition.labels || [],
                    datasets: [{
                        data: payload.userComposition.counts || [],
                        backgroundColor: ['#4f46e5', '#0ea5e9'],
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
                            labels: { boxWidth: 12, padding: 14, font: { size: 12 } }
                        }
                    }
                }
            });
        }

        // 3. Grafik Distribusi Module per App (Horizontal Bar)
        const modAppCtx = document.getElementById('chartModulesPerApp');
        if (modAppCtx && payload.modulesPerApp) {
            const labels = payload.modulesPerApp.labels || [];
            chartInstances.modulesPerApp = new Chart(modAppCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Module',
                        data: payload.modulesPerApp.counts || [],
                        backgroundColor: buildPalette(labels.length),
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        // 4. Grafik Distribusi Permission per Module (Horizontal Bar)
        const permModuleCtx = document.getElementById('chartPermissionsPerModule');
        if (permModuleCtx && payload.permissionsPerModule) {
            const labels = payload.permissionsPerModule.labels || [];
            chartInstances.permissionsPerModule = new Chart(permModuleCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Permission',
                        data: payload.permissionsPerModule.counts || [],
                        backgroundColor: buildPalette(labels.length),
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        // 5. Grafik Cakupan Permission per Role (Bar)
        const permRoleCtx = document.getElementById('chartPermissionsPerRole');
        if (permRoleCtx && payload.permissionsPerRole) {
            chartInstances.permissionsPerRole = new Chart(permRoleCtx, {
                type: 'bar',
                data: {
                    labels: payload.permissionsPerRole.labels || [],
                    datasets: [{
                        label: 'Total Permission',
                        data: payload.permissionsPerRole.counts || [],
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: '#10b981',
                        borderWidth: 1,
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
    }

    function loadDashboardAsync() {
        AppApi.loadHtml("{{ route('master.dashboard.async') }}", {
            app_id: $('#filterApp').val() || '',
            role: $('#filterRole').val() || ''
        }, '#asyncContainer', {
            errorMessage: 'Gagal memuat data dashboard secara asynchronous.',
            onSuccess: function () {
                renderMasterDashboardCharts();
            }
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadDashboardAsync();
    });

    $('#filterApp, #filterRole').on('change', function () {
        loadDashboardAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterApp').val('');
        $('#filterRole').val('');
        loadDashboardAsync();
    });

    loadDashboardAsync();
});
</script>
@endpush
@endsection
