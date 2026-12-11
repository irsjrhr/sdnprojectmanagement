<div class="card shadow-sm border rounded-4 p-4 bg-white">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h5 class="fw-extrabold text-dark mb-0">Board &amp; List Tasks View</h5>
            <span class="text-muted fs-8">Switch between interactive grid cards and structured tabular task data.</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <ul class="nav nav-pills bg-light p-1 rounded-3 board-list-subtabs fs-8 fw-semibold">
                <li class="nav-item">
                    <button type="button" class="nav-link active px-3 py-1.5" id="btnSubGridBoard">
                        <i class="fa-solid fa-grip me-1"></i> Grid Board
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link px-3 py-1.5" id="btnSubTableList">
                        <i class="fa-solid fa-table-list me-1"></i> Table List
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <div id="subviewGridBoard" class="board-list-subview active">
        <div id="boardGridCardsContainer" style="display: grid; grid-template-columns: repeat(4, minmax(280px, 1fr)); gap: 1rem; min-width: 1168px;"></div>
    </div>

    <div id="subviewTableList" class="board-list-subview">
        <div class="table-responsive border rounded-3 overflow-hidden">
            <table class="table table-hover align-middle mb-0 fs-7 timeline-schedule-table">
                <thead>
                    <tr>
                        <th class="ps-3">Code</th>
                        <th>Task &amp; Tags</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th style="width: 150px;">Checklist / Progress</th>
                        <th>Assignee</th>
                        <th>Estimate</th>
                        <th>Due Date</th>
                        <th class="pe-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="boardListTableBody"></tbody>
            </table>
        </div>
    </div>
</div>
