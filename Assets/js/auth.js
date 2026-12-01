(function () {
    'use strict';

    var cfg = window.DD_AUTH || {};
    var errorEl = document.getElementById('dd-auth-error');

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showError(message) {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = message;
        errorEl.hidden = false;
    }

    function clearError() {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = '';
        errorEl.hidden = true;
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
        // 框架 API 把校验错误放在 data 字段（如 {data:{phone:["手机号格式不正确"]}}）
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

    function request(url, payload) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload || {})
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                if (!response.ok) {
                    throw data;
                }
                return data;
            });
        });
    }

    function go() {
        window.location.href = cfg.redirect || '/';
    }

    function classifyAccount(account) {
        if (account.indexOf('@') >= 0) {
            return { email: account };
        }
        if (/^[+0-9][0-9\s-]{5,}$/.test(account)) {
            return { phone: account.replace(/[\s-]/g, '') };
        }
        return { username: account };
    }

    function refreshCaptcha() {
        if (!cfg.captchaEnabled || !cfg.endpoints || !cfg.endpoints.captcha) {
            return;
        }
        fetch(cfg.endpoints.captcha, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            var image = document.getElementById('dd-captcha-image');
            if (data && data.code === 0 && data.data && data.data.captcha_image && image) {
                image.src = data.data.captcha_image;
            }
        }).catch(function () {});
    }

    function setSubmitBusy(form, busy) {
        var button = form.querySelector('button[type="submit"]');
        if (!button) {
            return;
        }
        if (button.getAttribute('data-dd-locked') === '1') {
            button.disabled = true;
            return;
        }
        button.disabled = busy;
        button.textContent = busy ? '请稍候…' : '注册';
    }

    function bindCodeButton(buttonId, inputId, endpoint, emptyMessage) {
        var button = document.getElementById(buttonId);
        var input = document.getElementById(inputId);
        if (!button || !input) {
            return;
        }

        var cooldown = 0;
        var timer = null;

        button.addEventListener('click', function () {
            if (cooldown > 0) {
                return;
            }

            clearError();
            var value = input.value.trim();
            if (!value) {
                showError(emptyMessage);
                input.focus();
                return;
            }

            var payload = {};
            payload[input.getAttribute('name') === 'email' ? 'email' : 'phone'] = value;

            button.disabled = true;
            request(endpoint, payload).then(function (data) {
                if (!data || data.code !== 0) {
                    throw data;
                }
                cooldown = 60;
                button.textContent = cooldown + ' 秒后重发';
                timer = window.setInterval(function () {
                    cooldown -= 1;
                    if (cooldown <= 0) {
                        window.clearInterval(timer);
                        button.disabled = false;
                        button.textContent = '发送验证码';
                        return;
                    }
                    button.textContent = cooldown + ' 秒后重发';
                }, 1000);
            }).catch(function (payloadError) {
                button.disabled = false;
                showError(firstError(payloadError));
            });
        });
    }

    function bindRegisterForm(formId, endpoint, type) {
        var form = document.getElementById(formId);
        if (!form) {
            return;
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            clearError();

            var password = (form.querySelector('[name="password"]') || {}).value || '';
            var code = (form.querySelector('[name="code"]') || {}).value || '';
            code = code.trim();

            if (type === 'phone') {
                var phone = (form.querySelector('[name="phone"]') || {}).value || '';
                phone = phone.trim();
                if (!/^1\d{10}$/.test(phone)) {
                    showError('请输入 11 位手机号');
                    return;
                }
                if (!/^\d{6}$/.test(code)) {
                    showError('请输入 6 位手机验证码');
                    return;
                }
                if (password.length < 6 || password.length > 20) {
                    showError('密码长度需为 6–20 位');
                    return;
                }

                setSubmitBusy(form, true);
                request(endpoint, { phone: phone, code: code, password: password }).then(function (data) {
                    if (data && data.code === 0) {
                        go();
                        return;
                    }
                    throw data;
                }).catch(function (payloadError) {
                    showError(firstError(payloadError));
                    setSubmitBusy(form, false);
                });
                return;
            }

            var email = (form.querySelector('[name="email"]') || {}).value || '';
            email = email.trim();
            if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
                showError('请输入正确的邮箱地址');
                return;
            }
            if (!/^\d{6}$/.test(code)) {
                showError('请输入 6 位邮箱验证码');
                return;
            }
            if (password.length < 6 || password.length > 20) {
                showError('密码长度需为 6–20 位');
                return;
            }

            setSubmitBusy(form, true);
            request(endpoint, { email: email, code: code, password: password }).then(function (data) {
                if (data && data.code === 0) {
                    go();
                    return;
                }
                throw data;
            }).catch(function (payloadError) {
                showError(firstError(payloadError));
                setSubmitBusy(form, false);
            });
        });
    }

    if (cfg.mode === 'login') {
        var loginForm = document.getElementById('dd-login-form');
        if (!loginForm) {
            return;
        }

        var submitBtn = loginForm.querySelector('button[type="submit"]');
        var submitting = false;

        function setLoginBusy(busy) {
            submitting = busy;
            if (submitBtn) {
                submitBtn.disabled = busy;
                submitBtn.textContent = busy ? '请稍候…' : '登录';
            }
        }

        var captchaImage = document.getElementById('dd-captcha-image');
        if (captchaImage) {
            captchaImage.addEventListener('click', refreshCaptcha);
        }

        loginForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (submitting) {
                return;
            }
            clearError();

            var account = (loginForm.querySelector('[name="account"]') || {}).value || '';
            var password = (loginForm.querySelector('[name="password"]') || {}).value || '';
            account = account.trim();

            if (!account) {
                showError('请输入用户名、邮箱或手机号');
                return;
            }
            if (password.length < 6 || password.length > 20) {
                showError('密码长度需为 6–20 位');
                return;
            }

            var payload = classifyAccount(account);
            payload.password = password;
            var remember = loginForm.querySelector('[name="remember"]');
            payload.remember = remember && remember.checked ? 1 : 0;

            if (cfg.captchaEnabled) {
                var captcha = (loginForm.querySelector('[name="captcha"]') || {}).value || '';
                if (!captcha.trim()) {
                    showError('请输入验证码');
                    return;
                }
                payload.captcha = captcha.trim();
            }

            setLoginBusy(true);
            request(cfg.endpoints.login, payload).then(function (data) {
                if (data && data.code === 0) {
                    go();
                    return;
                }
                throw data;
            }).catch(function (payloadError) {
                showError(firstError(payloadError));
                setLoginBusy(false);
                refreshCaptcha();
            });
        });
        return;
    }

    if (cfg.mode === 'register') {
        var tabs = document.querySelectorAll('[data-dd-tab]');
        var panes = document.querySelectorAll('[data-dd-pane]');

        Array.prototype.forEach.call(tabs, function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-dd-tab');
                clearError();

                Array.prototype.forEach.call(tabs, function (item) {
                    var on = item === tab;
                    item.classList.toggle('is-active', on);
                    item.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                Array.prototype.forEach.call(panes, function (pane) {
                    pane.classList.toggle('is-active', pane.getAttribute('data-dd-pane') === target);
                });
            });
        });

        bindCodeButton('dd-send-phone-code', 'dd-register-phone', cfg.endpoints.phoneCode, '请先填写手机号');
        bindCodeButton('dd-send-email-code', 'dd-register-email', cfg.endpoints.emailCode, '请先填写邮箱');
        bindRegisterForm('dd-phone-register-form', cfg.endpoints.phoneRegister, 'phone');
        bindRegisterForm('dd-email-register-form', cfg.endpoints.emailRegister, 'email');
    }
})();
