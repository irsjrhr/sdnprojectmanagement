@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@elseif (empty($tableReady))
    <div class="alert alert-warning border-0 rounded-4 shadow-sm fs-8 mb-0 d-flex align-items-center gap-2 p-3">
        <i class="fa-solid fa-database fs-5"></i>
        <span>Tabel <code>workspace_project_github_configs</code> belum tersedia di database. Jalankan DDL <code>database/sql/db_sdnprojectmanagement_github_config_ddl.sql</code> terlebih dahulu.</span>
    </div>
@else
    @php
        $canSyncGithub = auth()->user()?->canPermissionInProject((int) $project->id, 'github-stream.sync') ?? false;
        $branches = $stream['branches'] ?? [];
        $commits = $stream['commits'] ?? [];
        $events = $stream['events'] ?? [];
        $contributors = $stream['contributors'] ?? [];
        $compare = $stream['compare'] ?? null;
        $streamError = $stream['error'] ?? null;
        $isConnected = !empty($configured) && !empty($stream['connected']);
        $repoFull = $config ? $config->fullRepo() : 'Belum terhubung';
        $repoUrl = $config ? "https://github.com/{$config->fullRepo()}" : 'https://github.com';
    @endphp

    {{-- Header Card --}}
    <div class="card shadow-sm border rounded-4 bg-white p-3 px-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-dark text-white p-2.5 d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="fa-brands fa-github fs-3"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h2 class="h6 fw-extrabold text-dark mb-0 font-monospace">{{ $repoFull }}</h2>
                        @if ($configured)
                            <span class="badge bg-light text-dark border px-2 py-0.5 fs-8 fw-bold">
                                <i class="fa-solid fa-code-branch text-primary me-1"></i>{{ $activeBranch }}
                            </span>
                        @endif
                        @if ($isConnected)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 fs-8 fw-semibold">
                                <i class="fa-solid fa-circle text-success fs-9 me-1"></i>Connected
                            </span>
                        @elseif ($configured)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0.5 fs-8 fw-semibold">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>API Error
                            </span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-0.5 fs-8 fw-semibold">
                                Not Configured
                            </span>
                        @endif
                    </div>
                    <span class="text-muted fs-8">
                        @if ($config?->last_synced_at)
                            Terakhir sinkron: {{ $config->last_synced_at->diffForHumans() }} &bull;
                        @endif
                        Real-time stream commits, branches &amp; push events untuk {{ $project->title }}.
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if ($canSyncGithub)
                    <button type="button"
                        class="btn btn-sm btn-light border rounded-3 fs-7 fw-semibold d-inline-flex align-items-center gap-1.5 px-3"
                        data-bs-toggle="modal"
                        data-bs-target="#githubConfigModal"
                        data-repo="{{ $config ? $config->fullRepo() : '' }}"
                        data-branch="{{ $config?->default_branch ?? 'main' }}">
                        <i class="fa-solid fa-gear text-secondary"></i> Config Repo
                    </button>
                    @if ($configured)
                        <button type="button" class="btn btn-sm btn-primary rounded-3 fs-7 fw-semibold d-inline-flex align-items-center gap-1.5 px-3" id="btnRefreshGithub">
                            <i class="fa-solid fa-rotate"></i> Sync Data
                        </button>
                    @endif
                @endif
                <a href="{{ $repoUrl }}" target="_blank" class="btn btn-sm btn-dark rounded-3 fs-7 fw-semibold">
                    <i class="fa-brands fa-github me-1"></i> GitHub <i class="fa-solid fa-arrow-up-right-from-square fs-9 ms-0.5"></i>
                </a>
            </div>
        </div>
    </div>

    @if (! $configured)
        <div class="card shadow-sm border rounded-4 bg-white p-5 text-center">
            <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 56px; height: 56px;">
                <i class="fa-brands fa-github fs-3 text-dark"></i>
            </div>
            <h3 class="h6 fw-bold text-dark mb-1">Repository GitHub Belum Ditautkan</h3>
            <p class="text-muted fs-8 mb-3">Tautkan repository GitHub (<code>owner/repo</code>) untuk menampilkan commit history, branch stream, compare diff, dan kontributor proyek ini secara dinamis.</p>
            @if ($canSyncGithub)
                <div>
                    <button type="button" class="btn btn-primary btn-sm px-4 py-2 rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#githubConfigModal">
                        <i class="fa-solid fa-link me-1"></i> Hubungkan Repository GitHub
                    </button>
                </div>
            @endif
        </div>
    @else
        @if ($streamError)
            <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-8 mb-4">
                <i class="fa-solid fa-triangle-exclamation me-1.5"></i>{{ $streamError }}
            </div>
        @endif

        <div class="card shadow-sm border rounded-4 bg-white p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 border-bottom mb-4">
                <div class="nav nav-pills gap-2" id="githubSubTabs">
                    <button type="button" class="nav-link active gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="commits">
                        <i class="fa-solid fa-code-commit me-1"></i> Commit History
                        <span class="badge bg-primary ms-1">{{ count($commits) }}</span>
                    </button>
                    <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="pushes">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Push Activity &amp; Events
                        <span class="badge bg-secondary ms-1">{{ count($events) }}</span>
                    </button>
                    <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="compare">
                        <i class="fa-solid fa-code-compare me-1"></i> Compare Diff
                    </button>
                    <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="stats">
                        <i class="fa-solid fa-chart-line me-1"></i> Contributors
                    </button>
                </div>

                <div class="input-group input-group-sm" style="width: 230px;">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-code-branch text-muted"></i></span>
                    <select class="form-select border-start-0 fs-7 fw-semibold" id="ghBranchSelect">
                        @forelse ($branches as $br)
                            <option value="{{ $br }}" @selected($br === $activeBranch)>branch: {{ $br }}</option>
                        @empty
                            <option value="{{ $activeBranch }}" selected>branch: {{ $activeBranch }}</option>
                        @endforelse
                    </select>
                </div>
            </div>

            {{-- Subtab 1: Commits --}}
            <div class="gh-subtab-content" id="ghContentCommits">
                <div class="d-flex flex-column gap-2.5">
                    @forelse ($commits as $c)
                        <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                @if (!empty($c['avatar']))
                                    <img src="{{ $c['avatar'] }}" alt="{{ $c['author'] }}" class="rounded-circle flex-shrink-0" style="width: 30px; height: 30px; object-fit: cover;">
                                @endif
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-dark fs-7 text-truncate">{{ $c['message'] }}</div>
                                    <div class="fs-8 text-muted">
                                        {{ $c['author'] }} &bull; branch <code>{{ $activeBranch }}</code> &bull; {{ $c['date_human'] }}
                                    </div>
                                </div>
                            </div>
                            <a href="{{ $c['url'] }}" target="_blank" class="badge bg-light text-dark border font-monospace text-decoration-none px-2.5 py-1.5">
                                {{ $c['sha'] }} <i class="fa-solid fa-arrow-up-right-from-square fs-9 ms-1"></i>
                            </a>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted fs-8">Belum ada commit pada branch <code>{{ $activeBranch }}</code>.</div>
                    @endforelse
                </div>
            </div>

            {{-- Subtab 2: Events --}}
            <div class="gh-subtab-content d-none" id="ghContentPushes">
                <div class="d-flex flex-column gap-2.5">
                    @forelse ($events as $ev)
                        <div class="p-3 bg-light rounded-3 border d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <strong class="text-dark fs-7">{{ $ev['type'] }}</strong>
                                <div class="fs-8 text-muted">{{ $ev['summary'] }} oleh <strong>{{ $ev['actor'] }}</strong></div>
                            </div>
                            <span class="badge bg-white text-muted border fs-8">{{ $ev['date_human'] }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted fs-8">Belum ada event aktivitas terbaru di repository ini.</div>
                    @endforelse
                </div>
            </div>

            {{-- Subtab 3: Compare Diff --}}
            <div class="gh-subtab-content d-none" id="ghContentCompare">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3 p-3 bg-light rounded-3 border">
                    <span class="fs-8 fw-bold text-secondary">Bandingkan:</span>
                    <select id="ghCompareBase" class="form-select form-select-sm w-auto fs-8">
                        @foreach ($branches ?: [$activeBranch] as $br)
                            <option value="{{ $br }}" @selected($br === ($stream['compareBase'] ?? $activeBranch))>base: {{ $br }}</option>
                        @endforeach
                    </select>
                    <i class="fa-solid fa-arrow-right text-muted fs-8"></i>
                    <select id="ghCompareHead" class="form-select form-select-sm w-auto fs-8">
                        @foreach ($branches ?: [$activeBranch] as $br)
                            <option value="{{ $br }}" @selected($br === ($stream['compareHead'] ?? $activeBranch))>head: {{ $br }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="btnRunGithubCompare" class="btn btn-sm btn-primary fs-8 fw-semibold">
                        <i class="fa-solid fa-code-compare me-1"></i> Bandingkan
                    </button>
                </div>

                @if ($compare)
                    <div class="p-3 border rounded-3 mb-3 d-flex flex-wrap align-items-center gap-3 fs-8">
                        <span>Status: <strong class="text-uppercase">{{ $compare['status'] }}</strong></span>
                        <span class="badge bg-success-subtle text-success border">+{{ $compare['ahead_by'] }} ahead</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis border">-{{ $compare['behind_by'] }} behind</span>
                        <span class="text-muted">{{ $compare['total_commits'] }} commits</span>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($compare['files'] ?? [] as $f)
                            <div class="p-2.5 border rounded-3 d-flex align-items-center justify-content-between fs-8">
                                <span class="font-monospace text-dark text-truncate">{{ $f['filename'] }}</span>
                                <span class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <span class="text-success fw-semibold">+{{ $f['additions'] }}</span>
                                    <span class="text-danger fw-semibold">-{{ $f['deletions'] }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 text-muted fs-8">Pilih 2 branch berbeda lalu klik <strong>Bandingkan</strong> untuk melihat diff file.</div>
                @endif
            </div>

            {{-- Subtab 4: Contributors --}}
            <div class="gh-subtab-content d-none" id="ghContentStats">
                <div class="row g-3">
                    @forelse ($contributors as $contrib)
                        <div class="col-md-4 col-sm-6">
                            <a href="{{ $contrib['url'] }}" target="_blank" class="card border rounded-3 p-3 text-decoration-none h-100">
                                <div class="d-flex align-items-center gap-2.5">
                                    @if (!empty($contrib['avatar']))
                                        <img src="{{ $contrib['avatar'] }}" alt="{{ $contrib['login'] }}" class="rounded-circle" style="width: 36px; height: 36px;">
                                    @endif
                                    <div>
                                        <div class="fw-bold text-dark fs-7">{{ $contrib['login'] }}</div>
                                        <div class="fs-8 text-muted">{{ $contrib['contributions'] }} commits</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12 text-center py-4 text-muted fs-8">Belum ada data kontributor.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
@endif
