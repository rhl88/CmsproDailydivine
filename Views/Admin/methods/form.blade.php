<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>玩法表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; overflow: hidden; }
        .pear-container, .pear-container * { box-sizing: border-box; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; }
        .layui-form-label { white-space: nowrap; }
        .bottom { height: 52px; border-top: 1px solid #e6e6e6; background: #fff; text-align: right; }
        .bottom .button-container { line-height: 52px; padding-right: 15px; }
        .dd-aux { padding-left: 110px; }
    </style>
</head>
<body>
@php
    $keyOptions = [
        'zhouyi' => '周易卦签',
        'number' => '数字卦',
        'qian' => '抽签',
        'liuren' => '小六壬',
        'meihua' => '梅花易数',
        'liuyao' => '六爻',
        'beijiao' => '掷杯筊',
        'tarot' => '塔罗牌',
    ];
    $isEdit = $method !== null;
@endphp
<div class="pear-container">
    <form class="layui-form" lay-filter="method-form" autocomplete="off">
        <div class="layui-row">
            <input type="hidden" name="id" value="{{ $id }}">

            @if(! $isEdit)
                <div class="layui-form-item layui-col-md12">
                    <label class="layui-form-label">玩法标识</label>
                    <div class="layui-input-block">
                        <select name="method_key" required lay-verify="required">
                            <option value="">请选择玩法</option>
                            @foreach($keyOptions as $key => $label)
                                <option value="{{ $key }}">{{ $label }}（{{ $key }}）</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="layui-form-mid layui-word-aux dd-aux">标识决定起课算法，创建后不可修改</div>
                </div>
            @else
                <div class="layui-form-item layui-col-md12">
                    <label class="layui-form-label">玩法标识</label>
                    <div class="layui-input-block">
                        <input type="text" class="layui-input layui-disabled" value="{{ $method->method_key }}" disabled>
                    </div>
                    <div class="layui-form-mid layui-word-aux dd-aux">算法标识不可修改</div>
                </div>
            @endif

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">玩法名称</label>
                <div class="layui-input-block">
                    <input type="text" name="name" value="{{ $method->name ?? '' }}" required lay-verify="required" placeholder="如：周易卦签" class="layui-input" maxlength="50">
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">副标题</label>
                <div class="layui-input-block">
                    <input type="text" name="subtitle" value="{{ $method->subtitle ?? '' }}" placeholder="一句话说明，显示在首页卡片" class="layui-input" maxlength="100">
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">图标</label>
                <div class="layui-input-block">
                    <input type="text" name="icon" value="{{ $method->icon ?? 'fa fa-magic' }}" placeholder="Font Awesome 类名，如 fa fa-star" class="layui-input" maxlength="60">
                </div>
            </div>

            <div class="layui-form-item layui-col-md12 layui-form-text">
                <label class="layui-form-label">简介</label>
                <div class="layui-input-block">
                    <textarea name="intro" placeholder="起课页展示的玩法说明" class="layui-textarea" rows="4">{{ $method->intro ?? '' }}</textarea>
                </div>
            </div>

            <div class="layui-form-item layui-col-md12 layui-form-text">
                <label class="layui-form-label">卡片描述</label>
                <div class="layui-input-block">
                    <textarea name="description" placeholder="首页卡片上的简短描述" class="layui-textarea" rows="2" maxlength="500">{{ $method->description ?? '' }}</textarea>
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">每日免费</label>
                <div class="layui-input-inline">
                    <input type="number" name="daily_free_limit" value="{{ $method->daily_free_limit ?? 0 }}" min="0" max="100" class="layui-input">
                </div>
                <div class="layui-form-mid layui-word-aux">0 表示继承「应用设置」的全局值</div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">续签积分</label>
                <div class="layui-input-inline">
                    <input type="number" name="point_cost" value="{{ $method->point_cost ?? 0 }}" min="0" max="10000" class="layui-input">
                </div>
                <div class="layui-form-mid layui-word-aux">0 表示继承全局值，超出免费次数后按此扣分</div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">排序</label>
                <div class="layui-input-inline">
                    <input type="number" name="sort" value="{{ $method->sort ?? 0 }}" min="0" class="layui-input">
                </div>
                <div class="layui-form-mid layui-word-aux">数值越小越靠前</div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">状态</label>
                <div class="layui-input-block">
                    <input type="checkbox" name="status" title="启用" lay-skin="switch" @if(! $isEdit || (int) $method->status === 1) checked @endif>
                </div>
            </div>
        </div>
        <div class="bottom">
            <div class="button-container">
                <button class="layui-btn" lay-submit lay-filter="method-submit">保存</button>
                <button type="button" class="layui-btn layui-btn-primary" onclick="parent.layer.close(parent.layer.getFrameIndex(window.name))">取消</button>
            </div>
        </div>
    </form>
</div>
@include('cmspro.dailydivine::Admin.partials.common')
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery;
    var id = '{{ $id }}';
    var API = '/api/admin/cmspro/dailydivine';
    ddAdminAjaxSetup($);

    form.render();

    form.on('submit(method-submit)', function (data) {
        data.field.status = data.field.status === 'on' ? 1 : 0;
        ['daily_free_limit', 'point_cost', 'sort'].forEach(function (key) {
            data.field[key] = parseInt(data.field[key] || '0', 10) || 0;
        });

        var url = (id && id !== '0') ? API + '/methods/' + id : API + '/methods';
        var method = (id && id !== '0') ? 'PUT' : 'POST';
        var load = layer.load(2);
        var btn = $('.bottom [lay-filter="method-submit"]').prop('disabled', true);

        $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(data.field),
            success: function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 }, function () {
                    if (res.code === 0) {
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('method-table'); }
                        parent.layer.close(parent.layer.getFrameIndex(window.name));
                    }
                });
            },
            error: function (xhr) {
                if (xhr.status === 401) { return; }
                var msg = '请求失败';
                try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                layer.msg(msg, { icon: 2 });
            },
            complete: function () {
                layer.close(load);
                btn.prop('disabled', false);
            }
        });
        return false;
    });
});
</script>
</body>
</html>
