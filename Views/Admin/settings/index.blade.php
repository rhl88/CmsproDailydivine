<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<body>
@php
    $s = $settings ?? [];
    $val = function (string $key, string $default = '') use ($s) {
        return array_key_exists($key, $s) ? $s[$key] : $default;
    };
@endphp
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">每日一签 · 基础设置</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="dd-setting-form">
                <div class="layui-form-item">
                    <label class="layui-form-label">前端站点标题</label>
                    <div class="layui-input-block">
                        <input type="text" name="site_title" value="{{ $val('site_title', '每日一签') }}" class="layui-input" maxlength="50">
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">每日免费次数</label>
                    <div class="layui-input-inline">
                        <input type="number" name="daily_free_limit" value="{{ $val('daily_free_limit', '1') }}" min="0" max="100" class="layui-input">
                    </div>
                    <div class="layui-form-mid layui-word-aux">每种玩法每日免费起课次数，0 表示全部按积分</div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">续签消耗积分</label>
                    <div class="layui-input-inline">
                        <input type="number" name="extra_point_cost" value="{{ $val('extra_point_cost', '10') }}" min="0" max="10000" class="layui-input">
                    </div>
                    <div class="layui-form-mid layui-word-aux">超出免费次数后每次起课扣除的积分</div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">积分类型 ID</label>
                    <div class="layui-input-inline">
                        <input type="number" name="point_type_id" value="{{ $val('point_type_id', '1') }}" min="1" class="layui-input">
                    </div>
                    <div class="layui-form-mid layui-word-aux">对应积分应用中的积分类型，默认类型通常为 1</div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">首签当天固定</label>
                    <div class="layui-input-block">
                        <select name="daily_fixed_result">
                            <option value="1" @if($val('daily_fixed_result', '1') === '1') selected @endif>开启（当天首次结果固定，重复进入不变）</option>
                            <option value="0" @if($val('daily_fixed_result', '1') === '0') selected @endif>关闭（每次起课都随机）</option>
                        </select>
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">记录游客起课</label>
                    <div class="layui-input-block">
                        <select name="record_guest">
                            <option value="1" @if($val('record_guest', '1') === '1') selected @endif>记录（用于统计与访客历史）</option>
                            <option value="0" @if($val('record_guest', '1') === '0') selected @endif>不记录</option>
                        </select>
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">列表每页条数</label>
                    <div class="layui-input-inline">
                        <input type="number" name="page_size" value="{{ $val('page_size', '15') }}" min="1" max="100" class="layui-input">
                    </div>
                    <div class="layui-form-mid layui-word-aux">后台列表与前端历史默认分页，建议 10-50</div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button class="layui-btn" lay-submit lay-filter="dd-setting-submit" data-permission="cmspro.dailydivine.setting.manage">保存设置</button>
                        <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { top.location.href = '/admin/login'; } } });
    form.render();

    form.on('submit(dd-setting-submit)', function (data) {
        ['daily_free_limit', 'extra_point_cost', 'point_type_id', 'page_size'].forEach(function (key) {
            data.field[key] = parseInt(data.field[key] || '0', 10) || 0;
        });
        data.field.daily_fixed_result = parseInt(data.field.daily_fixed_result, 10);
        data.field.record_guest = parseInt(data.field.record_guest, 10);

        var load = layer.load(2);
        $.ajax({ url: '/api/admin/cmspro/dailydivine/settings/save', type: 'POST',
            contentType: 'application/json', data: JSON.stringify(data.field),
            success: function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
            },
            error: function (xhr) {
                if (xhr.status === 401) { return; }
                var msg = '请求失败';
                try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                layer.msg(msg, { icon: 2 });
            },
            complete: function () { layer.close(load); }
        });
        return false;
    });
});
</script>
</body>
</html>
