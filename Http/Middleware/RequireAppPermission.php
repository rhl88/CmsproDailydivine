<?php

namespace App\Apps\CmsproDailydivine\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 应用级权限校验中间件
 *
 * 框架的 permission:admin 中间件按 URI 推导 admin.{资源}.{动作} 权限码，
 * 本应用权限码为 cmspro.dailydivine.* 体系，推导结果在 admin_permissions 中不存在会被直接放行，
 * 因此后台 JSON 接口必须显式挂载本中间件做兜底校验（F50/I28）。
 *
 * 用法：->middleware(RequireAppPermission::class . ':cmspro.dailydivine.method.manage')
 */
class RequireAppPermission
{
    public function handle(Request $request, Closure $next, string $code): Response
    {
        $user = $request->user('admin');

        if ($user === null) {
            return response()->json(ApiResponse::error(40003, '登录已过期，请重新登录'), 401);
        }

        if (! $user->hasPermission($code)) {
            return response()->json(ApiResponse::error(40101, '无访问权限'), 403);
        }

        return $next($request);
    }
}
