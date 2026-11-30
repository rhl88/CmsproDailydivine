<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;

/**
 * 前台公开 API
 */
class DivineApiTest extends DailydivineTestCase
{
    public function test_玩法列表返回八种玩法与额度(): void
    {
        $response = $this->getJson('/api/cmspro/dailydivine/methods');

        $response->assertOk()->assertJsonPath('code', 0);
        $methods = $response->json('data.methods');

        $this->assertCount(8, $methods);
        $this->assertArrayHasKey('quota', $methods[0]);
        $this->assertArrayHasKey('free_left', $methods[0]['quota']);
    }

    public function test_起课接口返回签文并写入记录(): void
    {
        $response = $this->postJson('/api/cmspro/dailydivine/draw', [
            'method_key' => 'qian',
            'no' => 6,
        ]);

        $response->assertOk()->assertJsonPath('code', 0);

        $this->assertNotEmpty($response->json('data.result.title'));
        $this->assertNotEmpty($response->json('data.record_id'));
        $this->assertDatabaseCount('app_cmspro_dailydivine_records', 1);
    }

    public function test_免费额度用尽后起课返回登录提示(): void
    {
        $this->postJson('/api/cmspro/dailydivine/draw', ['method_key' => 'qian'])->assertJsonPath('code', 0);

        $second = $this->postJson('/api/cmspro/dailydivine/draw', ['method_key' => 'qian']);

        $this->assertSame(40001, $second->json('code'));
        $this->assertStringContainsString('登录', (string) $second->json('message'));
    }

    public function test_未知玩法返回错误码(): void
    {
        $response = $this->postJson('/api/cmspro/dailydivine/draw', ['method_key' => 'not-exists']);

        $this->assertSame(40401, $response->json('code'));
    }

    public function test_访客只能查看自己的记录(): void
    {
        $record = Record::create([
            'user_id' => 0,
            'visitor_id' => 'owner_visitor',
            'method_key' => 'qian',
            'text_code' => 'qian_01',
            'result' => ['title' => '测试签'],
            'is_free' => 1,
            'point_cost' => 0,
            'ip' => '127.0.0.1',
            'draw_date' => today()->toDateString(),
        ]);

        $own = $this->withHeader('X-Visitor-Id', 'owner_visitor')
            ->getJson('/api/cmspro/dailydivine/result/' . $record->id);
        $own->assertOk()->assertJsonPath('code', 0);

        $other = $this->withHeader('X-Visitor-Id', 'other_visitor')
            ->getJson('/api/cmspro/dailydivine/result/' . $record->id);
        $this->assertSame(40301, $other->json('code'));
    }

    public function test_额度查询接口返回今日剩余次数(): void
    {
        $response = $this->getJson('/api/cmspro/dailydivine/quota/zhouyi');

        $response->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.method_key', 'zhouyi');
        $this->assertSame(1, $response->json('data.quota.free_left'));
    }
}
