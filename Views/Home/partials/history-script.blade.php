<script>
document.addEventListener('DOMContentLoaded', function () {
    var list = document.querySelectorAll('.dd-list-item[data-record-id]');

    list.forEach(function (item) {
        item.addEventListener('click', function () {
            var loading = document.getElementById('dd-loading');
            loading.classList.add('is-on');

            window.DD.request('/result/' + item.getAttribute('data-record-id')).then(function (res) {
                loading.classList.remove('is-on');
                if (res.code !== 0) {
                    window.DD.toast(res.message || '取回失败', 'error');
                    return;
                }
                var record = res.data || {};
                window.DD.renderResult({
                    result: record.result || {},
                    is_free: true,
                    point_cost: 0,
                    replayed: false
                });
            }).catch(function () {
                loading.classList.remove('is-on');
                window.DD.toast('网络异常，请稍后重试', 'error');
            });
        });
    });
});
</script>
