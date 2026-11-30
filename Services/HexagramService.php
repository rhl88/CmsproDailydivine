<?php

namespace App\Apps\CmsproDailydivine\Services;

/**
 * 八卦与六十四卦工具
 *
 * 约定：爻序自下而上（初爻 → 上爻），阳爻记 1，阴爻记 0。
 * 先天八卦数：1乾 2兑 3离 4震 5巽 6坎 7艮 8坤。
 */
class HexagramService
{
    /**
     * 先天八卦：序号 => 名称、爻线（自下而上）、五行、象
     */
    public const TRIGRAMS = [
        1 => ['name' => '乾', 'lines' => [1, 1, 1], 'element' => '金', 'nature' => '天', 'symbol' => '☰'],
        2 => ['name' => '兑', 'lines' => [1, 1, 0], 'element' => '金', 'nature' => '泽', 'symbol' => '☱'],
        3 => ['name' => '离', 'lines' => [1, 0, 1], 'element' => '火', 'nature' => '火', 'symbol' => '☲'],
        4 => ['name' => '震', 'lines' => [1, 0, 0], 'element' => '木', 'nature' => '雷', 'symbol' => '☳'],
        5 => ['name' => '巽', 'lines' => [0, 1, 1], 'element' => '木', 'nature' => '风', 'symbol' => '☴'],
        6 => ['name' => '坎', 'lines' => [0, 1, 0], 'element' => '水', 'nature' => '水', 'symbol' => '☵'],
        7 => ['name' => '艮', 'lines' => [0, 0, 1], 'element' => '土', 'nature' => '山', 'symbol' => '☶'],
        8 => ['name' => '坤', 'lines' => [0, 0, 0], 'element' => '土', 'nature' => '地', 'symbol' => '☷'],
    ];

    /**
     * 五行相生关系：key 生 value
     */
    private const SHENG = ['木' => '火', '火' => '土', '土' => '金', '金' => '水', '水' => '木'];

    /**
     * 五行相克关系：key 克 value
     */
    private const KE = ['木' => '土', '土' => '水', '水' => '火', '火' => '金', '金' => '木'];

    /**
     * 数字取卦：0 与 8 均取坤，其余按先天数
     */
    public function trigramByNumber(int $number): array
    {
        $n = $number % 8;
        if ($n === 0) {
            $n = 8;
        }

        return self::TRIGRAMS[$n] + ['number' => $n];
    }

    /**
     * 上下卦合成六爻爻线字符串（自下而上，6 位）
     */
    public function linesFromTrigrams(int $upperNumber, int $lowerNumber): string
    {
        $lower = $this->trigramByNumber($lowerNumber)['lines'];
        $upper = $this->trigramByNumber($upperNumber)['lines'];

        return implode('', array_merge($lower, $upper));
    }

    /**
     * 按爻线字符串拆分上下卦
     *
     * @return array{upper: array, lower: array}
     */
    public function splitTrigrams(string $lines): array
    {
        $bits = array_map('intval', str_split($lines));
        $lowerBits = array_slice($bits, 0, 3);
        $upperBits = array_slice($bits, 3, 3);

        return [
            'lower' => $this->trigramByBits($lowerBits),
            'upper' => $this->trigramByBits($upperBits),
        ];
    }

    /**
     * 按三爻位查八卦
     */
    public function trigramByBits(array $bits): array
    {
        foreach (self::TRIGRAMS as $number => $trigram) {
            if ($trigram['lines'] === array_map('intval', $bits)) {
                return $trigram + ['number' => $number];
            }
        }

        return self::TRIGRAMS[8] + ['number' => 8];
    }

    /**
     * 动爻翻转：$moving 为自下而上的爻位序号（1-6）
     */
    public function rotateLines(string $lines, array $moving): string
    {
        $bits = array_map('intval', str_split($lines));
        foreach ($moving as $position) {
            $index = (int) $position - 1;
            if (isset($bits[$index])) {
                $bits[$index] = $bits[$index] === 1 ? 0 : 1;
            }
        }

        return implode('', $bits);
    }

    /**
     * 互卦：2-4 爻为下卦，3-5 爻为上卦
     */
    public function mutualLines(string $lines): string
    {
        $bits = array_map('intval', str_split($lines));
        $lower = array_slice($bits, 1, 3);
        $upper = array_slice($bits, 2, 3);

        return implode('', array_merge($lower, $upper));
    }

    /**
     * 在签文库中按爻线找卦
     *
     * @param array<string,array> $zhouyiTexts 以 code 为键的 64 卦数据，extra.lines 存放爻线
     */
    public function findHexagram(string $lines, array $zhouyiTexts): ?array
    {
        foreach ($zhouyiTexts as $text) {
            $extra = $text['extra'] ?? [];
            $candidate = is_array($extra) ? (string) ($extra['lines'] ?? '') : '';
            if ($candidate === $lines) {
                return $text;
            }
        }

        return null;
    }

    /**
     * 生成爻位视图（自上而下展示，符合阅读习惯）
     *
     * @param array<int,int>   $moving    动爻位（1-6）
     * @param array<int,array> $lineTexts 各爻爻辞，下标 0 为初爻
     */
    public function lineView(string $lines, array $moving = [], array $lineTexts = []): array
    {
        $bits = array_map('intval', str_split($lines));
        $positions = [6 => '上', 5 => '五', 4 => '四', 3 => '三', 2 => '二', 1 => '初'];
        $view = [];

        foreach ($positions as $position => $label) {
            $bit = $bits[$position - 1] ?? 0;
            $view[] = [
                'position' => $position,
                'label' => '第' . $label . '爻',
                'yang' => $bit === 1,
                'moving' => in_array($position, $moving, true),
                'text' => (string) ($lineTexts[$position - 1] ?? ''),
            ];
        }

        return $view;
    }

    /**
     * 体用生克判断（梅花易数）
     *
     * @param string $bodyElement   体卦五行
     * @param string $usingElement  用卦五行
     */
    public function bodyUsingRelation(string $bodyElement, string $usingElement): array
    {
        if ($bodyElement === $usingElement) {
            return ['key' => 'compare', 'text' => '体用比和', 'luck' => '吉', 'desc' => '体用同气，谋事顺遂，宜守成不宜妄动。'];
        }
        if ((self::SHENG[$usingElement] ?? '') === $bodyElement) {
            return ['key' => 'using_sheng_body', 'text' => '用生体', 'luck' => '大吉', 'desc' => '用卦生体，得外助之力，所求多能如愿。'];
        }
        if ((self::SHENG[$bodyElement] ?? '') === $usingElement) {
            return ['key' => 'body_sheng_using', 'text' => '体生用', 'luck' => '小凶', 'desc' => '体卦生用，耗己之力，事可成而费力，防付出无回报。'];
        }
        if ((self::KE[$bodyElement] ?? '') === $usingElement) {
            return ['key' => 'body_ke_using', 'text' => '体克用', 'luck' => '吉', 'desc' => '体卦克用，事在掌控，可主动进取，唯需防过刚。'];
        }

        return ['key' => 'using_ke_body', 'text' => '用克体', 'luck' => '凶', 'desc' => '用卦克体，外力相逼，宜退守待时，不宜强求。'];
    }
}
