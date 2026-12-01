@extends('cmspro.dailydivine::Home.layouts.app')

@php($hideNav = true)
@php($redirectQuery = $redirect ? '?redirect=' . urlencode($redirect) : '')

@section('content')
<div class="dd-auth">
    <div class="dd-auth-head">
        <span class="dd-auth-mark"><i class="fa fa-magic" aria-hidden="true"></i></span>
        <h1>登录</h1>
        <p>登录后可保存签运，换设备也能找回记录</p>
    </div>

    <form class="dd-auth-form" id="dd-login-form" novalidate>
        <div class="dd-field">
            <label for="dd-login-account">账号</label>
            <input class="dd-input" id="dd-login-account" name="account" type="text" autocomplete="username"
                   placeholder="用户名 / 邮箱 / 手机号" required>
        </div>
        <div class="dd-field">
            <label for="dd-login-password">密码</label>
            <input class="dd-input" id="dd-login-password" name="password" type="password" autocomplete="current-password"
                   placeholder="6–20 位密码" minlength="6" maxlength="20" required>
        </div>
        @if($captcha_enabled)
        <div class="dd-field">
            <label for="dd-login-captcha">验证码</label>
            <div class="dd-captcha-row">
                <input class="dd-input" id="dd-login-captcha" name="captcha" type="text" inputmode="text"
                       autocomplete="off" maxlength="6" placeholder="输入图中字符" required>
                <img class="dd-captcha-img" id="dd-captcha-image" src="{{ $captcha_image }}" alt="登录验证码" title="点击刷新">
            </div>
        </div>
        @endif
        <label class="dd-check">
            <input type="checkbox" name="remember" value="1">
            <span>记住我</span>
        </label>

        <p class="dd-auth-error" id="dd-auth-error" role="alert" hidden></p>

        <button class="dd-btn dd-btn-submit" type="submit">登录</button>
    </form>

    <div class="dd-auth-links">
        <a href="{{ cmspro_dailydivine_url('register') . $redirectQuery }}">还没有账号？注册</a>
        <a href="{{ cmspro_dailydivine_url('') }}">先随便看看</a>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.DD_AUTH = {
    mode: 'login',
    redirect: @json($redirect),
    captchaEnabled: @json((bool) $captcha_enabled),
    endpoints: {
        login: @json(url('/api/user/login')),
        captcha: @json(url('/api/login-security/user'))
    }
};
</script>
<script src="{{ cmspro_dailydivine_asset('js/auth.js') }}"></script>
@endsection
