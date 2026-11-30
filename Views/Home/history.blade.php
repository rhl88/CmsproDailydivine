@extends('cmspro.dailydivine::Home.layouts.app')

@section('content')
    <div class="dd-hero" style="padding:12px 0 22px">
        <h1 style="font-size:24px;letter-spacing:.26em">我的签运</h1>
        <p>共 {{ $records->total() }} 次起课记录</p>
    </div>

    @if($records->isEmpty())
        <div class="dd-empty">
            <i class="fa fa-leaf"></i>
            <p>还没有起课记录</p>
            <p><a href="{{ cmspro_dailydivine_url('') }}" style="color:var(--gold-soft)">去起第一课</a></p>
        </div>
    @else
        <div class="dd-list">
            @foreach($records as $record)
                @php $r = (array) $record->result; @endphp
                <a class="dd-list-item" href="javascript:;"
                   data-record-id="{{ $record->id }}">
                    <div class="dd-li-main">
                        <div class="dd-li-title">{{ $r['title'] ?? '—' }}</div>
                        <div class="dd-li-sub">
                            {{ $r['method_name'] ?? $record->method_key }}
                            @if(!empty($r['level'])) · {{ $r['level'] }} @endif
                            @if((int) $record->is_free === 0 && (int) $record->point_cost > 0)
                                · 耗 {{ (int) $record->point_cost }} 积分
                            @endif
                        </div>
                    </div>
                    <div class="dd-li-time">
                        {{ $record->create_time ? $record->create_time->format('m-d') : '' }}<br>
                        {{ $record->create_time ? $record->create_time->format('H:i') : '' }}
                    </div>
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
        <div class="dd-lamp"></div>
        <p>正在取回签文…</p>
    </div>

    <div class="dd-result" id="dd-result" style="margin-top:18px"></div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var list = document.querySelectorAll('.dd-list-item[data-record-id]');

    list.forEach(function (item) {
        item.addEventListener('click', function () {
            var loading = document.getElementById('dd-loading');
            loading.classList.add('is-on');

            window.DD.request('/result/' + item.getAttribute('data-record-id')).then(function (res) {
                loading.classList.remove('is-on');
                if (res.code !== 0) {
                    window.DD.toast(res.message || '取回失败');
                    return;
                }
                var record = res.data || {};
                window.DD.renderResult({
                    result: record.result || {},
                    is_free: true,
                    point_cost: 0,
                    replayed: false
                });
            }).catch(function () {
                loading.classList.remove('is-on');
                window.DD.toast('网络异常，请稍后重试');
            });
        });
    });
});
</script>
@endsection
