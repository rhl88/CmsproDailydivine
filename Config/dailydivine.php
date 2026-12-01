<?php

/**
 * 每日一签默认配置（数据库 config_items 为空时的兜底值）
 *
 * 访问方式：config('apps.cmspro.dailydivine.xxx')，
 * 业务代码统一通过 cmspro_dailydivine_config() 读取，以便数据库值优先。
 */
return [
    'site_title' => '每日一签',
    'daily_free_limit' => 1,
    'extra_point_cost' => 10,
    'point_type_id' => 1,
    'daily_fixed_result' => 1,
    'record_guest' => 1,
    'page_size' => 15,
    // 前台色调风格：ink 墨金 / celadon 青瓷 / paper 宣纸 / dusk 暮蓝 / custom 自定义
    'theme' => 'ink',
    // 自定义色调的三个基础色（theme=custom 时生效，其余变量由 helpers 推导）
    'theme_custom_ink' => '#0e151c',
    'theme_custom_gold' => '#c8a45c',
    'theme_custom_paper' => '#e9e3d5',
];
