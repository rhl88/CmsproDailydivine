# 每日一签（cmspro.dailydivine）

CmsPro 应用商店应用：内置周易卦签、数字卦、抽签、小六壬、梅花易数、六爻、掷杯筊、塔罗牌八种卜卦玩法，面向 C 端访客免登录起课，登录后可按积分续签并沉淀个人签运记录。

- 应用标识：`cmspro.dailydivine`
- 当前版本：`1.0.5`
- 官方地址：<https://www.cmspro.cn/apps/cmspro.dailydivine>
- 依赖应用：`points`（积分应用，仅在超出免费次数续签时使用）、`cmspro.sso`（统一登录，提供注册用手机／邮箱验证码）
- 运行要求：PHP >= 8.3、CmsPro >= 5.0.0

## 功能概览

| 玩法 | 标识 | 起课方式 |
| --- | --- | --- |
| 周易卦签 | `zhouyi` | 随机取六十四卦之一并起一爻为动 |
| 数字卦 | `number` | 报三个数：上卦数、下卦数、动爻数 |
| 抽签 | `qian` | 观音签库随机，可指定签号 |
| 小六壬 | `liuren` | 月、日、时辰自大安顺数三宫 |
| 梅花易数 | `meihua` | 时间起卦或两个数字起卦，出互卦与体用 |
| 六爻 | `liuyao` | 三枚铜钱摇六次，三背老阳、零背老阴为动（简式） |
| 掷杯筊 | `beijiao` | 一掷定允否，或三掷看连断 |
| 塔罗牌 | `tarot` | 单张或三张（过去／现在／未来），含正逆位 |

## 前台色调风格（1.0.2）

后台「应用设置 → 色调风格」可全局切换前台配色：墨金 `ink`（默认）、青瓷 `celadon`、宣纸 `paper`（浅色纸感）、暮蓝 `dusk`，以及自定义 `custom`。自定义可分别设置底色、主色、文字色（支持取色器与十六进制手输），下方实时预览并提示对比度过低；保存后由 `helpers.php` 推导完整色板，前台通过内联 CSS 变量生效。主题只影响前台页面，不改动后台。

后台「额度与积分」中的「积分类型」为下拉单选，选项读取积分应用已创建的积分类型（标注停用状态）；积分应用未安装时字段禁用并给出提示。

## 前台导航与账号（1.0.5）

前台底部导航为三项：**首页 / 记录 / 我的**。「记录」指向 `/history`；「我的」指向应用自己的账号页 `/me`，展示当前前台账号的头像、昵称、用户组、邮箱／手机、累计与今日起课数。登录页与注册页均落在应用目录内：登录调用框架公开接口 `/api/user/login`；注册页改为「手机注册（默认）/ 邮箱注册」双 Tab，验证码由「统一登录」（`cmspro.sso`）提供，本应用只负责校验后建号并写入密码。

「我的」页的账号操作只保留「查看我的记录 / 修改密码 / 退出登录」，已移除框架「账号资料」入口。修改密码使用应用独立页 `/cmspro/dailydivine/password`，提交到 `PUT /api/cmspro/dailydivine/auth/password`，由本应用校验原密码并写入新密码，不跳转框架用户中心。

## 注册方式（1.0.4）

注册页只保留两个 Tab，不再要求用户名、确认密码：

- **手机注册（默认）**：手机号 + 手机验证码 + 密码。
- **邮箱注册**：邮箱 + 邮箱验证码 + 密码。

验证码发送由前端直接调用统一登录：

- 手机：`POST /api/cmspro/sso/auth/phone/code`
- 邮箱：`POST /api/cmspro/sso/auth/email/code`

提交注册时调用本应用接口：

- 手机：`POST /api/cmspro/dailydivine/auth/register/phone`
- 邮箱：`POST /api/cmspro/dailydivine/auth/register/email`

服务端在确认手机号／邮箱未注册后，调用统一登录的手机／邮箱验证码登录能力完成验证码校验、自动建号与登录，再写入用户填写的密码。需要先在「统一登录」后台开启手机验证码登录与邮箱验证码登录，并配置可用的短信模板／邮件通道；未安装或未启用时注册页会显示依赖提示并禁用对应提交按钮。后台「依赖应用」Tab 可查看当前依赖状态。

## 入口

| 终端 | 路径 |
| --- | --- |
| 前台 H5 | `/cmspro/dailydivine`（首页）、`/cmspro/dailydivine/method/{key}`（起课）、`/cmspro/dailydivine/history`（记录）、`/cmspro/dailydivine/me`（我的）、`/cmspro/dailydivine/login`（登录）、`/cmspro/dailydivine/register`（注册）、`/cmspro/dailydivine/password`（修改密码） |
| 公开 API | `/api/cmspro/dailydivine` |
| 后台页面 | `/admin/cmspro/dailydivine`（玩法、签文库、记录、统计、设置） |
| 后台 API | `/api/admin/cmspro/dailydivine`（按 5 个权限码分组鉴权） |
| 用户中心 | `/user/cmspro/dailydivine/history` |

## 目录结构

```
CmsproDailydivine/
├── Assets/             # 前台 CSS / JS（水墨金色风）
├── Controllers/        # Admin（后台）、Home（前台）、HomeApi（公开 API）、User（用户中心）
├── Http/Middleware/    # RequireAppPermission：后台 API 权限兜底
├── Migrations/         # 4 张业务表 + status 字段补丁
├── Models/             # Method / Text / Record / QuotaLog
├── Routes/             # admin.php、admin-api.php、home.php、home-api.php、user.php
├── Services/           # DrawService（额度与积分）、DivinationService（八种算法）、HexagramService
├── Tests/              # 应用测试（php artisan test app/Apps/CmsproDailydivine/Tests）
├── Views/              # Admin / Home / User 三端视图
├── Install.php         # 安装、卸载与默认内容导入
├── ServiceProvider.php
├── manifest.json
└── doc/
```

## 文档

- [特性清单](doc/CmsPro-每日一签-特性清单.md)
- [使用指南](doc/CmsPro-每日一签-使用指南.md)
- [扩展指南](doc/CmsPro-每日一签-扩展指南.md)

## 测试

```bash
php artisan test app/Apps/CmsproDailydivine/Tests
```

## 已知限制

未做公历转农历（小六壬／梅花按公历月日近似）；六爻为简式（不排纳甲六亲）；签文与塔罗牌义为通行本整理，上线前建议业务校对。
