@extends('cmspro.dailydivine::Home.layouts.app')

@section('content')
    @php
        $branches = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'];
        $nowBranch = (int) floor(((now()->hour + 1) % 24) / 2) + 1;
        $freeLeft = (int) ($quota['free_left'] ?? 0);
        $needLoginQuota = (bool) ($quota['need_login'] ?? false);
        $pointCost = (int) ($quota['point_cost'] ?? 0);
        $quotaHtml = $freeLeft > 0
            ? '今日免费余 <strong>' . $freeLeft . '</strong> 次 / 共 ' . (int) ($quota['free_limit'] ?? 0) . ' 次'
            : ($needLoginQuota
                ? '今日免费次数已用完，<strong>登录后可续签</strong>'
                : '今日免费次数已用完，续签消耗 <strong>' . $pointCost . '</strong> 积分');
    @endphp

    <div class="dd-method-head">
        <div class="dd-mi"><i class="fa {{ $method->icon ?: 'fa-magic' }}" aria-hidden="true"></i></div>
        <h2>{{ $method->name }}</h2>
        <p class="dd-intro">{{ $method->intro ?: $method->description }}</p>
    </div>

    <div class="dd-form-card">
        <form id="dd-form" autocomplete="off">
            @switch($method->method_key)
                @case('number')
                    <div class="dd-field">
                        <label>心中默念所问之事，随口报三个数（1 - 999）</label>
                        <div class="dd-row">
                            <input class="dd-input" type="number" name="numbers[]" min="1" max="999" inputmode="numeric" placeholder="第一个数" required>
                            <input class="dd-input" type="number" name="numbers[]" min="1" max="999" inputmode="numeric" placeholder="第二个数" required>
                            <input class="dd-input" type="number" name="numbers[]" min="1" max="999" inputmode="numeric" placeholder="第三个数" required>
                        </div>
                    </div>
                    <div class="dd-quota-line">前两数定上下卦，第三数定动爻</div>
                    @break

                @case('qian')
                    <div class="dd-field">
                        <label>签号（可选，留空则随机抽取）</label>
                        <input class="dd-input" type="number" name="no" min="1" max="200" inputmode="numeric" placeholder="如 28，留空随机">
                    </div>
                    @break

                @case('liuren')
                    <div class="dd-field">
                        <label>所问之事发生在（或所问之应期）农历月、日、时辰</label>
                        <div class="dd-row">
                            <select class="dd-select" name="month">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" @selected($m === (int) now()->month)>{{ $m }} 月</option>
                                @endfor
                            </select>
                            <select class="dd-select" name="day">
                                @for($d = 1; $d <= 30; $d++)
                                    <option value="{{ $d }}" @selected($d === (int) now()->day)>{{ $d }} 日</option>
                                @endfor
                            </select>
                            <select class="dd-select" name="branch">
                                @for($b = 1; $b <= 12; $b++)
                                    <option value="{{ $b }}" @selected($b === $nowBranch)>{{ $branches[$b - 1] }}时</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="dd-quota-line">自大安起月，落宫起日，再落宫起时</div>
                    @break

                @case('meihua')
                    <div class="dd-field">
                        <label>起卦方式</label>
                        <div class="dd-segment" id="dd-meihua-seg">
                            <button type="button" class="is-active" data-show="dd-mh-time" data-hide="dd-mh-number">时间起卦</button>
                            <button type="button" data-show="dd-mh-number" data-hide="dd-mh-time">数字起卦</button>
                        </div>
                    </div>

                    <div class="dd-mh-time">
                        <div class="dd-field">
                            <label>起卦时间（月 / 日 / 时辰）</label>
                            <div class="dd-row">
                                <select class="dd-select" name="month">
                                    @for($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" @selected($m === (int) now()->month)>{{ $m }} 月</option>
                                    @endfor
                                </select>
                                <select class="dd-select" name="day">
                                    @for($d = 1; $d <= 30; $d++)
                                        <option value="{{ $d }}" @selected($d === (int) now()->day)>{{ $d }} 日</option>
                                    @endfor
                                </select>
                                <select class="dd-select" name="branch">
                                    @for($b = 1; $b <= 12; $b++)
                                        <option value="{{ $b }}" @selected($b === $nowBranch)>{{ $branches[$b - 1] }}时</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="dd-mh-number" style="display:none">
                        <div class="dd-field">
                            <label>报两个数（1 - 999）</label>
                            <div class="dd-row">
                                <input class="dd-input" type="number" name="numbers[]" min="1" max="999" inputmode="numeric" placeholder="第一个数" disabled>
                                <input class="dd-input" type="number" name="numbers[]" min="1" max="999" inputmode="numeric" placeholder="第二个数" disabled>
                            </div>
                        </div>
                    </div>
                    @break

                @case('liuyao')
                    <div class="dd-quota-line" style="margin-bottom:14px">
                        静心默念所问之事，三枚铜钱摇六次，自下而上成卦
                    </div>
                    @break

                @case('beijiao')
                    <input type="hidden" name="count" value="1">
                    <div class="dd-field">
                        <label>掷数</label>
                        <div class="dd-segment">
                            <button type="button" class="is-active" data-set="count" data-value="1">一掷定允否</button>
                            <button type="button" data-set="count" data-value="3">三掷看连断</button>
                        </div>
                    </div>
                    @break

                @case('tarot')
                    <input type="hidden" name="count" value="1">
                    <div class="dd-field">
                        <label>牌阵</label>
                        <div class="dd-segment">
                            <button type="button" class="is-active" data-set="count" data-value="1">单张牌</button>
                            <button type="button" data-set="count" data-value="3">三张牌 · 过去现在未来</button>
                        </div>
                    </div>
                    @break

                @default
                    <div class="dd-quota-line" style="margin-bottom:14px">
                        静心默念所问之事，点下方起课
                    </div>
            @endswitch

            <button class="dd-btn" type="submit" data-dd-submit data-label="起 课" style="margin-top:6px">起 课</button>
        </form>
    </div>

    <div class="dd-quota-line" data-dd-quota data-can-draw="{{ ($quota['can_draw'] ?? false) ? '1' : '0' }}">
        {!! $quotaHtml !!}
    </div>

    <div class="dd-loading" id="dd-loading">
        <div class="dd-lamp"></div>
        <p>正在起课…</p>
    </div>

    <div class="dd-result" id="dd-result"></div>

    @if($needLoginQuota)
        <div style="text-align:center;margin-top:16px">
            <a class="dd-btn dd-btn-ghost" href="{{ url('/login') }}">登录后继续</a>
        </div>
    @endif
@endsection
