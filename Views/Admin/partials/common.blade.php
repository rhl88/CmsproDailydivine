<script>
    /* 后台列表/表单通用：统一 CSRF、401 回跳、错误提示、弹层配置 */
    window.ddAdminAjaxSetup = function ($) {
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function () {
                    top.location.href = '/admin/login?redirect=' + encodeURIComponent(location.href);
                }
            }
        });
    };

    window.ddAdminError = function (layer, xhr) {
        if (xhr.status === 401) { return; }
        var msg = '请求失败';
        try { msg = (JSON.parse(xhr.responseText) || {}).message || msg; } catch (e) {}
        layer.msg(msg, { icon: 2 });
    };

    /* 统一 iframe 弹层：遮罩 0.5 黑、点遮罩不关闭、显示关闭按钮 */
    window.ddAdminOpen = function (layer, opts) {
        var cfg = { type: 2, area: ['90%', '90%'], shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1 };
        for (var key in opts) {
            if (Object.prototype.hasOwnProperty.call(opts, key)) { cfg[key] = opts[key]; }
        }
        return layer.open(cfg);
    };

    /* 表格 true 行内更新所需的数据下标 */
    window.ddRowIndex = function ($, tr) {
        var index = $(tr).data('index');
        return typeof index === 'number' ? index : null;
    };
</script>
