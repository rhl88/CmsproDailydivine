# CmsPro 每日一签 · 特性清单

> 应用标识：`cmspro.dailydivine`
> 目录：`app/Apps/CmsproDailydivine`
> 当前版本：1.0.1
> 依赖：`points`（积分应用，超出免费次数续签时使用）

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
| 前台 H5 | `/cmspro/dailydivine` | 首页、`/method/{key}` 起课页、`/history` 我的签运 |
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

## 九、前台界面规范（1.0.1）

- 字体回归系统字体栈（`-apple-system` / `PingFang SC` / `Microsoft YaHei` 等），不再自定义衬线字体族。
- 字号收敛为 24 / 18 / 14 / 12 四级；间距统一取 5 的倍数变量（`--gap-xs`～`--gap-xl`）。
- 四级断点：`<360` 单列、`360–767` 双列、`≥768` 三列、`≥1024` 四列；容器 640 / 720 / 920px。
- 触控目标 ≥44px，输入框字号 16px（避免 iOS 聚焦缩放）；固定 Toast 底部叠加 `env(safe-area-inset-bottom)`。
- 起课与回看等待期使用静态骨架屏，不使用无限循环动画；已补 `prefers-reduced-motion` 降级。
- 图标全部改用 Font Awesome 或汉字文案（圣／笑／阴），不使用 Unicode 卦象符号作图标。

## 十、已知限制（务请知悉）

1. **未做公历转农历**：小六壬与梅花时间起卦按「农历月／日／时辰」推算，默认取当前公历月日近似，页面上由用户自行校准；如需精确，应在后台或前端补充农历选择。
2. **六爻为简式**：只排六爻阴阳、动爻与变卦，未排纳甲、六亲、世应；结果 meta 中已明确标注。
3. **签文文本为参考文本**：周易卦辞按通行本录入，观音签诗与塔罗牌义为通行解读整理，非逐字古籍校勘；上线前建议由业务方校对后台文本。
4. **塔罗牌义为现代通行解读**，不含特定流派的专属牌阵体系。
5. 掷杯筊概率按 圣 50% / 笑 25% / 阴 25% 模拟。
