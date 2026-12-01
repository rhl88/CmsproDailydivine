# CmsPro 每日一签 · 扩展指南

面向二次开发的开发者。所有改动限定在 `app/Apps/CmsproDailydivine/` 内，勿改框架保护区。

> 1.0.1 起：后台 API 统一由 `Http/Middleware/RequireAppPermission` 按 5 个权限码分组鉴权；后台列表统一用 `ApiResponse::paginate()`，前端 `parseData` 取 `data.items` / `data.pagination.total`；公共后台脚本在 `Views/Admin/partials/common.blade.php`（CSRF、401 回跳、统一弹层与错误提示）。

## 一、目录结构

```
CmsproDailydivine/
├── manifest.json                 # 应用声明：菜单/权限/配置/首页路由
├── ServiceProvider.php           # 5 组路由 + 视图命名空间 + helpers + 配置合并
├── Install.php                   # 安装/卸载/升级：迁移、配置同步、内容导入、积分渠道
├── helpers.php                   # 配置读取、URL、资源版本、应用启用判断
├── Config/dailydivine.php        # 配置默认值（数据库不可用时的兜底）
├── Http/Middleware/ForceJsonResponse.php
├── Migrations/                   # 4 张表
├── Models/                       # Method / Text / Record / QuotaLog
├── Services/
│   ├── HexagramService.php       # 八卦与六十四卦工具
│   ├── DivinationService.php     # 八种起课算法
│   ├── DrawService.php           # 限次、扣分、落库
│   └── VisitorResolver.php       # 访客标识
├── Controllers/
│   ├── Admin/                    # 玩法、签文、记录、统计、设置
│   ├── Home/                     # 首页、起课页、记录、我的、登录、注册、修改密码
│   ├── HomeApi/                  # 公开 API
│   └── User/                     # 用户中心入口
├── Routes/                       # admin / admin-api / home / home-api / user
├── Views/
│   ├── Admin/                    # 5 个后台页面 + 2 个表单页
│   └── Home/                     # H5 布局与页面（含 login / register / password / me）
├── Assets/                       # css/app.css、js/app.js、js/auth.js、js/password.js、js/me.js（安装时发布到 public/apps/cmspro.dailydivine）
├── Data/                         # 内置内容（methods.json + 各玩法 json）
├── Tests/                        # 应用级测试（basis + 3 个 Feature）
└── doc/                          # 本文档三件套
```

## 二、核心服务接口

### HexagramService

| 方法 | 说明 |
| --- | --- |
| `trigramByNumber(int $n): array` | 数字取卦（0 与 8 均取坤） |
| `linesFromTrigrams(int $upper, int $lower): string` | 上下卦合成六位爻线 |
| `splitTrigrams(string $lines): array` | 六位爻线拆上下卦 |
| `rotateLines(string $lines, array $moving): string` | 动爻翻转 |
| `mutualLines(string $lines): string` | 互卦（2-4 为下、3-5 为上） |
| `findHexagram(string $lines, array $texts): ?array` | 按爻线在卦库反查 |
| `lineView(string $lines, array $moving, array $lineTexts): array` | 自上而下的爻位视图 |
| `bodyUsingRelation(string $body, string $using): array` | 体用五行生克 |

### DivinationService

```php
$result = app(DivinationService::class)->cast(
    'meihua',                      // 玩法标识
    ['numbers' => [3, 7]],         // 形态输入（可选）
    123456,                        // 随机种子，同种子结果一致
    ['now' => now()]               // 上下文
);
```

统一出参：`method_key`、`method_name`、`code`、`title`、`subtitle`、`level`、`content`、`detail`、`extra`、`hexagram`、`meta`。

### DrawService

```php
$quota = $draw->quota($method, $userId, $visitorId);
// free_limit / free_used / free_left / paid_count / point_cost / need_login / can_draw

$outcome = $draw->draw($method, $userId, $visitorId, $ip, $input);
// result / is_free / point_cost / record / quota / replayed
```

`draw()` 顺序为：判额度 →（免费且固定时回放）→ 计算 → 扣分 → 事务写 Record 与 QuotaLog。计算或扣分失败都不会产生记录。

## 三、新增一种玩法

以「新增玩法 `xxx`」为例，按顺序改 5 处：

1. **算法**：`DivinationService::cast()` 的 `match` 增加分支，实现 `castXxx()`，返回统一结构（或复用 `buildResult()`）。
2. **标识白名单**：`MethodController::KNOWN_KEYS` 增加 `'xxx'`，后台新增玩法时才能选中。
3. **内容**：`Data/xxx.json` 按 `{ "method_key": "xxx", "items": [...] }` 组织；`Install::seedTexts()` 会自动遍历 `Data/*.json` 导入，无需改代码。
4. **玩法定义**：`Data/methods.json` 增加一条（`method_key`、`name`、`subtitle`、`icon`、`intro`、`sort`）。
5. **前端**：`Views/Home/method.blade.php` 的 `@switch($method->method_key)` 增加输入区；如需新结果形态，在 `Assets/js/app.js` 的显示函数里补渲染分支。

补充约定：

- `Text::enabledForMethod()` 一次性载入本玩法启用签文并转纯数组，按 `code` 为键；算法里直接用 `$texts[$code]`。
- 新增表或字段要走 `Migrations/`，并在 `Install::runMigrations()` 的 glob 机制下自动执行；不要改框架 `database/`。
- 新增配置项写进 `manifest.json` 的 `config_groups`，安装／升级会三向同步到 `config_items`。
- 新增色调风格（1.0.2）：在 `SettingController::THEMES` 加一条（名称／描述／三色色块），`Assets/css/app.css` 追加 `html[data-theme="你的key"] { … }` 覆盖变量组（`--ink*`、`--gold*`、`--paper*`、`--jade*`、`--line`、`--stroke-a/b` 及 `--*-rgb`），同时把新 key 加进 `update()` 的 `theme` 校验白名单与前台布局的 `data-theme` 白名单；后台设置页的色块与文案由 `THEMES` 自动渲染。
- 积分类型下拉（1.0.2）：`SettingController::pointsContext()` 通过 `apps` 表判断积分应用安装状态、`cmspro_dailydivine_app_enabled('points')` 判断启用状态，再读 `app_points_types` 生成选项；积分应用若调整类型表结构，只需同步该方法。保存时当 `app_points_types` 表存在，会追加 `exists` 校验。
- 自定义色调（1.0.2）：三色存 `theme_custom_ink/gold/paper`，由 `helpers.php` 的 `cmspro_dailydivine_custom_theme_palette()` 推导其余变量并在 `<html>` 内联输出；若要增加可调色（如朱砂印色、玉色），需同时改该方法、`Config/dailydivine.php`、manifest、设置页表单与保存校验。
- 前台账号入口（1.0.5）：`Routes/home.php` 注册 `/me`、`/login`、`/register`、`/password`；登录复用框架 `POST /api/user/login`、退出 `POST /api/user/logout`。注册页「手机注册（默认）/ 邮箱注册」双 Tab，验证码发送调用统一登录 `POST /api/cmspro/sso/auth/phone/code`、`POST /api/cmspro/sso/auth/email/code`；注册提交走本应用 `POST /api/cmspro/dailydivine/auth/register/phone`、`POST /api/cmspro/dailydivine/auth/register/email`，由 `Controllers/HomeApi/AuthController.php` 调用统一登录验证码登录能力建号后写入密码。`/password` 为应用独立修改密码页，提交 `PUT /api/cmspro/dailydivine/auth/password`，由同一控制器校验原密码并更新；`/me` 的账号操作已移除框架「账号资料」，只保留查看记录、修改密码与退出。统一登录未安装／未启用或通道未开启时，`cmspro_dailydivine_sso_context()` 返回对应状态，注册页与后台「依赖应用」Tab 据此提示；要新增注册字段，同步 `Views/Home/register.blade.php`、`Assets/js/auth.js`、`Controllers/HomeApi/AuthController.php` 三处。要改账号页展示字段，改 `Views/Home/me.blade.php` 与 `HomeController::me()`；要改修改密码交互，同步 `Views/Home/password.blade.php`、`Assets/js/password.js` 与 `Controllers/HomeApi/AuthController::changePassword()`。
- 新增前台页面时，若不想显示底部导航，在视图 `@extends` 后设置 `@php($hideNav = true)`；导航高亮判定集中在 `Views/Home/partials/bottom-nav.blade.php`，新增页面路径需同步该处。

## 四、扩展方向与落点

| 方向 | 建议落点 |
| --- | --- |
| 公历转农历 | `Services/LunarService.php`（引入农历算法表），在 `castLiuren()`、`castMeihua()` 取月日时替换 `now()` 近似 |
| 六爻纳甲六亲 | 扩展 `castLiuyao()`：按卦宫纳甲、装六亲、定世应，输出扩展 `hexagram.naJia` |
| 每日历史日历视图 | 新增 `HomeApi` 日历接口 + `Views/Home/calendar.blade.php` |
| 分享图 / 海报 | 复用框架海报能力，输出 `result` 摘要为图片；注意签名文需脱敏 |
| 多语言 | 签文库按语言分库（`method_key` 加语言后缀）或新增 `lang` 字段 + 迁移 |

## 五、升级与发布

1. 版本号改 `manifest.json` 的 `version`；
2. 数据结构变更必须新增迁移文件，保持 `up()` 幂等（`Schema::hasTable` / `hasColumn` 判断）；
3. 配置项变更改 `config_groups`，`Install::seedDefaultConfigs()` 会同步新增／改名／删除；
4. 运行测试：

```bash
php artisan test app/Apps/CmsproDailydivine/Tests
```

5. 打包前确认 `.exportignore` 中 `Tests/`、`.git/` 带尾部斜杠，并实物校验导出包不含 `.git/`；
6. 发布走根目录 `release.php`，按项目发版规范执行，禁止未经确认 push。

## 六、测试说明

`Tests/DailydivineTestCase.php` 负责：跑应用迁移 → 手动注册 ServiceProvider（测试环境应用未在安装表中）→ 通过 `Install::install()` 导入内置内容。

现有覆盖：

- `DivinationServiceTest`：八玩法均可起课、同种子结果一致、64 卦爻线唯一、数字卦定卦、小六壬落宫、杯筊三掷、塔罗三张不重复、指定签号命中。
- `DrawServiceTest`：游客首签免费落库、额度用尽拒绝、每日固定回放、访客额度独立、玩法额度独立、扣分失败不落库。
- `DivineApiTest`：玩法列表、起课、额度用尽提示、未知玩法、访客记录隔离、额度查询、注册接口依赖与建号、修改密码鉴权与原密码校验。
- `AdminApiTest`：设置保存写回、非法值 40001、色调风格保存与旧库补建、非法主题拒绝。
- `PageRenderTest`：前后台页面渲染、登录/注册/修改密码页游客跳转、我的页账号操作入口。

未覆盖：真实积分扣减（依赖 `points` 应用表与启用状态，测试环境以「积分应用未启用」分支代替验证）；后台页面的人工交互。
