<?php

if (! function_exists('cmspro_dailydivine_config')) {
    /**
     * 读取每日一签配置项（优先数据库 config_items，回退到 Config 默认值）
     *
     * @param string $key     配置项 name（不含前缀）
     * @param mixed  $default 默认值
     * @return mixed
     */
    function cmspro_dailydivine_config(string $key, mixed $default = null): mixed
    {
        $cacheKey = 'cmspro_dailydivine:config:' . $key;

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () use ($key, $default) {
            try {
                $value = \App\Models\ConfigItem::where('code', 'app_cmspro_dailydivine_' . $key)->value('value');
                if ($value !== null && $value !== '') {
                    return $value;
                }
            } catch (\Throwable $e) {
                // 安装前或数据库不可用时静默降级到配置文件
            }

            return config('apps.cmspro.dailydivine.' . $key, $default);
        });
    }
}

if (! function_exists('cmspro_dailydivine_forget_config_cache')) {
    /**
     * 清除每日一签配置缓存
     *
     * @param array<int,string> $keys 配置键名列表；为空则清理全部已知配置
     */
    function cmspro_dailydivine_forget_config_cache(array $keys = []): void
    {
        if ($keys === []) {
            $keys = [
                'site_title', 'daily_free_limit', 'extra_point_cost', 'point_type_id',
                'daily_fixed_result', 'record_guest', 'page_size', 'theme',
                'theme_custom_ink', 'theme_custom_gold', 'theme_custom_paper',
            ];
        }
        foreach ($keys as $key) {
            \Illuminate\Support\Facades\Cache::forget('cmspro_dailydivine:config:' . $key);
        }
    }
}

if (! function_exists('cmspro_dailydivine_url')) {
    /**
     * 生成每日一签前台 URL
     */
    function cmspro_dailydivine_url(string $path = ''): string
    {
        $prefix = '/cmspro/dailydivine';

        return $prefix . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}

if (! function_exists('cmspro_dailydivine_asset')) {
    /**
     * 生成带版本参数的静态资源 URL
     *
     * 以源文件修改时间作为版本号，避免升级后浏览器沿用旧缓存。
     *
     * @param string $relative 相对 Assets/ 的路径，如 css/app.css
     */
    function cmspro_dailydivine_asset(string $relative): string
    {
        static $versions = [];

        $relative = ltrim($relative, '/');

        if (! isset($versions[$relative])) {
            $source = base_path('app/Apps/CmsproDailydivine/Assets/' . $relative);
            $mtime = is_file($source) ? (int) filemtime($source) : 0;
            $versions[$relative] = (string) ($mtime > 0 ? $mtime : '1');
        }

        return asset('apps/cmspro.dailydivine/' . $relative) . '?v=' . $versions[$relative];
    }
}

if (! function_exists('cmspro_dailydivine_app_enabled')) {
    /**
     * 判断指定应用是否已安装且启用
     */
    function cmspro_dailydivine_app_enabled(string $appId): bool
    {
        try {
            return \App\Models\AppModel::where('app_id', $appId)
                ->where('status', \App\Enums\AppStatus::ENABLED)
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('cmspro_dailydivine_norm_hex')) {
    /**
     * 归一化十六进制颜色（#RRGGBB），非法值回退默认色
     */
    function cmspro_dailydivine_norm_hex(mixed $value, string $fallback): string
    {
        $hex = trim((string) $value);
        $hex = '#' . ltrim($hex, '#');

        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : $fallback;
    }
}

if (! function_exists('cmspro_dailydivine_hex_rgb')) {
    /**
     * 十六进制颜色转 [r, g, b]
     *
     * @return array{0:int,1:int,2:int}
     */
    function cmspro_dailydivine_hex_rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }
}

if (! function_exists('cmspro_dailydivine_mix_hex')) {
    /**
     * 按权重混合两色（$weight 为第二色占比，0~1）
     */
    function cmspro_dailydivine_mix_hex(string $a, string $b, float $weight): string
    {
        $weight = max(0.0, min(1.0, $weight));
        [$r1, $g1, $b1] = cmspro_dailydivine_hex_rgb($a);
        [$r2, $g2, $b2] = cmspro_dailydivine_hex_rgb($b);

        return sprintf(
            '#%02x%02x%02x',
            (int) round($r1 + ($r2 - $r1) * $weight),
            (int) round($g1 + ($g2 - $g1) * $weight),
            (int) round($b1 + ($b2 - $b1) * $weight)
        );
    }
}

if (! function_exists('cmspro_dailydivine_hex_luma')) {
    /**
     * 相对亮度（用于判断底色深浅，0~1）
     */
    function cmspro_dailydivine_hex_luma(string $hex): float
    {
        $channels = array_map(function (int $c): float {
            $v = $c / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, cmspro_dailydivine_hex_rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}

if (! function_exists('cmspro_dailydivine_custom_theme')) {
    /**
     * 读取自定义色调的三个基础色（非法值回退默认墨金）
     *
     * @return array{ink:string,gold:string,paper:string}
     */
    function cmspro_dailydivine_custom_theme(): array
    {
        return [
            'ink' => cmspro_dailydivine_norm_hex(cmspro_dailydivine_config('theme_custom_ink', '#0e151c'), '#0e151c'),
            'gold' => cmspro_dailydivine_norm_hex(cmspro_dailydivine_config('theme_custom_gold', '#c8a45c'), '#c8a45c'),
            'paper' => cmspro_dailydivine_norm_hex(cmspro_dailydivine_config('theme_custom_paper', '#e9e3d5'), '#e9e3d5'),
        ];
    }
}

if (! function_exists('cmspro_dailydivine_custom_theme_palette')) {
    /**
     * 由自定义三色推导完整 CSS 变量并生成内联样式
     *
     * 推导规则：深底向白提亮得到卡片层，浅底向白提亮得到更高层；
     * 描边取主色的深浅变体，副色向底色靠拢降低对比度。
     *
     * @return array{style:string,is_light:bool,colors:array{ink:string,gold:string,paper:string}}
     */
    function cmspro_dailydivine_custom_theme_palette(): array
    {
        $colors = cmspro_dailydivine_custom_theme();
        $ink = $colors['ink'];
        $gold = $colors['gold'];
        $paper = $colors['paper'];

        $isLight = cmspro_dailydivine_hex_luma($ink) > 0.5;

        $ink2 = $isLight
            ? cmspro_dailydivine_mix_hex($ink, '#ffffff', 0.55)
            : cmspro_dailydivine_mix_hex($ink, '#ffffff', 0.08);
        $ink3 = $isLight
            ? cmspro_dailydivine_mix_hex($ink, '#000000', 0.06)
            : cmspro_dailydivine_mix_hex($ink, '#ffffff', 0.16);

        $paperDim = cmspro_dailydivine_mix_hex($paper, $ink, 0.45);
        $goldSoft = $isLight
            ? cmspro_dailydivine_mix_hex($gold, '#000000', 0.25)
            : cmspro_dailydivine_mix_hex($gold, '#ffffff', 0.3);
        $strokeA = $isLight
            ? cmspro_dailydivine_mix_hex($gold, '#000000', 0.18)
            : cmspro_dailydivine_mix_hex($gold, '#ffffff', 0.55);
        $strokeB = $isLight
            ? cmspro_dailydivine_mix_hex($gold, '#000000', 0.62)
            : cmspro_dailydivine_mix_hex($gold, '#000000', 0.35);
        $jade = cmspro_dailydivine_mix_hex($gold, '#7ba88e', 0.55);

        [$inkR, $inkG, $inkB] = cmspro_dailydivine_hex_rgb($ink);
        [$goldR, $goldG, $goldB] = cmspro_dailydivine_hex_rgb($gold);
        [$softR, $softG, $softB] = cmspro_dailydivine_hex_rgb($goldSoft);
        [$jadeR, $jadeG, $jadeB] = cmspro_dailydivine_hex_rgb($jade);

        $declarations = [
            '--ink' => $ink,
            '--ink-2' => $ink2,
            '--ink-3' => $ink3,
            '--ink-rgb' => "{$inkR}, {$inkG}, {$inkB}",
            '--gold' => $gold,
            '--gold-soft' => $goldSoft,
            '--gold-rgb' => "{$goldR}, {$goldG}, {$goldB}",
            '--gold-soft-rgb' => "{$softR}, {$softG}, {$softB}",
            '--paper' => $paper,
            '--paper-dim' => $paperDim,
            '--jade' => $jade,
            '--jade-rgb' => "{$jadeR}, {$jadeG}, {$jadeB}",
            '--line' => "rgba({$goldR}, {$goldG}, {$goldB}, .26)",
            '--stroke-a' => $strokeA,
            '--stroke-b' => $strokeB,
        ];

        $style = [];
        foreach ($declarations as $name => $value) {
            $style[] = $name . ':' . $value;
        }

        return [
            'style' => implode(';', $style),
            'is_light' => $isLight,
            'colors' => $colors,
        ];
    }
}

if (! function_exists('cmspro_dailydivine_sso_context')) {
    /**
     * 统一登录（CmsproSso）依赖状态
     *
     * 本应用前台注册的邮箱、手机验证码由统一登录应用提供，
     * 这里集中读取安装/启用状态与两个验证码登录开关，供注册页与后台设置页复用。
     *
     * @return array{installed:bool,enabled:bool,phoneEnabled:bool,emailEnabled:bool,smsReady:bool,mailConfigured:bool}
     */
    function cmspro_dailydivine_sso_context(): array
    {
        $context = [
            'installed' => false,
            'enabled' => false,
            'phoneEnabled' => false,
            'emailEnabled' => false,
            'smsReady' => false,
            'mailConfigured' => false,
        ];

        try {
            $context['installed'] = \App\Models\AppModel::where('app_id', 'cmspro.sso')->exists();
        } catch (\Throwable $e) {
            // 应用表不可用时按未安装处理
        }

        $context['enabled'] = cmspro_dailydivine_app_enabled('cmspro.sso');

        try {
            $phoneEnabled = \App\Models\ConfigItem::where('code', 'app_cmspro_sso_phone_login_enabled')->value('value');
            $emailEnabled = \App\Models\ConfigItem::where('code', 'app_cmspro_sso_email_login_enabled')->value('value');
            $context['phoneEnabled'] = $context['enabled'] && (string) $phoneEnabled === '1';
            $context['emailEnabled'] = $context['enabled'] && (string) $emailEnabled === '1';
        } catch (\Throwable $e) {
            // 配置表不可用时按未启用处理
        }

        if (function_exists('mail_configured')) {
            try {
                $context['mailConfigured'] = (bool) mail_configured();
            } catch (\Throwable $e) {
                $context['mailConfigured'] = false;
            }
        }

        if ($context['enabled'] && class_exists(\App\Apps\CmsproSso\Services\SmsService::class)) {
            try {
                $context['smsReady'] = (bool) app(\App\Apps\CmsproSso\Services\SmsService::class)->isConfigured();
            } catch (\Throwable $e) {
                $context['smsReady'] = false;
            }
        }

        return $context;
    }
}
