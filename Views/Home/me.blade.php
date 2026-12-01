@extends('cmspro.dailydivine::Home.layouts.app')

@php
    $displayName = trim((string) ($user->nickname ?? '')) !== ''
        ? (string) $user->nickname
        : (string) $user->username;
    $initial = mb_strtoupper(mb_substr($displayName, 0, 1));
    $joinedAt = $user->create_time ? $user->create_time->format('Y-m-d') : '—';
    $lastLogin = $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i') : '—';
@endphp

@section('content')
<div class="dd-me">
    <div class="dd-me-card">
        <div class="dd-me-avatar">
            @if($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="{{ $displayName }}的头像">
            @else
                <span>{{ $initial }}</span>
            @endif
        </div>
        <div class="dd-me-identity">
            <h1>{{ $displayName }}</h1>
            <p class="dd-me-username">@ {{ $user->username }}</p>
            @if($user->group)
                <span class="dd-me-badge">{{ $user->group->name }}</span>
            @endif
        </div>
    </div>

    @if(trim((string) ($user->signature ?? '')) !== '')
        <p class="dd-me-signature">“{{ $user->signature }}”</p>
    @endif

    <div class="dd-me-stats">
        <div class="dd-me-stat">
            <strong>{{ $stats['total'] }}</strong>
            <span>累计起课</span>
        </div>
        <div class="dd-me-stat">
            <strong>{{ $stats['today'] }}</strong>
            <span>今日起课</span>
        </div>
        <div class="dd-me-stat">
            <strong class="is-date">{{ $joinedAt }}</strong>
            <span>加入时间</span>
        </div>
    </div>

    <div class="dd-me-list">
        <div class="dd-me-row">
            <span class="dd-me-row-label"><i class="fa fa-envelope-o" aria-hidden="true"></i>邮箱</span>
            <span class="dd-me-row-value">{{ $user->email ?: '未绑定' }}</span>
        </div>
        <div class="dd-me-row">
            <span class="dd-me-row-label"><i class="fa fa-mobile" aria-hidden="true"></i>手机号</span>
            <span class="dd-me-row-value">{{ $user->phone ?: '未绑定' }}</span>
        </div>
        <div class="dd-me-row">
            <span class="dd-me-row-label"><i class="fa fa-clock-o" aria-hidden="true"></i>最近登录</span>
            <span class="dd-me-row-value">{{ $lastLogin }}</span>
        </div>
    </div>

    <div class="dd-me-actions">
        <a class="dd-btn dd-btn-ghost" href="{{ cmspro_dailydivine_url('history') }}">查看我的记录</a>
        <a class="dd-btn dd-btn-ghost" href="{{ url('/user/account') }}">账号资料</a>
        <a class="dd-btn dd-btn-ghost" href="{{ url('/user/account/password') }}">修改密码</a>
        <button class="dd-btn dd-btn-ghost" type="button" id="dd-logout">退出登录</button>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.DD_ME = {
    logoutUrl: @json(url('/api/user/logout')),
    homeUrl: @json(cmspro_dailydivine_url(''))
};
</script>
<script src="{{ cmspro_dailydivine_asset('js/me.js') }}"></script>
@endsection
