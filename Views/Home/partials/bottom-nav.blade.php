@php
    $navHome = cmspro_dailydivine_url('');
    $navHistory = cmspro_dailydivine_url('history');
    $navMe = cmspro_dailydivine_url('me');
    $navPath = trim(request()->path(), '/');
    $isHistory = str_contains($navPath, 'history');
    $isMe = str_ends_with($navPath, '/me')
        || str_contains($navPath, '/login')
        || str_contains($navPath, '/register');
    $isHome = !$isHistory && !$isMe;
@endphp
<nav class="dd-bottomnav" aria-label="页面导航">
    <a class="dd-nav-item{{ $isHome ? ' is-active' : '' }}" href="{{ $navHome }}"@if($isHome) aria-current="page"@endif>
        <i class="fa fa-home" aria-hidden="true"></i>
        <span>首页</span>
    </a>
    <a class="dd-nav-item{{ $isHistory ? ' is-active' : '' }}" href="{{ $navHistory }}"@if($isHistory) aria-current="page"@endif>
        <i class="fa fa-list-alt" aria-hidden="true"></i>
        <span>记录</span>
    </a>
    <a class="dd-nav-item{{ $isMe ? ' is-active' : '' }}" href="{{ $navMe }}"@if($isMe) aria-current="page"@endif>
        <i class="fa fa-user-o" aria-hidden="true"></i>
        <span>我的</span>
    </a>
</nav>
