<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 补 records / quota_logs 的 status 基础字段（幂等）
 *
 * 中间记录与台账表按框架基础字段约定补齐 status；
 * 已存在该列时直接跳过，保证升级环境与全新安装环境均可重复执行。
 */
return new class extends Migration
{
    protected array $tables = [
        'app_cmspro_dailydivine_records',
        'app_cmspro_dailydivine_quota_logs',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'status')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'status')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('status');
            });
        }
    }
};
