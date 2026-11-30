<?php

namespace App\Apps\CmsproDailydivine\Controllers\HomeApi;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Services\DrawService;
use App\Apps\CmsproDailydivine\Services\VisitorResolver;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * 前台公开 API（H5 与小程序通用）
 *
 * 身份解析：登录用户取 web guard，游客取 visitor 标识。
 */
class DivineApiController extends Controller
{
    public function __construct(
        protected DrawService $drawService,
        protected VisitorResolver $visitors,
    ) {}

    /**
     * 玩法列表（含今日额度）
     */
    public function methods(Request $request)
    {
        [$userId, $visitorId] = $this->identity($request);

        $items = Method::enabled()->orderBy('sort')->orderBy('id')->get()->map(function (Method $method) use ($userId, $visitorId) {
            $quota = $this->drawService->quota($method, $userId, $visitorId);

            return [
                'method_key' => $method->method_key,
                'name' => $method->name,
                'subtitle' => $method->subtitle,
                'icon' => $method->icon,
                'description' => $method->description,
                'intro' => $method->intro,
                'quota' => $quota,
                'url' => cmspro_dailydivine_url('method/' . $method->method_key),
            ];
        })->values()->all();

        return response()->json(ApiResponse::success(['methods' => $items]));
    }

    /**
     * 单玩法额度
     */
    public function quota(Request $request, string $key)
    {
        [$userId, $visitorId] = $this->identity($request);
        $method = Method::where('method_key', $key)->where('status', 1)->first();
        if ($method === null) {
            return response()->json(ApiResponse::error(40401, '玩法不存在或已停用'));
        }

        return response()->json(ApiResponse::success([
            'method_key' => $method->method_key,
            'quota' => $this->drawService->quota($method, $userId, $visitorId),
        ]));
    }

    /**
     * 执行起课
     */
    public function draw(Request $request)
    {
        $data = $request->validate([
            'method_key' => ['required', 'string', 'max:40'],
            'numbers' => ['nullable', 'array', 'max:3'],
            'numbers.*' => ['nullable', 'integer', 'min:1', 'max:999'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'day' => ['nullable', 'integer', 'min:1', 'max:30'],
            'branch' => ['nullable', 'integer', 'min:1', 'max:12'],
            'count' => ['nullable', 'integer', 'in:1,3'],
            'no' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        [$userId, $visitorId] = $this->identity($request);
        $method = Method::where('method_key', $data['method_key'])->where('status', 1)->first();
        if ($method === null) {
            return response()->json(ApiResponse::error(40401, '玩法不存在或已停用'));
        }

        $input = array_intersect_key($data, array_flip(['numbers', 'month', 'day', 'branch', 'count', 'no']));

        try {
            $outcome = $this->drawService->draw($method, $userId, $visitorId, (string) $request->ip(), $input);
        } catch (RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(ApiResponse::error(50001, '起课失败，请稍后再试'));
        }

        return response()->json(ApiResponse::success([
            'record_id' => $outcome['record']->id,
            'result' => $outcome['result'],
            'is_free' => $outcome['is_free'],
            'point_cost' => $outcome['point_cost'],
            'replayed' => $outcome['replayed'] ?? false,
            'quota' => $outcome['quota'],
        ]));
    }

    /**
     * 回看某次结果（仅本人可见）
     */
    public function result(Request $request, $id)
    {
        [$userId, $visitorId] = $this->identity($request);
        $record = Record::find((int) $id);
        if ($record === null) {
            return response()->json(ApiResponse::error(40402, '记录不存在'));
        }

        if ($userId > 0) {
            if ((int) $record->user_id !== $userId) {
                return response()->json(ApiResponse::error(40301, '无权查看该记录'));
            }
        } elseif ((int) $record->user_id !== 0 || $record->visitor_id !== $visitorId) {
            return response()->json(ApiResponse::error(40301, '无权查看该记录'));
        }

        return response()->json(ApiResponse::success([
            'record_id' => $record->id,
            'method_key' => $record->method_key,
            'created_at' => $record->create_time?->format('Y-m-d H:i:s'),
            'result' => $record->result,
        ]));
    }

    /**
     * 我的签运（分页）
     */
    public function history(Request $request)
    {
        [$userId, $visitorId] = $this->identity($request);
        $perPage = max(1, min((int) $request->input('per_page', cmspro_dailydivine_config('page_size', 15)), 50));

        $query = Record::query();
        if ($userId > 0) {
            $query->where('user_id', $userId);
        } else {
            $query->where('user_id', 0)->where('visitor_id', $visitorId);
        }

        $paginator = $query->orderByDesc('id')->paginate($perPage);
        $items = array_map(function (Record $record) {
            $result = (array) $record->result;

            return [
                'id' => $record->id,
                'method_key' => $record->method_key,
                'title' => (string) ($result['title'] ?? ''),
                'subtitle' => (string) ($result['subtitle'] ?? ''),
                'level' => (string) ($result['level'] ?? ''),
                'is_free' => (int) $record->is_free,
                'created_at' => $record->create_time?->format('Y-m-d H:i:s'),
            ];
        }, $paginator->items());

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'items' => $items,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
            'timestamp' => time(),
        ]);
    }

    /**
     * 解析身份：登录用户 + 访客标识
     */
    protected function identity(Request $request): array
    {
        return [(int) Auth::guard('web')->id(), $this->visitors->resolve($request)];
    }
}
