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
        $quotaMap = [];
        foreach ($methods as $method) {
            $quotaMap[$method->method_key] = $this->drawService->quota($method, $userId, $visitorId);
        }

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
}
