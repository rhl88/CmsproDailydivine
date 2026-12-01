@extends('cmspro.dailydivine::Home.layouts.app')

@php($hideNav = true)

@section('content')
<div class="dd-auth">
    <div class="dd-auth-head">
        <span class="dd-auth-mark"><i class="fa fa-lock" aria-hidden="true"></i></span>
        <h1>修改密码</h1>
        <p>修改后当前登录状态保持，下次请使用新密码登录</p>
    </div>

    <p class="dd-auth-error" id="dd-auth-error" role="alert" hidden></p>

    <form class="dd-auth-form" id="dd-password-form" novalidate>
        <div class="dd-field">
            <label for="dd-old-password">原密码</label>
            <input class="dd-input" id="dd-old-password" name="old_password" type="password"
                   autocomplete="current-password" maxlength="100" placeholder="当前使用的密码" required>
        </div>
        <div class="dd-field">
            <label for="dd-new-password">新密码</label>
            <input class="dd-input" id="dd-new-password" name="password" type="password"
                   autocomplete="new-password" placeholder="6–20 位新密码" minlength="6" maxlength="20" required>
        </div>
        <div class="dd-field">
            <label for="dd-confirm-password">确认新密码</label>
            <input class="dd-input" id="dd-confirm-password" name="password_confirmation" type="password"
                   autocomplete="new-password" placeholder="再次输入新密码" minlength="6" maxlength="20" required>
        </div>

        <button class="dd-btn dd-btn-submit" type="submit">确认修改</button>
    </form>

    <div class="dd-auth-links is-center">
        <a href="{{ cmspro_dailydivine_url('me') }}">返回我的</a>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.DD_PASSWORD = {
    endpoint: @json(url('/api/cmspro/dailydivine/auth/password')),
    backUrl: @json(cmspro_dailydivine_url('me'))
};
</script>
<script src="{{ cmspro_dailydivine_asset('js/password.js') }}"></script>
@endsection
