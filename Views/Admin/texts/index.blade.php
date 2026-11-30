<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>签文库</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .dd-search-input { width: 220px; }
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
                    <input type="text" name="keyword" placeholder="编号 / 标题 / 签文内容" class="layui-input dd-search-input" autocomplete="off">
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="text-query"><i class="layui-icon layui-icon-search"></i> 查询</button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body"><table id="text-table" lay-filter="text-table"></table></div>
    </div>

    <script type="text/html" id="text-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add" data-permission="cmspro.dailydivine.text.manage">
            <i class="layui-icon layui-icon-add-1"></i> 新增签文
        </button>
    </script>
    <script type="text/html" id="text-rowbar">
@verbatim
        <a class="layui-btn layui-btn-xs" lay-event="edit" data-permission="cmspro.dailydivine.text.manage">编辑</a>
        <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="status" data-permission="cmspro.dailydivine.text.manage">{{ d.status === 1 ? '禁用' : '启用' }}</a>
        <a class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del" data-permission="cmspro.dailydivine.text.manage">删除</a>
@endverbatim
    </script>
    <script type="text/html" id="text-status-tpl">
@verbatim
        {{# if(d.status === 1){ }}<span class="layui-badge layui-bg-green">启用</span>{{# } else { }}<span class="layui-badge layui-bg-gray">禁用</span>{{# } }}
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
        elem: '#text-table',
        url: API + '/texts',
        where: { method_key: '{{ $methodKey }}' },
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50] },
        cols: [[
            { title: 'ID', field: 'id', width: 60, align: 'center' },
            { title: '玩法', field: 'method_name', width: 110 },
            { title: '编号', field: 'code', width: 130 },
            { title: '标题', field: 'title', minWidth: 160 },
            { title: '签等', field: 'level', width: 90, align: 'center' },
            { title: '副标题', field: 'subtitle', minWidth: 180 },
            { title: '排序', field: 'sort', width: 70, align: 'center' },
            { title: '状态', field: 'status', width: 90, align: 'center', templet: '#text-status-tpl' },
            { title: '操作', toolbar: '#text-rowbar', width: 190, align: 'center', fixed: 'right' }
        ]],
        skin: false, toolbar: '#text-toolbar', defaultToolbar: ['refresh'],
        parseData: function (res) { var p = (res.data && res.data.pagination) || {}; return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: p.total || 0, data: (res.data && res.data.items) || [] }; },
        done: function () { if (window.hidePermButtons) { window.hidePermButtons(); } }
    });

    form.on('submit(text-query)', function (data) {
        table.reload('text-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(text-table)', function (obj) {
        if (obj.event === 'add') {
            var mk = $('select[name=method_key]').val();
            ddAdminOpen(layer, {
                title: '新增签文',
                content: '/admin/cmspro/dailydivine/texts/form' + (mk ? '?method_key=' + mk : ''),
                end: function () { table.reload('text-table'); }
            });
        }
    });

    table.on('tool(text-table)', function (obj) {
        var d = obj.data;
        if (obj.event === 'edit') {
            ddAdminOpen(layer, {
                title: '编辑签文',
                content: '/admin/cmspro/dailydivine/texts/' + d.id + '/edit',
                end: function () { table.reload('text-table'); }
            });
        } else if (obj.event === 'status') {
            var newStatus = d.status === 1 ? 0 : 1;
            $.ajax({ url: API + '/texts/' + d.id + '/status', type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ status: newStatus }),
                success: function (res) {
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                    if (res.code !== 0) { return; }
                    var rowIndex = ddRowIndex($, obj.tr);
                    if (rowIndex === null) { table.reload('text-table'); return; }
                    table.updateRow('text-table', {
                        LAY_INDEX: rowIndex,
                        id: d.id,
                        status: newStatus,
                        status_name: newStatus === 1 ? '启用' : '禁用'
                    });
                },
                error: function (xhr) { ddAdminError(layer, xhr); }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确认删除该条签文？', { icon: 3, title: '提示' }, function (index) {
                $.ajax({ url: API + '/texts/' + d.id, type: 'DELETE',
                    success: function (res) {
                        layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                        if (res.code === 0) { table.reload('text-table'); }
                    },
                    error: function (xhr) { ddAdminError(layer, xhr); }
                });
                layer.close(index);
            });
        }
    });
});
</script>
</body>
</html>
