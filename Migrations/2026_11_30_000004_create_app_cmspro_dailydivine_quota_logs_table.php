<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 每日次数台账表迁移
 *
 * 按「身份 + 玩法 + 日期」记录免费与付费次数，唯一键保证并发下计数准确。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dailydivine_quota_logs')) {
            return;
        }

        Schema::create('app_cmspro_dailydivine_quota_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('quota_key', 80)->comment('身份键：u:{user_id} 或 v:{visitor_id}');
            $table->unsignedBigInteger('user_id')->default(0)->comment('登录用户ID');
            $table->string('visitor_id', 64)->default('')->comment('游客标识');
            $table->string('method_key', 40)->comment('玩法标识');
            $table->date('draw_date')->comment('统计日期');
            $table->unsignedInteger('free_used')->default(0)->comment('当日已用免费次数');
            $table->unsignedInteger('paid_count')->default(0)->comment('当日已付费次数');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['quota_key', 'method_key', 'draw_date'], 'uniq_dailydivine_quota');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dailydivine_quota_logs` COMMENT '每日一签应用-每日次数台账表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dailydivine_quota_logs');
    }
};
