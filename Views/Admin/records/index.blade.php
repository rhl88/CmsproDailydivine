<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>抽签记录</title>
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
                            <option value="{{ $m->method_key }}" @if($methodKey === $m->method_key) selected @endif>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="layui-inline">
                    <input type="date" name="date" class="layui-input dd-input-160">
                </div>
                <div class="layui-inline">
                    <input type="text" name="identity" placeholder="用户ID 或 访客标识" class="layui-input dd-input-190" autocomplete="off">
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="record-query"><i class="layui-icon layui-icon-search"></i> 查询</button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body"><table id="record-table" lay-filter="record-table"></table></div>
    </div>

    <script type="text/html" id="record-pay-tpl">
@verbatim
        {{# if(d.is_free === 1){ }}<span class="layui-badge layui-bg-green">免费</span>{{# } else { }}<span class="layui-badge layui-bg-orange">耗 {{ d.point_cost }} 积分</span>{{# } }}
@endverbatim
    </script>
    <script type="text/html" id="record-identity-tpl">
@verbatim
        {{# if(d.user_id > 0){ }}用户 #{{ d.user_id }}{{# } else { }}游客{{# } }}
@endverbatim
    </script>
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
        elem: '#record-table',
        url: API + '/records',
        where: { method_key: '{{ $methodKey }}' },
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50] },
        cols: [[
            { title: 'ID', field: 'id', width: 70, align: 'center' },
            { title: '玩法', field: 'method_name', width: 110 },
            { title: '所得签文', field: 'title', minWidth: 180 },
            { title: '签等', field: 'level', width: 90, align: 'center' },
            { title: '身份', field: 'user_id', width: 110, align: 'center', templet: '#record-identity-tpl' },
            { title: '计费', field: 'is_free', width: 120, align: 'center', templet: '#record-pay-tpl' },
            { title: 'IP', field: 'ip', width: 130 },
            { title: '起课时间', field: 'create_time', width: 170, align: 'center' }
        ]],
        skin: false, defaultToolbar: ['refresh'],
        done: function () { if (window.hidePermButtons) { window.hidePermButtons(); } },
        parseData: function (res) { var p = (res.data && res.data.pagination) || {}; return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: p.total || 0, data: (res.data && res.data.items) || [] }; }
    });

    form.on('submit(record-query)', function (data) {
        table.reload('record-table', { where: data.field, page: { curr: 1 } });
        return false;
    });
});
</script>
</body>
</html>
