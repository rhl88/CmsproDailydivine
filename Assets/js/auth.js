(function () {
    'use strict';

    var cfg = window.DD_AUTH || {};
    var form = document.getElementById(cfg.mode === 'register' ? 'dd-register-form' : 'dd-login-form');
    if (!form) {
        return;
    }

    var errorEl = document.getElementById('dd-auth-error');
    var submitBtn = form.querySelector('button[type="submit"]');
    var submitting = false;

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

    function setBusy(busy) {
        submitting = busy;
        if (submitBtn) {
            submitBtn.disabled = busy;
            submitBtn.textContent = busy ? '请稍候…' : (cfg.mode === 'register' ? '注册' : '登录');
        }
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

    if (cfg.mode === 'login') {
        var captchaImage = document.getElementById('dd-captcha-image');
        if (captchaImage) {
            captchaImage.addEventListener('click', refreshCaptcha);
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (submitting) {
                return;
            }
            clearError();

            var account = (form.querySelector('[name="account"]') || {}).value || '';
            var password = (form.querySelector('[name="password"]') || {}).value || '';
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
            payload.remember = form.querySelector('[name="remember"]') && form.querySelector('[name="remember"]').checked ? 1 : 0;

            if (cfg.captchaEnabled) {
                var captcha = (form.querySelector('[name="captcha"]') || {}).value || '';
                if (!captcha.trim()) {
                    showError('请输入验证码');
                    return;
                }
                payload.captcha = captcha.trim();
            }

            setBusy(true);
            request(cfg.endpoints.login, payload).then(function (data) {
                if (data && data.code === 0) {
                    go();
                    return;
                }
                throw data;
            }).catch(function (payloadError) {
                showError(firstError(payloadError));
                setBusy(false);
                refreshCaptcha();
            });
        });
        return;
    }

    if (cfg.mode === 'register') {
        var sendBtn = document.getElementById('dd-send-email-code');
        var emailInput = document.getElementById('dd-register-email');
        var cooldown = 0;
        var timer = null;

        if (sendBtn) {
            sendBtn.addEventListener('click', function () {
                if (cooldown > 0) {
                    return;
                }
                clearError();
                var email = emailInput ? emailInput.value.trim() : '';
                if (!email) {
                    showError('请先填写邮箱');
                    return;
                }

                sendBtn.disabled = true;
                request(cfg.endpoints.emailCode, { email: email }).then(function (data) {
                    if (!data || data.code !== 0) {
                        throw data;
                    }
                    cooldown = 60;
                    sendBtn.textContent = cooldown + ' 秒后重发';
                    timer = window.setInterval(function () {
                        cooldown -= 1;
                        if (cooldown <= 0) {
                            window.clearInterval(timer);
                            sendBtn.disabled = false;
                            sendBtn.textContent = '发送验证码';
                            return;
                        }
                        sendBtn.textContent = cooldown + ' 秒后重发';
                    }, 1000);
                }).catch(function (payloadError) {
                    sendBtn.disabled = false;
                    showError(firstError(payloadError));
                });
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (submitting) {
                return;
            }
            clearError();

            var username = (form.querySelector('[name="username"]') || {}).value || '';
            var email = (form.querySelector('[name="email"]') || {}).value || '';
            var phone = (form.querySelector('[name="phone"]') || {}).value || '';
            var password = (form.querySelector('[name="password"]') || {}).value || '';
            var confirm = (form.querySelector('[name="password_confirmation"]') || {}).value || '';
            var emailCode = (form.querySelector('[name="email_code"]') || {}).value || '';

            username = username.trim();
            email = email.trim();
            phone = phone.trim();

            if (!/^[A-Za-z0-9_-]{1,50}$/.test(username)) {
                showError('用户名仅支持字母、数字、下划线、短横线，最多 50 字');
                return;
            }
            if (!email && !phone) {
                showError('邮箱和手机号至少填写一个');
                return;
            }
            if (password.length < 6 || password.length > 20) {
                showError('密码长度需为 6–20 位');
                return;
            }
            if (password !== confirm) {
                showError('两次输入的密码不一致');
                return;
            }
            if (cfg.mailConfigured) {
                if (!email) {
                    showError('当前站点已开启邮箱验证，请填写邮箱');
                    return;
                }
                if (!/^\d{6}$/.test(emailCode.trim())) {
                    showError('请输入 6 位邮箱验证码');
                    return;
                }
            }

            var payload = {
                username: username,
                password: password,
                password_confirmation: confirm
            };
            if (email) {
                payload.email = email;
            }
            if (phone) {
                payload.phone = phone;
            }
            if (cfg.mailConfigured) {
                payload.email_code = emailCode.trim();
            }

            setBusy(true);
            request(cfg.endpoints.register, payload).then(function (data) {
                if (data && data.code === 0) {
                    go();
                    return;
                }
                throw data;
            }).catch(function (payloadError) {
                showError(firstError(payloadError));
                setBusy(false);
            });
        });
    }
})();
