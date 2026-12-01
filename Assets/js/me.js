(function () {
    'use strict';

    var cfg = window.DD_ME || {};
    var btn = document.getElementById('dd-logout');
    if (!btn) {
        return;
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    btn.addEventListener('click', function () {
        if (btn.disabled) {
            return;
        }
        if (!window.confirm('确定退出当前账号？')) {
            return;
        }

        btn.disabled = true;
        btn.textContent = '正在退出…';

        fetch(cfg.logoutUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: '{}'
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            });
        }).then(function (data) {
            if (data && data.code === 0) {
                window.location.href = cfg.homeUrl || '/';
                return;
            }
            throw data;
        }).catch(function () {
            btn.disabled = false;
            btn.textContent = '退出登录';
            window.alert('退出失败，请稍后重试');
        });
    });
})();
