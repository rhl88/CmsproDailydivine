<?php

namespace App\Apps\CmsproDailydivine\Controllers\Home;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Services\DrawService;
use App\Apps\CmsproDailydivine\Services\VisitorResolver;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 前台 H5 页面控制器（免登录可用）
 */
class HomeController extends Controller
{
    public function __construct(
        protected DrawService $drawService,
        protected VisitorResolver $visitors,
    ) {}

    /**
     * 首页：八种玩法入口
     */
    public function index(Request $request)
    {
        $visitorId = $this->visitors->ensure($request);
        $userId = (int) Auth::guard('web')->id();

        $methods = Method::enabled()->orderBy('sort')->orderBy('id')->get();
        $quotaMap = $this->drawService->quotaMap($methods->all(), $userId, $visitorId);

        return view('cmspro.dailydivine::Home.index', [
            'methods' => $methods,
            'quotaMap' => $quotaMap,
            'siteTitle' => (string) cmspro_dailydivine_config('site_title', '每日一签'),
            'needLogin' => $userId <= 0,
        ]);
    }

    /**
     * 起课页
     */
    public function method(Request $request, string $key)
    {
        $visitorId = $this->visitors->ensure($request);
        $userId = (int) Auth::guard('web')->id();

        $method = Method::where('method_key', $key)->where('status', 1)->first();
        if ($method === null) {
            abort(404, '玩法不存在或已停用');
        }

        return view('cmspro.dailydivine::Home.method', [
            'method' => $method,
            'quota' => $this->drawService->quota($method, $userId, $visitorId),
            'siteTitle' => (string) cmspro_dailydivine_config('site_title', '每日一签'),
            'needLogin' => $userId <= 0,
        ]);
    }

    /**
     * 我的签运
     */
    public function history(Request $request)
    {
        $visitorId = $this->visitors->ensure($request);
        $userId = (int) Auth::guard('web')->id();
        $perPage = max(1, min((int) cmspro_dailydivine_config('page_size', 15), 50));

        $query = Record::query();
        if ($userId > 0) {
            $query->where('user_id', $userId);
        } else {
            $query->where('user_id', 0)->where('visitor_id', $visitorId);
        }

        $records = $query->orderByDesc('id')->paginate($perPage);

        return view('cmspro.dailydivine::Home.history', [
            'records' => $records,
            'siteTitle' => (string) cmspro_dailydivine_config('site_title', '每日一签'),
            'needLogin' => $userId <= 0,
        ]);
    }

    /**
     * 我的：当前账号信息（未登录跳转应用登录页）
     */
    public function me(Request $request)
    {
        $user = Auth::guard('web')->user();

        if ($user === null) {
            return redirect(cmspro_dailydivine_url('login') . '?redirect=' . urlencode(cmspro_dailydivine_url('me')));
        }

        $userId = (int) $user->id;
        $today = now()->toDateString();

        $stats = [
            'total' => Record::where('user_id', $userId)->where('status', 1)->count(),
            'today' => Record::where('user_id', $userId)->where('status', 1)->where('draw_date', $today)->count(),
        ];

        $avatar = trim((string) $user->avatar);
        $avatarUrl = null;
        if ($avatar !== '') {
            $avatarUrl = preg_match('#^https?://#i', $avatar) ? $avatar : asset(ltrim($avatar, '/'));
        }

        return view('cmspro.dailydivine::Home.me', [
            'user' => $user,
            'stats' => $stats,
            'avatarUrl' => $avatarUrl,
            'siteTitle' => (string) cmspro_dailydivine_config('site_title', '每日一签'),
        ]);
    }
}
