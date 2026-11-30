<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>每日统计</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .dd-input-160 { width: 160px; }
        .dd-input-190 { width: 190px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="" autocomplete="off">
                <div class="layui-inline">
                    <select name="method_key">
                        <option value="">全部玩法</option>
                        @foreach($methods as $m)
                            <option value="{{ $m->method_key }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="layui-inline">
                    <input type="date" name="date" class="layui-input dd-input-160">
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="stat-query"><i class="layui-icon layui-icon-search"></i> 查询</button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body"><table id="stat-table" lay-filter="stat-table"></table></div>
    </div>
</div>
@include('cmspro.dailydivine::Admin.partials.common')
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;
    var API = '/api/admin/cmspro/dailydivine';
    ddAdminAjaxSetup($);

    table.render({
        elem: '#stat-table',
        url: API + '/stats',
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [20, 30, 50] },
        cols: [[
            { title: '日期', field: 'draw_date', width: 140, align: 'center', sort: true },
            { title: '玩法', field: 'method_name', minWidth: 130 },
            { title: '起课次数', field: 'total', width: 110, align: 'center', sort: true },
            { title: '免费', field: 'free_count', width: 100, align: 'center' },
            { title: '付费续签', field: 'paid_count', width: 110, align: 'center' },
            { title: '消耗积分', field: 'point_total', width: 120, align: 'center' }
        ]],
        skin: false, defaultToolbar: ['refresh'],
        done: function () { if (window.hidePermButtons) { window.hidePermButtons(); } },
        parseData: function (res) { var p = (res.data && res.data.pagination) || {}; return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: p.total || 0, data: (res.data && res.data.items) || [] }; }
    });

    form.on('submit(stat-query)', function (data) {
        table.reload('stat-table', { where: data.field, page: { curr: 1 } });
        return false;
    });
});
</script>
</body>
</html>
