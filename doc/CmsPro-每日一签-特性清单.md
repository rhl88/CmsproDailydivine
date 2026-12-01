# CmsPro 每日一签 · 特性清单

> 应用标识：`cmspro.dailydivine`
> 目录：`app/Apps/CmsproDailydivine`
> 当前版本：1.0.5
> 依赖：`points`（积分应用，超出免费次数续签时使用）、`cmspro.sso`（统一登录，提供注册用手机／邮箱验证码）

## 一、应用定位

面向 C 端访客的轻量占卜应用：无需登录即可起课，登录后可续签并沉淀个人签运记录；后台可维护玩法开关、签文库文本与每日统计。全部起课在服务端计算，签文入库，便于统计与回看。

## 二、八种玩法

| 玩法 | 标识 | 起课方式 | 产出 |
| --- | --- | --- | --- |
| 周易卦签 | `zhouyi` | 随机取六十四卦之一，另起一爻为动 | 本卦、动爻、变卦、上下卦 |
| 数字卦 | `number` | 报三个数：上卦数、下卦数、动爻数 | 本卦、动爻、变卦 |
| 抽签 | `qian` | 从观音签库随机（可指定签号） | 签号、签等、签诗、解签 |
| 小六壬 | `liuren` | 农历月、日、时辰自大安顺数三宫 | 月宫、日宫、时宫（主断） |
| 梅花易数 | `meihua` | 时间起卦（年支＋月＋日＋时）或两个数字起卦 | 本卦、互卦、变卦、体用生克 |
| 六爻 | `liuyao` | 三枚铜钱摇六次，三背老阳、零背老阴为动 | 六爻阴阳、动爻、变卦（简式） |
| 掷杯筊 | `beijiao` | 一掷定允否，或三掷看连断 | 圣杯／笑杯／阴杯及组合断语 |
| 塔罗牌 | `tarot` | 单张，或三张（过去／现在／未来），含正逆位 | 牌名、正逆位、牌义 |

算法要点：

- 先天八卦数：1 乾、2 兑、3 离、4 震、5 巽、6 坎、7 艮、8 坤；爻序自下而上，阳记 1、阴记 0。
- 六十四卦以爻线字符串（六位）反查签文库，保证数字卦、梅花、六爻与周易共用同一卦库。
- 动爻取模规则：`(n - 1) % 6 + 1`，即余 0 取第六爻。
- 小六壬六神顺序固定为：大安、留连、速喜、赤口、小吉、空亡。
- 结果同一入参 + 同一种子必定一致，用于实现「每日首签固定」与可复现的自动化测试。

## 三、内置内容

| 内容 | 数量 | 说明 |
| --- | --- | --- |
| 玩法定义 | 8 条 | 名称、副标题、图标、简介、排序、状态 |
| 周易卦库 | 64 卦 | 含卦名、卦辞、断语、六爻爻线、部分爻辞 |
| 观音签 | 100 支 | 含签号、签等、签诗、分维度解签 |
| 塔罗牌 | 78 张 | 22 张大阿卡纳 + 56 张小阿卡纳，含正位／逆位牌义 |
| 小六壬六神 | 6 条 | 含口诀、五行方位、对应数字、六兽 |
| 杯筊断语 | 11 条 | 单掷 3 条 + 三掷组合 7 条 + 混合兜底 1 条 |

安装时一次性导入；升级时按「method_key + code」只补缺失，不覆盖后台已改文本。

## 四、次数与积分

- 每种玩法每日独立计次，默认免费 1 次（全局配置可改，玩法可单独覆盖）。
- 免费次数内且开启「首签当天固定」时，同一天重复进入直接回放当天那一签，不重复计数。
- 免费次数用完后：
  - 未登录 → 返回「登录后可续签」；
  - 已登录 → 按玩法（或全局）配置的积分单价扣减，扣分失败不落库。
- 扣分来源渠道：`cmspro.dailydivine.draw`，可在积分应用后台核对流水。

## 五、数据表

| 表 | 用途 | 关键字段 |
| --- | --- | --- |
| `app_cmspro_dailydivine_methods` | 玩法定义 | `method_key`（唯一）、`status`、`sort`、`daily_free_limit`、`point_cost` |
| `app_cmspro_dailydivine_texts` | 签文库 | `method_key` + `code`（联合唯一）、`title`、`level`、`content`、`detail`、`extra`(json) |
| `app_cmspro_dailydivine_records` | 起课记录 | `user_id`、`visitor_id`、`method_key`、`result`(json)、`is_free`、`point_cost`、`ip`、`draw_date`、`status` |
| `app_cmspro_dailydivine_quota_logs` | 每日额度流水 | `quota_key` + `method_key` + `draw_date`（联合唯一）、`free_used`、`paid_count`、`status` |

## 六、终端与入口

| 终端 | 路径 | 说明 |
| --- | --- | --- |
| 前台 H5 | `/cmspro/dailydivine` | 首页、`/method/{key}` 起课、`/history` 记录、`/me` 我的、`/login` 登录、`/register` 注册、`/password` 修改密码 |
| 公开 API | `/api/cmspro/dailydivine` | 玩法列表、额度、起课、结果回看、历史 |
| 后台页面 | `/admin/cmspro/dailydivine` | 玩法管理、签文库、抽签记录、每日统计、应用设置 |
| 后台 API | `/api/admin/cmspro/dailydivine` | 上述页面的 JSON 接口 |
| 用户中心 | `/user/cmspro/dailydivine/history` | 登录用户的签运记录 |

后台菜单 5 项、用户菜单 1 项、首页入口 1 项，安装启用后自动写入。

## 七、权限

| 权限码 | 名称 |
| --- | --- |
| `cmspro.dailydivine.method.manage` | 玩法管理 |
| `cmspro.dailydivine.text.manage` | 签文库管理 |
| `cmspro.dailydivine.record.view` | 抽签记录查看 |
| `cmspro.dailydivine.stat.view` | 每日统计查看 |
| `cmspro.dailydivine.setting.manage` | 应用设置管理 |

## 八、接口与鉴权约定（1.0.1）

- 后台 API 全部返回 `App\Http\Responses\ApiResponse` 结构（`code` / `message` / `data` / `timestamp`），列表接口用 `ApiResponse::paginate()`，数据位于 `data.items` 与 `data.pagination`；前端 `parseData` 按此取值。
- 后台 API 按 5 个权限码分组，经 `Http/Middleware/RequireAppPermission` 校验当前管理员权限，无权限返回 `40101`，未登录返回 `40003`。
- 参数校验失败统一返回业务码 `40001`（HTTP 200），不返回 422，避免前端拿到框架异常页。
- 时间字段统一输出模型 casts 值（`Y-m-d H:i:s`），前后端均不做二次 `format()`。
- 起课成功、积分扣减失败、额度拦截写入 `Log` 通道（`[cmspro.dailydivine][draw]`），不记录用户隐私字段。
- 额度读取改为批量：首页与玩法列表一次 `whereIn` 查出全部玩法额度，避免 8 次 N+1 查询。

## 九、前台界面规范（1.0.1–1.0.2）

- 字体回归系统字体栈（`-apple-system` / `PingFang SC` / `Microsoft YaHei` 等），不再自定义衬线字体族。
- 字号收敛为 24 / 18 / 14 / 12 四级；间距统一取 5 的倍数变量（`--gap-xs`～`--gap-xl`）。
- 四级断点：`<360` 单列、`360–767` 双列、`≥768` 三列、`≥1024` 四列；容器 640 / 720 / 920px。
- 触控目标 ≥44px，输入框字号 16px（避免 iOS 聚焦缩放）；固定 Toast 底部叠加 `env(safe-area-inset-bottom)`。
- 起课等待期按八种玩法播放各自的「起课仪式」动画；历史回看仍使用静态骨架屏，不使用无限循环动画；已补 `prefers-reduced-motion` 降级。
- 起课仪式动画设计例外：均为**一次性序列**（`animation-iteration-count: 1`，不循环），单段动画 ≤0.5s，整段序列约 0.7–1.1s，与接口请求 `Promise.all` 合并，最短展示 1.1s；动画状态在固定高度容器（144px）内完成，不引起页面抖动。
  - 周易卦签：卦盘四正刻度随落爻逐个闪亮，六爻自下而上落定（阴爻中段镂空）
  - 数字卦：1／2／3 三数块依次点亮，上下两卦合拢，右下角落朱砂「卦」印
  - 抽签：签筒摆动着筒口泛光，五支签高低错落，一支带朱砂签头自筒中抽出
  - 小六壬：掌诀六宫（大安／留连／速喜／赤口／小吉／空亡）排布，指尖依次点按三宫并荡开波纹
  - 梅花易数：五瓣梅花旋转绽放、花心定光，三爻现于花下并标出体／用
  - 六爻：卦盘内三枚方孔铜钱错时翻掷、溅出金光，六爻随后渐现
  - 掷杯筊：两片筊杯错时抛起、翻转落地弹跳，落地处荡开波纹（一凸一凹呈一正一反）
  - 塔罗牌：三张带星纹牌背洗牌错位、扇形展开后依次翻开，并各扫过一道光
- 结果区入场：杯筊三项与塔罗牌阵按序弹入／逐张翻出（每项间隔 0.07s）。
- 全局微交互（一次性，≤0.5s）：首页玩法卡图标悬停上浮＋光晕（仅 `hover: hover` 设备）、起课按钮按下中心涟漪、结果标题入场扫过一道光带。
- 公共底部导航：首页 / 记录 / 我的 三项（`Views/Home/partials/bottom-nav.blade.php`，在 `Home.layouts.app` 引入，前台首页、起课页、记录页共用；登录／注册页隐藏）；`position:fixed` 底部贴合、单项触控高 52px、叠加 `env(safe-area-inset-bottom)`、活动项金色高亮并在顶部显示 2px 光条；页面容器预留 56px 底部内边距避免遮挡内容，Toast 位置同步上移。当前页判定：路径含 `history` 高亮「记录」，`/me`、`/login`、`/register` 高亮「我的」，其余高亮「首页」。
- 图标全部改用 Font Awesome 或汉字文案（圣／笑／阴），不使用 Unicode 卦象符号作图标。
- 应用图标 `icon.svg`：512 视框、墨蓝圆角底 + 金属金渐变三爻（上阴、中阳、下阳）+ 双环与签头菱形，缩放到 128/48/32 仍保留识别特征。

### 色调风格与去「AI 味」（1.0.2）

- 后台「应用设置 → 色调风格」为第 4 个 Tab：2×2 卡片（三色色块 + 名称 + 一句描述 + 选中态「已选」），四套方案 `ink` 墨金（默认）／`celadon` 青瓷／`paper` 宣纸（浅色）／`dusk` 暮蓝；保存到配置项 `app_cmspro_dailydivine_theme`，旧库缺行时保存逻辑自动补建。
- 前台取色：`Home.layouts.app` 的 `<html>` 输出白名单校验后的 `data-theme`（非法值回退 `ink`）；`app.css` 以 `html[data-theme="…"]` 覆盖一组 CSS 变量，`--ink/--gold/--paper/--jade/--line/--stroke-a/--stroke-b` 及对应 `--*-rgb` 通道。
- 变量化：原硬编码的 `rgba(200,164,92…)` 等颜色全部改为 `rgba(var(--gold-rgb)…)` 形式，爻线改为 `var(--stroke-a)→var(--stroke-b)`，因此浅色主题（宣纸）可整体生效；木质签杆、铜钱等实体道具保留金属色。
- 去「AI 味」：正文光斑透明度 .10/.08 → .07/.05，玩法卡角落径向光 .14 → .06，图标悬停光晕 .28 → .16；宣纸主题额外叠一层极淡纸纤维横纹并去掉卡片阴影，四套配色均避开紫、霓虹与大面积渐变。
- 积分类型下拉：由数字输入改为下拉单选，选项实时读取积分应用 `app_points_types`（名称＋单位，停用类型标注「已停用」）；未安装积分应用时字段禁用并提示「未安装积分应用」，已安装但未启用、或已安装但无类型时分别给出对应提示；保存时若积分类型表存在，校验所选类型必须真实存在（否则返回 40001）。

### 自定义色调（1.0.2）

- 色调 Tab 第 5 张卡片「自定义」：可设置底色、主色、文字色三色，支持原生取色器与 `#RRGGBB` 手输双向同步；下方实时预览标题与副标题，底色与文字色对比度低于 3:1 时给出警示。
- 存储：`theme=custom` + `theme_custom_ink` / `theme_custom_gold` / `theme_custom_paper` 三个配置项；保存时主题为 custom 必须三色齐全，任一非法格式（非 `#RRGGBB`）返回 40001。
- 色板推导：`helpers.php` 的 `cmspro_dailydivine_custom_theme_palette()` 由三色推出 `--ink-2/--ink-3`（抬高卡片层）、`--paper-dim`（副文字）、`--gold-soft`、`--line`、`--stroke-a/b` 与 RGB 通道；原始三色保持用户选择。
- 深浅判定：按相对亮度判断底色，浅色底自动追加 `data-tone-light="1"`，启用纸纤维横纹并收敛卡片阴影；前台 `<html>` 直接内联这组变量，无需额外样式表。
- 非法/缺失配置回退：读取时统一归一化十六进制，异常值回退墨金默认色，避免前台出现不可读配色。

### 前台账号与登录（1.0.5）

- 三项底部导航：首页 / 记录 / 我的；「记录」指向 `/history`，「我的」指向 `/me`。
- 应用独立页面：`/login`、`/register`、`/password`、`/me`，均复用前台布局、主题与 CSS 变量；登录／注册／修改密码页通过 `$hideNav` 隐藏底部导航，避免游客在账号页反复切换。
- `/me`：展示头像（无头像时显示昵称首字）、昵称、用户名、用户组、个性签名、邮箱、手机号、最近登录时间，以及累计起课／今日起课／加入时间三项统计；操作区仅保留查看记录、修改密码、退出登录，已移除框架「账号资料」入口。统计数据按当前 `user_id` 与 `draw_date` 聚合，不混入游客记录。
- 游客拦截：未登录访问 `/me` 或 `/password` 时 302 到 `/login?redirect=...`；回跳地址只接受站内相对路径（以 `/` 开头且不以 `//` 开头），防止开放重定向。登录成功或注册成功后回到该地址。
- 登录复用框架公开接口 `POST /api/user/login`（账号按内容分流为 username／email／phone，携带 `remember`、按需 `captcha`），退出 `POST /api/user/logout`。
- 修改密码：`/password` 表单填写原密码、新密码、确认新密码，提交 `PUT /api/cmspro/dailydivine/auth/password`；服务端校验当前登录态、原密码与新密码长度，成功后就地更新密码，不跳转框架 `/user/account/password`。
- 注册页为「手机注册（默认）/ 邮箱注册」双 Tab：手机填手机号、手机验证码、密码；邮箱填邮箱、邮箱验证码、密码。验证码发送调用统一登录 `POST /api/cmspro/sso/auth/phone/code`、`POST /api/cmspro/sso/auth/email/code`。
- 注册提交调用本应用 `POST /api/cmspro/dailydivine/auth/register/phone`、`POST /api/cmspro/dailydivine/auth/register/email`；服务端确认账号不存在后，调用统一登录 `phoneLogin`／`emailLogin` 完成验证码校验、自动建号与登录，再写入用户填写的密码。
- 依赖状态：`helpers.php` 的 `cmspro_dailydivine_sso_context()` 统一读取统一登录安装／启用、手机／邮箱登录开关、短信与邮件通道状态；注册页据此显示提示并禁用不可用通道，后台「依赖应用」Tab 展示同一状态。
- 验证码：登录页由 `LoginSecurityService::issueCaptcha($request, 'user')` 注入 `captcha_enabled` / `captcha_image`，仅启用时渲染，点击图片刷新 `GET /api/login-security/user`；注册页两个通道各自 60 秒倒计时。
- 表单提交统一走 `Assets/js/auth.js`：CSRF 取 `meta[name=csrf-token]`，兼容 Laravel 422（`errors`）与统一登录 `{message}`／框架 `{data}` 错误结构；登录失败后自动刷新验证码。退出登录由 `Assets/js/me.js` 二次确认后调用接口，成功回首页。

## 十、已知限制（务请知悉）

1. **未做公历转农历**：小六壬与梅花时间起卦按「农历月／日／时辰」推算，默认取当前公历月日近似，页面上由用户自行校准；如需精确，应在后台或前端补充农历选择。
2. **六爻为简式**：只排六爻阴阳、动爻与变卦，未排纳甲、六亲、世应；结果 meta 中已明确标注。
3. **签文文本为参考文本**：周易卦辞按通行本录入，观音签诗与塔罗牌义为通行解读整理，非逐字古籍校勘；上线前建议由业务方校对后台文本。
4. **塔罗牌义为现代通行解读**，不含特定流派的专属牌阵体系。
5. 掷杯筊概率按 圣 50% / 笑 25% / 阴 25% 模拟。
