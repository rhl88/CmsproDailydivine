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
    <style>
        .dd-settings .layui-tab-content { padding-bottom: 70px; }
        .dd-settings .layui-form-label { width: 80px; white-space: nowrap; }
        .dd-settings .layui-input-block { margin-left: 110px; }
        .dd-settings .layui-input-inline { margin-left: 110px; }
        .dd-bottom-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 52px;
            line-height: 52px;
            background: #fff;
            border-top: 1px solid #e6e6e6;
            text-align: right;
            padding-right: 15px;
            z-index: 100;
        }
        .dd-bottom-bar .layui-btn { margin-left: 5px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
@php
    $s = $settings ?? [];
    $val = function (string $key, string $default = '') use ($s) {
        return array_key_exists($key, $s) ? $s[$key] : $default;
    };
@endphp
<div class="pear-container dd-settings">
    <div class="layui-card">
        <div class="layui-tab layui-tab-brief" lay-filter="dd-setting-tabs">
            <ul class="layui-tab-title">
                <li class="layui-this">基础设置</li>
                <li>额度与积分</li>
                <li>展示与分页</li>
            </ul>
            <div class="layui-tab-content">

                <div class="layui-tab-item layui-show">
                    <div class="layui-form" lay-filter="dd-form-basic" autocomplete="off">
                        <div class="layui-form-item">
                            <label class="layui-form-label">站点标题</label>
                            <div class="layui-input-block">
                                <input type="text" name="site_title" value="{{ $val('site_title', '每日一签') }}" class="layui-input" maxlength="50" autocomplete="off" placeholder="显示在前台顶栏与首页">
                            </div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">首签固定</label>
                            <div class="layui-input-block">
                                <select name="daily_fixed_result">
                                    <option value="1" @if($val('daily_fixed_result', '1') === '1') selected @endif>开启（当天首次结果固定，重复进入不变）</option>
                                    <option value="0" @if($val('daily_fixed_result', '1') === '0') selected @endif>关闭（每次起课都随机）</option>
                                </select>
                            </div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">记录游客</label>
                            <div class="layui-input-block">
                                <select name="record_guest">
                                    <option value="1" @if($val('record_guest', '1') === '1') selected @endif>记录（用于统计与访客历史）</option>
                                    <option value="0" @if($val('record_guest', '1') === '0') selected @endif>不记录</option>
                                </select>
                            </div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-basic">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-basic" data-permission="cmspro.dailydivine.setting.manage">保存基础设置</button>
                        </div>
                    </div>
                </div>

                <div class="layui-tab-item">
                    <div class="layui-form" lay-filter="dd-form-quota" autocomplete="off">
                        <div class="layui-form-item">
                            <label class="layui-form-label">免费次数</label>
                            <div class="layui-input-inline">
                                <input type="number" name="daily_free_limit" value="{{ $val('daily_free_limit', '1') }}" min="0" max="100" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">每种玩法每日免费起课次数，0 表示全部按积分</div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">续签积分</label>
                            <div class="layui-input-inline">
                                <input type="number" name="extra_point_cost" value="{{ $val('extra_point_cost', '10') }}" min="0" max="10000" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">超出免费次数后每次起课扣除的积分</div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">积分类型</label>
                            <div class="layui-input-inline">
                                <input type="number" name="point_type_id" value="{{ $val('point_type_id', '1') }}" min="1" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">对应积分应用中的积分类型，默认类型通常为 1</div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-quota">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-quota" data-permission="cmspro.dailydivine.setting.manage">保存额度设置</button>
                        </div>
                    </div>
                </div>

                <div class="layui-tab-item">
                    <div class="layui-form" lay-filter="dd-form-display" autocomplete="off">
                        <div class="layui-form-item">
                            <label class="layui-form-label">每页条数</label>
                            <div class="layui-input-inline">
                                <input type="number" name="page_size" value="{{ $val('page_size', '15') }}" min="1" max="100" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">后台列表与前端历史默认分页，建议 10-50</div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-display">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-display" data-permission="cmspro.dailydivine.setting.manage">保存分页设置</button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@include('cmspro.dailydivine::Admin.partials.common')
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery', 'element'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery, element = layui.element;
    ddAdminAjaxSetup($);
    form.render();
    element.render('tab', 'dd-setting-tabs');

    var INT_FIELDS = ['daily_free_limit', 'extra_point_cost', 'point_type_id', 'page_size'];

    function saveField(field) {
        INT_FIELDS.forEach(function (key) {
            if (field[key] !== undefined) {
                field[key] = parseInt(field[key] || '0', 10) || 0;
            }
        });
        ['daily_fixed_result', 'record_guest'].forEach(function (key) {
            if (field[key] !== undefined) {
                field[key] = parseInt(field[key], 10);
            }
        });

        var load = layer.load(2);
        $.ajax({ url: '/api/admin/cmspro/dailydivine/settings/save', type: 'POST',
            contentType: 'application/json', data: JSON.stringify(field),
            success: function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
            },
            error: function (xhr) { ddAdminError(layer, xhr); },
            complete: function () { layer.close(load); }
        });
    }

    form.on('submit(dd-save-basic)', function (data) { saveField(data.field); return false; });
    form.on('submit(dd-save-quota)', function (data) { saveField(data.field); return false; });
    form.on('submit(dd-save-display)', function (data) { saveField(data.field); return false; });

    // 记录初始值，供各 Tab 重置
    $('.dd-settings .layui-form').each(function () {
        $(this).find('input, select').each(function () {
            $(this).data('init', $(this).val());
        });
    });

    // 重置当前 Tab 的字段为初始值
    $('[data-dd-reset]').on('click', function () {
        var panel = $(this).closest('.layui-form');
        panel.find('input, select').each(function () {
            var node = $(this);
            if (node.attr('type') === 'checkbox' || node.attr('type') === 'radio') { return; }
            node.val(node.data('init'));
        });
        form.render(null, panel.attr('lay-filter'));
    });
});
</script>
</body>
</html>
