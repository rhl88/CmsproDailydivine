<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Text;
use App\Apps\CmsproDailydivine\Services\DivinationService;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;

/**
 * 八种玩法起课算法
 */
class DivinationServiceTest extends DailydivineTestCase
{
    private function service(): DivinationService
    {
        return app(DivinationService::class);
    }

    public function test_八种玩法都能起课且有标题(): void
    {
        $input = [
            'numbers' => [12, 34, 56],
            'month' => 3,
            'day' => 15,
            'branch' => 5,
            'count' => 3,
            'no' => 8,
        ];

        foreach (['zhouyi', 'number', 'qian', 'liuren', 'meihua', 'liuyao', 'beijiao', 'tarot'] as $key) {
            $result = $this->service()->cast($key, $input, 20261130, ['now' => now()]);

            $this->assertSame($key, $result['method_key'], "玩法 {$key} 标识不符");
            $this->assertNotSame('', (string) $result['title'], "玩法 {$key} 未产出标题");
            $this->assertIsArray($result['meta']);
        }
    }

    public function test_同一玩法与同一种子结果一致(): void
    {
        $first = $this->service()->cast('zhouyi', [], 777, ['now' => now()]);
        $second = $this->service()->cast('zhouyi', [], 777, ['now' => now()]);

        $this->assertSame($first['code'], $second['code']);
        $this->assertSame($first['hexagram']['lines'], $second['hexagram']['lines']);
    }

    public function test_周易卦库覆盖六十四卦且爻线唯一(): void
    {
        $lines = Text::where('method_key', 'zhouyi')
            ->get()
            ->map(fn (Text $text) => (string) ($text->extra['lines'] ?? ''))
            ->all();

        $this->assertCount(64, $lines);
        $this->assertCount(64, array_unique($lines));
    }

    public function test_数字卦报数能定出上下卦(): void
    {
        $result = $this->service()->cast('number', ['numbers' => [1, 1, 1]], 99, ['now' => now()]);

        $this->assertSame('乾', $result['hexagram']['upper']);
        $this->assertSame('乾', $result['hexagram']['lower']);
        $this->assertSame([1], $result['hexagram']['moving']);
    }

    public function test_小六壬按时辰顺数落宫(): void
    {
        $result = $this->service()->cast('liuren', ['month' => 1, 'day' => 1, 'branch' => 1], 1, ['now' => now()]);

        // 大安起月、落宫起日、再落宫起时，三者皆为第一宫
        $this->assertSame('大安', $result['extra']['month_god']);
        $this->assertSame('大安', $result['extra']['day_god']);
        $this->assertSame('大安', $result['extra']['hour_god']);
        $this->assertSame('大安', $result['title']);
    }

    public function test_杯筊三掷产出三条结果(): void
    {
        $result = $this->service()->cast('beijiao', ['count' => 3], 5, ['now' => now()]);

        $this->assertCount(3, $result['extra']['throws']);
        foreach ($result['extra']['throws'] as $throw) {
            $this->assertContains($throw['key'], ['sheng', 'xiao', 'yin']);
        }
    }

    public function test_塔罗三张牌阵为过去现在未来(): void
    {
        $result = $this->service()->cast('tarot', ['count' => 3], 5, ['now' => now()]);

        $this->assertCount(3, $result['extra']['cards']);
        $this->assertSame(['过去', '现在', '未来'], array_column($result['extra']['cards'], 'position'));
        $codes = array_column($result['extra']['cards'], 'code');
        $this->assertCount(3, array_unique($codes), '三张牌不应重复');
    }

    public function test_抽签指定签号命中对应签文(): void
    {
        $text = Text::where('method_key', 'qian')->orderBy('sort')->first();

        $result = $this->service()->cast('qian', ['no' => 1], 1, ['now' => now()]);

        $this->assertSame($text->title, $result['title']);
    }
}
