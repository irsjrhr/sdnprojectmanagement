@extends('layouts.app')

@php
    $pageTitle = 'Workspace Master Configuration - Syncboard';
    $currentPage = 'setting';
    $currentModule = 'workspace';
    $g = $settings['general'] ?? [];
    $n = $settings['notifications'] ?? [];
    $a = $settings['api_keys'] ?? [];
    $s = $settings['security'] ?? [];
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-dark">
            <i class="fa-solid fa-sliders fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Workspace Master Configuration</h1>
            <span class="text-muted fs-7">Global parameters, notification rules, API keys, and workspace security</span>
        </div>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @if (!empty($dbError))
        <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-3">
            <div class="card shadow-sm border rounded-4 p-2 bg-white">
                <div class="nav flex-column nav-pills gap-1">
                    <button type="button" class="nav-link active text-start py-2.5 px-3 rounded-3 fw-semibold fs-7" data-bs-toggle="pill" data-bs-target="#tabGeneral">
                        <i class="fa-solid fa-gear me-2"></i> General Settings
                    </button>
                    <button type="button" class="nav-link text-start py-2.5 px-3 rounded-3 fw-semibold fs-7" data-bs-toggle="pill" data-bs-target="#tabNotifications">
                        <i class="fa-regular fa-bell me-2"></i> Notification Rules
                    </button>
                    <button type="button" class="nav-link text-start py-2.5 px-3 rounded-3 fw-semibold fs-7" data-bs-toggle="pill" data-bs-target="#tabApiKeys">
                        <i class="fa-solid fa-key me-2"></i> API &amp; Webhooks
                    </button>
                    <button type="button" class="nav-link text-start py-2.5 px-3 rounded-3 fw-semibold fs-7" data-bs-toggle="pill" data-bs-target="#tabSecurity">
                        <i class="fa-solid fa-shield-halved me-2"></i> Security &amp; Policy
                    </button>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-9">
            <div class="tab-content">
                <!-- 1. General -->
                <div class="tab-pane fade show active" id="tabGeneral">
                    <form class="card shadow-sm border rounded-4 p-4 bg-white workspace-setting-form" action="{{ route('workspace.setting.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="setting_group" value="general">
                        <h2 class="h5 fw-bold mb-1">General Workspace Information</h2>
                        <p class="text-muted fs-7 mb-4">Konfigurasi identitas dan zona waktu utama workspace</p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Workspace Name</label>
                                <input type="text" name="settings[workspace_name]" class="form-control fs-7" value="{{ $g['workspace_name'] ?? 'SDN Syncboard Enterprise' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Default Timezone</label>
                                <input type="text" name="settings[timezone]" class="form-control fs-7" value="{{ $g['timezone'] ?? 'Asia/Jakarta (WIB)' }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-7 fw-semibold">Workspace Description</label>
                                <textarea name="settings[description]" class="form-control fs-7" rows="2">{{ $g['description'] ?? 'Internal SDN Project Management & Kanban Workspace.' }}</textarea>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan General
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 2. Notifications -->
                <div class="tab-pane fade" id="tabNotifications">
                    <form class="card shadow-sm border rounded-4 p-4 bg-white workspace-setting-form" action="{{ route('workspace.setting.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="setting_group" value="notifications">
                        <h2 class="h5 fw-bold mb-1">Notification Rules</h2>
                        <p class="text-muted fs-7 mb-4">Atur kanal notifikasi update task dan peringatan SLA</p>

                        <div class="mb-3">
                            <label class="form-label fs-7 fw-semibold">Alert Email Recipient</label>
                            <input type="email" name="settings[alert_email]" class="form-control fs-7" value="{{ $n['alert_email'] ?? 'devops@sdn.id' }}">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fs-7 fw-semibold">SLA Escalation Mode</label>
                            <select name="settings[sla_escalation_mode]" class="form-select fs-7">
                                <option value="immediate" @selected(($n['sla_escalation_mode'] ?? '') === 'immediate')>Immediate</option>
                                <option value="hourly" @selected(($n['sla_escalation_mode'] ?? '') === 'hourly')>Hourly Digest</option>
                                <option value="daily" @selected(($n['sla_escalation_mode'] ?? '') === 'daily')>Daily Summary</option>
                            </select>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Notifications
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 3. API & Webhooks -->
                <div class="tab-pane fade" id="tabApiKeys">
                    <form class="card shadow-sm border rounded-4 p-4 bg-white workspace-setting-form" action="{{ route('workspace.setting.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="setting_group" value="api_keys">
                        <h2 class="h5 fw-bold mb-1">API &amp; Webhooks</h2>
                        <p class="text-muted fs-7 mb-4">Konfigurasi endpoint webhook dan integrasi repository</p>

                        <div class="mb-3">
                            <label class="form-label fs-7 fw-semibold">Webhook Callback URL</label>
                            <input type="url" name="settings[webhook_url]" class="form-control fs-7 font-monospace" value="{{ $a['webhook_url'] ?? '' }}" placeholder="https://hooks.sdn.internal/workspace">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fs-7 fw-semibold">GitHub Organization</label>
                            <input type="text" name="settings[github_org]" class="form-control fs-7 font-monospace" value="{{ $a['github_org'] ?? 'sdn-enterprise' }}">
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan API &amp; Webhooks
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 4. Security -->
                <div class="tab-pane fade" id="tabSecurity">
                    <form class="card shadow-sm border rounded-4 p-4 bg-white workspace-setting-form" action="{{ route('workspace.setting.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="setting_group" value="security">
                        <h2 class="h5 fw-bold mb-1">Security &amp; Policy</h2>
                        <p class="text-muted fs-7 mb-4">Kebijakan retensi audit dan batas sesi workspace</p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Session Timeout (Minutes)</label>
                                <input type="number" name="settings[session_timeout_minutes]" class="form-control fs-7" value="{{ $s['session_timeout_minutes'] ?? '120' }}" min="15" max="1440">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Audit Log Retention (Days)</label>
                                <input type="number" name="settings[audit_retention_days]" class="form-control fs-7" value="{{ $s['audit_retention_days'] ?? '365' }}" min="30" max="3650">
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Security
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $(document).on('submit', '.workspace-setting-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        AppApi.put($form.attr('action'), $form.serialize(), {
            button: $form.find('button[type="submit"]').first(),
            loadingText: 'Menyimpan...',
            errorMessage: 'Gagal menyimpan pengaturan.'
        });
    });
});
</script>
@endpush
