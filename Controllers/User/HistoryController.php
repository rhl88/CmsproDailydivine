<?php

namespace App\Apps\CmsproDailydivine\Controllers\User;

use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Services\VisitorResolver;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 用户中心 · 我的签运
 *
 * 与前台「我的签运」同口径（按 user_id / visitor_id 隔离），
 * 视图落在 Views/User，保持三端目录齐备。
 */
class HistoryController extends Controller
{
    public function __construct(protected VisitorResolver $visitors) {}

    public function index(Request $request)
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

        return view('cmspro.dailydivine::User.history', [
            'records' => $query->orderByDesc('id')->paginate($perPage),
            'siteTitle' => (string) cmspro_dailydivine_config('site_title', '每日一签'),
            'needLogin' => $userId <= 0,
        ]);
    }
}
