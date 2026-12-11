@extends('layouts.app')

@php
    $pageTitle = 'Active Authorization Matrix - Master - Syncboard';
    $currentPage = 'active-authorization';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-table-cells fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Active Authorization Matrix</h1>
            <span class="text-muted fs-7">Matriks App, Role, dan Permission yang masih aktif digunakan oleh user</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 210px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari user / role / permission...">
            </div>
            <select class="form-select fs-7" id="filterUser" style="width: 200px;">
                <option value="">Semua User Aktif</option>
                @if (auth()->check())
                    <option value="{{ auth()->id() }}">User Saya ({{ auth()->user()->name }})</option>
                @endif
                @foreach ($users as $u)
                    @if ($u->id !== auth()->id())
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endif
                @endforeach
            </select>
            <select class="form-select fs-7" id="filterRole" style="width: 165px;">
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                @endforeach
            </select>
            <select class="form-select fs-7" id="filterApp" style="width: 175px;">
                <option value="">Semua App Aktif</option>
                @foreach ($apps as $a)
                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                @endforeach
            </select>
            <select class="form-select fs-7" id="filterPerPage" style="width: 110px;">
                <option value="15" selected>15 / hal</option>
                <option value="25">25 / hal</option>
                <option value="50">50 / hal</option>
                <option value="100">100 / hal</option>
            </select>
            <button type="submit" class="btn btn-outline-primary fs-7 fw-semibold" title="Terapkan Filter">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
            </button>
            <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
                <i class="fa-solid fa-rotate-left"></i>
            </button>
        </form>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat matriks App, Role, dan Permission aktif...</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function () {
    const asyncUrl = "{{ route('master.active-authorization.async') }}";
    const activeAuthCharts = {};

    function destroyActiveAuthCharts() {
        Object.keys(activeAuthCharts).forEach(function (key) {
            if (activeAuthCharts[key]) {
                activeAuthCharts[key].destroy();
                delete activeAuthCharts[key];
            }
        });
    }

    function renderActiveAuthCharts() {
        if (typeof Chart === 'undefined') return;
        const payloadEl = document.getElementById('activeAuthChartsPayload');
        if (!payloadEl) return;

        let payload = {};
        try {
            payload = JSON.parse(payloadEl.textContent || '{}');
        } catch (e) {
            payload = {};
        }

        destroyActiveAuthCharts();

        const palette = ['#4f46e5', '#10b981', '#0ea5e9', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6', '#ec4899'];

        const appCtx = document.getElementById('chartAuthByApp');
        if (appCtx && payload.byApp) {
            activeAuthCharts.byApp = new Chart(appCtx, {
                type: 'doughnut',
                data: {
                    labels: payload.byApp.labels || [],
                    datasets: [{
                        data: payload.byApp.permCounts || [],
                        backgroundColor: palette,
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                    }
                }
            });
        }

        const roleCtx = document.getElementById('chartAuthByRole');
        if (roleCtx && payload.byRole) {
            activeAuthCharts.byRole = new Chart(roleCtx, {
                type: 'bar',
                data: {
                    labels: payload.byRole.labels || [],
                    datasets: [
                        {
                            label: 'Users',
                            data: payload.byRole.userCounts || [],
                            backgroundColor: '#10b981',
                            borderRadius: 6
                        },
                        {
                            label: 'Permissions',
                            data: payload.byRole.permCounts || [],
                            backgroundColor: '#4f46e5',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }

        const moduleCtx = document.getElementById('chartAuthByModule');
        if (moduleCtx && payload.byModule) {
            activeAuthCharts.byModule = new Chart(moduleCtx, {
                type: 'bar',
                data: {
                    labels: payload.byModule.labels || [],
                    datasets: [{
                        label: 'Permissions',
                        data: payload.byModule.permCounts || [],
                        backgroundColor: '#f59e0b',
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }
    }

    function loadActiveAuthAsync(pageUrl) {
        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : {
                search: $('#filterSearch').val() || '',
                user_id: $('#filterUser').val() || '',
                role_id: $('#filterRole').val() || '',
                app_id: $('#filterApp').val() || '',
                per_page: $('#filterPerPage').val() || 15
            },
            '#asyncTableContainer',
            {
                button: $('#filterForm button[type="submit"]'),
                errorMessage: 'Gagal memuat matriks autorisasi aktif.',
                onSuccess: renderActiveAuthCharts
            }
        );
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadActiveAuthAsync();
    });

    $('#filterUser, #filterRole, #filterApp, #filterPerPage').on('change', function () {
        loadActiveAuthAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterUser').val('');
        $('#filterRole').val('');
        $('#filterApp').val('');
        $('#filterPerPage').val('15');
        loadActiveAuthAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadActiveAuthAsync(href);
    });

    loadActiveAuthAsync();
});
</script>
@endpush
