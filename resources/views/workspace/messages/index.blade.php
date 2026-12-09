@extends('layouts.app')

@php
    $pageTitle = 'Team Messages & Communication Hub - Syncboard';
    $currentPage = 'messages';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary shadow-sm" style="width: 48px; height: 48px;">
            <i class="fa-solid fa-comments fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Team Messages &amp; Project Channels</h1>
            <span class="text-muted fs-7">Real-time team collaboration, direct messages, project channels, and task references</span>
        </div>
    </div>

    <div class="project-actions-area d-flex align-items-center gap-2">
        <a href="{{ route('workspace.teams') }}" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7">
            <i class="fa-solid fa-user-group"></i> Team Directory
        </a>
        <button type="button" class="btn btn-outline-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7" id="btnRefreshMessages">
            <i class="fa-solid fa-rotate"></i> Refresh
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div class="card shadow-sm border rounded-4 bg-white overflow-hidden d-flex flex-column flex-lg-row" style="min-height: 540px;">
        <!-- Left Sidebar: Project Channels & Direct Messages -->
        <div class="border-end bg-light-subtle p-3" style="width: 100%; max-width: 310px;">
            <div class="input-group input-group-sm mb-3">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" id="chatSearchInput" class="form-control bg-white border-start-0 fs-7" placeholder="Cari pesan...">
            </div>

            <div class="fs-8 text-uppercase fw-bold text-muted px-2 mb-1">Project Channels</div>
            <div class="d-flex flex-column gap-1 mb-3">
                <button type="button" class="btn btn-sm text-start chat-filter-btn active btn-primary" data-type="all" data-id="" data-label="All Workspace Messages">
                    <i class="fa-solid fa-globe me-2"></i>All Workspace
                </button>
                @foreach ($projects as $prj)
                    <button type="button" class="btn btn-sm btn-light text-start chat-filter-btn" data-type="project" data-id="{{ $prj->id }}" data-label="# {{ $prj->title }}">
                        <i class="fa-solid fa-hashtag text-primary me-2"></i>{{ $prj->title }}
                    </button>
                @endforeach
            </div>

            <div class="fs-8 text-uppercase fw-bold text-muted px-2 mb-1">Direct Messages</div>
            <div class="d-flex flex-column gap-1" style="max-height: 240px; overflow-y: auto;">
                @foreach ($users as $usr)
                    @if ((int) $usr->id !== (int) auth()->id())
                        <button type="button" class="btn btn-sm btn-light text-start chat-filter-btn" data-type="peer" data-id="{{ $usr->id }}" data-label="{{ $usr->name }}">
                            <i class="fa-regular fa-user text-secondary me-2"></i>{{ $usr->name }}
                        </button>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- Right Thread & Composer -->
        <div class="flex-grow-1 d-flex flex-column">
            <div class="px-4 py-3 border-bottom bg-white d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0 text-dark" id="activeChatTitle">All Workspace Messages</h6>
                    <span class="fs-8 text-muted">Tersimpan langsung di database workspace_messages</span>
                </div>
            </div>

            <div class="flex-grow-1 p-4 bg-light-subtle overflow-y-auto" id="asyncMessagesContainer" style="max-height: 400px;"></div>

            <form id="sendMessageForm" action="{{ route('workspace.messages.store') }}" method="POST" class="p-3 border-top bg-white">
                @csrf
                <input type="hidden" name="project_id" id="msgProjectId" value="">
                <input type="hidden" name="receiver_id" id="msgReceiverId" value="">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-3">
                        <select name="task_id" class="form-select form-select-sm fs-8">
                            <option value="">Tautkan Task (Opsional)</option>
                            @foreach ($tasks as $tsk)
                                <option value="{{ $tsk->id }}">{{ $tsk->task_code }} — {{ \Illuminate\Support\Str::limit($tsk->title, 24) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-7">
                        <input type="text" name="body" id="msgBodyInput" class="form-control form-control-sm fs-7" placeholder="Tulis pesan untuk tim..." required>
                    </div>
                    <div class="col-12 col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm fs-7 fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Kirim
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.messages.async') }}";
    let activeType = 'all';
    let activeId = '';

    function loadMessagesAsync() {
        const params = { search: $('#chatSearchInput').val() || '' };
        if (activeType === 'project') params.project_id = activeId;
        if (activeType === 'peer') params.peer_id = activeId;

        AppApi.loadHtml(asyncUrl, params, '#asyncMessagesContainer', {
            onSuccess: function () {
                const el = document.getElementById('asyncMessagesContainer');
                if (el) el.scrollTop = el.scrollHeight;
            }
        });
    }

    $(document).on('click', '.chat-filter-btn', function () {
        $('.chat-filter-btn').removeClass('active btn-primary').addClass('btn-light');
        $(this).addClass('active btn-primary').removeClass('btn-light');

        activeType = $(this).data('type');
        activeId = $(this).data('id') || '';
        $('#activeChatTitle').text($(this).data('label'));

        $('#msgProjectId').val(activeType === 'project' ? activeId : '');
        $('#msgReceiverId').val(activeType === 'peer' ? activeId : '');

        loadMessagesAsync();
    });

    let msgSearchTimer = null;
    $('#chatSearchInput').on('input', function () {
        clearTimeout(msgSearchTimer);
        msgSearchTimer = setTimeout(loadMessagesAsync, 250);
    });

    $('#btnRefreshMessages').on('click', loadMessagesAsync);

    function scrollChatToBottom() {
        const el = document.getElementById('asyncMessagesContainer');
        if (el) el.scrollTop = el.scrollHeight;
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
    }

    function silentReloadMessages() {
        const params = { search: $('#chatSearchInput').val() || '' };
        if (activeType === 'project') params.project_id = activeId;
        if (activeType === 'peer') params.peer_id = activeId;

        $.get(asyncUrl, params, function (html) {
            $('#asyncMessagesContainer').html(html);
            scrollChatToBottom();
        });
    }

    $('#sendMessageForm').on('submit', function (e) {
        e.preventDefault();
        const formEl = this;
        const bodyText = ($('#msgBodyInput').val() || '').trim();
        if (!bodyText) return;

        const payload = $(formEl).serialize();
        const currentUserName = @json(auth()->user()->name ?? 'Saya');
        const initials = currentUserName.split(' ').map(p => p.charAt(0).toUpperCase()).slice(0, 2).join('');
        const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        const tempId = 'pending-msg-' + Date.now();

        let $list = $('#messagesThreadList');
        if (!$list.length) {
            $('#asyncMessagesContainer').html('<div class="d-flex flex-column gap-3" id="messagesThreadList"></div>');
            $list = $('#messagesThreadList');
        }

        const pendingBubbleHtml = `
            <div class="d-flex justify-content-end" id="${tempId}" style="opacity: 0.78;">
                <div class="d-flex gap-2 flex-row-reverse" style="max-width: 75%;">
                    <div class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0 fs-8" style="width: 34px; height: 34px;">
                        ${escapeHtml(initials)}
                    </div>
                    <div class="p-3 rounded-4 border bg-primary-subtle border-primary-subtle shadow-2xs">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-1">
                            <strong class="fs-8 text-dark">${escapeHtml(currentUserName)}</strong>
                            <span class="fs-9 text-muted">${escapeHtml(nowTime)}</span>
                        </div>
                        <div class="fs-7 text-dark mb-1">${escapeHtml(bodyText)}</div>
                        <div class="d-flex align-items-center justify-content-end gap-1 mt-1 msg-status-indicator">
                            <span class="fs-9 text-muted"><i class="fa-regular fa-clock me-1"></i>Pending</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $list.append(pendingBubbleHtml);
        $('#msgBodyInput').val('').focus();
        scrollChatToBottom();

        $.ajax({
            url: $(formEl).attr('action'),
            method: 'POST',
            data: payload,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function () {
                const $bubble = $('#' + tempId);
                $bubble.css('opacity', '1');
                $bubble.find('.msg-status-indicator').html(
                    '<span class="fs-9 text-secondary" title="Delivered"><i class="fa-solid fa-check-double me-1"></i>Delivered</span>'
                );
                setTimeout(silentReloadMessages, 250);
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal mengirim pesan.';
                const $bubble = $('#' + tempId);
                $bubble.css('opacity', '1');
                $bubble.find('.msg-status-indicator').html(
                    '<span class="fs-9 text-danger" title="' + escapeHtml(msg) + '"><i class="fa-solid fa-circle-exclamation me-1"></i>Gagal</span>'
                );
                if (window.showAppToast) window.showAppToast(msg, 'error');
            }
        });
    });

    AppApi.bindCrud({
        onReload: function () {
            silentReloadMessages();
        }
    });

    const initialPeerId = @json((string) request()->query('peer_id', ''));
    const initialProjectId = @json((string) request()->query('project_id', ''));

    if (initialPeerId) {
        const $peerBtn = $('.chat-filter-btn[data-type="peer"][data-id="' + initialPeerId + '"]');
        if ($peerBtn.length) {
            $peerBtn.trigger('click');
        } else {
            loadMessagesAsync();
        }
    } else if (initialProjectId) {
        const $projBtn = $('.chat-filter-btn[data-type="project"][data-id="' + initialProjectId + '"]');
        if ($projBtn.length) {
            $projBtn.trigger('click');
        } else {
            loadMessagesAsync();
        }
    } else {
        loadMessagesAsync();
    }
});
</script>
@endpush
