<?php

namespace App\Apps\CmsproDailydivine\Services;

use App\Apps\CmsproDailydivine\Models\Text;
use RuntimeException;

/**
 * 八种玩法的起课与解卦算法
 *
 * 统一入参：玩法标识 + 用户输入 + 种子（种子决定结果，实现「每日固定」与「真随机」两种模式）。
 * 统一出参：method_key / code / title / subtitle / level / content / detail / extra / hexagram / meta。
 *
 * 说明：周易 64 卦数据由「周易卦签」签文库统一维护，数字卦、梅花易数、六爻共用该卦库。
 */
class DivinationService
{
    /**
     * 小六壬六神顺序
     */
    public const LIUREN_ORDER = ['大安', '留连', '速喜', '赤口', '小吉', '空亡'];

    public function __construct(protected HexagramService $hexagrams) {}

    /**
     * 执行起课
     *
     * @param string $methodKey 玩法标识
     * @param array  $input     用户输入
     * @param int    $seed      随机种子
     * @param array  $bow       上下文（now 等）
     */
    public function cast(string $methodKey, array $input, int $seed, array $bow = []): array
    {
        return match ($methodKey) {
            'zhouyi' => $this->castZhouyi($seed),
            'number' => $this->castNumber($input, $seed),
            'qian' => $this->castQian($input, $seed),
            'liuren' => $this->castLiuren($input, $seed, $bow),
            'meihua' => $this->castMeihua($input, $seed, $bow),
            'liuyao' => $this->castLiuyao($seed),
            'beijiao' => $this->castBeijiao($input, $seed),
            'tarot' => $this->castTarot($input, $seed),
            default => throw new RuntimeException('未知玩法：' . $methodKey),
        };
    }

    /**
     * 周易卦签：随机起一卦，另起一爻为动，得本卦与变卦
     */
    protected function castZhouyi(int $seed): array
    {
        $texts = $this->texts('zhouyi');
        $pool = array_values($texts);
        if ($pool === []) {
            throw new RuntimeException('周易卦库为空，请先在后台签文库补充');
        }

        $text = $pool[$this->pick($seed, count($pool), 1)];
        $lines = (string) ($text['extra']['lines'] ?? '');
        $moving = [$this->pick($seed, 6, 2) + 1];
        $changedLines = $this->hexagrams->rotateLines($lines, $moving);
        $changed = $this->hexagrams->findHexagram($changedLines, $texts);
        $split = $this->hexagrams->splitTrigrams($lines);

        return $this->buildResult($text, 'zhouyi', [
            'hexagram' => [
                'lines' => $lines,
                'moving' => $moving,
                'upper' => $split['upper']['name'],
                'lower' => $split['lower']['name'],
                'changed_title' => $changed['title'] ?? '—',
                'changed_lines' => $changedLines,
                'line_view' => $this->hexagrams->lineView($lines, $moving, $this->lineTexts($text)),
            ],
            'meta' => [
                '起卦方式' => '随机起卦，一爻动',
                '本卦' => $text['title'],
                '变卦' => $changed['title'] ?? '—',
            ],
        ]);
    }

    /**
     * 数字卦：报三数，前两数定上下卦，第三数定动爻
     */
    protected function castNumber(array $input, int $seed): array
    {
        $numbers = $this->normalizeNumbers($input['numbers'] ?? []);
        while (count($numbers) < 3) {
            $numbers[] = $this->pick($seed, 99, count($numbers) + 10) + 1;
        }
        [$upperNum, $lowerNum, $movingNum] = $numbers;

        $upper = $this->hexagrams->trigramByNumber($upperNum);
        $lower = $this->hexagrams->trigramByNumber($lowerNum);
        $lines = $this->hexagrams->linesFromTrigrams($upper['number'], $lower['number']);
        $moving = [$this->mod($movingNum - 1, 6) + 1];

        $texts = $this->texts('zhouyi');
        $text = $this->hexagrams->findHexagram($lines, $texts);
        if ($text === null) {
            throw new RuntimeException('卦象组合未在签文库中找到对应卦');
        }

        $changedLines = $this->hexagrams->rotateLines($lines, $moving);
        $changed = $this->hexagrams->findHexagram($changedLines, $texts);

        return $this->buildResult($text, 'number', [
            'hexagram' => [
                'lines' => $lines,
                'moving' => $moving,
                'upper' => $upper['name'],
                'lower' => $lower['name'],
                'changed_title' => $changed['title'] ?? '—',
                'changed_lines' => $changedLines,
                'line_view' => $this->hexagrams->lineView($lines, $moving, $this->lineTexts($text)),
            ],
            'meta' => [
                '所报三数' => implode(' / ', $numbers),
                '上卦' => $upper['name'] . '（' . $upper['nature'] . '）',
                '下卦' => $lower['name'] . '（' . $lower['nature'] . '）',
                '动爻' => '第' . $moving[0] . '爻',
                '变卦' => $changed['title'] ?? '—',
            ],
        ]);
    }

    /**
     * 抽签：从签库随机抽取一支
     */
    protected function castQian(array $input, int $seed): array
    {
        $texts = $this->texts('qian');
        if ($texts === []) {
            throw new RuntimeException('签库为空，请先在后台签文库补充');
        }
        $pool = array_values($texts);

        $requested = (int) ($input['no'] ?? 0);
        if ($requested > 0 && isset($pool[$requested - 1])) {
            $text = $pool[$requested - 1];
        } else {
            $text = $pool[$this->pick($seed, count($pool), 3)];
        }

        $number = (string) ($text['extra']['no'] ?? $text['code']);

        return $this->buildResult($text, 'qian', [
            'meta' => [
                '签号' => '第 ' . $number . ' 签',
                '签等' => $text['level'] ?: '—',
            ],
        ]);
    }

    /**
     * 小六壬：以农历月、日、时辰从大安顺数三宫
     */
    protected function castLiuren(array $input, int $seed, array $bow): array
    {
        $now = $bow['now'] ?? now();
        $month = $this->clamp((int) ($input['month'] ?? $now->month), 1, 12);
        $day = $this->clamp((int) ($input['day'] ?? $now->day), 1, 30);
        $branch = $this->clamp((int) ($input['branch'] ?? $this->hourBranch((int) $now->hour)), 1, 12);

        // 从大安起月，落宫起日，再落宫起时
        $monthIndex = ($month - 1) % 6;
        $dayIndex = ($monthIndex + $day - 1) % 6;
        $hourIndex = ($dayIndex + $branch - 1) % 6;

        $monthGod = self::LIUREN_ORDER[$monthIndex];
        $dayGod = self::LIUREN_ORDER[$dayIndex];
        $hourGod = self::LIUREN_ORDER[$hourIndex];

        $texts = $this->texts('liuren');
        $text = $texts['liuren_' . $hourIndex] ?? null;
        if ($text === null) {
            throw new RuntimeException('小六壬六神数据缺失，请先在后台签文库补充');
        }

        return $this->buildResult($text, 'liuren', [
            'extra' => array_merge((array) ($text['extra'] ?? []), [
                'month' => $month,
                'day' => $day,
                'branch' => $branch,
                'month_god' => $monthGod,
                'day_god' => $dayGod,
                'hour_god' => $hourGod,
            ]),
            'meta' => [
                '起课月日' => $month . '月' . $day . '日',
                '时辰' => $this->branchName($branch) . '时',
                '月宫' => $monthGod,
                '日宫' => $dayGod,
                '时宫（主断）' => $hourGod,
            ],
        ]);
    }

    /**
     * 梅花易数：时间起卦或数字起卦，得本卦、互卦、变卦与体用
     */
    protected function castMeihua(array $input, int $seed, array $bow): array
    {
        $now = $bow['now'] ?? now();
        $numbers = $this->normalizeNumbers($input['numbers'] ?? []);

        if (count($numbers) >= 2) {
            $upperNum = $numbers[0] % 8;
            $lowerNum = $numbers[1] % 8;
            $movingNum = array_sum($numbers);
            $methodText = '数字起卦（' . implode(' / ', $numbers) . '）';
        } else {
            $branch = $this->clamp((int) ($input['branch'] ?? $this->hourBranch((int) $now->hour)), 1, 12);
            $yearBranch = ((int) $now->year - 4) % 12 + 1;
            $month = $this->clamp((int) ($input['month'] ?? $now->month), 1, 12);
            $day = $this->clamp((int) ($input['day'] ?? $now->day), 1, 30);

            $upperNum = ($yearBranch + $month + $day) % 8;
            $lowerNum = ($yearBranch + $month + $day + $branch) % 8;
            $movingNum = $yearBranch + $month + $day + $branch;
            $methodText = '时间起卦（年支' . $yearBranch . ' + 月' . $month . ' + 日' . $day . ' + ' . $this->branchName($branch) . '时' . $branch . '）';
        }

        $upper = $this->hexagrams->trigramByNumber($upperNum);
        $lower = $this->hexagrams->trigramByNumber($lowerNum);
        $lines = $this->hexagrams->linesFromTrigrams($upper['number'], $lower['number']);
        $movingPosition = $this->mod($movingNum - 1, 6) + 1;

        $texts = $this->texts('zhouyi');
        $text = $this->hexagrams->findHexagram($lines, $texts);
        if ($text === null) {
            throw new RuntimeException('卦象组合未在签文库中找到对应卦');
        }

        $mutual = $this->hexagrams->findHexagram($this->hexagrams->mutualLines($lines), $texts);
        $changed = $this->hexagrams->findHexagram($this->hexagrams->rotateLines($lines, [$movingPosition]), $texts);

        // 动爻所在之卦为用，另一卦为体
        $isUsingLower = $movingPosition <= 3;
        $bodyTrigram = $isUsingLower ? $upper : $lower;
        $usingTrigram = $isUsingLower ? $lower : $upper;
        $relation = $this->hexagrams->bodyUsingRelation($bodyTrigram['element'], $usingTrigram['element']);

        return $this->buildResult($text, 'meihua', [
            'hexagram' => [
                'lines' => $lines,
                'moving' => [$movingPosition],
                'upper' => $upper['name'],
                'lower' => $lower['name'],
                'mutual_title' => $mutual['title'] ?? '—',
                'changed_title' => $changed['title'] ?? '—',
                'changed_lines' => $this->hexagrams->rotateLines($lines, [$movingPosition]),
                'line_view' => $this->hexagrams->lineView($lines, [$movingPosition], $this->lineTexts($text)),
                'body' => $bodyTrigram['name'] . '（' . $bodyTrigram['element'] . '）',
                'using' => $usingTrigram['name'] . '（' . $usingTrigram['element'] . '）',
                'relation' => $relation,
            ],
            'meta' => [
                '起卦方式' => $methodText,
                '动爻' => '第' . $movingPosition . '爻',
                '互卦' => $mutual['title'] ?? '—',
                '变卦' => $changed['title'] ?? '—',
                '体用' => '体 ' . $bodyTrigram['name'] . '，用 ' . $usingTrigram['name'] . '，' . $relation['text'],
            ],
        ]);
    }

    /**
     * 六爻：三枚铜钱摇六次，老阳老阴为动爻
     *
     * 简式六爻：排六爻与动爻、给本卦与变卦，不排纳甲六亲。
     */
    protected function castLiuyao(int $seed): array
    {
        [$lines, $moving] = $this->tossSixLines($seed);

        $linesStr = implode('', $lines);
        $texts = $this->texts('zhouyi');
        $text = $this->hexagrams->findHexagram($linesStr, $texts);
        if ($text === null) {
            throw new RuntimeException('卦象组合未在签文库中找到对应卦');
        }

        $changedLines = $this->hexagrams->rotateLines($linesStr, $moving);
        $changed = $this->hexagrams->findHexagram($changedLines, $texts);
        $split = $this->hexagrams->splitTrigrams($linesStr);

        return $this->buildResult($text, 'liuyao', [
            'hexagram' => [
                'lines' => $linesStr,
                'moving' => $moving,
                'upper' => $split['upper']['name'],
                'lower' => $split['lower']['name'],
                'changed_title' => $changed['title'] ?? '—',
                'changed_lines' => $changedLines,
                'line_view' => $this->hexagrams->lineView($linesStr, $moving, $this->lineTexts($text)),
            ],
            'meta' => [
                '起卦方式' => '三枚铜钱摇六次',
                '动爻' => $moving === [] ? '静卦（无动爻）' : '第 ' . implode('、', $moving) . ' 爻',
                '变卦' => $changed['title'] ?? '—',
                '说明' => '简式六爻：排六爻阴阳与动爻，不排纳甲六亲',
            ],
        ]);
    }

    /**
     * 六爻揲蓍：三枚铜钱摇六次，返回 [六爻阴阳序列, 动爻位]
     *
     * @return array{0:array<int,string|int>,1:array<int,int>}
     */
    protected function tossSixLines(int $seed): array
    {
        $lines = [];
        $moving = [];

        for ($i = 1; $i <= 6; $i++) {
            // 每次三枚，背面数 0-3
            $backs = 0;
            for ($j = 0; $j < 3; $j++) {
                $backs += $this->pick($seed, 2, $i * 10 + $j);
            }
            // 3背为老阳(动)、2背为少阴、1背为少阳、0背为老阴(动)
            $isYang = $backs === 3 || $backs === 1;
            $isMoving = $backs === 3 || $backs === 0;
            $lines[] = $isYang ? 1 : 0;
            if ($isMoving) {
                $moving[] = $i;
            }
        }

        return [$lines, $moving];
    }

    /**
     * 掷杯筊：一掷定允否，三掷看连断
     */
    protected function castBeijiao(array $input, int $seed): array
    {
        $count = (int) ($input['count'] ?? 1) === 3 ? 3 : 1;
        $texts = $this->texts('beijiao');
        if ($texts === []) {
            throw new RuntimeException('杯筊数据缺失，请先在后台签文库补充');
        }

        $results = [];
        for ($i = 0; $i < $count; $i++) {
            // 圣杯 50%、笑杯 25%、阴杯 25%
            $r = $this->pick($seed, 100, 100 + $i);
            $key = $r < 50 ? 'sheng' : ($r < 75 ? 'xiao' : 'yin');
            $results[] = $key;
        }

        $names = ['sheng' => '圣杯', 'xiao' => '笑杯', 'yin' => '阴杯'];
        $descriptions = [
            'sheng' => '一平一凸，一阴一阳，神明应允。',
            'xiao' => '两平面朝上，笑杯，神明笑而不答，宜再问或改日。',
            'yin' => '两凸面朝上，阴杯，神明不允，宜止。',
        ];

        if ($count === 3) {
            $code = 'beijiao_triple_' . implode('_', $results);
            $text = $texts[$code] ?? $texts['beijiao_triple_mixed'] ?? reset($texts);
        } else {
            $text = $texts['beijiao_' . $results[0]] ?? reset($texts);
        }

        return $this->buildResult($text, 'beijiao', [
            'extra' => array_merge((array) ($text['extra'] ?? []), [
                'throws' => array_map(fn ($key) => ['key' => $key, 'name' => $names[$key], 'desc' => $descriptions[$key]], $results),
            ]),
            'meta' => [
                '掷数' => $count . ' 掷',
                '结果' => implode(' · ', array_map(fn ($key) => $names[$key], $results)),
            ],
        ]);
    }

    /**
     * 塔罗牌：单张或三张（过去 / 现在 / 未来），含正逆位
     */
    protected function castTarot(array $input, int $seed): array
    {
        $texts = $this->texts('tarot');
        $pool = array_values($texts);
        if ($pool === []) {
            throw new RuntimeException('塔罗牌库为空，请先在后台签文库补充');
        }

        $count = (int) ($input['count'] ?? 0) === 3 ? 3 : 1;
        $draws = $this->drawTarotCards($pool, $count, $seed);

        $main = $draws[0];
        $text = $pool[$this->indexByCode($pool, $main['code'])] ?? $pool[0];

        return [
            'method_key' => 'tarot',
            'method_name' => '塔罗牌',
            'code' => $main['code'],
            'title' => $main['title'],
            'subtitle' => $main['subtitle'] . ' · ' . $main['level'],
            'level' => $main['level'],
            'content' => $main['meaning'],
            'detail' => $count === 3
                ? $this->tarotCombinedDetail($draws)
                : (string) ($text['detail'] ?? ''),
            'extra' => [
                'cards' => $draws,
                'count' => $count,
            ],
            'hexagram' => null,
            'meta' => [
                '牌阵' => $count === 3 ? '三张牌（过去 / 现在 / 未来）' : '单张牌',
                '抽牌' => implode('、', array_map(fn ($d) => $d['title'] . '（' . $d['level'] . '）', $draws)),
            ],
        ];
    }

    /**
     * 塔罗抽牌：按牌阵位抽牌并判定正逆位
     *
     * @param  array<int,array>  $pool
     * @return array<int,array>
     */
    protected function drawTarotCards(array $pool, int $count, int $seed): array
    {
        $positions = $count === 3 ? ['过去', '现在', '未来'] : ['当下'];
        $draws = [];
        $used = [];

        for ($i = 0; $i < $count; $i++) {
            $index = $this->pick($seed, count($pool), 200 + $i);
            while (in_array($index, $used, true) && count($used) < count($pool)) {
                $index = ($index + 1) % count($pool);
            }
            $used[] = $index;
            $card = $pool[$index];
            $reversed = $this->pick($seed, 2, 300 + $i) === 1;
            $draws[] = [
                'position' => $positions[$i],
                'code' => $card['code'],
                'title' => $card['title'],
                'subtitle' => $card['subtitle'],
                'reversed' => $reversed,
                'level' => $reversed ? '逆位' : '正位',
                'meaning' => $reversed
                    ? (string) ($card['extra']['reversed'] ?? $card['detail'])
                    : (string) ($card['extra']['upright'] ?? $card['detail']),
            ];
        }

        return $draws;
    }

    /**
     * 统一结果结构
     */
    protected function buildResult(array $text, string $methodKey, array $overrides = []): array
    {
        $extra = (array) ($text['extra'] ?? []);
        if (isset($overrides['extra'])) {
            $extra = $overrides['extra'];
        }

        return [
            'method_key' => $methodKey,
            'method_name' => $this->methodName($methodKey),
            'code' => (string) ($text['code'] ?? ''),
            'title' => (string) ($text['title'] ?? ''),
            'subtitle' => (string) ($text['subtitle'] ?? ''),
            'level' => (string) ($text['level'] ?? ''),
            'content' => (string) ($text['content'] ?? ''),
            'detail' => (string) ($text['detail'] ?? ''),
            'extra' => $extra,
            'hexagram' => $overrides['hexagram'] ?? null,
            'meta' => $overrides['meta'] ?? [],
        ];
    }

    /**
     * 各玩法签文（一次性载入）
     */
    protected function texts(string $methodKey): array
    {
        return Text::enabledForMethod($methodKey);
    }

    /**
     * 爻辞列表（extra.lines_text 六条，缺失时返回空）
     */
    protected function lineTexts(array $text): array
    {
        $value = $text['extra']['line_texts'] ?? [];

        return is_array($value) ? array_values($value) : [];
    }

    /**
     * 确定性取模：同一种子 + 偏移必得同一结果
     */
    protected function pick(int $seed, int $count, int $offset = 0): int
    {
        if ($count <= 1) {
            return 0;
        }
        $hash = abs((int) crc32($seed . ':' . $offset));

        return $hash % $count;
    }

    protected function mod(int $value, int $divisor): int
    {
        $r = $value % $divisor;

        return $r < 0 ? $r + $divisor : $r;
    }

    protected function clamp(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }

    /**
     * 报数规整：只保留正整数，最多取 3 个
     */
    protected function normalizeNumbers(array $numbers): array
    {
        $clean = [];
        foreach ($numbers as $number) {
            $n = (int) $number;
            if ($n > 0) {
                $clean[] = $n;
            }
            if (count($clean) >= 3) {
                break;
            }
        }

        return $clean;
    }

    /**
     * 小时 → 时辰序号（子 1 … 亥 12）
     */
    public function hourBranch(int $hour): int
    {
        return (int) floor(((($hour + 24) % 24 + 1) % 24) / 2) + 1;
    }

    public function branchName(int $branch): string
    {
        $names = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'];
        $index = ($branch - 1) % 12;

        return $names[$index] ?? '子';
    }

    protected function methodName(string $methodKey): string
    {
        $map = [
            'zhouyi' => '周易卦签',
            'number' => '数字卦',
            'qian' => '抽签',
            'liuren' => '小六壬',
            'meihua' => '梅花易数',
            'liuyao' => '六爻',
            'beijiao' => '掷杯筊',
            'tarot' => '塔罗牌',
        ];

        return $map[$methodKey] ?? $methodKey;
    }

    protected function indexByCode(array $pool, string $code): int
    {
        foreach ($pool as $index => $item) {
            if (($item['code'] ?? '') === $code) {
                return (int) $index;
            }
        }

        return 0;
    }

    protected function tarotCombinedDetail(array $draws): string
    {
        $lines = [];
        foreach ($draws as $draw) {
            $lines[] = $draw['position'] . '·' . $draw['title'] . '（' . $draw['level'] . '）：' . $draw['meaning'];
        }

        return implode("\n", $lines);
    }
}
