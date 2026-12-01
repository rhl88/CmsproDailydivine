@extends('cmspro.dailydivine::Home.layouts.app')

@php($hideNav = true)
@php($redirectQuery = $redirect ? '?redirect=' . urlencode($redirect) : '')

@section('content')
<div class="dd-auth">
    <div class="dd-auth-head">
        <span class="dd-auth-mark"><i class="fa fa-magic" aria-hidden="true"></i></span>
        <h1>注册</h1>
        <p>注册后签运会跟着账号走，不再只存在当前浏览器</p>
    </div>

    <form class="dd-auth-form" id="dd-register-form" novalidate>
        <div class="dd-field">
            <label for="dd-register-username">用户名</label>
            <input class="dd-input" id="dd-register-username" name="username" type="text" autocomplete="username"
                   placeholder="字母、数字、下划线或短横线，最多 50 字" maxlength="50" required>
        </div>
        <div class="dd-field">
            <label for="dd-register-email">邮箱{{ $mailConfigured ? '' : '（选填）' }}</label>
            <input class="dd-input" id="dd-register-email" name="email" type="email" autocomplete="email"
                   placeholder="用于找回账号" maxlength="100"@if($mailConfigured) required @endif>
        </div>
        <div class="dd-field">
            <label for="dd-register-phone">手机号（选填）</label>
            <input class="dd-input" id="dd-register-phone" name="phone" type="tel" autocomplete="tel"
                   placeholder="邮箱和手机号至少填写一个" maxlength="20">
        </div>
        @if($mailConfigured)
        <div class="dd-field">
            <label for="dd-register-email-code">邮箱验证码</label>
            <div class="dd-captcha-row">
                <input class="dd-input" id="dd-register-email-code" name="email_code" type="text"
                       inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 位验证码" required>
                <button class="dd-code-btn" type="button" id="dd-send-email-code">发送验证码</button>
            </div>
        </div>
        @endif
        <div class="dd-field">
            <label for="dd-register-password">密码</label>
            <input class="dd-input" id="dd-register-password" name="password" type="password" autocomplete="new-password"
                   placeholder="6–20 位密码" minlength="6" maxlength="20" required>
        </div>
        <div class="dd-field">
            <label for="dd-register-password-confirm">确认密码</label>
            <input class="dd-input" id="dd-register-password-confirm" name="password_confirmation" type="password"
                   autocomplete="new-password" placeholder="再输入一次密码" minlength="6" maxlength="20" required>
        </div>

        <p class="dd-auth-hint">邮箱和手机号至少填写一个{{ $mailConfigured ? '；当前站点已开启邮箱验证，注册需要邮箱验证码' : '' }}。</p>
        <p class="dd-auth-error" id="dd-auth-error" role="alert" hidden></p>

        <button class="dd-btn dd-btn-submit" type="submit">注册</button>
    </form>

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
    mailConfigured: @json((bool) $mailConfigured),
    endpoints: {
        register: @json(url('/api/user/register')),
        emailCode: @json(url('/api/user/register/email-code'))
    }
};
</script>
<script src="{{ cmspro_dailydivine_asset('js/auth.js') }}"></script>
@endsection
