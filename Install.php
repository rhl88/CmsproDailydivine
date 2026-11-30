<?php

namespace App\Apps\CmsproDailydivine;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Text;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 每日一签 · 安装 / 卸载 / 升级脚本
 *
 * 遵循规范：迁移兜底（写 migrations 表去重）、配置三向同步、内置内容只补不覆盖、卸载可逆。
 */
class Install
{
    private const APP_ID = 'cmspro.dailydivine';

    private const LOG_TAG = '[cmspro.dailydivine][install] ';

    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->seedMethods();
        $this->seedTexts();
        $this->registerPointsChannels();
        Log::info(self::LOG_TAG . '安装完成');
    }

    public function uninstall(): void
    {
        $this->removePointsChannels();
        $this->removeConfigs();
        $this->rollbackMigrations();
        Log::info(self::LOG_TAG . '卸载完成');
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->seedMethods();
        $this->seedTexts();
        $this->registerPointsChannels();
        Log::info(self::LOG_TAG . "升级完成：{$fromVersion} → {$toVersion}");
    }

    /**
     * 执行本应用迁移（兜底）
     */
    protected function runMigrations(): void
    {
        $files = glob(__DIR__ . '/Migrations/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);
            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }
            $migration = require $file;
            if (! is_object($migration) || ! method_exists($migration, 'up')) {
                continue;
            }
            try {
                $migration->up();
                DB::table('migrations')->insert([
                    'migration' => $migrationName,
                    'batch' => (int) DB::table('migrations')->max('batch') + 1,
                ]);
            } catch (\Throwable $e) {
                Log::error(self::LOG_TAG . '迁移执行失败', [
                    'file' => basename($file), 'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * 回滚本应用迁移（逆序）
     */
    protected function rollbackMigrations(): void
    {
        $files = glob(__DIR__ . '/Migrations/*.php') ?: [];
        sort($files);

        foreach (array_reverse($files) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);
            if (! DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }
            $migration = require $file;
            if (! is_object($migration) || ! method_exists($migration, 'down')) {
                continue;
            }
            try {
                $migration->down();
                DB::table('migrations')->where('migration', $migrationName)->delete();
            } catch (\Throwable $e) {
                Log::error(self::LOG_TAG . '迁移回滚失败', [
                    'file' => basename($file), 'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * 配置三向同步（以 manifest.json 为基准，保留用户已设 value）
     */
    protected function seedDefaultConfigs(): void
    {
        $manifest = $this->readManifest();
        if ($manifest === null) {
            return;
        }

        $manifestCodes = [];
        foreach (($manifest['config_groups'] ?? []) as $groupIndex => $groupDef) {
            $group = ConfigGroup::updateOrCreate(
                ['code' => $this->buildCode((string) $groupDef['name'])],
                ['name' => (string) $groupDef['title'], 'app_id' => self::APP_ID, 'sort' => (int) $groupIndex, 'status' => 1]
            );
            foreach (($groupDef['items'] ?? []) as $index => $item) {
                $code = $this->buildCode((string) $item['name']);
                $manifestCodes[] = $code;
                $existing = ConfigItem::where('code', $code)->first();
                if ($existing !== null) {
                    $existing->update([
                        'group_id' => $group->id,
                        'name' => (string) $item['title'],
                        'type' => (string) ($item['type'] ?? 'text'),
                        'tips' => (string) ($item['tips'] ?? ''),
                        'sort' => (int) $index,
                        'status' => 1,
                    ]);
                } else {
                    ConfigItem::create([
                        'code' => $code,
                        'group_id' => $group->id,
                        'name' => (string) $item['title'],
                        'type' => (string) ($item['type'] ?? 'text'),
                        'value' => (string) ($item['value'] ?? ''),
                        'tips' => (string) ($item['tips'] ?? ''),
                        'sort' => (int) $index,
                        'status' => 1,
                    ]);
                }
            }
        }

        ConfigItem::where('code', 'like', 'app_cmspro_dailydivine_%')
            ->whereNotIn('code', $manifestCodes)->delete();
        ConfigGroup::where('app_id', self::APP_ID)->whereDoesntHave('items')->delete();
    }

    /**
     * 卸载清理配置
     */
    protected function removeConfigs(): void
    {
        $groupIds = ConfigGroup::where('app_id', self::APP_ID)->pluck('id')->all();
        if (! empty($groupIds)) {
            ConfigItem::whereIn('group_id', $groupIds)->delete();
        }
        ConfigItem::where('code', 'like', 'app_cmspro_dailydivine_%')->delete();
        ConfigGroup::where('app_id', self::APP_ID)->delete();
    }

    /**
     * 导入内置玩法（已存在则跳过，不覆盖后台修改）
     */
    protected function seedMethods(): void
    {
        $items = $this->readData('methods.json');
        foreach ($items as $item) {
            Method::firstOrCreate(
                ['method_key' => (string) $item['method_key']],
                [
                    'name' => (string) $item['name'],
                    'subtitle' => (string) ($item['subtitle'] ?? ''),
                    'icon' => (string) ($item['icon'] ?? 'fa fa-magic'),
                    'description' => (string) ($item['description'] ?? ''),
                    'intro' => (string) ($item['intro'] ?? ''),
                    'daily_free_limit' => (int) ($item['daily_free_limit'] ?? 0),
                    'point_cost' => (int) ($item['point_cost'] ?? 0),
                    'sort' => (int) ($item['sort'] ?? 0),
                    'status' => 1,
                ]
            );
        }
    }

    /**
     * 导入内置签文库（按 method_key + code 只补缺失，不覆盖用户编辑）
     */
    protected function seedTexts(): void
    {
        foreach (glob(__DIR__ . '/Data/*.json') ?: [] as $file) {
            if (basename($file) === 'methods.json') {
                continue;
            }
            $payload = json_decode((string) file_get_contents($file), true);
            if (! is_array($payload) || empty($payload['items'])) {
                continue;
            }
            $methodKey = (string) ($payload['method_key'] ?? pathinfo($file, PATHINFO_FILENAME));
            foreach ($payload['items'] as $index => $item) {
                Text::firstOrCreate(
                    [
                        'method_key' => $methodKey,
                        'code' => (string) $item['code'],
                    ],
                    [
                        'title' => (string) ($item['title'] ?? ''),
                        'subtitle' => (string) ($item['subtitle'] ?? ''),
                        'level' => (string) ($item['level'] ?? ''),
                        'content' => (string) ($item['content'] ?? ''),
                        'detail' => (string) ($item['detail'] ?? ''),
                        'extra' => is_array($item['extra'] ?? null) ? $item['extra'] : null,
                        'sort' => (int) ($item['sort'] ?? $index + 1),
                        'status' => 1,
                    ]
                );
            }
        }
    }

    /**
     * 注册积分来源渠道（续签扣减）
     */
    protected function registerPointsChannels(): void
    {
        try {
            if (! DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
                return;
            }
            $code = 'cmspro.dailydivine.draw';
            if (DB::table('app_points_source_channels')->where('code', $code)->exists()) {
                return;
            }
            DB::table('app_points_source_channels')->insert([
                'code' => $code,
                'name' => '每日一签续签消耗',
                'description' => '每日免费次数用完后，追加起课扣减积分',
                'app_id' => self::APP_ID,
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning(self::LOG_TAG . '注册积分来源渠道失败', ['error' => $e->getMessage()]);
        }
    }

    protected function removePointsChannels(): void
    {
        try {
            if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
                DB::table('app_points_source_channels')->where('app_id', self::APP_ID)->delete();
            }
        } catch (\Throwable $e) {
            Log::warning(self::LOG_TAG . '清理积分来源渠道失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 读取单个数据文件（返回 items 数组）
     */
    protected function readData(string $file): array
    {
        $path = __DIR__ . '/Data/' . $file;
        if (! is_file($path)) {
            return [];
        }
        $payload = json_decode((string) file_get_contents($path), true);
        if (! is_array($payload)) {
            return [];
        }
        // methods.json 为平铺数组，其它为 {method_key, items}
        return isset($payload['items']) ? $payload['items'] : $payload;
    }

    protected function readManifest(): ?array
    {
        $path = __DIR__ . '/manifest.json';
        if (! file_exists($path)) {
            return null;
        }
        $data = json_decode(file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }

    protected function buildCode(string $name): string
    {
        return 'app_' . str_replace('.', '_', self::APP_ID) . '_' . $name;
    }
}
