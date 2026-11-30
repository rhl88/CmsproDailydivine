@extends('cmspro.dailydivine::Home.layouts.app')

@section('content')
    <div class="dd-hero">
        <h1>每日一签</h1>
        <p>择一法起课 · 观今日之象</p>
        <div class="dd-ornament" aria-hidden="true"><span></span><span></span><span></span></div>
    </div>

    @if(count($methods) === 0)
        <div class="dd-empty">
            <i class="fa fa-hourglass-half"></i>
            <p>暂时还没有开放的玩法</p>
            <p>请稍后再来</p>
        </div>
    @else
        <div class="dd-grid">
            @foreach($methods as $method)
                @php
                    $q = $quotaMap[$method->method_key] ?? [];
                    $freeLeft = (int) ($q['free_left'] ?? 0);
                    $needLogin = (bool) ($q['need_login'] ?? false);
                    $pointCost = (int) ($q['point_cost'] ?? 0);
                @endphp
                <a class="dd-method-card" href="{{ cmspro_dailydivine_url('method/' . $method->method_key) }}">
                    <div class="dd-method-icon">
                        <i class="fa {{ $method->icon ?: 'fa-magic' }}" aria-hidden="true"></i>
                    </div>
                    <div class="dd-method-name">{{ $method->name }}</div>
                    <div class="dd-method-sub">{{ $method->subtitle }}</div>
                    <div class="dd-method-meta {{ $freeLeft > 0 ? '' : 'is-empty' }}">
                        @if($freeLeft > 0)
                            今日余 {{ $freeLeft }} 次
                        @elseif($needLogin)
                            登录可续签
                        @else
                            续签 {{ $pointCost }} 积分
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <div class="dd-quota-line dd-quota-note">
        每日每法各有免费一签，超出可登录后以积分续签
    </div>
@endsection
