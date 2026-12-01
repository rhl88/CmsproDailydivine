@extends('cmspro.dailydivine::Home.layouts.app')

@php
    $hideNav = true;
    $redirectQuery = $redirect ? '?redirect=' . urlencode($redirect) : '';
    $sso = $sso ?? [];
    $ssoInstalled = (bool) ($sso['installed'] ?? false);
    $ssoEnabled = (bool) ($sso['enabled'] ?? false);
    $phoneEnabled = $ssoEnabled && (bool) ($sso['phoneEnabled'] ?? false);
    $emailEnabled = $ssoEnabled && (bool) ($sso['emailEnabled'] ?? false);
    $smsReady = (bool) ($sso['smsReady'] ?? false);
    $phoneReady = $phoneEnabled && $smsReady;
    $emailReady = $emailEnabled;
@endphp

@section('content')
<div class="dd-auth">
    <div class="dd-auth-head">
        <span class="dd-auth-mark"><i class="fa fa-magic" aria-hidden="true"></i></span>
        <h1>注册</h1>
        <p>注册后签运会跟着账号走，不再只存在当前浏览器</p>
    </div>

    <div class="dd-auth-tabs" role="tablist" aria-label="注册方式">
        <button class="dd-auth-tab is-active" type="button" role="tab" aria-selected="true" data-dd-tab="phone">手机注册</button>
        <button class="dd-auth-tab" type="button" role="tab" aria-selected="false" data-dd-tab="email">邮箱注册</button>
    </div>

    @if(!$ssoInstalled)
        <p class="dd-auth-dependency">未安装「统一登录」应用，邮箱与手机验证码暂时不可用。</p>
    @elseif(!$ssoEnabled)
        <p class="dd-auth-dependency">「统一登录」应用已安装但未启用，验证码服务暂时不可用。</p>
    @endif

    <p class="dd-auth-error" id="dd-auth-error" role="alert" hidden></p>

    <div class="dd-auth-pane is-active" data-dd-pane="phone">
        <form class="dd-auth-form" id="dd-phone-register-form" novalidate>
            <div class="dd-field">
                <label for="dd-register-phone">手机号</label>
                <input class="dd-input" id="dd-register-phone" name="phone" type="tel" inputmode="numeric"
                       autocomplete="tel" maxlength="11" placeholder="11 位手机号" required>
            </div>
            <div class="dd-field">
                <label for="dd-register-phone-code">手机验证码</label>
                <div class="dd-captcha-row">
                    <input class="dd-input" id="dd-register-phone-code" name="code" type="text"
                           inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 位验证码" required>
                    <button class="dd-code-btn" type="button" id="dd-send-phone-code">发送验证码</button>
                </div>
            </div>
            <div class="dd-field">
                <label for="dd-register-phone-password">密码</label>
                <input class="dd-input" id="dd-register-phone-password" name="password" type="password"
                       autocomplete="new-password" placeholder="6–20 位密码" minlength="6" maxlength="20" required>
            </div>

            @if(!$phoneEnabled)
                <p class="dd-auth-hint">统一登录尚未开启手机验证码登录，请先在统一登录后台开启。</p>
            @elseif(!$smsReady)
                <p class="dd-auth-hint">短信通道尚未配置，验证码无法发送，请联系管理员。</p>
            @else
                <p class="dd-auth-hint">验证码 10 分钟内有效，请勿重复获取。</p>
            @endif

            <button class="dd-btn dd-btn-submit" type="submit" @if(!$phoneReady) disabled data-dd-locked="1" @endif>注册</button>
        </form>
    </div>

    <div class="dd-auth-pane" data-dd-pane="email">
        <form class="dd-auth-form" id="dd-email-register-form" novalidate>
            <div class="dd-field">
                <label for="dd-register-email">邮箱</label>
                <input class="dd-input" id="dd-register-email" name="email" type="email"
                       autocomplete="email" maxlength="100" placeholder="用于接收验证码与找回账号" required>
            </div>
            <div class="dd-field">
                <label for="dd-register-email-code">邮箱验证码</label>
                <div class="dd-captcha-row">
                    <input class="dd-input" id="dd-register-email-code" name="code" type="text"
                           inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 位验证码" required>
                    <button class="dd-code-btn" type="button" id="dd-send-email-code">发送验证码</button>
                </div>
            </div>
            <div class="dd-field">
                <label for="dd-register-email-password">密码</label>
                <input class="dd-input" id="dd-register-email-password" name="password" type="password"
                       autocomplete="new-password" placeholder="6–20 位密码" minlength="6" maxlength="20" required>
            </div>

            @if(!$emailReady)
                <p class="dd-auth-hint">统一登录尚未开启邮箱验证码登录，请先在统一登录后台开启。</p>
            @elseif(!$mailConfigured)
                <p class="dd-auth-hint">系统邮件尚未配置，验证码可能发送失败，请联系管理员。</p>
            @else
                <p class="dd-auth-hint">验证码 10 分钟内有效，请勿重复获取。</p>
            @endif

            <button class="dd-btn dd-btn-submit" type="submit" @if(!$emailReady) disabled data-dd-locked="1" @endif>注册</button>
        </form>
    </div>

    <div class="dd-auth-links">
        <a href="{{ cmspro_dailydivine_url('login') . $redirectQuery }}">已有账号？登录</a>
        <a href="{{ cmspro_dailydivine_url('') }}">先随便看看</a>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.DD_AUTH = {
    mode: 'register',
    redirect: @json($redirect),
    endpoints: {
        phoneCode: @json(url('/api/cmspro/sso/auth/phone/code')),
        emailCode: @json(url('/api/cmspro/sso/auth/email/code')),
        phoneRegister: @json(url('/api/cmspro/dailydivine/auth/register/phone')),
        emailRegister: @json(url('/api/cmspro/dailydivine/auth/register/email'))
    }
};
</script>
<script src="{{ cmspro_dailydivine_asset('js/auth.js') }}"></script>
@endsection
