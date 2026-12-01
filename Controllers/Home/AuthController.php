<?php

namespace App\Apps\CmsproDailydivine\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Services\LoginSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 前台登录 / 注册页（应用独立页面，认证走框架公开 API）
 */
class AuthController extends Controller
{
    /**
     * 登录页
     */
    public function login(Request $request, LoginSecurityService $loginSecurity)
    {
        if (Auth::guard('web')->check()) {
            return redirect($this->redirectTarget($request));
        }

        return view('cmspro.dailydivine::Home.login', $loginSecurity->issueCaptcha($request, 'user') + [
            'redirect' => $this->redirectTarget($request),
        ]);
    }

    /**
     * 注册页
     */
    public function register(Request $request)
    {
        if (Auth::guard('web')->check()) {
            return redirect($this->redirectTarget($request));
        }

        return view('cmspro.dailydivine::Home.register', [
            'mailConfigured' => mail_configured(),
            'sso' => cmspro_dailydivine_sso_context(),
            'redirect' => $this->redirectTarget($request),
        ]);
    }

    /**
     * 修改密码页（应用独立页面，提交走本应用 API）
     */
    public function password(Request $request)
    {
        if (! Auth::guard('web')->check()) {
            return redirect(cmspro_dailydivine_url('login') . '?redirect=' . urlencode(cmspro_dailydivine_url('password')));
        }

        return view('cmspro.dailydivine::Home.password');
    }

    /**
     * 解析回跳地址，仅允许站内相对路径，避免开放重定向
     */
    protected function redirectTarget(Request $request): string
    {
        $target = (string) $request->query('redirect', '');

        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return cmspro_dailydivine_url('me');
        }

        return $target;
    }
}
