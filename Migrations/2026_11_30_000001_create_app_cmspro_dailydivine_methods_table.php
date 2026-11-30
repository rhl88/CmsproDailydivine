<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 玩法表迁移
 *
 * 遵循《CmsPro-v5-应用开发文档》第七章：表前缀、幂等、字段备注、create_time/update_time。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dailydivine_methods')) {
            return;
        }

        Schema::create('app_cmspro_dailydivine_methods', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('method_key', 40)->comment('玩法标识：zhouyi/number/qian/liuren/meihua/liuyao/beijiao/tarot');
            $table->string('name', 50)->comment('玩法名称');
            $table->string('subtitle', 100)->nullable()->comment('副标题/一句说明');
            $table->string('icon', 60)->nullable()->comment('FontAwesome 图标类名');
            $table->string('description', 500)->nullable()->comment('玩法简介');
            $table->text('intro')->nullable()->comment('玩法说明与起课方式');
            $table->unsignedInteger('daily_free_limit')->default(0)->comment('每日免费次数，0表示继承全局设置');
            $table->unsignedInteger('point_cost')->default(0)->comment('每次消耗积分，0表示继承全局设置');
            $table->unsignedInteger('sort')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('method_key', 'uniq_dailydivine_method_key');
            $table->index(['status', 'sort'], 'idx_dailydivine_method_status_sort');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dailydivine_methods` COMMENT '每日一签应用-玩法表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dailydivine_methods');
    }
};
