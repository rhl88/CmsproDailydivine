<?php

namespace App\Apps\CmsproDailydivine\Models;

use App\Models\BaseModel;

/**
 * 签文库模型
 */
class Text extends BaseModel
{
    protected $table = 'app_cmspro_dailydivine_texts';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'method_key', 'code', 'title', 'subtitle', 'level',
        'content', 'detail', 'extra', 'sort', 'status',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'extra' => 'array',
        'sort' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 启用状态作用域
     */
    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    /**
     * 按玩法取启用签文（一次性载入，转纯数组供起课算法直接使用）
     *
     * @return array<string, array> 以 code 为键
     */
    public static function enabledForMethod(string $methodKey): array
    {
        return self::query()
            ->where('method_key', $methodKey)
            ->where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (self $row) => $row->toArray())
            ->keyBy('code')
            ->all();
    }
}
