<?php

namespace App\Apps\CmsproDailydivine\Models;

use App\Models\BaseModel;

/**
 * 每日次数台账模型
 */
class QuotaLog extends BaseModel
{
    protected $table = 'app_cmspro_dailydivine_quota_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'quota_key', 'user_id', 'visitor_id', 'method_key', 'draw_date',
        'free_used', 'paid_count', 'status',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'free_used' => 'integer',
        'paid_count' => 'integer',
        'user_id' => 'integer',
        'status' => 'integer',
    ];
}
