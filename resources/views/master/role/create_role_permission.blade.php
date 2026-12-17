@extends('layouts.app')

@php
    $pageTitle = 'Set Role Permission - ' . ucwords($role->name);
    $currentPage = 'role';
    $currentModule = 'master';
    $appsMap = isset($permissionsByApp) && $permissionsByApp->isNotEmpty()
        ? $permissionsByApp
        : collect(['General' => $permissions]);
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <a href="{{ route('master.role') }}" class="btn btn-light border rounded-3" title="Kembali ke Roles">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-key fs-4"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="project-title h3 fw-extrabold mb-0">Set Role Permission: {{ ucwords($role->name) }}</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8">Autorisasi Level Aplikasi (Global RBAC)</span>
            </div>
            <span class="text-muted fs-7">Kelola hak akses modul aplikasi berdasarkan App &amp; Module pada db_sdnprojectmanagement</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <select id="filterAppSection" class="form-select form-select-sm fs-7 rounded-3" style="width: auto; min-width: 160px;">
            <option value="">Semua Apps ({{ $appsMap->count() }})</option>
            @foreach ($appsMap as $appName => $appModules)
                <option value="{{ Str::slug($appName) }}">{{ $appName }} ({{ $appModules->count() }} Modul)</option>
            @endforeach
        </select>
        <div class="input-group input-group-sm" style="width: 240px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" class="form-control fs-7" id="searchPermission" placeholder="Cari app / modul / permission...">
        </div>
        <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" id="btnUpdateAll">
            <i class="fa-solid fa-floppy-disk"></i>
            <span>Update All</span>
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4" style="min-width: 0; max-width: 100%; overflow-x: hidden;">
    <div id="rolePermAlert" class="alert fs-7 rounded-3 d-none mb-3"></div>

    @if (session('success'))
        <div class="alert alert-success fs-7 rounded-3 mb-3">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ session('error') }}</div>
    @endif

    {{-- Section Penjelasan Segregasi & Pattern Format Permission --}}
    <div class="card border rounded-4 shadow-sm bg-white mb-4 overflow-hidden">
        <div class="card-header bg-light-subtle px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-3 bg-info-subtle text-info d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                    <i class="fa-solid fa-shield-halved fs-7"></i>
                </span>
                <div>
                    <h2 class="h6 fw-bold mb-0 text-dark">Panduan Segregasi &amp; Pattern Format Permission</h2>
                    <span class="fs-8 text-muted">Standar penamaan dan pemisahan hak akses Global Aplikasi vs Level Proyek</span>
                </div>
            </div>
            <button class="btn btn-sm btn-light border fs-8 fw-semibold rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#permissionPatternGuide" aria-expanded="true" aria-controls="permissionPatternGuide">
                <i class="fa-solid fa-chevron-down me-1"></i> Tampilkan / Sembunyikan
            </button>
        </div>
        <div class="collapse show" id="permissionPatternGuide">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                            <div class="fw-bold text-dark fs-7 mb-2">
                                <i class="fa-solid fa-layer-group text-primary me-1.5"></i> Segregasi Autorisasi (Dual-Layer)
                            </div>
                            <ul class="mb-0 ps-3 fs-8 text-secondary d-flex flex-column gap-1.5">
                                <li>
                                    <strong class="text-dark">Autorisasi Aplikasi (Halaman Ini):</strong>
                                    <code>-&gt;can('PERMISSION_APPLICATION')</code>
                                    <span class="d-block text-muted">Mengatur akses seluruh aplikasi, module, dan fitur melalui <code>roles</code>, <code>permissions</code>, <code>model_has_roles</code>, dan <code>role_has_permissions</code>.</span>
                                </li>
                                <li>
                                    <strong class="text-dark">Autorisasi Proyek (Khusus App Workspace):</strong>
                                    <code>-&gt;middleware('project.can:{PERMISSION_PROJECT}')</code>
                                    <span class="d-block text-muted">Mengatur akses per proyek melalui <code>workspace_project_model_has_role</code>, <code>workspace_project_roles</code>, dan <code>workspace_project_permissions</code>.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                            <div class="fw-bold text-dark fs-7 mb-2">
                                <i class="fa-solid fa-sitemap text-success me-1.5"></i> Urutan Pattern Format di Setiap Card Module
                            </div>
                            <ol class="mb-0 ps-3 fs-8 text-secondary d-flex flex-column gap-1.5">
                                <li>
                                    <strong class="text-dark">Module Action:</strong>
                                    <code>app.module.{action}</code>
                                    <span class="d-block text-muted">Contoh: <code>app.module.view</code>, <code>app.module.manage</code>, <code>app.module.add</code>, <code>app.module.delete</code> (tampil paling atas).</span>
                                </li>
                                <li>
                                    <strong class="text-dark">Module Feature Action:</strong>
                                    <code>app.module.feature.{action}</code>
                                    <span class="d-block text-muted">Contoh: <code>app.module.feature.view</code>, <code>app.module.feature.manage</code>, <code>app.module.feature.add</code>, <code>app.module.feature.delete</code> (mengikuti di bawahnya).</span>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('master.role.storerolepermission', Crypt::encrypt($role->id)) }}" method="POST" id="updateRolePermForm">
        @csrf
        <div class="d-flex flex-column gap-4">
            @forelse ($appsMap as $appName => $appModules)
                @php
                    $appSlug = Str::slug($appName);
                    $appPermCount = $appModules->flatten()->count();
                @endphp
                <div class="card border rounded-4 shadow-sm bg-white app-section-block" data-app-slug="{{ $appSlug }}" data-app-name="{{ strtolower($appName) }}">
                    <div class="card-header bg-light-subtle border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                <i class="fa-solid fa-cubes"></i>
                            </span>
                            <div>
                                <h2 class="h6 fw-bold mb-0 text-dark">App: {{ $appName }}</h2>
                                <span class="fs-8 text-muted">{{ $appModules->count() }} Module &bull; {{ $appPermCount }} Permission</span>
                            </div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-8 px-3 py-1">
                            {{ $appName }}
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-4">
                            @foreach ($appModules as $groupName => $groupItems)
                                @php
                                    $groupKey = Str::slug($appName . '-' . $groupName);
                                @endphp
                                <div class="col-lg-4 col-md-6 col-12 permission-card-col">
                                    <div class="card shadow-sm border rounded-4 overflow-hidden bg-white d-flex flex-column h-100">
                                        <div class="card-header bg-primary text-white py-3 px-4 d-flex align-items-center justify-content-between gap-2 flex-shrink-0" style="min-height: 64px;">
                                            <span class="fw-bold fs-6" style="word-break: break-word; overflow-wrap: anywhere; line-height: 1.35;">{{ $groupName }}</span>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <div class="form-check form-switch mb-0">
                                                    <input
                                                        class="form-check-input permission-group-toggle"
                                                        type="checkbox"
                                                        role="switch"
                                                        id="groupToggle_{{ $groupKey }}"
                                                        data-group="{{ $groupKey }}"
                                                        title="Pilih semua {{ $groupName }}"
                                                    >
                                                </div>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-light text-primary fw-semibold px-2.5 py-1 rounded-2 btn-update-card"
                                                    data-group="{{ $groupKey }}"
                                                    data-group-name="{{ $groupName }}"
                                                    title="Simpan permission modul {{ $groupName }}"
                                                >
                                                    <i class="fa-solid fa-check me-1"></i> Update
                                                </button>
                                            </div>
                                        </div>
                                        <div class="px-3 py-2 bg-light border-bottom flex-shrink-0">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted fs-9"></i></span>
                                                <input type="text" class="form-control border-start-0 fs-8 card-perm-search" data-group="{{ $groupKey }}" placeholder="Cari permission di modul ini...">
                                            </div>
                                        </div>
                                        <div class="card-body p-3" style="height: 300px; overflow-y: auto; overflow-x: auto;">
                                            @foreach ($groupItems as $perm)
                                                @php
                                                    $checked = in_array($perm->name, $rolePermissions, true);
                                                @endphp
                                                <div class="form-check form-switch d-flex justify-content-between align-items-center gap-2 ps-0 py-2 border-bottom border-light permission-item-row" data-perm-name="{{ strtolower($perm->name) }}">
                                                    <label class="form-check-label fs-7 text-dark text-break" style="min-width: 0;" for="perm_{{ $perm->id }}">
                                                        {{ $perm->name }}
                                                    </label>
                                                    <input
                                                        class="form-check-input permission-checkbox ms-2 flex-shrink-0"
                                                        type="checkbox"
                                                        role="switch"
                                                        name="permission[]"
                                                        value="{{ $perm->name }}"
                                                        id="perm_{{ $perm->id }}"
                                                        data-group="{{ $groupKey }}"
                                                        {{ $checked ? 'checked' : '' }}
                                                    >
                                                </div>
                                            @endforeach
                                            <div class="text-center text-muted fs-8 py-4 d-none card-perm-empty">
                                                <i class="fa-regular fa-circle-xmark me-1"></i> Permission tidak ditemukan di modul ini.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @empty
                <div class="alert alert-info fs-7 rounded-3">Belum ada data permission di db_sdnprojectmanagement.</div>
            @endforelse
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    function syncGroupToggle(groupKey) {
        const $items = $(`.permission-checkbox[data-group="${groupKey}"]`);
        const total = $items.length;
        const checked = $items.filter(':checked').length;
        $(`#groupToggle_${groupKey}`).prop('checked', total > 0 && total === checked);
    }

    $('.permission-group-toggle').each(function () {
        syncGroupToggle($(this).data('group'));
    }).on('change', function () {
        const groupKey = $(this).data('group');
        const isChecked = $(this).is(':checked');
        $(`.permission-checkbox[data-group="${groupKey}"]`).prop('checked', isChecked);
    });

    $('.permission-checkbox').on('change', function () {
        syncGroupToggle($(this).data('group'));
    });

    function filterPermissionsDom() {
        const selectedApp = ($('#filterAppSection').val() || '').trim();
        const keyword = ($('#searchPermission').val() || '').trim().toLowerCase();

        $('.app-section-block').each(function () {
            const $appBlock = $(this);
            const appSlug = $appBlock.data('app-slug') || '';
            const appName = ($appBlock.data('app-name') || '').toString();

            if (selectedApp !== '' && appSlug !== selectedApp) {
                $appBlock.hide();
                return;
            }

            const appNameMatches = keyword !== '' && appName.includes(keyword);
            let visibleCards = 0;

            $appBlock.find('.permission-card-col').each(function () {
                const showCard = keyword === '' || appNameMatches || $(this).text().toLowerCase().includes(keyword);
                $(this).toggle(showCard);
                if (showCard) visibleCards++;
            });

            $appBlock.toggle(visibleCards > 0);
        });
    }

    $('#searchPermission').on('input', filterPermissionsDom);
    $('#filterAppSection').on('change', filterPermissionsDom);

    $(document).on('input', '.card-perm-search', function () {
        const keyword = ($(this).val() || '').trim().toLowerCase();
        const $card = $(this).closest('.card');
        let visibleCount = 0;

        $card.find('.permission-item-row').each(function () {
            const permName = ($(this).data('perm-name') || '').toString();
            const matches = keyword === '' || permName.includes(keyword);
            this.classList.toggle('d-none', !matches);
            if (matches) visibleCount++;
        });

        const emptyEl = $card.find('.card-perm-empty').get(0);
        if (emptyEl) {
            emptyEl.classList.toggle('d-none', visibleCount > 0);
        }
    });

    $('#btnUpdateAll').on('click', function () {
        const $form = $('#updateRolePermForm');
        AppApi.post($form.attr('action'), $form.serialize(), {
            button: this,
            loadingText: 'Saving...',
            errorMessage: 'Gagal menyimpan permission.'
        });
    });

    $('.btn-update-card').on('click', function () {
        const groupKey = $(this).data('group');
        const groupName = $(this).data('group-name');
        const groupPermissions = [];
        const selectedPermissions = [];

        $(`.permission-checkbox[data-group="${groupKey}"]`).each(function () {
            const val = $(this).val();
            groupPermissions.push(val);
            if ($(this).is(':checked')) {
                selectedPermissions.push(val);
            }
        });

        AppApi.post("{{ route('master.role.storegrouprolepermission', Crypt::encrypt($role->id)) }}", {
            group_name: groupName,
            group_permissions: groupPermissions,
            selected_permissions: selectedPermissions
        }, {
            button: this,
            errorMessage: `Gagal menyimpan permission modul ${groupName}.`
        });
    });
});
</script>
@endpush
