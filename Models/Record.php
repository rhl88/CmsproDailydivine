<?php

namespace App\Apps\CmsproDailydivine\Models;

use App\Models\BaseModel;

/**
 * 抽签记录模型
 */
class Record extends BaseModel
{
    protected $table = 'app_cmspro_dailydivine_records';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id', 'visitor_id', 'method_key', 'text_code', 'result',
        'is_free', 'point_cost', 'ip', 'draw_date', 'status',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'result' => 'array',
        'is_free' => 'integer',
        'point_cost' => 'integer',
        'user_id' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 关联玩法
     */
    public function method()
    {
        return $this->belongsTo(Method::class, 'method_key', 'method_key');
    }
}
