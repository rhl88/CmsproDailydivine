<?php

namespace App\Apps\CmsproDailydivine\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * 强制 JSON 响应中间件
 *
 * 让 requests 的 expectsJson() 恒为真，使校验失败统一返回 422 JSON，
 * 避免无 Accept 头的 fetch 请求被 302 重定向。
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
