<div class="card shadow-sm border rounded-4 p-4 bg-white">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h2 class="h5 fw-bold text-dark mb-0">Board &amp; List Projects View</h2>
            <span class="text-muted fs-8">Switch between interactive 4-column grid cards and structured tabular project data.</span>
        </div>
        <div class="btn-group btn-group-sm bg-light p-1 rounded-3 border">
            <button type="button" class="btn btn-light active rounded-2 px-3 fw-semibold fs-8" id="btnSubGridBoard">
                <i class="fa-solid fa-table-cells-large me-1 text-primary"></i> Grid Board
            </button>
            <button type="button" class="btn btn-light rounded-2 px-3 fw-semibold fs-8" id="btnSubTableList">
                <i class="fa-solid fa-table-list me-1 text-secondary"></i> Table List
            </button>
        </div>
    </div>

    <div id="subviewGridBoard" style="overflow-x: auto;">
        <div class="blt-grid-projects pb-2" id="projectGridCardsContainer"></div>
    </div>

    <div id="subviewTableList" class="d-none">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-7">
                <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                    <tr>
                        <th>Code</th>
                        <th>Project Title</th>
                        <th>Category &amp; Domain</th>
                        <th>Lead</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Progress</th>
                        <th>Due Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="projectTableListBody"></tbody>
            </table>
        </div>
    </div>
</div>
