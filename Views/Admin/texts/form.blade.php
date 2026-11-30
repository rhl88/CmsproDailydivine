<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>签文表单</title>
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
    $isEdit = $text !== null;
    $currentMethod = $text->method_key ?? ($presetMethodKey ?: '');
    $extraJson = $text && !empty($text->extra) ? json_encode($text->extra, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '';
@endphp
<div class="pear-container">
    <form class="layui-form" lay-filter="text-form" autocomplete="off">
        <div class="layui-row">
            <input type="hidden" name="id" value="{{ $id }}">

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">所属玩法</label>
                <div class="layui-input-block">
                    <select name="method_key" required lay-verify="required">
                        <option value="">请选择玩法</option>
                        @foreach($methods as $m)
                            <option value="{{ $m->method_key }}" @if($currentMethod === $m->method_key) selected @endif>{{ $m->name }}（{{ $m->method_key }}）</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">签文编号</label>
                <div class="layui-input-inline">
                    <input type="text" name="code" value="{{ $text->code ?? '' }}" required lay-verify="required" placeholder="如 zhouyi_01" class="layui-input" maxlength="60">
                </div>
                <div class="layui-form-mid layui-word-aux">同一玩法内唯一，建议「玩法_序号」</div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">标题</label>
                <div class="layui-input-block">
                    <input type="text" name="title" value="{{ $text->title ?? '' }}" required lay-verify="required" placeholder="如 乾为天 / 第一签" class="layui-input" maxlength="100">
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">副标题</label>
                <div class="layui-input-block">
                    <input type="text" name="subtitle" value="{{ $text->subtitle ?? '' }}" placeholder="如 乾上乾下 / 上上签" class="layui-input" maxlength="150">
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">签等 / 吉凶</label>
                <div class="layui-input-inline">
                    <input type="text" name="level" value="{{ $text->level ?? '' }}" placeholder="如 上上 / 中平 / 下下" class="layui-input" maxlength="30">
                </div>
                <div class="layui-form-mid layui-word-aux">展示为结果徽标，吉凶配色按此判断</div>
            </div>

            <div class="layui-form-item layui-col-md12 layui-form-text">
                <label class="layui-form-label">签文 / 卦辞</label>
                <div class="layui-input-block">
                    <textarea name="content" class="layui-textarea" rows="6" placeholder="签诗或卦辞原文，前端以引文样式展示">{{ $text->content ?? '' }}</textarea>
                </div>
            </div>

            <div class="layui-form-item layui-col-md12 layui-form-text">
                <label class="layui-form-label">解签 / 断语</label>
                <div class="layui-input-block">
                    <textarea name="detail" class="layui-textarea" rows="8" placeholder="分维度解读，可换行分段">{{ $text->detail ?? '' }}</textarea>
                </div>
            </div>

            <div class="layui-form-item layui-col-md12 layui-form-text">
                <label class="layui-form-label">扩展数据</label>
                <div class="layui-input-block">
                    <textarea name="extra_text" class="layui-textarea" rows="6" placeholder='JSON 结构，如 {"no":1,"lines":"111111"}' style="font-family:monospace">{{ $extraJson }}</textarea>
                </div>
                <div class="layui-form-mid layui-word-aux dd-aux">
                    周易与梅花/六爻依赖 extra.lines（六位阴阳，自下而上）；抽签依赖 extra.no；塔罗依赖 extra.upright / reversed
                </div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">排序</label>
                <div class="layui-input-inline">
                    <input type="number" name="sort" value="{{ $text->sort ?? 0 }}" min="0" class="layui-input">
                </div>
                <div class="layui-form-mid layui-word-aux">数值越小越靠前，抽签按此顺序定签号</div>
            </div>

            <div class="layui-form-item layui-col-md12">
                <label class="layui-form-label">状态</label>
                <div class="layui-input-block">
                    <input type="checkbox" name="status" title="启用" lay-skin="switch" @if(! $isEdit || (int) $text->status === 1) checked @endif>
                </div>
            </div>
        </div>
        <div class="bottom">
            <div class="button-container">
                <button class="layui-btn" lay-submit lay-filter="text-submit">保存</button>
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

    form.on('submit(text-submit)', function (data) {
        data.field.status = data.field.status === 'on' ? 1 : 0;
        data.field.sort = parseInt(data.field.sort || '0', 10) || 0;

        var extraText = (data.field.extra_text || '').trim();
        if (extraText !== '') {
            try {
                JSON.parse(extraText);
            } catch (e) {
                layer.msg('扩展数据不是合法 JSON', { icon: 2 });
                return false;
            }
        }

        var url = (id && id !== '0') ? API + '/texts/' + id : API + '/texts';
        var method = (id && id !== '0') ? 'PUT' : 'POST';
        var load = layer.load(2);
        var btn = $('.bottom [lay-filter="text-submit"]').prop('disabled', true);

        $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(data.field),
            success: function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 }, function () {
                    if (res.code === 0) {
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('text-table'); }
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
