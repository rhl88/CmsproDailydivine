@php
    $theme = (string) cmspro_dailydivine_config('theme', 'ink');
    $theme = in_array($theme, ['ink', 'celadon', 'paper', 'dusk', 'custom'], true) ? $theme : 'ink';
    $customPalette = $theme === 'custom' ? cmspro_dailydivine_custom_theme_palette() : null;
@endphp
<!DOCTYPE html>
<html lang="zh-CN" data-theme="{{ $theme }}"@if($customPalette && $customPalette['is_light']) data-tone-light="1"@endif @if($customPalette) style="{{ $customPalette['style'] }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $siteTitle ?? '每日一签' }}</title>
    <meta name="description" content="每日一签 · 周易卦签、数字卦、抽签、小六壬、梅花易数、六爻、掷杯筊、塔罗牌">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ cmspro_dailydivine_asset('css/app.css') }}">
    @yield('styles')
</head>
<body>
<div class="dd-app">
    <header class="dd-topbar">
        <a class="dd-back" href="{{ cmspro_dailydivine_url('') }}" aria-label="返回首页">
            <i class="fa fa-angle-left" aria-hidden="true"></i>
        </a>
        <div class="dd-brand">
            <span class="dd-brand-mark"><i class="fa fa-magic" aria-hidden="true"></i></span>
            <span class="dd-brand-text">{{ $siteTitle ?? '每日一签' }}</span>
        </div>
        <a class="dd-history-link" href="{{ cmspro_dailydivine_url('history') }}" aria-label="我的签运">
            <i class="fa fa-history" aria-hidden="true"></i>
        </a>
    </header>

    <main class="dd-main">
        @yield('content')
    </main>

    <footer class="dd-footer">
        <p>心诚则灵 · 签文仅供参考</p>
    </footer>

    @unless(!empty($hideNav))
        @include('cmspro.dailydivine::Home.partials.bottom-nav')
    @endunless
</div>
<script>
window.DD = {
    apiBase: '{{ url('/api/cmspro/dailydivine') }}',
    csrf: '{{ csrf_token() }}',
    methodKey: '{{ $method->method_key ?? '' }}',
    pointCost: {{ (int) ($quota['point_cost'] ?? 0) }},
    needLogin: {{ (isset($needLogin) && $needLogin) ? 'true' : 'false' }},
    loginUrl: @json(cmspro_dailydivine_url('login') . '?redirect=' . urlencode(request()->getRequestUri()))
};
</script>
<script src="{{ cmspro_dailydivine_asset('js/app.js') }}"></script>
@yield('scripts')
</body>
</html>
