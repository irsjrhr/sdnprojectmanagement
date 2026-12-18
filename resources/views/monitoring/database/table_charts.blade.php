{{-- RINGKASAN CARD KONTEKS TABLE EXPLORER --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Total Tabel Produksi</span>
            <h3 class="fw-bold my-1 text-primary">{{ number_format((int) ($metrics['tableCount'] ?? 0)) }}</h3>
            <span class="fs-8 text-muted">Tabel sesuai filter aktif</span>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Total Baris (Rows)</span>
            <h3 class="fw-bold my-1 text-dark">{{ number_format((int) ($metrics['totalRows'] ?? 0)) }}</h3>
            <span class="fs-8 text-muted">Akumulasi seluruh baris tabel</span>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Total &amp; Used Space</span>
            <h3 class="fw-bold my-1 text-success">{{ number_format((float) ($metrics['totalSpaceMb'] ?? 0), 2) }} MB</h3>
            <span class="fs-8 text-muted">Used: {{ number_format((float) ($metrics['totalUsedMb'] ?? 0), 2) }} MB</span>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Data vs Index Space</span>
            <h3 class="fw-bold my-1 text-info">{{ number_format((float) ($metrics['totalDataMb'] ?? 0), 2) }} MB</h3>
            <span class="fs-8 text-muted">Index: {{ number_format((float) ($metrics['totalIndexMb'] ?? 0), 2) }} MB</span>
        </div>
    </div>
</div>

{{-- GRAFIK TOP TABLES & KOMPOSISI STORAGE --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-bar text-primary me-2"></i>Top 10 Tabel Terbesar (Data, Index, Unused Space - MB)</h6>
            <div style="position: relative; height: 280px; width: 100%;"><canvas id="dbTopTablesChart"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-warning me-2"></i>Komposisi Kapasitas Storage (MB)</h6>
            <div style="position: relative; height: 280px; width: 100%;"><canvas id="dbSpaceBreakdownChart"></canvas></div>
        </div>
    </div>
</div>

<script>
(function () {
    const topTables = @json($charts['topTables'] ?? []);
    const spaceBreakdown = @json($charts['spaceBreakdown'] ?? []);

    function destroyTableCharts() {
        window.__dbTableCharts = window.__dbTableCharts || {};
        if (window.__dbTableCharts.top) {
            try { window.__dbTableCharts.top.destroy(); } catch (e) {}
            window.__dbTableCharts.top = null;
        }
        if (window.__dbTableCharts.break) {
            try { window.__dbTableCharts.break.destroy(); } catch (e) {}
            window.__dbTableCharts.break = null;
        }
    }

    function renderTableExplorerCharts() {
        if (typeof Chart === 'undefined') return;
        const pane = document.getElementById('subtab-tables-pane');
        if (pane && !pane.classList.contains('active')) return;

        destroyTableCharts();

        const elTop = document.getElementById('dbTopTablesChart');
        if (elTop && elTop.offsetParent !== null) {
            const existingTop = Chart.getChart(elTop);
            if (existingTop) existingTop.destroy();
            try {
                window.__dbTableCharts.top = new Chart(elTop, {
                    type: 'bar',
                    data: {
                        labels: topTables.map(t => t.label),
                        datasets: [
                            { label: 'Data (MB)', data: topTables.map(t => Number(t.data_space_mb || 0)), backgroundColor: '#2563eb', borderRadius: 4 },
                            { label: 'Index (MB)', data: topTables.map(t => Number(t.index_space_mb || 0)), backgroundColor: '#f59e0b', borderRadius: 4 },
                            { label: 'Unused (MB)', data: topTables.map(t => Number(t.unused_space_mb || 0)), backgroundColor: '#cbd5e1', borderRadius: 4 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            x: { stacked: true, ticks: { maxRotation: 35, minRotation: 0 } },
                            y: { stacked: true, beginAtZero: true, title: { display: true, text: 'MB' } }
                        }
                    }
                });
            } catch (err) {
                console.warn('Chart dbTopTablesChart error:', err);
            }
        }

        const elBreak = document.getElementById('dbSpaceBreakdownChart');
        if (elBreak && elBreak.offsetParent !== null) {
            const existingBreak = Chart.getChart(elBreak);
            if (existingBreak) existingBreak.destroy();
            try {
                window.__dbTableCharts.break = new Chart(elBreak, {
                    type: 'doughnut',
                    data: {
                        labels: spaceBreakdown.map(i => i.label),
                        datasets: [{ data: spaceBreakdown.map(i => Number(i.total || 0)), backgroundColor: ['#2563eb', '#f59e0b', '#cbd5e1'] }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            } catch (err) {
                console.warn('Chart dbSpaceBreakdownChart error:', err);
            }
        }
    }

    if (typeof requestAnimationFrame === 'function') {
        requestAnimationFrame(renderTableExplorerCharts);
    } else {
        setTimeout(renderTableExplorerCharts, 30);
    }
})();
</script>
