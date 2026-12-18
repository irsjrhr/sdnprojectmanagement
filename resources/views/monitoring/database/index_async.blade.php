@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

@if (($activeTab ?? 'overview') === 'sources')
    @include('monitoring.database.sources')
@elseif (($activeTab ?? 'overview') === 'servers')
    @include('monitoring.database.servers')
@elseif (($activeTab ?? 'overview') === 'sp-templates')
    @include('monitoring.database.sp_templates')
@elseif (($activeTab ?? 'overview') === 'sp-collector')
    @include('monitoring.database.sp_collector')
@elseif (($activeTab ?? 'overview') === 'table-charts')
    @include('monitoring.database.table_charts')
@elseif (($activeTab ?? 'overview') === 'tables')
    @include('monitoring.database.tables')
@else
    @include('monitoring.database.overview')
@endif
