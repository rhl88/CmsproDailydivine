<?php

namespace App\Apps\CmsproDailydivine\Controllers\HomeApi;

use App\Apps\CmsproSso\Controllers\HomeApi\AuthController as SsoAuthController;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * 前台注册接口
 *
 * 邮箱、手机验证码的发送与校验统一交给「统一登录」（cmspro.sso）：
 * - 验证码发送：前端直接调用 /api/cmspro/sso/auth/{phone|email}/code
 * - 验证码校验并建号：本控制器调用统一登录的手机/邮箱验证码登录接口，
 *   新账号创建并登录后，再把用户填写的密码写入账号。
 */
class AuthController extends Controller
{
    /**
     * 手机验证码注册（手机号 + 验证码 + 密码）
     */
    public function registerByPhone(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^1\d{10}$/',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:6|max:20',
        ], [
            'phone.required' => '请输入手机号',
            'phone.regex' => '手机号格式不正确',
            'code.required' => '请输入手机验证码',
            'code.size' => '手机验证码必须是 6 位',
            'password.required' => '请输入密码',
            'password.min' => '密码至少 6 位',
            'password.max' => '密码最多 20 位',
        ]);

        if (User::where('phone', $validated['phone'])->exists()) {
            return ApiResponse::error(40001, '该手机号已注册，请直接登录');
        }

        return $this->registerWithSso($request, 'phone', $validated['password']);
    }

    /**
     * 邮箱验证码注册（邮箱 + 验证码 + 密码）
     */
    public function registerByEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:100',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:6|max:20',
        ], [
            'email.required' => '请输入邮箱',
            'email.email' => '邮箱格式不正确',
            'code.required' => '请输入邮箱验证码',
            'code.size' => '邮箱验证码必须是 6 位',
            'password.required' => '请输入密码',
            'password.min' => '密码至少 6 位',
            'password.max' => '密码最多 20 位',
        ]);

        $email = strtolower(trim($validated['email']));
        if (User::where('email', $email)->exists()) {
            return ApiResponse::error(40001, '该邮箱已注册，请直接登录');
        }

        // 统一登录内部按小写邮箱校验验证码，这里同步归一化后再交给它
        $request->merge(['email' => $email]);

        return $this->registerWithSso($request, 'email', $validated['password']);
    }

    /**
     * 修改当前登录账号密码（原密码校验 + 新密码确认）
     */
    public function changePassword(Request $request)
    {
        $user = Auth::guard('web')->user();
        if ($user === null) {
            return response()->json(ApiResponse::error(40003, '请先登录'), 401);
        }

        $validated = $request->validate([
            'old_password' => 'required|string|max:100',
            'password' => 'required|string|min:6|max:20|confirmed',
        ], [
            'old_password.required' => '请输入原密码',
            'password.required' => '请输入新密码',
            'password.min' => '密码至少 6 位',
            'password.max' => '密码最多 20 位',
            'password.confirmed' => '两次输入的新密码不一致',
        ]);

        if (! Hash::check($validated['old_password'], $user->password)) {
            return ApiResponse::error(40001, '原密码错误');
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        return ApiResponse::success(null, '密码修改成功');
    }

    /**
     * 调用统一登录验证验证码并创建账号，再写入密码
     */
    protected function registerWithSso(Request $request, string $channel, string $password)
    {
        $sso = cmspro_dailydivine_sso_context();

        if (! $sso['installed'] || ! $sso['enabled']) {
            return ApiResponse::error(40001, '统一登录应用未安装或未启用，暂时无法注册');
        }

        if ($channel === 'phone' && ! $sso['phoneEnabled']) {
            return ApiResponse::error(40001, '统一登录未开启手机验证码登录，请先在统一登录后台开启');
        }

        if ($channel === 'email' && ! $sso['emailEnabled']) {
            return ApiResponse::error(40001, '统一登录未开启邮箱验证码登录，请先在统一登录后台开启');
        }

        if (! class_exists(SsoAuthController::class)) {
            return ApiResponse::error(40001, '统一登录应用代码不可用，请检查应用安装状态');
        }

        try {
            $ssoAuth = app(SsoAuthController::class);
            $response = $channel === 'phone'
                ? $ssoAuth->phoneLogin($request)
                : $ssoAuth->emailLogin($request);
        } catch (\Throwable $e) {
            return ApiResponse::error(40001, '注册失败：' . $e->getMessage());
        }

        $payload = $response->getData(true);
        if (($payload['code'] ?? -1) !== 0) {
            return response()->json($payload, $response->getStatusCode());
        }

        $user = Auth::guard('web')->user();
        if ($user === null) {
            return ApiResponse::error(40001, '账号创建成功但登录态未建立，请重新登录');
        }

        $user->password = Hash::make($password);
        $user->save();

        return ApiResponse::success($user->fresh()->load('group'), '注册成功');
    }
}
