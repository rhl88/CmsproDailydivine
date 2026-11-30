<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 签文库表迁移
 *
 * 统一存放八种玩法的签文/卦辞/牌义，按 (method_key, code) 唯一定位。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dailydivine_texts')) {
            return;
        }

        Schema::create('app_cmspro_dailydivine_texts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('method_key', 40)->comment('所属玩法标识');
            $table->string('code', 60)->comment('签文编号，如 zhouyi_01 / guanyin_001 / tarot_00');
            $table->string('title', 100)->comment('标题：卦名/签号/牌名');
            $table->string('subtitle', 150)->nullable()->comment('副标题：如 上上签 / 大阿卡纳');
            $table->string('level', 30)->nullable()->comment('吉凶等级：大吉/吉/中平/凶/大凶等');
            $table->text('content')->nullable()->comment('正文：卦辞/签诗/牌义摘要');
            $table->longText('detail')->nullable()->comment('详解：断语与建议');
            $table->json('extra')->nullable()->comment('扩展数据：爻辞、六亲、牌阵位置等');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['method_key', 'code'], 'uniq_dailydivine_text_method_code');
            $table->index(['method_key', 'status'], 'idx_dailydivine_text_method_status');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dailydivine_texts` COMMENT '每日一签应用-签文库表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dailydivine_texts');
    }
};
