<?php

namespace App\Apps\CmsproDailydivine\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AppModel;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    /**
     * 前台色调风格（后台设置页与前台 data-theme 共用同一套 key）
     */
    public const THEMES = [
        'ink' => [
            'name' => '墨金',
            'desc' => '墨底金纹，默认风格',
            'colors' => ['#0e151c', '#c8a45c', '#e9e3d5'],
        ],
        'celadon' => [
            'name' => '青瓷',
            'desc' => '青灰釉色，清冷含蓄',
            'colors' => ['#0d1615', '#a9bd9d', '#e4e7dc'],
        ],
        'paper' => [
            'name' => '宣纸',
            'desc' => '米纸墨字，留有纸感',
            'colors' => ['#efe7d6', '#9a7a3f', '#302b23'],
        ],
        'dusk' => [
            'name' => '暮蓝',
            'desc' => '暮色远山，冷调夜色',
            'colors' => ['#121924', '#c3aa78', '#dfe4e9'],
        ],
    ];

    public function index()
    {
        $settings = $this->readSettings();
        $current = (string) ($settings['theme'] ?? 'ink');
        [$pointsInstalled, $pointsEnabled, $pointTypes] = $this->pointsContext();
        $sso = cmspro_dailydivine_sso_context();

        return view('cmspro.dailydivine::Admin.settings.index', [
            'settings' => $settings,
            'themes' => self::THEMES,
            'currentTheme' => array_key_exists($current, self::THEMES) ? $current : 'ink',
            'customTheme' => cmspro_dailydivine_custom_theme(),
            'pointsInstalled' => $pointsInstalled,
            'pointsEnabled' => $pointsEnabled,
            'pointTypes' => $pointTypes,
            'sso' => $sso,
        ]);
    }

    /**
     * 积分应用与积分类型上下文
     *
     * - 安装状态读框架 apps 表；启用状态复用 cmspro_dailydivine_app_enabled()
     * - 类型列表直接读 app_points_types（积分应用未安装时表不存在，静默返回空列表）
     *
     * @return array{0: bool, 1: bool, 2: array<int, array{id:int,name:string,unit:string,enabled:bool}>}
     */
    protected function pointsContext(): array
    {
        $installed = false;
        $enabled = false;

        try {
            $installed = AppModel::where('app_id', 'points')->exists();
            $enabled = cmspro_dailydivine_app_enabled('points');
        } catch (\Throwable $e) {
            // 应用表不可用时按未安装处理
        }

        $types = [];
        if (Schema::hasTable('app_points_types')) {
            try {
                $rows = DB::table('app_points_types')
                    ->orderBy('sort')
                    ->orderBy('id')
                    ->get(['id', 'name', 'unit', 'status']);

                foreach ($rows as $row) {
                    $types[] = [
                        'id' => (int) $row->id,
                        'name' => (string) $row->name,
                        'unit' => (string) $row->unit,
                        'enabled' => (int) $row->status === 1,
                    ];
                }
            } catch (\Throwable $e) {
                $types = [];
            }
        }

        return [$installed, $enabled, $types];
    }

    public function getSettings()
    {
        return ApiResponse::success($this->readSettings());
    }

    public function update(Request $request)
    {
        $rules = [
            'site_title' => ['nullable', 'string', 'max:50'],
            'daily_free_limit' => ['nullable', 'integer', 'min:0', 'max:100'],
            'extra_point_cost' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'point_type_id' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'daily_fixed_result' => ['nullable', 'integer', 'in:0,1'],
            'record_guest' => ['nullable', 'integer', 'in:0,1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'theme' => ['nullable', 'string', 'in:ink,celadon,paper,dusk,custom'],
            'theme_custom_ink' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_custom_gold' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_custom_paper' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];

        // 积分应用已安装（类型表存在）时，所选类型必须真实存在；未安装则跳过该规则
        if (Schema::hasTable('app_points_types')) {
            $rules['point_type_id'][] = 'exists:app_points_types,id';
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ApiResponse::error(40001, (string) $validator->errors()->first());
        }

        $data = $validator->validated();

        if (($data['theme'] ?? null) === 'custom') {
            foreach (['ink', 'gold', 'paper'] as $key) {
                if (empty($data['theme_custom_' . $key])) {
                    return ApiResponse::error(40001, '自定义色调需要同时设置底色、主色和文字色');
                }
            }
        }
        foreach ($data as $name => $value) {
            $this->saveItem($name, (string) $value);
        }

        cmspro_dailydivine_forget_config_cache(array_keys($data));

        // 配置变更后刷新配置与路由缓存，确保立即生效（I38/P8）
        Artisan::call('config:clear');
        Artisan::call('route:clear');

        return ApiResponse::success(null, '设置已保存');
    }

    /**
     * 写入单个配置项；旧库缺少该行时按应用配置组补建，避免新配置静默失效
     */
    protected function saveItem(string $name, string $value): void
    {
        $code = self::PREFIX . $name;
        $item = ConfigItem::where('code', $code)->first();

        if (! $item) {
            $group = ConfigGroup::where('app_id', 'cmspro.dailydivine')->orderBy('id')->first();
            if (! $group) {
                return;
            }
            $item = ConfigItem::create([
                'group_id' => $group->id,
                'name' => $name,
                'code' => $code,
                'value' => $value,
                'type' => 'text',
                'tips' => '',
                'sort' => 0,
            ]);

            return;
        }

        $item->value = $value;
        $item->save();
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
