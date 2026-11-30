<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 抽签记录表迁移
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dailydivine_records')) {
            return;
        }

        Schema::create('app_cmspro_dailydivine_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('登录用户ID，0表示游客');
            $table->string('visitor_id', 64)->default('')->comment('游客标识，用于免登录限次与历史');
            $table->string('method_key', 40)->comment('玩法标识');
            $table->string('text_code', 60)->default('')->comment('命中的签文编号');
            $table->json('result')->nullable()->comment('完整起课结果');
            $table->unsignedTinyInteger('is_free')->default(0)->comment('是否免费次数：0-否 1-是');
            $table->unsignedInteger('point_cost')->default(0)->comment('本次消耗积分');
            $table->string('ip', 45)->default('')->comment('请求IP');
            $table->date('draw_date')->comment('起课日期，用于每日统计');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['method_key', 'draw_date'], 'idx_dailydivine_record_method_date');
            $table->index(['user_id', 'create_time'], 'idx_dailydivine_record_user_time');
            $table->index(['visitor_id', 'create_time'], 'idx_dailydivine_record_visitor_time');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dailydivine_records` COMMENT '每日一签应用-抽签记录表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dailydivine_records');
    }
};
