<?php

namespace App\Apps\CmsproDailydivine\Controllers\Admin;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * 后台 · 玩法管理
 */
class MethodController extends Controller
{
    /**
     * 算法支持的八种玩法标识
     */
    public const KNOWN_KEYS = ['zhouyi', 'number', 'qian', 'liuren', 'meihua', 'liuyao', 'beijiao', 'tarot'];

    public function index()
    {
        return view('cmspro.dailydivine::Admin.methods.index');
    }

    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $method = $id > 0 ? Method::find($id) : null;

        return view('cmspro.dailydivine::Admin.methods.form', [
            'id' => $id,
            'method' => $method,
        ]);
    }

    public function edit($id)
    {
        $method = Method::find((int) $id);
        if ($method === null) {
            abort(404, '玩法不存在');
        }

        return view('cmspro.dailydivine::Admin.methods.form', [
            'id' => (int) $id,
            'method' => $method,
        ]);
    }

    public function apiIndex(Request $request)
    {
        $perPage = max(1, min((int) $request->input('per_page', $request->input('limit', 15)), 100));
        $query = Method::query();

        if ($request->filled('keyword')) {
            $keyword = (string) $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')
                    ->orWhere('method_key', 'like', '%' . $keyword . '%');
            });
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $paginator = $query->orderBy('sort')->orderBy('id')->paginate($perPage);
        $items = array_map(function (Method $method) {
            $arr = $method->toArray();
            $arr['status_name'] = $method->status === Method::STATUS_ENABLED ? '启用' : '禁用';

            return $arr;
        }, $paginator->items());

        return response()->json([
            'code' => 0,
            'msg' => 'success',
            'count' => $paginator->total(),
            'data' => $items,
        ]);
    }

    public function show($id)
    {
        $method = Method::find((int) $id);
        if ($method === null) {
            return ApiResponse::error(40401, '玩法不存在');
        }

        return ApiResponse::success($method->toArray());
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request, null);
        $method = Method::create($data);

        return ApiResponse::success(['id' => $method->id], '创建成功');
    }

    public function update(Request $request, $id)
    {
        $method = Method::find((int) $id);
        if ($method === null) {
            return ApiResponse::error(40401, '玩法不存在');
        }

        $method->update($this->validateData($request, $method));

        return ApiResponse::success(null, '保存成功');
    }

    public function destroy($id)
    {
        $method = Method::find((int) $id);
        if ($method === null) {
            return ApiResponse::error(40401, '玩法不存在');
        }

        $method->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(Request $request, $id)
    {
        $method = Method::find((int) $id);
        if ($method === null) {
            return ApiResponse::error(40401, '玩法不存在');
        }

        $method->status = (int) $request->input('status', 0) === 1 ? 1 : 0;
        $method->save();

        return ApiResponse::success(null, '状态已更新');
    }

    /**
     * 字段校验（method_key 创建后不可修改）
     */
    protected function validateData(Request $request, ?Method $method): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:50'],
            'subtitle' => ['nullable', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'intro' => ['nullable', 'string'],
            'daily_free_limit' => ['nullable', 'integer', 'min:0', 'max:100'],
            'point_cost' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ];

        if ($method === null) {
            $rules['method_key'] = ['required', 'string', 'max:40', Rule::in(self::KNOWN_KEYS)];
        }

        $data = $request->validate($rules);

        return array_merge($data, [
            'daily_free_limit' => (int) ($data['daily_free_limit'] ?? 0),
            'point_cost' => (int) ($data['point_cost'] ?? 0),
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? 1),
        ]);
    }
}
