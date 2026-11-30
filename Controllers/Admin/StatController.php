<?php

namespace App\Apps\CmsproDailydivine\Controllers\Admin;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Record;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * 后台 · 每日统计
 *
 * 一次聚合查询出日期 × 玩法的次数分布，避免逐日逐玩法查询。
 */
class StatController extends Controller
{
    public function index()
    {
        return view('cmspro.dailydivine::Admin.stats.index', [
            'methods' => Method::orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function apiIndex(Request $request)
    {
        $perPage = max(1, min((int) $request->input('per_page', $request->input('limit', 15)), 100));
        $page = max(1, (int) $request->input('page', 1));

        $query = Record::query()
            ->selectRaw('draw_date, method_key, count(*) as total, sum(is_free) as free_count, sum(case when is_free = 0 then 1 else 0 end) as paid_count, coalesce(sum(point_cost), 0) as point_total')
            ->groupBy('draw_date', 'method_key');

        if ($request->filled('method_key')) {
            $query->where('method_key', (string) $request->input('method_key'));
        }
        if ($request->filled('date')) {
            $query->where('draw_date', (string) $request->input('date'));
        }

        $rows = $query->orderByDesc('draw_date')->orderBy('method_key')->get();
        $total = $rows->count();
        $items = $rows->slice(($page - 1) * $perPage, $perPage)->values();

        $methodNames = Method::pluck('name', 'method_key')->all();
        $data = $items->map(function ($row) use ($methodNames) {
            return [
                'draw_date' => (string) $row->draw_date,
                'method_key' => (string) $row->method_key,
                'method_name' => $methodNames[$row->method_key] ?? $row->method_key,
                'total' => (int) $row->total,
                'free_count' => (int) $row->free_count,
                'paid_count' => (int) $row->paid_count,
                'point_total' => (int) $row->point_total,
            ];
        })->all();

        $paginator = new LengthAwarePaginator($data, $total, $perPage, $page, [
            'path' => $request->url(),
        ]);

        return ApiResponse::paginate($paginator);
    }
}
