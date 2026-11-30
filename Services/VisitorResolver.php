<?php

namespace App\Apps\CmsproDailydivine\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * 访客标识解析
 *
 * 免登录场景下用 cookie 固化 visitor_id，保证限次与历史在同设备连续；
 * 小程序场景可由 X-Visitor-Id 请求头透传。cookie 缺失时按 UA + IP + 日期派生兜底。
 */
class VisitorResolver
{
    public const COOKIE = 'dailydivine_visitor';

    private const PATTERN = '/^[A-Za-z0-9_-]{8,64}$/';

    /**
     * 只读解析（不写 cookie）
     */
    public function resolve(Request $request): string
    {
        $visitor = (string) $request->header('X-Visitor-Id', '');
        if ($visitor === '') {
            $visitor = (string) $request->cookie(self::COOKIE, '');
        }
        if ($visitor !== '' && preg_match(self::PATTERN, $visitor)) {
            return $visitor;
        }

        return 'v_' . substr(
            md5(($request->userAgent() ?? '') . '|' . ($request->ip() ?? '') . '|' . now()->toDateString()),
            0,
            20
        );
    }

    /**
     * 确保有稳定的访客标识（缺失则下发一年期 cookie 并返回新值）
     */
    public function ensure(Request $request): string
    {
        $visitor = (string) $request->cookie(self::COOKIE, '');
        if ($visitor !== '' && preg_match(self::PATTERN, $visitor)) {
            return $visitor;
        }

        $visitor = 'v_' . preg_replace('/[^a-z0-9]/', '', Str::uuid()->toString());
        Cookie::queue(Cookie::make(self::COOKIE, $visitor, 60 * 24 * 365, '/', null, false, true));

        return $visitor;
    }
}
