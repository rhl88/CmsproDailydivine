<?php

namespace App\Apps\CmsproDailydivine\Controllers\Admin;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Text;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * 后台 · 签文库管理
 */
class TextController extends Controller
{
    public function index(Request $request)
    {
        return view('cmspro.dailydivine::Admin.texts.index', [
            'methodKey' => (string) $request->input('method_key', ''),
            'methods' => Method::orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $text = $id > 0 ? Text::find($id) : null;

        return view('cmspro.dailydivine::Admin.texts.form', [
            'id' => $id,
            'text' => $text,
            'methods' => Method::orderBy('sort')->orderBy('id')->get(),
            'presetMethodKey' => (string) $request->input('method_key', ''),
        ]);
    }

    public function edit($id)
    {
        $text = Text::find((int) $id);
        if ($text === null) {
            abort(404, '签文不存在');
        }

        return view('cmspro.dailydivine::Admin.texts.form', [
            'id' => (int) $id,
            'text' => $text,
            'methods' => Method::orderBy('sort')->orderBy('id')->get(),
            'presetMethodKey' => $text->method_key,
        ]);
    }

    public function apiIndex(Request $request)
    {
        $perPage = max(1, min((int) $request->input('per_page', $request->input('limit', 15)), 100));
        $query = Text::query();

        if ($request->filled('method_key')) {
            $query->where('method_key', (string) $request->input('method_key'));
        }
        if ($request->filled('keyword')) {
            $keyword = (string) $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', '%' . $keyword . '%')
                    ->orWhere('code', 'like', '%' . $keyword . '%')
                    ->orWhere('content', 'like', '%' . $keyword . '%');
            });
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $paginator = $query->orderBy('method_key')->orderBy('sort')->orderBy('id')->paginate($perPage);
        $methodNames = Method::pluck('name', 'method_key')->all();
        $paginator->through(function (Text $text) use ($methodNames) {
            $arr = $text->toArray();
            $arr['method_name'] = $methodNames[$text->method_key] ?? $text->method_key;
            $arr['status_name'] = $text->status === 1 ? '启用' : '禁用';

            return $arr;
        });

        return ApiResponse::paginate($paginator);
    }

    public function show($id)
    {
        $text = Text::find((int) $id);
        if ($text === null) {
            return ApiResponse::error(40401, '签文不存在');
        }

        return ApiResponse::success($text->toArray());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules());
        if ($validator->fails()) {
            return ApiResponse::error(40001, (string) $validator->errors()->first());
        }
        $data = $this->normalize($validator->validated());

        $exists = Text::where('method_key', $data['method_key'])->where('code', $data['code'])->exists();
        if ($exists) {
            return ApiResponse::error(40002, '同一玩法下签文编号已存在');
        }

        $text = Text::create($data);

        return ApiResponse::success(['id' => $text->id], '创建成功');
    }

    public function update(Request $request, $id)
    {
        $text = Text::find((int) $id);
        if ($text === null) {
            return ApiResponse::error(40401, '签文不存在');
        }

        $validator = Validator::make($request->all(), $this->rules());
        if ($validator->fails()) {
            return ApiResponse::error(40001, (string) $validator->errors()->first());
        }
        $data = $this->normalize($validator->validated());

        $exists = Text::where('method_key', $data['method_key'])
            ->where('code', $data['code'])
            ->where('id', '<>', $text->id)
            ->exists();
        if ($exists) {
            return ApiResponse::error(40002, '同一玩法下签文编号已存在');
        }

        $text->update($data);

        return ApiResponse::success(null, '保存成功');
    }

    public function destroy($id)
    {
        $text = Text::find((int) $id);
        if ($text === null) {
            return ApiResponse::error(40401, '签文不存在');
        }

        $text->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(Request $request, $id)
    {
        $text = Text::find((int) $id);
        if ($text === null) {
            return ApiResponse::error(40401, '签文不存在');
        }

        $validator = Validator::make($request->all(), [
            'status' => ['required', 'integer', 'in:0,1'],
        ]);
        if ($validator->fails()) {
            return ApiResponse::error(40001, (string) $validator->errors()->first());
        }

        $text->status = (int) $request->input('status') === 1 ? 1 : 0;
        $text->save();

        return ApiResponse::success(null, '状态已更新');
    }

    /**
     * 字段校验规则
     */
    protected function rules(): array
    {
        return [
            'method_key' => ['required', 'string', 'max:40', Rule::in(Method::pluck('method_key')->all())],
            'code' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:150'],
            'level' => ['nullable', 'string', 'max:30'],
            'content' => ['nullable', 'string'],
            'detail' => ['nullable', 'string'],
            'extra_text' => ['nullable', 'string'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ];
    }

    /**
     * 空值规范化并解析扩展数据（F29）
     */
    protected function normalize(array $data): array
    {
        $extra = null;
        if (! empty($data['extra_text'])) {
            $decoded = json_decode((string) $data['extra_text'], true);
            $extra = is_array($decoded) ? $decoded : null;
        }

        return [
            'method_key' => $data['method_key'],
            'code' => $data['code'],
            'title' => $data['title'],
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'level' => (string) ($data['level'] ?? ''),
            'content' => (string) ($data['content'] ?? ''),
            'detail' => (string) ($data['detail'] ?? ''),
            'extra' => $extra,
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? 1),
        ];
    }
}
