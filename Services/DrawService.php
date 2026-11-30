<?php

namespace App\Apps\CmsproDailydivine\Services;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\QuotaLog;
use App\Apps\CmsproDailydivine\Models\Record;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * 起课调度：次数限制、积分扣减、记录落库
 *
 * 三种模式：
 * - 免费次数内 + 每日固定：当天首次起课落固定结果，重复进入直接返回原签，不重复计数
 * - 免费次数内 + 非固定：每次随机
 * - 超出免费次数：必须登录，按玩法配置扣积分续签，每次随机
 */
class DrawService
{
    public function __construct(protected DivinationService $divination) {}

    /**
     * 今日额度状态
     *
     * @return array{free_limit:int,free_used:int,free_left:int,paid_count:int,point_cost:int,need_login:bool,can_draw:bool}
     */
    public function quota(Method $method, int $userId, string $visitorId): array
    {
        $log = QuotaLog::where('quota_key', $this->quotaKey($userId, $visitorId))
            ->where('method_key', $method->method_key)
            ->where('draw_date', today()->toDateString())
            ->first();

        return $this->buildQuota($method, $userId, $log);
    }

    /**
     * 批量计算今日额度（一次查询覆盖全部玩法，避免 N+1）
     *
     * @param  Method[]  $methods
     * @return array<string,array> method_key => 额度状态
     */
    public function quotaMap(array $methods, int $userId, string $visitorId): array
    {
        if ($methods === []) {
            return [];
        }

        $logs = QuotaLog::where('quota_key', $this->quotaKey($userId, $visitorId))
            ->where('draw_date', today()->toDateString())
            ->whereIn('method_key', array_map(fn (Method $m) => $m->method_key, $methods))
            ->get()
            ->keyBy('method_key');

        $map = [];
        foreach ($methods as $method) {
            $map[$method->method_key] = $this->buildQuota($method, $userId, $logs->get($method->method_key));
        }

        return $map;
    }

    /**
     * 由台账行计算额度状态
     */
    protected function buildQuota(Method $method, int $userId, ?QuotaLog $log): array
    {
        $freeLimit = $method->effectiveFreeLimit((int) cmspro_dailydivine_config('daily_free_limit', 1));
        $pointCost = $method->effectivePointCost((int) cmspro_dailydivine_config('extra_point_cost', 10));

        $freeUsed = $log ? (int) $log->free_used : 0;
        $paidCount = $log ? (int) $log->paid_count : 0;
        $freeLeft = max(0, $freeLimit - $freeUsed);
        $needLogin = $freeLeft <= 0 && $userId <= 0;

        return [
            'free_limit' => $freeLimit,
            'free_used' => $freeUsed,
            'free_left' => $freeLeft,
            'paid_count' => $paidCount,
            'point_cost' => $pointCost,
            'need_login' => $needLogin,
            'can_draw' => $freeLeft > 0 || $userId > 0,
        ];
    }

    /**
     * 执行起课
     *
     * @param array $input 形态输入（numbers / month / day / branch / count / no）
     * @return array{result:array,is_free:bool,point_cost:int,record:Record,quota:array}
     */
    public function draw(Method $method, int $userId, string $visitorId, string $ip, array $input = []): array
    {
        $today = today()->toDateString();
        $quotaKey = $this->quotaKey($userId, $visitorId);
        $freeLimit = $method->effectiveFreeLimit((int) cmspro_dailydivine_config('daily_free_limit', 1));
        $pointCost = $method->effectivePointCost((int) cmspro_dailydivine_config('extra_point_cost', 10));
        $fixedDaily = (int) cmspro_dailydivine_config('daily_fixed_result', 1) === 1;

        $log = QuotaLog::where('quota_key', $quotaKey)
            ->where('method_key', $method->method_key)
            ->where('draw_date', $today)
            ->first();

        $freeUsed = $log ? (int) $log->free_used : 0;
        $isFree = $freeUsed < $freeLimit;

        // 免费 + 每日固定：当天已有免费记录直接回放，不重复计数
        if ($isFree && $fixedDaily) {
            $existing = Record::where('user_id', $userId)
                ->where('visitor_id', $visitorId)
                ->where('method_key', $method->method_key)
                ->where('draw_date', $today)
                ->where('is_free', 1)
                ->orderByDesc('id')
                ->first();
            if ($existing !== null) {
                return [
                    'result' => (array) $existing->result,
                    'is_free' => true,
                    'point_cost' => 0,
                    'record' => $existing,
                    'quota' => $this->quota($method, $userId, $visitorId),
                    'replayed' => true,
                ];
            }
        }

        if (! $isFree && $userId <= 0) {
            Log::info('[cmspro.dailydivine][draw] 额度拦截', [
                'method_key' => $method->method_key,
                'user_id' => $userId,
            ]);

            throw new RuntimeException('免费次数已用完，登录后可续签');
        }

        // 先起课（纯计算，可能因内容缺失失败），再扣积分，避免误扣
        $seed = $isFree && $fixedDaily
            ? (int) crc32('dailydivine|' . $today . '|' . $quotaKey . '|' . $method->method_key)
            : random_int(1, 2147483647);

        $result = $this->divination->cast($method->method_key, $input, $seed, ['now' => now()]);

        $cost = 0;
        if (! $isFree) {
            $cost = $pointCost;
            if ($cost > 0) {
                $this->deductPoints($userId, $cost, $quotaKey);
            }
        }

        $record = DB::transaction(function () use (
            $method, $result, $userId, $visitorId, $ip, $today, $isFree, $cost, $quotaKey, $log
        ) {
            $record = Record::create([
                'user_id' => $userId,
                'visitor_id' => $visitorId,
                'method_key' => $method->method_key,
                'text_code' => (string) ($result['code'] ?? ''),
                'result' => $result,
                'is_free' => $isFree ? 1 : 0,
                'point_cost' => $cost,
                'ip' => $ip,
                'draw_date' => $today,
            ]);

            $quotaLog = $log ?: QuotaLog::create([
                'quota_key' => $quotaKey,
                'user_id' => $userId,
                'visitor_id' => $visitorId,
                'method_key' => $method->method_key,
                'draw_date' => $today,
                'free_used' => 0,
                'paid_count' => 0,
            ]);

            if ($isFree) {
                $quotaLog->free_used = (int) $quotaLog->free_used + 1;
            } else {
                $quotaLog->paid_count = (int) $quotaLog->paid_count + 1;
            }
            $quotaLog->save();

            return $record;
        });

        Log::info('[cmspro.dailydivine][draw] 起课成功', [
            'record_id' => $record->id,
            'method_key' => $method->method_key,
            'user_id' => $userId,
            'is_free' => $isFree,
            'point_cost' => $cost,
        ]);

        return [
            'result' => $result,
            'is_free' => $isFree,
            'point_cost' => $cost,
            'record' => $record,
            'quota' => $this->quota($method, $userId, $visitorId),
            'replayed' => false,
        ];
    }

    /**
     * 扣除积分（复用积分应用的账户服务）
     */
    protected function deductPoints(int $userId, int $cost, string $quotaKey): void
    {
        if (! cmspro_dailydivine_app_enabled('points')) {
            throw new RuntimeException('积分应用未启用，暂无法续签');
        }

        $pointTypeId = (int) cmspro_dailydivine_config('point_type_id', 1);

        try {
            /** @var \App\Apps\Points\Services\AccountService $accounts */
            $accounts = app(\App\Apps\Points\Services\AccountService::class);
            $balance = $accounts->getBalance($userId, $pointTypeId);
            if ($balance < $cost) {
                throw new RuntimeException('积分不足，还需 ' . ($cost - $balance) . ' 积分');
            }
            $accounts->deduct(
                $userId,
                $pointTypeId,
                $cost,
                'cmspro.dailydivine.draw',
                $quotaKey . '|' . now()->format('YmdHis'),
                '每日一签续签'
            );
        } catch (RuntimeException $e) {
            Log::warning('[cmspro.dailydivine][draw] 积分扣减失败', [
                'user_id' => $userId,
                'cost' => $cost,
                'quota_key' => $quotaKey,
                'reason' => $e->getMessage(),
            ]);

            throw new RuntimeException($e->getMessage());
        } catch (\Throwable $e) {
            throw new RuntimeException('积分扣除失败，请稍后再试');
        }
    }

    /**
     * 身份键：登录用户按 user_id，游客按 visitor_id
     */
    public function quotaKey(int $userId, string $visitorId): string
    {
        return $userId > 0 ? 'u:' . $userId : 'v:' . $visitorId;
    }
}
