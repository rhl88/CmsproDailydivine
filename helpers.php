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
