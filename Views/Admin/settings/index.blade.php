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

        /* 色调风格卡片 */
        .dd-tone-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            max-width: 620px;
            margin: 6px 0 10px;
        }
        .dd-tone-card {
            position: relative;
            display: block;
            padding: 12px 14px 11px;
            border: 1px solid #e4e4e4;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
            transition: border-color .2s ease, background-color .2s ease;
        }
        .dd-tone-card:hover { border-color: #c8c8c8; }
        .dd-tone-card.is-on {
            border-color: #5fb878;
            background: #f7fcf9;
        }
        .dd-tone-card input {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }
        /* 兼容 layui 自动渲染的单选框，卡片自身承担选中态 */
        .dd-tone-card .layui-form-radio { display: none; }
        .dd-tone-swatches { display: flex; gap: 6px; margin-bottom: 8px; }
        .dd-tone-chip {
            width: 18px;
            height: 18px;
            border-radius: 3px;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .08);
        }
        .dd-tone-name {
            display: block;
            font-size: 14px;
            color: #333;
            letter-spacing: .04em;
        }
        .dd-tone-desc {
            display: block;
            margin-top: 3px;
            font-size: 12px;
            color: #999;
            line-height: 1.5;
        }
        .dd-tone-flag {
            display: none;
            position: absolute;
            top: 10px;
            right: 12px;
            font-size: 12px;
            color: #5fb878;
        }
        .dd-tone-card.is-on .dd-tone-flag { display: block; }
        .dd-tone-tip {
            color: #999;
            font-size: 12px;
            line-height: 1.8;
        }
        @media (max-width: 640px) {
            .dd-tone-grid { grid-template-columns: 1fr; }
        }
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
                <li>色调风格</li>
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
                        @php
                            $pointTypes = $pointTypes ?? [];
                            $pointsInstalled = $pointsInstalled ?? false;
                            $pointsEnabled = $pointsEnabled ?? false;
                            $currentTypeId = (string) $val('point_type_id', '1');
                            $typeIds = array_map(function ($type) { return (string) $type['id']; }, $pointTypes);
                            $hasCurrentType = in_array($currentTypeId, $typeIds, true);
                        @endphp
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
                                @if($pointsInstalled && count($pointTypes))
                                    <select name="point_type_id" lay-filter="dd-point-type">
                                        @foreach($pointTypes as $type)
                                            <option value="{{ $type['id'] }}" @if((string) $type['id'] === $currentTypeId) selected @endif>{{ $type['name'] }}（{{ $type['unit'] }}）@if(!$type['enabled']) · 已停用@endif</option>
                                        @endforeach
                                        @if(!$hasCurrentType)
                                            <option value="{{ $currentTypeId }}" selected>{{ $currentTypeId }}（未找到对应类型）</option>
                                        @endif
                                    </select>
                                @else
                                    <input type="text" class="layui-input layui-disabled" disabled value="{{ $pointsInstalled ? '暂无积分类型' : '未安装积分应用' }}">
                                @endif
                            </div>
                            <div class="layui-form-mid layui-word-aux">
                                @if(!$pointsInstalled)
                                    积分应用未安装，续签不会扣积分；安装并启用积分应用后，这里会自动列出可用类型。
                                @elseif(!$pointsEnabled)
                                    积分应用已安装但未启用，续签扣积分暂不可用；启用后本设置才会生效。
                                @elseif(!count($pointTypes))
                                    积分应用暂无积分类型，请先到积分应用后台创建类型。
                                @else
                                    续签时按所选类型扣除积分，建议只选启用中的类型。
                                @endif
                            </div>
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

                <div class="layui-tab-item">
                    <div class="layui-form" lay-filter="dd-form-tone" autocomplete="off">
                        <div class="layui-form-item" style="margin-bottom: 6px;">
                            <label class="layui-form-label">色调风格</label>
                            <div class="layui-input-block">
                                <div class="dd-tone-grid">
                                    @foreach($themes as $key => $tone)
                                        <label class="dd-tone-card {{ $currentTheme === $key ? 'is-on' : '' }}" data-dd-tone="{{ $key }}">
                                            <input type="radio" name="theme" value="{{ $key }}" lay-ignore @if($currentTheme === $key) checked @endif>
                                            <span class="dd-tone-flag">已选</span>
                                            <span class="dd-tone-swatches">
                                                @foreach($tone['colors'] as $color)
                                                    <span class="dd-tone-chip" style="background: {{ $color }};"></span>
                                                @endforeach
                                            </span>
                                            <span class="dd-tone-name">{{ $tone['name'] }}</span>
                                            <span class="dd-tone-desc">{{ $tone['desc'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="dd-tone-tip">只影响每日一签前台页面（首页、起课页、我的签运）的配色与纸感纹理，不改动后台。保存后刷新前台即可看到效果。</p>
                            </div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-tone">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-tone" data-permission="cmspro.dailydivine.setting.manage">保存色调风格</button>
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
    form.on('submit(dd-save-tone)', function (data) {
        data.field.theme = $('input[name=theme]:checked').val() || 'ink';
        saveField(data.field);
        return false;
    });

    // 色调风格：卡片选中态与 radios 同步
    var TONE_INIT = $('[data-dd-tone].is-on').data('dd-tone') || 'ink';
    function syncTone() {
        var current = $('input[name=theme]:checked').val() || 'ink';
        $('[data-dd-tone]').each(function () {
            var node = $(this);
            node.toggleClass('is-on', node.data('dd-tone') === current);
        });
    }
    $(document).on('click', '[data-dd-tone]', function () {
        var key = $(this).data('dd-tone');
        $('input[name=theme][value="' + key + '"]').prop('checked', true);
        syncTone();
    });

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
        if (panel.attr('lay-filter') === 'dd-form-tone') {
            $('input[name=theme][value="' + TONE_INIT + '"]').prop('checked', true);
            syncTone();
        }
        form.render(null, panel.attr('lay-filter'));
    });
});
</script>
</body>
</html>
