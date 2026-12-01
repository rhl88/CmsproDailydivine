(function () {
    'use strict';

    var cfg = window.DD_PASSWORD || {};
    var form = document.getElementById('dd-password-form');
    if (!form) {
        return;
    }

    var errorEl = document.getElementById('dd-auth-error');
    var submitBtn = form.querySelector('button[type="submit"]');
    var submitting = false;
    var redirectTimer = null;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showMessage(message, success) {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = message;
        errorEl.hidden = false;
        errorEl.classList.toggle('is-success', !!success);
    }

    function clearMessage() {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = '';
        errorEl.hidden = true;
        errorEl.classList.remove('is-success');
    }

    function firstError(payload) {
        if (payload && payload.errors) {
            for (var field in payload.errors) {
                if (Object.prototype.hasOwnProperty.call(payload.errors, field)
                    && payload.errors[field] && payload.errors[field].length) {
                    return payload.errors[field][0];
                }
            }
        }
        if (payload && payload.data && typeof payload.data === 'object') {
            for (var key in payload.data) {
                if (Object.prototype.hasOwnProperty.call(payload.data, key)
                    && Array.isArray(payload.data[key]) && payload.data[key].length
                    && typeof payload.data[key][0] === 'string') {
                    return payload.data[key][0];
                }
            }
        }
        return (payload && payload.message) || '操作失败，请稍后重试';
    }

    function setBusy(busy) {
        submitting = busy;
        if (!submitBtn) {
            return;
        }
        submitBtn.disabled = busy;
        submitBtn.textContent = busy ? '正在提交…' : '确认修改';
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (submitting) {
            return;
        }
        clearMessage();

        var oldPassword = (form.querySelector('[name="old_password"]') || {}).value || '';
        var password = (form.querySelector('[name="password"]') || {}).value || '';
        var confirm = (form.querySelector('[name="password_confirmation"]') || {}).value || '';

        if (!oldPassword) {
            showMessage('请输入原密码');
            return;
        }
        if (password.length < 6 || password.length > 20) {
            showMessage('新密码长度需为 6–20 位');
            return;
        }
        if (password !== confirm) {
            showMessage('两次输入的新密码不一致');
            return;
        }
        if (password === oldPassword) {
            showMessage('新密码不能与原密码相同');
            return;
        }

        setBusy(true);
        fetch(cfg.endpoint, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                old_password: oldPassword,
                password: password,
                password_confirmation: confirm
            })
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                if (!response.ok || (data && data.code !== 0)) {
                    throw data || {};
                }
                return data;
            });
        }).then(function () {
            form.reset();
            showMessage('密码修改成功，正在返回…', true);
            setBusy(false);
            if (submitBtn) {
                submitBtn.disabled = true;
            }
            redirectTimer = window.setTimeout(function () {
                window.location.href = cfg.backUrl || '/';
            }, 1500);
        }).catch(function (payload) {
            showMessage(firstError(payload));
            setBusy(false);
        });
    });
})();
