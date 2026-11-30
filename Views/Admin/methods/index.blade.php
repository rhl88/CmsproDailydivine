<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>玩法管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .dd-search-input { width: 200px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="" autocomplete="off">
                <div class="layui-inline">
                    <input type="text" name="keyword" placeholder="玩法名称 / 标识" class="layui-input dd-search-input" autocomplete="off">
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="method-query"><i class="layui-icon layui-icon-search"></i> 查询</button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body"><table id="method-table" lay-filter="method-table"></table></div>
    </div>

    <script type="text/html" id="method-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add" data-permission="cmspro.dailydivine.method.manage">
            <i class="layui-icon layui-icon-add-1"></i> 新增玩法
        </button>
    </script>
    <script type="text/html" id="method-rowbar">
@verbatim
        <a class="layui-btn layui-btn-xs" lay-event="edit" data-permission="cmspro.dailydivine.method.manage">编辑</a>
        <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="status" data-permission="cmspro.dailydivine.method.manage">{{ d.status === 1 ? '禁用' : '启用' }}</a>
        <a class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del" data-permission="cmspro.dailydivine.method.manage">删除</a>
@endverbatim
    </script>
    <script type="text/html" id="method-status-tpl">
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
        elem: '#method-table',
        url: API + '/methods',
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50] },
        cols: [[
            { title: 'ID', field: 'id', width: 60, align: 'center' },
            { title: '标识', field: 'method_key', width: 110, align: 'center' },
            { title: '名称', field: 'name', minWidth: 120 },
            { title: '副标题', field: 'subtitle', minWidth: 180 },
            { title: '免费次数', field: 'daily_free_limit', width: 100, align: 'center', templet: function (d) { return d.daily_free_limit > 0 ? d.daily_free_limit + ' 次/日' : '继承全局'; } },
            { title: '续签积分', field: 'point_cost', width: 100, align: 'center', templet: function (d) { return d.point_cost > 0 ? d.point_cost : '继承全局'; } },
            { title: '排序', field: 'sort', width: 70, align: 'center' },
            { title: '状态', field: 'status', width: 90, align: 'center', templet: '#method-status-tpl' },
            { title: '操作', toolbar: '#method-rowbar', width: 190, align: 'center', fixed: 'right' }
        ]],
        skin: false, toolbar: '#method-toolbar', defaultToolbar: ['refresh'],
        parseData: function (res) { var p = (res.data && res.data.pagination) || {}; return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: p.total || 0, data: (res.data && res.data.items) || [] }; },
        done: function () { if (window.hidePermButtons) { window.hidePermButtons(); } }
    });

    form.on('submit(method-query)', function (data) {
        table.reload('method-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(method-table)', function (obj) {
        if (obj.event === 'add') {
            ddAdminOpen(layer, {
                title: '新增玩法',
                content: '/admin/cmspro/dailydivine/methods/form',
                end: function () { table.reload('method-table'); }
            });
        }
    });

    table.on('tool(method-table)', function (obj) {
        var d = obj.data;
        if (obj.event === 'edit') {
            ddAdminOpen(layer, {
                title: '编辑玩法',
                content: '/admin/cmspro/dailydivine/methods/' + d.id + '/edit',
                end: function () { table.reload('method-table'); }
            });
        } else if (obj.event === 'status') {
            var newStatus = d.status === 1 ? 0 : 1;
            $.ajax({ url: API + '/methods/' + d.id + '/status', type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ status: newStatus }),
                success: function (res) {
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                    if (res.code !== 0) { return; }
                    var rowIndex = ddRowIndex($, obj.tr);
                    if (rowIndex === null) { table.reload('method-table'); return; }
                    table.updateRow('method-table', {
                        LAY_INDEX: rowIndex,
                        id: d.id,
                        status: newStatus,
                        status_name: newStatus === 1 ? '启用' : '禁用'
                    });
                },
                error: function (xhr) { ddAdminError(layer, xhr); }
            });
        } else if (obj.event === 'del') {
            layer.confirm('删除后该玩法将从首页移除，确认删除？', { icon: 3, title: '提示' }, function (index) {
                $.ajax({ url: API + '/methods/' + d.id, type: 'DELETE',
                    success: function (res) {
                        layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                        if (res.code === 0) { table.reload('method-table'); }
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
