<?php

namespace App\Apps\CmsproDailydivine\Controllers\Admin;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Record;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 后台 · 抽签记录
 */
class RecordController extends Controller
{
    public function index(Request $request)
    {
        return view('cmspro.dailydivine::Admin.records.index', [
            'methods' => Method::orderBy('sort')->orderBy('id')->get(),
            'methodKey' => (string) $request->input('method_key', ''),
        ]);
    }

    public function apiIndex(Request $request)
    {
        $perPage = max(1, min((int) $request->input('per_page', $request->input('limit', 15)), 100));
        $query = Record::query();

        if ($request->filled('method_key')) {
            $query->where('method_key', (string) $request->input('method_key'));
        }
        if ($request->filled('date')) {
            $query->where('draw_date', (string) $request->input('date'));
        }
        if ($request->filled('identity')) {
            $identity = (string) $request->input('identity');
            if (ctype_digit($identity)) {
                $query->where('user_id', (int) $identity);
            } else {
                $query->where('visitor_id', $identity);
            }
        }

        $paginator = $query->orderByDesc('id')->paginate($perPage);
        $methodNames = Method::pluck('name', 'method_key')->all();

        $items = array_map(function (Record $record) use ($methodNames) {
            $result = (array) $record->result;

            return [
                'id' => $record->id,
                'user_id' => $record->user_id,
                'visitor_id' => $record->visitor_id,
                'method_key' => $record->method_key,
                'method_name' => $methodNames[$record->method_key] ?? $record->method_key,
                'title' => (string) ($result['title'] ?? ''),
                'level' => (string) ($result['level'] ?? ''),
                'is_free' => (int) $record->is_free,
                'point_cost' => (int) $record->point_cost,
                'ip' => $record->ip,
                'draw_date' => (string) $record->draw_date,
                'create_time' => $record->create_time?->format('Y-m-d H:i:s'),
            ];
        }, $paginator->items());

        return response()->json([
            'code' => 0,
            'msg' => 'success',
            'count' => $paginator->total(),
            'data' => $items,
        ]);
    }
}
