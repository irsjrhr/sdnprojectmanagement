@extends('layouts.app')

@php
    $pageTitle = 'Set Role Permission - ' . ucwords($role->name);
    $currentPage = 'role';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <a href="{{ route('master.role') }}" class="btn btn-light border rounded-3" title="Kembali ke Roles">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-key fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Set Role Permission: {{ ucwords($role->name) }}</h1>
            <span class="text-muted fs-7">Kelola hak akses modul untuk role ini pada db_sdnprojectmanagement</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <div class="input-group" style="width: 240px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" class="form-control fs-7" id="searchPermission" placeholder="Cari group / permission...">
        </div>
        <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" id="btnUpdateAll">
            <i class="fa-solid fa-floppy-disk"></i>
            <span>Update All</span>
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="rolePermAlert" class="alert fs-7 rounded-3 d-none mb-3"></div>

    @if (session('success'))
        <div class="alert alert-success fs-7 rounded-3 mb-3">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ session('error') }}</div>
    @endif

    <form action="{{ route('master.role.storerolepermission', Crypt::encrypt($role->id)) }}" method="POST" id="updateRolePermForm">
        @csrf
        <div class="row g-4">
            @forelse ($permissions as $groupName => $groupItems)
                @php
                    $groupKey = Str::slug($groupName);
                @endphp
                <div class="col-lg-4 col-md-6 col-12 permission-card-col">
                    <div class="card shadow-sm border rounded-4 overflow-hidden bg-white h-100">
                        <div class="card-header bg-primary text-white py-3 px-4 d-flex align-items-center justify-content-between">
                            <span class="fw-bold fs-6">{{ $groupName }}</span>
                            <div class="d-flex align-items-center gap-2">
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
                        <div class="card-body p-3">
                            @foreach ($groupItems as $perm)
                                @php
                                    $checked = in_array($perm->name, $rolePermissions, true);
                                @endphp
                                <div class="form-check form-switch d-flex justify-content-between align-items-center py-2 border-bottom border-light">
                                    <label class="form-check-label fs-7 text-dark" for="perm_{{ $perm->id }}">
                                        {{ $perm->name }}
                                    </label>
                                    <input
                                        class="form-check-input permission-checkbox ms-2"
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
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info fs-7 rounded-3">Belum ada data permission di db_sdnprojectmanagement.</div>
                </div>
            @endforelse
        </div>
    </form>
</div>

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

    $('#searchPermission').on('input', function () {
        const keyword = $(this).val().toLowerCase();
        $('.permission-card-col').each(function () {
            $(this).toggle($(this).text().toLowerCase().includes(keyword));
        });
    });

    $('#btnUpdateAll').on('click', function () {
        const $btn = $(this);
        const $form = $('#updateRolePermForm');
        const originalHtml = $btn.html();

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            data: $form.serialize(),
            success: function (res) {
                $btn.prop('disabled', false).html(originalHtml);
                window.showAppToast(res.message || 'Permission berhasil disimpan.', 'success');
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(originalHtml);
                const msg = xhr.responseJSON?.message || 'Gagal menyimpan permission.';
                window.showAppToast(msg, 'error');
            }
        });
    });

    $('.btn-update-card').on('click', function () {
        const $btn = $(this);
        const groupKey = $btn.data('group');
        const groupName = $btn.data('group-name');
        const originalHtml = $btn.html();

        const groupPermissions = [];
        const selectedPermissions = [];

        $(`.permission-checkbox[data-group="${groupKey}"]`).each(function () {
            const val = $(this).val();
            groupPermissions.push(val);
            if ($(this).is(':checked')) {
                selectedPermissions.push(val);
            }
        });

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: "{{ route('master.role.storegrouprolepermission', Crypt::encrypt($role->id)) }}",
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: {
                group_name: groupName,
                group_permissions: groupPermissions,
                selected_permissions: selectedPermissions
            },
            success: function (res) {
                $btn.prop('disabled', false).html(originalHtml);
                window.showAppToast(res.message || `Permission modul ${groupName} berhasil disimpan.`, 'success');
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(originalHtml);
                const msg = xhr.responseJSON?.message || `Gagal menyimpan permission modul ${groupName}.`;
                window.showAppToast(msg, 'error');
            }
        });
    });
});
</script>
@endpush
@endsection
