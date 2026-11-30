@php
    $navHome = cmspro_dailydivine_url('');
    $navMine = cmspro_dailydivine_url('history');
    $navPath = trim(request()->path(), '/');
    $isMine = str_contains($navPath, 'history');
    $isHome = !$isMine;
@endphp
<nav class="dd-bottomnav" aria-label="页面导航">
    <a class="dd-nav-item{{ $isHome ? ' is-active' : '' }}" href="{{ $navHome }}"@if($isHome) aria-current="page"@endif>
        <i class="fa fa-home" aria-hidden="true"></i>
        <span>首页</span>
    </a>
    <a class="dd-nav-item{{ $isMine ? ' is-active' : '' }}" href="{{ $navMine }}"@if($isMine) aria-current="page"@endif>
        <i class="fa fa-user-o" aria-hidden="true"></i>
        <span>我的</span>
    </a>
</nav>
