@extends('layouts.app')

@php
    $pageTitle = 'Atur Permission Project Role: ' . $role->name . ' - Syncboard';
    $currentPage = 'master-project-role';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-key fs-4"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <a href="{{ route('master.project-role') }}" class="btn btn-sm btn-light border rounded-3 fs-8">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </a>
                <span class="badge {{ $role->badge_class ?: 'bg-primary-subtle text-primary' }} px-3 py-1.5 fs-8 fw-bold rounded-pill">
                    {{ $role->name }}
                </span>
                <span class="badge bg-light text-muted border font-monospace fs-8">{{ $role->code }}</span>
            </div>
            <h1 class="project-title h4 fw-extrabold mb-0">Pengaturan Permission Project Role</h1>
        </div>
    </div>
    <div class="input-group" style="width: 260px;">
        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
        <input type="text" id="searchModuleCardsDom" class="form-control fs-7" placeholder="Filter nama modul / permission...">
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div class="alert alert-light border rounded-4 p-3 mb-4 fs-8 text-secondary">
        <strong class="text-dark"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Segregasi &amp; Format Permission Proyek:</strong>
        Setiap card menampilkan izin per modul pada <code>workspace_project_module</code> berurutan dari <code>&lt;module&gt;.{action}</code> lalu <code>&lt;module&gt;.&lt;feature&gt;.{action}</code>. Gunakan tombol <strong>Update Permission</strong> di masing-masing card untuk menyimpan modul terkait.
    </div>

    <div class="row g-4">
        @foreach ($modules as $module)
            <div class="col-lg-4 col-md-6 col-12 prj-role-module-col" data-module-name="{{ strtolower($module->name . ' ' . $module->slug) }}">
                <form action="{{ route('master.project-role.sync-permission', $encryptedId) }}" method="POST" class="card border rounded-4 shadow-xs bg-white d-flex flex-column h-100 overflow-hidden form-sync-prj-module-perm">
                    @csrf
                    <input type="hidden" name="project_module_id" value="{{ $module->id }}">

                    <div class="card-header bg-primary text-white py-3 px-4 d-flex align-items-center justify-content-between gap-2 flex-shrink-0" style="min-height: 60px;">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <i class="{{ $module->icon ?: 'fa-solid fa-cube' }}"></i>
                            <span class="fw-bold fs-7 text-truncate">{{ $module->name }}</span>
                        </div>
                        <div class="form-check form-switch mb-0 flex-shrink-0">
                            <input class="form-check-input toggle-all-in-card" type="checkbox" role="switch" title="Pilih semua di modul ini">
                        </div>
                    </div>

                    <div class="px-3 py-2 bg-light border-bottom flex-shrink-0">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted fs-9"></i></span>
                            <input type="text" class="form-control border-start-0 fs-8 card-perm-search" placeholder="Cari di modul ini...">
                        </div>
                    </div>

                    <div class="card-body p-3" style="height: 300px; overflow-y: auto; overflow-x: hidden;">
                        @forelse ($module->permissions as $perm)
                            @php $checked = in_array((int) $perm->id, $assignedIds, true); @endphp
                            <div class="form-check form-switch d-flex justify-content-between align-items-center gap-2 ps-0 py-2 border-bottom border-light perm-item-row"
                                 data-perm-search="{{ strtolower($perm->slug . ' ' . $perm->name) }}">
                                <label class="form-check-label fs-8 text-dark text-break" style="min-width: 0; cursor: pointer;" for="perm_{{ $perm->id }}">
                                    <span class="fw-semibold d-block">{{ $perm->name }}</span>
                                    <span class="fs-9 text-muted font-monospace">{{ $perm->slug }}</span>
                                </label>
                                <input class="form-check-input perm-chk ms-2 flex-shrink-0"
                                       type="checkbox"
                                       role="switch"
                                       name="permission_ids[]"
                                       value="{{ $perm->id }}"
                                       id="perm_{{ $perm->id }}"
                                       {{ $checked ? 'checked' : '' }}>
                            </div>
                        @empty
                            <div class="text-center text-muted fs-8 py-4">Belum ada permission di modul ini.</div>
                        @endforelse
                    </div>

                    <div class="card-footer bg-white border-top p-3 flex-shrink-0">
                        <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3 fw-semibold fs-8">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Permission
                        </button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $(document).on('change', '.toggle-all-in-card', function () {
        $(this).closest('form').find('.perm-chk').prop('checked', $(this).is(':checked'));
    });

    $(document).on('input', '.card-perm-search', function () {
        const kw = ($(this).val() || '').toLowerCase().trim();
        $(this).closest('form').find('.perm-item-row').each(function () {
            const text = String($(this).data('perm-search') || '');
            $(this).toggleClass('d-none', kw !== '' && !text.includes(kw));
        });
    });

    $('#searchModuleCardsDom').on('input', function () {
        const kw = ($(this).val() || '').toLowerCase().trim();
        $('.prj-role-module-col').each(function () {
            const mod = String($(this).data('module-name') || '');
            const hasPerm = $(this).find('.perm-item-row').toArray().some(el => String($(el).data('perm-search') || '').includes(kw));
            $(this).toggleClass('d-none', kw !== '' && !mod.includes(kw) && !hasPerm);
        });
    });

    $(document).on('submit', '.form-sync-prj-module-perm', function (e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const orig = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                if (window.showAppToast) window.showAppToast(res.message || 'Permission diperbarui.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menyimpan permission.', 'danger');
            },
            complete: () => btn.prop('disabled', false).html(orig)
        });
    });
});
</script>
@endpush
