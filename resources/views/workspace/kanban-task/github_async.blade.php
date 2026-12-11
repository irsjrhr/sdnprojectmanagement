@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <div class="card shadow-sm border rounded-4 bg-white p-3 px-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-dark text-white p-2.5 d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="fa-brands fa-github fs-3"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h2 class="h6 fw-extrabold text-dark mb-0 font-monospace">sdn-enterprise / {{ \Illuminate\Support\Str::slug($project->title) }}</h2>
                        <span class="badge bg-light text-dark border px-2 py-0.5 fs-8 fw-bold"><i class="fa-solid fa-code-branch text-primary me-1"></i>main</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 fs-8 fw-semibold"><i class="fa-solid fa-circle text-success fs-9 me-1"></i>Connected</span>
                    </div>
                    <span class="text-muted fs-8">Historical commits, branch stream, and push events tracking for {{ $project->title }}.</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-primary rounded-3 fs-7 fw-semibold d-inline-flex align-items-center gap-1.5 px-3" id="btnRefreshGithub">
                    <i class="fa-solid fa-rotate"></i> Sync Data
                </button>
                <a href="https://github.com" target="_blank" class="btn btn-sm btn-dark rounded-3 fs-7 fw-semibold">
                    <i class="fa-brands fa-github me-1"></i> GitHub <i class="fa-solid fa-arrow-up-right-from-square fs-9 ms-0.5"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border rounded-4 bg-white p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 border-bottom mb-4">
            <div class="nav nav-pills gap-2" id="githubSubTabs">
                <button type="button" class="nav-link active gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="commits">
                    <i class="fa-solid fa-code-commit me-1"></i> Commit History
                    <span class="badge bg-primary ms-1">4</span>
                </button>
                <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="pushes">
                    <i class="fa-solid fa-cloud-arrow-up me-1"></i> Push Activity &amp; Events
                </button>
                <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="compare">
                    <i class="fa-solid fa-code-compare me-1"></i> Compare Diff
                </button>
                <button type="button" class="nav-link gh-subtab-btn fw-semibold py-2 px-3 rounded-3 fs-7" data-subtab="stats">
                    <i class="fa-solid fa-chart-line me-1"></i> Activity &amp; Contributors
                </button>
            </div>

            <div class="input-group input-group-sm" style="width: 210px;">
                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-code-branch text-muted"></i></span>
                <select class="form-select border-start-0 fs-7 fw-semibold" id="ghBranchSelect">
                    <option value="main" selected>branch: main</option>
                    <option value="develop">branch: develop</option>
                    <option value="release">branch: release</option>
                </select>
            </div>
        </div>

        <div class="gh-subtab-content" id="ghContentCommits">
            <div class="d-flex flex-column gap-3">
                <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="fw-bold text-dark fs-7">feat(workspace): integrasikan Board &amp; List View serta Sprint Analytics</div>
                        <div class="fs-8 text-muted">{{ $project->lead->name ?? 'Lead Developer' }} &bull; branch <code>main</code> &bull; 2 jam yang lalu</div>
                    </div>
                    <span class="badge bg-light text-dark border font-monospace">a84f21c</span>
                </div>
                <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="fw-bold text-dark fs-7">fix(sqlsrv): amankan query withCount dan paginasi dokumen per kategori</div>
                        <div class="fs-8 text-muted">{{ $project->lead->name ?? 'Lead Developer' }} &bull; branch <code>main</code> &bull; 5 jam yang lalu</div>
                    </div>
                    <span class="badge bg-light text-dark border font-monospace">c39d10e</span>
                </div>
                <div class="p-3 border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="fw-bold text-dark fs-7">feat(rbac): terapkan middleware permission workspace.kanban-task</div>
                        <div class="fs-8 text-muted">Backend Team &bull; branch <code>develop</code> &bull; Kemarin</div>
                    </div>
                    <span class="badge bg-light text-dark border font-monospace">7e12b9a</span>
                </div>
            </div>
        </div>

        <div class="gh-subtab-content d-none" id="ghContentPushes">
            <div class="d-flex flex-column gap-3">
                <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                    <div>
                        <strong class="text-dark fs-7">PushEvent ke <code>refs/heads/main</code></strong>
                        <div class="fs-8 text-muted">3 commits pushed oleh {{ $project->lead->name ?? 'Lead Developer' }}</div>
                    </div>
                    <span class="badge bg-success-subtle text-success">Verified</span>
                </div>
                <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                    <div>
                        <strong class="text-dark fs-7">PullRequestEvent #42 Merged</strong>
                        <div class="fs-8 text-muted">Merge branch <code>feature/documentation-hub</code> ke <code>main</code></div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">Merged</span>
                </div>
            </div>
        </div>

        <div class="gh-subtab-content d-none" id="ghContentCompare">
            <div class="text-center py-4 text-muted fs-7">
                Pilih base branch dan head revision untuk membandingkan perubahan kode pada proyek <strong>{{ $project->title }}</strong>.
            </div>
        </div>

        <div class="gh-subtab-content d-none" id="ghContentStats">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-4 border h-100">
                        <h6 class="fw-bold mb-2 text-dark"><i class="fa-solid fa-chart-simple text-primary me-2"></i>Commit Frequency</h6>
                        <p class="fs-8 text-muted mb-0">Total 24 commits dalam 7 hari terakhir pada branch aktif.</p>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-4 border h-100">
                        <h6 class="fw-bold mb-2 text-dark"><i class="fa-solid fa-users text-success me-2"></i>Active Contributors</h6>
                        <p class="fs-8 text-muted mb-0">{{ $project->members->count() ?: 1 }} kontributor aktif terhubung pada repository ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
