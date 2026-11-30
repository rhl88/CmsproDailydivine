<?php

namespace App\Apps\CmsproDailydivine\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

/**
 * 后台 · 应用设置
 *
 * 配置项存于框架 config_items（code 前缀 app_cmspro_dailydivine_），
 * 保存后清理应用配置缓存，确保前台立即生效。
 */
class SettingController extends Controller
{
    private const PREFIX = 'app_cmspro_dailydivine_';

    public function index()
    {
        return view('cmspro.dailydivine::Admin.settings.index', [
            'settings' => $this->readSettings(),
        ]);
    }

    public function getSettings()
    {
        return ApiResponse::success($this->readSettings());
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'site_title' => ['nullable', 'string', 'max:50'],
            'daily_free_limit' => ['nullable', 'integer', 'min:0', 'max:100'],
            'extra_point_cost' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'point_type_id' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'daily_fixed_result' => ['nullable', 'integer', 'in:0,1'],
            'record_guest' => ['nullable', 'integer', 'in:0,1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validator->fails()) {
            return ApiResponse::error(40001, (string) $validator->errors()->first());
        }

        $data = $validator->validated();
        foreach ($data as $name => $value) {
            ConfigItem::where('code', self::PREFIX . $name)->update(['value' => (string) $value]);
        }

        cmspro_dailydivine_forget_config_cache(array_keys($data));

        // 配置变更后刷新配置与路由缓存，确保立即生效（I38/P8）
        Artisan::call('config:clear');
        Artisan::call('route:clear');

        return ApiResponse::success(null, '设置已保存');
    }

    /**
     * 读取本应用全部配置项（name => value）
     */
    protected function readSettings(): array
    {
        $rows = ConfigItem::where('code', 'like', self::PREFIX . '%')->get();
        $out = [];
        foreach ($rows as $row) {
            $name = substr((string) $row->code, strlen(self::PREFIX));
            $out[$name] = (string) $row->value;
        }

        return $out;
    }
}
