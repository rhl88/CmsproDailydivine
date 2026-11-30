<?php

namespace App\Apps\CmsproDailydivine\Models;

use App\Models\BaseModel;

/**
 * 玩法模型
 */
class Method extends BaseModel
{
    protected $table = 'app_cmspro_dailydivine_methods';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    public const STATUS_ENABLED = 1;

    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'method_key', 'name', 'subtitle', 'icon', 'description', 'intro',
        'daily_free_limit', 'point_cost', 'sort', 'status',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'daily_free_limit' => 'integer',
        'point_cost' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 启用状态作用域
     */
    public function scopeEnabled($query)
    {
        return $query->where('status', self::STATUS_ENABLED);
    }

    /**
     * 该玩法生效的每日免费次数（0 表示继承全局）
     */
    public function effectiveFreeLimit(int $globalLimit): int
    {
        return $this->daily_free_limit > 0 ? $this->daily_free_limit : $globalLimit;
    }

    /**
     * 该玩法生效的积分消耗（0 表示继承全局）
     */
    public function effectivePointCost(int $globalCost): int
    {
        return $this->point_cost > 0 ? $this->point_cost : $globalCost;
    }
}
