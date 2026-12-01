<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .dd-settings .layui-tab-content { padding-bottom: 70px; }
        .dd-settings .layui-form-label { width: 80px; white-space: nowrap; }
        .dd-settings .layui-input-block { margin-left: 110px; }
        .dd-settings .layui-input-inline { margin-left: 110px; }
        .dd-bottom-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 52px;
            line-height: 52px;
            background: #fff;
            border-top: 1px solid #e6e6e6;
            text-align: right;
            padding-right: 15px;
            z-index: 100;
        }
        .dd-bottom-bar .layui-btn { margin-left: 5px; }

        /* 色调风格卡片 */
        .dd-tone-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            max-width: 620px;
            margin: 6px 0 10px;
        }
        .dd-tone-card {
            position: relative;
            display: block;
            padding: 12px 14px 11px;
            border: 1px solid #e4e4e4;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
            transition: border-color .2s ease, background-color .2s ease;
        }
        .dd-tone-card:hover { border-color: #c8c8c8; }
        .dd-tone-card.is-on {
            border-color: #5fb878;
            background: #f7fcf9;
        }
        .dd-tone-card input {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }
        /* 兼容 layui 自动渲染的单选框，卡片自身承担选中态 */
        .dd-tone-card .layui-form-radio { display: none; }
        .dd-tone-swatches { display: flex; gap: 6px; margin-bottom: 8px; }
        .dd-tone-chip {
            width: 18px;
            height: 18px;
            border-radius: 3px;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .08);
        }
        .dd-tone-name {
            display: block;
            font-size: 14px;
            color: #333;
            letter-spacing: .04em;
        }
        .dd-tone-desc {
            display: block;
            margin-top: 3px;
            font-size: 12px;
            color: #999;
            line-height: 1.5;
        }
        .dd-tone-flag {
            display: none;
            position: absolute;
            top: 10px;
            right: 12px;
            font-size: 12px;
            color: #5fb878;
        }
        .dd-tone-card.is-on .dd-tone-flag { display: block; }
        .dd-tone-tip {
            color: #999;
            font-size: 12px;
            line-height: 1.8;
        }
        /* 自定义色调面板 */
        .dd-tone-card-custom { grid-column: span 2; }
        .dd-tone-custom {
            display: none;
            max-width: 620px;
            margin: 2px 0 12px;
            padding: 14px 14px 6px;
            border: 1px dashed #dcdcdc;
            border-radius: 4px;
            background: #fcfcfc;
        }
        .dd-tone-custom .layui-form-item { margin-bottom: 8px; }
        .dd-tone-custom .layui-form-label {
            width: 56px;
            padding: 9px 0 0;
            text-align: left;
        }
        .dd-tone-custom .layui-input-inline { width: 150px; margin-left: 56px; }
        .dd-tone-custom .layui-form-mid { margin-left: 8px; }
        .dd-color-field { display: flex; align-items: center; gap: 6px; }
        .dd-color-field .layui-input { flex: 1; min-width: 0; }
        .dd-color-pick {
            width: 38px;
            height: 38px;
            padding: 2px;
            border: 1px solid #dcdcdc;
            border-radius: 2px;
            background: #fff;
            cursor: pointer;
            flex: none;
        }
        .dd-color-pick::-webkit-color-swatch-wrapper { padding: 1px; }
        .dd-color-pick::-webkit-color-swatch { border: 0; border-radius: 1px; }
        .dd-tone-preview {
            margin: 2px 0 10px;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: #0e151c;
            color: #e9e3d5;
            transition: background-color .2s ease, border-color .2s ease, color .2s ease;
        }
        .dd-tone-preview-mark {
            display: block;
            font-size: 16px;
            letter-spacing: .2em;
        }
        .dd-tone-preview-sub {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            letter-spacing: .08em;
            opacity: .85;
        }
        .dd-tone-warn {
            display: none;
            margin: 0 0 8px;
            font-size: 12px;
            color: #d9534f;
        }
        @media (max-width: 640px) {
            .dd-tone-grid { grid-template-columns: 1fr; }
            .dd-tone-card-custom { grid-column: span 1; }
        }

        /* 依赖应用 */
        .dd-dependency {
            max-width: 780px;
            margin: 6px 0 10px;
            padding: 18px 20px;
            border: 1px solid #e4e4e4;
            border-radius: 6px;
            background: #fff;
        }
        .dd-dep-head {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 6px;
        }
        .dd-dep-name {
            font-size: 15px;
            color: #333;
            font-weight: 600;
            letter-spacing: .04em;
        }
        .dd-dep-id {
            font-size: 12px;
            color: #999;
            font-family: Consolas, monospace;
        }
        .dd-dep-badge {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 12px;
            line-height: 18px;
        }
        .dd-dep-badge.is-on { color: #1e9f61; background: #eaf8f0; }
        .dd-dep-badge.is-off { color: #c0392b; background: #fdecea; }
        .dd-dep-badge.is-warn { color: #b7791f; background: #fdf6e3; }
        .dd-dep-desc {
            margin: 0 0 14px;
            font-size: 13px;
            line-height: 1.8;
            color: #666;
        }
        .dd-dep-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }
        .dd-dep-item {
            padding: 12px 14px;
            border: 1px solid #eee;
            border-radius: 4px;
            background: #fafafa;
        }
        .dd-dep-item-label {
            display: block;
            font-size: 12px;
            color: #888;
            margin-bottom: 5px;
        }
        .dd-dep-item-value {
            display: block;
            font-size: 13px;
            color: #333;
            line-height: 1.6;
        }
        .dd-dep-item-note {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            color: #999;
            line-height: 1.6;
        }
        .dd-dep-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .dd-dep-hint { font-size: 12px; color: #999; line-height: 1.7; }
        @media (max-width: 900px) {
            .dd-dep-grid { grid-template-columns: 1fr; }
        }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
@php
    $s = $settings ?? [];
    $val = function (string $key, string $default = '') use ($s) {
        return array_key_exists($key, $s) ? $s[$key] : $default;
    };
    $sso = $sso ?? [];
    $ssoInstalled = (bool) ($sso['installed'] ?? false);
    $ssoEnabled = (bool) ($sso['enabled'] ?? false);
    $ssoPhoneEnabled = (bool) ($sso['phoneEnabled'] ?? false);
    $ssoEmailEnabled = (bool) ($sso['emailEnabled'] ?? false);
    $ssoSmsReady = (bool) ($sso['smsReady'] ?? false);
    $ssoMailConfigured = (bool) ($sso['mailConfigured'] ?? false);
@endphp
<div class="pear-container dd-settings">
    <div class="layui-card">
        <div class="layui-tab layui-tab-brief" lay-filter="dd-setting-tabs">
            <ul class="layui-tab-title">
                <li class="layui-this">基础设置</li>
                <li>额度与积分</li>
                <li>展示与分页</li>
                <li>色调风格</li>
                <li>依赖应用</li>
            </ul>
            <div class="layui-tab-content">

                <div class="layui-tab-item layui-show">
                    <div class="layui-form" lay-filter="dd-form-basic" autocomplete="off">
                        <div class="layui-form-item">
                            <label class="layui-form-label">站点标题</label>
                            <div class="layui-input-block">
                                <input type="text" name="site_title" value="{{ $val('site_title', '每日一签') }}" class="layui-input" maxlength="50" autocomplete="off" placeholder="显示在前台顶栏与首页">
                            </div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">首签固定</label>
                            <div class="layui-input-block">
                                <select name="daily_fixed_result">
                                    <option value="1" @if($val('daily_fixed_result', '1') === '1') selected @endif>开启（当天首次结果固定，重复进入不变）</option>
                                    <option value="0" @if($val('daily_fixed_result', '1') === '0') selected @endif>关闭（每次起课都随机）</option>
                                </select>
                            </div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">记录游客</label>
                            <div class="layui-input-block">
                                <select name="record_guest">
                                    <option value="1" @if($val('record_guest', '1') === '1') selected @endif>记录（用于统计与访客历史）</option>
                                    <option value="0" @if($val('record_guest', '1') === '0') selected @endif>不记录</option>
                                </select>
                            </div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-basic">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-basic" data-permission="cmspro.dailydivine.setting.manage">保存基础设置</button>
                        </div>
                    </div>
                </div>

                <div class="layui-tab-item">
                    <div class="layui-form" lay-filter="dd-form-quota" autocomplete="off">
                        @php
                            $pointTypes = $pointTypes ?? [];
                            $pointsInstalled = $pointsInstalled ?? false;
                            $pointsEnabled = $pointsEnabled ?? false;
                            $currentTypeId = (string) $val('point_type_id', '1');
                            $typeIds = array_map(function ($type) { return (string) $type['id']; }, $pointTypes);
                            $hasCurrentType = in_array($currentTypeId, $typeIds, true);
                        @endphp
                        <div class="layui-form-item">
                            <label class="layui-form-label">免费次数</label>
                            <div class="layui-input-inline">
                                <input type="number" name="daily_free_limit" value="{{ $val('daily_free_limit', '1') }}" min="0" max="100" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">每种玩法每日免费起课次数，0 表示全部按积分</div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">续签积分</label>
                            <div class="layui-input-inline">
                                <input type="number" name="extra_point_cost" value="{{ $val('extra_point_cost', '10') }}" min="0" max="10000" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">超出免费次数后每次起课扣除的积分</div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">积分类型</label>
                            <div class="layui-input-inline">
                                @if($pointsInstalled && count($pointTypes))
                                    <select name="point_type_id" lay-filter="dd-point-type">
                                        @foreach($pointTypes as $type)
                                            <option value="{{ $type['id'] }}" @if((string) $type['id'] === $currentTypeId) selected @endif>{{ $type['name'] }}（{{ $type['unit'] }}）@if(!$type['enabled']) · 已停用@endif</option>
                                        @endforeach
                                        @if(!$hasCurrentType)
                                            <option value="{{ $currentTypeId }}" selected>{{ $currentTypeId }}（未找到对应类型）</option>
                                        @endif
                                    </select>
                                @else
                                    <input type="text" class="layui-input layui-disabled" disabled value="{{ $pointsInstalled ? '暂无积分类型' : '未安装积分应用' }}">
                                @endif
                            </div>
                            <div class="layui-form-mid layui-word-aux">
                                @if(!$pointsInstalled)
                                    积分应用未安装，续签不会扣积分；安装并启用积分应用后，这里会自动列出可用类型。
                                @elseif(!$pointsEnabled)
                                    积分应用已安装但未启用，续签扣积分暂不可用；启用后本设置才会生效。
                                @elseif(!count($pointTypes))
                                    积分应用暂无积分类型，请先到积分应用后台创建类型。
                                @else
                                    续签时按所选类型扣除积分，建议只选启用中的类型。
                                @endif
                            </div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-quota">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-quota" data-permission="cmspro.dailydivine.setting.manage">保存额度设置</button>
                        </div>
                    </div>
                </div>

                <div class="layui-tab-item">
                    <div class="layui-form" lay-filter="dd-form-display" autocomplete="off">
                        <div class="layui-form-item">
                            <label class="layui-form-label">每页条数</label>
                            <div class="layui-input-inline">
                                <input type="number" name="page_size" value="{{ $val('page_size', '15') }}" min="1" max="100" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">后台列表与前端历史默认分页，建议 10-50</div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-display">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-display" data-permission="cmspro.dailydivine.setting.manage">保存分页设置</button>
                        </div>
                    </div>
                </div>

                <div class="layui-tab-item">
                    <div class="layui-form" lay-filter="dd-form-tone" autocomplete="off">
                        <div class="layui-form-item" style="margin-bottom: 6px;">
                            <label class="layui-form-label">色调风格</label>
                            <div class="layui-input-block">
                                @php
                                    $customTheme = $customTheme ?? ['ink' => '#0e151c', 'gold' => '#c8a45c', 'paper' => '#e9e3d5'];
                                @endphp
                                <div class="dd-tone-grid">
                                    @foreach($themes as $key => $tone)
                                        <label class="dd-tone-card {{ $currentTheme === $key ? 'is-on' : '' }}" data-dd-tone="{{ $key }}">
                                            <input type="radio" name="theme" value="{{ $key }}" lay-ignore @if($currentTheme === $key) checked @endif>
                                            <span class="dd-tone-flag">已选</span>
                                            <span class="dd-tone-swatches">
                                                @foreach($tone['colors'] as $color)
                                                    <span class="dd-tone-chip" style="background: {{ $color }};"></span>
                                                @endforeach
                                            </span>
                                            <span class="dd-tone-name">{{ $tone['name'] }}</span>
                                            <span class="dd-tone-desc">{{ $tone['desc'] }}</span>
                                        </label>
                                    @endforeach
                                    <label class="dd-tone-card dd-tone-card-custom {{ $currentTheme === 'custom' ? 'is-on' : '' }}" data-dd-tone="custom">
                                        <input type="radio" name="theme" value="custom" lay-ignore @if($currentTheme === 'custom') checked @endif>
                                        <span class="dd-tone-flag">已选</span>
                                        <span class="dd-tone-swatches" data-dd-custom-swatches>
                                            <span class="dd-tone-chip" data-swatch="ink" style="background: {{ $customTheme['ink'] }};"></span>
                                            <span class="dd-tone-chip" data-swatch="gold" style="background: {{ $customTheme['gold'] }};"></span>
                                            <span class="dd-tone-chip" data-swatch="paper" style="background: {{ $customTheme['paper'] }};"></span>
                                        </span>
                                        <span class="dd-tone-name">自定义</span>
                                        <span class="dd-tone-desc">自选底色、主色与文字色，下方实时预览</span>
                                    </label>
                                </div>

                                <div class="dd-tone-custom" id="dd-tone-custom">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">底色</label>
                                        <div class="layui-input-inline">
                                            <div class="dd-color-field">
                                                <input type="text" id="dd-custom-ink" name="theme_custom_ink" value="{{ $customTheme['ink'] }}" class="layui-input" maxlength="7" autocomplete="off" placeholder="#0e151c">
                                                <input type="color" class="dd-color-pick" data-color-for="ink" value="{{ $customTheme['ink'] }}" aria-label="选择底色">
                                            </div>
                                        </div>
                                        <div class="layui-form-mid layui-word-aux">页面背景，深底配浅字、浅底配深字</div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">主色</label>
                                        <div class="layui-input-inline">
                                            <div class="dd-color-field">
                                                <input type="text" id="dd-custom-gold" name="theme_custom_gold" value="{{ $customTheme['gold'] }}" class="layui-input" maxlength="7" autocomplete="off" placeholder="#c8a45c">
                                                <input type="color" class="dd-color-pick" data-color-for="gold" value="{{ $customTheme['gold'] }}" aria-label="选择主色">
                                            </div>
                                        </div>
                                        <div class="layui-form-mid layui-word-aux">用于标题、描边、图标与选中态</div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">文字色</label>
                                        <div class="layui-input-inline">
                                            <div class="dd-color-field">
                                                <input type="text" id="dd-custom-paper" name="theme_custom_paper" value="{{ $customTheme['paper'] }}" class="layui-input" maxlength="7" autocomplete="off" placeholder="#e9e3d5">
                                                <input type="color" class="dd-color-pick" data-color-for="paper" value="{{ $customTheme['paper'] }}" aria-label="选择文字色">
                                            </div>
                                        </div>
                                        <div class="layui-form-mid layui-word-aux">正文与标题颜色，需与底色保持对比</div>
                                    </div>
                                    <div class="dd-tone-preview" id="dd-tone-preview" style="background: {{ $customTheme['ink'] }}; border-color: {{ $customTheme['gold'] }}; color: {{ $customTheme['paper'] }};">
                                        <span class="dd-tone-preview-mark">每日一签</span>
                                        <span class="dd-tone-preview-sub">心有所问，签有所应</span>
                                    </div>
                                    <div class="dd-tone-warn" id="dd-tone-warn">底色与文字色对比度偏低，阅读会比较吃力</div>
                                </div>

                                <p class="dd-tone-tip">只影响每日一签前台页面（首页、起课页、我的签运）的配色与纸感纹理，不改动后台。保存后刷新前台即可看到效果。</p>
                            </div>
                        </div>

                        <div class="dd-bottom-bar">
                            <button type="button" class="layui-btn layui-btn-primary" data-dd-reset="dd-form-tone">重置</button>
                            <button class="layui-btn" lay-submit lay-filter="dd-save-tone" data-permission="cmspro.dailydivine.setting.manage">保存色调风格</button>
                        </div>
                    </div>
                </div>

                <div class="layui-tab-item">
                    <div class="dd-dependency">
                        <div class="dd-dep-head">
                            <span class="dd-dep-name">统一登录</span>
                            <span class="dd-dep-id">cmspro.sso · app/Apps/CmsproSso</span>
                            @if(!$ssoInstalled)
                                <span class="dd-dep-badge is-off">未安装</span>
                            @elseif(!$ssoEnabled)
                                <span class="dd-dep-badge is-warn">已安装 · 未启用</span>
                            @else
                                <span class="dd-dep-badge is-on">已启用</span>
                            @endif
                        </div>
                        <p class="dd-dep-desc">
                            每日一签前台注册页的<strong>手机验证码</strong>与<strong>邮箱验证码</strong>统一由「统一登录」应用发送并校验，本应用不再保存任何短信或邮件服务商凭证。
                        </p>

                        <div class="dd-dep-grid">
                            <div class="dd-dep-item">
                                <span class="dd-dep-item-label">手机验证码服务</span>
                                <span class="dd-dep-item-value">
                                    @if($ssoPhoneEnabled)
                                        <span class="dd-dep-badge is-on">已开启</span>
                                    @else
                                        <span class="dd-dep-badge is-off">未开启</span>
                                    @endif
                                </span>
                                <span class="dd-dep-item-note">
                                    @if(!$ssoPhoneEnabled)
                                        请到统一登录后台开启「手机验证码登录」
                                    @elseif(!$ssoSmsReady)
                                        短信发送通道尚未就绪，请检查短信模板标识
                                    @else
                                        短信通道已就绪，可用于注册验证
                                    @endif
                                </span>
                            </div>
                            <div class="dd-dep-item">
                                <span class="dd-dep-item-label">邮箱验证码服务</span>
                                <span class="dd-dep-item-value">
                                    @if($ssoEmailEnabled)
                                        <span class="dd-dep-badge is-on">已开启</span>
                                    @else
                                        <span class="dd-dep-badge is-off">未开启</span>
                                    @endif
                                </span>
                                <span class="dd-dep-item-note">
                                    @if(!$ssoEmailEnabled)
                                        请到统一登录后台开启「邮箱验证码登录」
                                    @elseif(!$ssoMailConfigured)
                                        系统邮件尚未配置，验证码可能发送失败
                                    @else
                                        邮件通道已就绪，可用于注册验证
                                    @endif
                                </span>
                            </div>
                            <div class="dd-dep-item">
                                <span class="dd-dep-item-label">注册页使用方式</span>
                                <span class="dd-dep-item-value">手机注册（默认） / 邮箱注册</span>
                                <span class="dd-dep-item-note">验证码发送与校验全部走统一登录 API</span>
                            </div>
                        </div>

                        <div class="dd-dep-actions">
                            @if($ssoInstalled)
                                <a class="layui-btn layui-btn-normal" href="{{ url('/admin/cmspro/sso/setting') }}">前往统一登录设置</a>
                            @else
                                <span class="dd-dep-hint">请先在应用商店安装并启用「统一登录」应用，注册页的验证码功能才可使用。</span>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@include('cmspro.dailydivine::Admin.partials.common')
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery', 'element'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery, element = layui.element;
    ddAdminAjaxSetup($);
    form.render();
    element.render('tab', 'dd-setting-tabs');

    var INT_FIELDS = ['daily_free_limit', 'extra_point_cost', 'point_type_id', 'page_size'];
    var HEX_RE = /^#[0-9a-fA-F]{6}$/;

    function saveField(field) {
        INT_FIELDS.forEach(function (key) {
            if (field[key] !== undefined) {
                field[key] = parseInt(field[key] || '0', 10) || 0;
            }
        });
        ['daily_fixed_result', 'record_guest'].forEach(function (key) {
            if (field[key] !== undefined) {
                field[key] = parseInt(field[key], 10);
            }
        });

        var load = layer.load(2);
        $.ajax({ url: '/api/admin/cmspro/dailydivine/settings/save', type: 'POST',
            contentType: 'application/json', data: JSON.stringify(field),
            success: function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
            },
            error: function (xhr) { ddAdminError(layer, xhr); },
            complete: function () { layer.close(load); }
        });
    }

    form.on('submit(dd-save-basic)', function (data) { saveField(data.field); return false; });
    form.on('submit(dd-save-quota)', function (data) { saveField(data.field); return false; });
    form.on('submit(dd-save-display)', function (data) { saveField(data.field); return false; });
    form.on('submit(dd-save-tone)', function (data) {
        var theme = $('input[name=theme]:checked').val() || 'ink';
        data.field.theme = theme;

        if (theme === 'custom') {
            var valid = true;
            ['ink', 'gold', 'paper'].forEach(function (key) {
                var input = $('#dd-custom-' + key);
                var value = $.trim(input.val() || '').toLowerCase();
                if (!HEX_RE.test(value)) {
                    valid = false;
                    return;
                }
                input.val(value);
                CUSTOM_COLORS[key] = value;
                data.field['theme_custom_' + key] = value;
            });
            if (!valid) {
                layer.msg('颜色需为 #RRGGBB 格式', { icon: 2 });
                return false;
            }
            paintCustom();
        } else {
            ['ink', 'gold', 'paper'].forEach(function (key) {
                delete data.field['theme_custom_' + key];
            });
        }

        saveField(data.field);
        return false;
    });

    // 色调风格：卡片选中态与 radios 同步
    var TONE_INIT = $('[data-dd-tone].is-on').data('dd-tone') || 'ink';
    var CUSTOM_INIT = {
        ink: '{{ $customTheme['ink'] }}',
        gold: '{{ $customTheme['gold'] }}',
        paper: '{{ $customTheme['paper'] }}'
    };
    var CUSTOM_COLORS = $.extend({}, CUSTOM_INIT);

    function hexRgb(hex) {
        return [
            parseInt(hex.substr(1, 2), 16),
            parseInt(hex.substr(3, 2), 16),
            parseInt(hex.substr(5, 2), 16)
        ];
    }
    function mixHex(a, b, weight) {
        var ca = hexRgb(a), cb = hexRgb(b), out = '#';
        for (var i = 0; i < 3; i++) {
            var v = Math.round(ca[i] + (cb[i] - ca[i]) * weight);
            out += (v < 16 ? '0' : '') + v.toString(16);
        }
        return out;
    }
    function luma(hex) {
        var rgb = hexRgb(hex).map(function (c) {
            var v = c / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    }
    function contrast(a, b) {
        var la = luma(a), lb = luma(b);
        return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
    }

    function paintCustom() {
        var preview = $('#dd-tone-preview');
        preview.css({ backgroundColor: CUSTOM_COLORS.ink, borderColor: CUSTOM_COLORS.gold });
        preview.find('.dd-tone-preview-mark').css('color', CUSTOM_COLORS.paper);
        preview.find('.dd-tone-preview-sub').css('color', mixHex(CUSTOM_COLORS.paper, CUSTOM_COLORS.ink, 0.35));
        $('[data-dd-custom-swatches] [data-swatch="ink"]').css('backgroundColor', CUSTOM_COLORS.ink);
        $('[data-dd-custom-swatches] [data-swatch="gold"]').css('backgroundColor', CUSTOM_COLORS.gold);
        $('[data-dd-custom-swatches] [data-swatch="paper"]').css('backgroundColor', CUSTOM_COLORS.paper);
        $('#dd-tone-warn').toggle(contrast(CUSTOM_COLORS.ink, CUSTOM_COLORS.paper) < 3);
    }

    function syncTone() {
        var current = $('input[name=theme]:checked').val() || 'ink';
        $('[data-dd-tone]').each(function () {
            var node = $(this);
            node.toggleClass('is-on', node.data('dd-tone') === current);
        });
        $('#dd-tone-custom').toggle(current === 'custom');
    }
    $(document).on('click', '[data-dd-tone]', function () {
        var key = $(this).data('dd-tone');
        $('input[name=theme][value="' + key + '"]').prop('checked', true);
        syncTone();
    });

    // 自定义取色：原生取色器与十六进制手输双向同步
    ['ink', 'gold', 'paper'].forEach(function (key) {
        var text = $('#dd-custom-' + key);
        var pick = $('[data-color-for="' + key + '"]');

        pick.on('input change', function () {
            var value = ($(this).val() || '').toLowerCase();
            if (!HEX_RE.test(value)) { return; }
            CUSTOM_COLORS[key] = value;
            text.val(value);
            paintCustom();
        });

        text.on('input change', function () {
            var value = $.trim($(this).val() || '').toLowerCase();
            if (!HEX_RE.test(value)) { return; }
            CUSTOM_COLORS[key] = value;
            pick.val(value);
            paintCustom();
        });
    });

    syncTone();
    paintCustom();

    // 记录初始值，供各 Tab 重置
    $('.dd-settings .layui-form').each(function () {
        $(this).find('input, select').each(function () {
            $(this).data('init', $(this).val());
        });
    });

    // 重置当前 Tab 的字段为初始值
    $('[data-dd-reset]').on('click', function () {
        var panel = $(this).closest('.layui-form');
        panel.find('input, select').each(function () {
            var node = $(this);
            if (node.attr('type') === 'checkbox' || node.attr('type') === 'radio') { return; }
            node.val(node.data('init'));
        });
        if (panel.attr('lay-filter') === 'dd-form-tone') {
            $('input[name=theme][value="' + TONE_INIT + '"]').prop('checked', true);
            ['ink', 'gold', 'paper'].forEach(function (key) {
                $('#dd-custom-' + key).val(CUSTOM_INIT[key]);
                $('[data-color-for="' + key + '"]').val(CUSTOM_INIT[key]);
                CUSTOM_COLORS[key] = CUSTOM_INIT[key];
            });
            paintCustom();
            syncTone();
        }
        form.render(null, panel.attr('lay-filter'));
    });
});
</script>
</body>
</html>
