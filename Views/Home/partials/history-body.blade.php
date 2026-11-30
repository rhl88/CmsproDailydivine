@php $r = null; @endphp
<div class="dd-hero dd-hero-compact">
    <h1>我的签运</h1>
    <p>共 {{ $records->total() }} 次起课记录</p>
</div>

@if($records->isEmpty())
    <div class="dd-empty">
        <i class="fa fa-leaf"></i>
        <p>还没有起课记录</p>
        <p><a class="dd-link" href="{{ cmspro_dailydivine_url('') }}">去起第一课</a></p>
    </div>
@else
    <div class="dd-list">
        @foreach($records as $record)
            @php $row = (array) $record->result; @endphp
            <a class="dd-list-item" href="javascript:;" data-record-id="{{ $record->id }}">
                <div class="dd-li-main">
                    <div class="dd-li-title">{{ $row['title'] ?? '—' }}</div>
                    <div class="dd-li-sub">
                        {{ $row['method_name'] ?? $record->method_key }}
                        @if(!empty($row['level'])) · {{ $row['level'] }} @endif
                        @if((int) $record->is_free === 0 && (int) $record->point_cost > 0)
                            · 耗 {{ (int) $record->point_cost }} 积分
                        @endif
                    </div>
                </div>
                <div class="dd-li-time">{{ $record->create_time }}</div>
            </a>
        @endforeach
    </div>

    @if($records->hasPages())
        <div class="dd-pager">
            @if(! $records->onFirstPage())
                <a href="{{ $records->previousPageUrl() }}">上一页</a>
            @endif
            <a href="javascript:;" aria-current="page">{{ $records->currentPage() }} / {{ $records->lastPage() }}</a>
            @if($records->hasMorePages())
                <a href="{{ $records->nextPageUrl() }}">下一页</a>
            @endif
        </div>
    @endif
@endif

<div class="dd-loading" id="dd-loading">
    <div class="dd-skeleton" aria-hidden="true">
        <div class="dd-skeleton-line is-title"></div>
        <div class="dd-skeleton-line is-text"></div>
        <div class="dd-skeleton-line is-short"></div>
    </div>
    <p>正在取回签文…</p>
</div>

<div class="dd-result dd-result-gap" id="dd-result" aria-live="polite"></div>
