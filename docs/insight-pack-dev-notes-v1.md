# Insight Pack 开发约定笔记 v1（2026-10-22）

> 从 `#289`–`#309` 实作沉淀的**操作约定**，给后续 agent / 人接手用。产品边界仍以 [deidentified-assistant-boundary-v1.md](deidentified-assistant-boundary-v1.md) 为准；各包契约以对应 `*-insight-pack-v1.md` 为准。本稿不另立政策。

## 2027-01-02｜四套专项分析：保留事实，逐步退出预设结论

**决策与状态。** 保留站点巡检、内容结构、页面质量、环境与性能这四种需求，不再分别扩建评分器。普通建议由 AI 对话回答；需要站点证据时，目标是在同一智能提问入口由获授权的 Agent 按需读取。下面的历史 UI 说明不再代表现状：`417e03fd` 已无手选包，`Smart_Ask::resolve` 的模型分流仍可经 `Rest_Controller` 使用四套旧问答。尚未切换、未删旧代码。取舍按[产品原则](development-workflow.md#ai-产品核心开发原则)。

### 基线与退出对象

四个 `includes/*_Insight_Builder.php` 共 28 处预设发现的构造点（不是 28 个独立缺陷）。各 `Rest_*_Insight_Bridges` 的问答压缩逻辑仍把部分预设发现、评分和建议交给模型。问题在于程序已替用户选定优先级，模型未必能看到与提问最相关的证据。

| 模块及构造点 | 保留可核实的事实 | 不应作为新 Agent 的预设结论 |
| --- | --- | --- |
| `Content_Structure` 6 | 发布量、分层分母、抽样数、缺失率、修改时间 | 少于 300 就单薄、180 天未改就陈旧、低频和空分类合计达 3 就失衡 |
| `Page_Quality` 9 | 标题层级、图片 ALT、摘要等信号，共用抽样 | 重复的内容评分，以及不看用途就判定结构和可访问性影响 |
| `Environment_Performance` 6 | 配置、缓存信号、插件数、明确安全检查 | 40 个插件起打 68 分、60 个升为高严重度；配置清单不能证明速度或故障原因 |
| `Site_Ops` 7 | 本地巡检、链接检查、媒体和评论汇总 | 由篇幅和内链条数合成质量分，再预排整改建议 |

先退出 AI 输入中的主观 `priority_score`、`severity`、固定影响和 `recommended_action`，不让排序截断的 `top_findings` 决定模型只能看什么。不能仅删字段名而保留同义结论或另一套评分。程序仍负责计算、来源与范围、未知值、权限、脱敏、计费、写入确认和确定性安全拦截；不把这些交给模型。明确规则的离线诊断不以购买 AI 为前提。

### 先验证内容结构，再决定是否退役

1. 同题：“本站内容结构优先该处理什么？老文章和新文章，哪批更需要补手动摘要或特色图？”比较相同站点、版本和抽样范围。沿用 Toolkit `Public_Post_Inventory` 的公开内容读取与复核、Toolbox `Public_Insight_Sampling` 的发布时间三等分。默认抽 60 条，含文章和页面，不能说成只查文章。只给各层总体数、实抽数和两项指标，不给预设建议、标题、ID、正文、草稿或地址。无样本不是零缺失；查询失败不能解释为空。最近 1–5 篇逐篇检查不是这道题的替代。
2. 已知反例（本地合成）：`taxonomy_shape()` 按数量降序取前 100 项，105 项中最后 5 项为空会报告 100 项、空项 0；`WP_Error` 和真空集都显示 0。首题不使用分类字段，后续涉及分类前必须验证完整性和失败语义。文章阅读复测也出现过把 5 个候选中读完的 2 篇说成全站只有 2 篇；验收看答案是否尊重分母，不只看调用成功。
3. 先离线比对同一份数据，确认不重复查询、不并行生成两份付费答案、撤权不交付。真实调用另核授权、费用和执行人，比较依据、可执行建议、耗时、实际账单和在途回执；不以预占当实付。过关后再按页面质量、环境与性能、站点巡检逐项验证，不为单题加路由或新建四套工具。
4. 退出前逐项核对 Smart Ask 分流、`*/insight-pack` 本地 GET、`*/insight-pack-qa` POST、CLI、`Admin_Page`、`Admin_Page_Site_Ops_Panel` 和 `Site_Ops_Cloud_Request_Builder`，保留仍依赖评分的本地消费者与旧回执。无依赖且替代通过才删除专用逻辑，不长期双跑。若数据不全、越权或重复签收，停止新接入，按归档前基线恢复对应实现，不自动重发、不清任务。仅在出现真实缺口时重开，不能据此恢复整个旧评分体系。

### 方向修正与撤回范围（2027-01-02，改动前）

以[智能提问两条主线](smart-ask-dialogue-review-p22.md)为准。下方两轮为历史试验，不再按此接入。`44f8f7e3` 在 Toolbox 预选混合文章与页面的三等分及两个指标，`c73f6ebc` 又在 `Smart_Ask` 增加 `can_read_field_coverage` 专用提示和 v5 告知。它虽拿掉评分，却仍由程序替用户选取范围；问“老文章和新文章”时甚至混入页面。当前只有本地测试调用，主线 `823125ee` 无这两个方法。没有对应上线任务或票据。

只撤回本分支的 `field_coverage`、配套采样改动、选择器声明、专属测试及未启用的 v5 文案、凭据版本和翻译。保留旧抽样、近期逐篇、普通对话、现行告知、原票据及下方试验结果，不改共享站点。恢复点 `c73f6ebc`；只有现有工具组合不能满足多个实际任务且已核清范围、授权和消费者时才重新评估统计能力，不直接恢复专项流程。验证主线差异、旧引用、四包、智能问答及同题数据边界。未来如增加汇总外发，必须先重新核对告知和授权，不能沿用文章读取授权。

### 撤回结果与现有工具组合验证（2027-01-02）

先归档 `809b2f9b`，再于 `f56f7909` 撤回上述本地候选。与 `823125ee` 比对，非文档差异为零，代码、测试及静态声明无专项候选引用。四包 REST、Smart Ask、真实 Toolkit 投影及 4175 项静态断言通过。无部署、外发、付费、内容写入或在途变更。

- **已有事实够做样本比较。** Toolkit `9cc91fb`（与 `0dba66c` 树相同）离线复用 `Smart_Ask_Projection` 的 `list-posts`，只选 `post`，以 `orderby=date`、`ASC` 和 `DESC` 各准备一次，模拟各返回 3 条，分别用当轮引用执行 `prepare_batch` → `get_bulk_publishing_checklist` → `project_batch`，字段仅 `excerpt,featured_media`。合成 6 篇，前 3 篇有图无摘要，后 3 篇有摘要无图，12 个字段吻合。列表返回顺序和权限由夹具模拟，不是实际数据库查询或模型自主选路。按年分组请求 `missing_excerpt_rate` 被拒：现有聚合指标仅数量和评论统计。
- **托管入口尚不能组合。** Cloud `3653853ac` 的 `_pending` 离线接受 `list_recent_posts(limit=3)`，拒绝附加 `order=ASC`，已提交列表后再次请求也被拒。不能把最近几篇当作新旧比较，更不能声称全站缺失率。两端取样只是可行性反例，不是默认流程。先协调现有列表工具的时间范围、读取上限和去重，另核授权；全站比例仍需适用的总体或抽样证据。
- **分工。** D 正在单独验证 Toolkit 分类与标签读取；关联计数不等于文章数。Toolbox 不新增逐题分流，未接入该能力。未来新增外发范围要单独更新告知版本、核对旧客户端和签收，不继承本文试验授权。

### 内容结构第一轮：本地事实对照，不是 Agent 验收

归档 `5c8aa410` 后，`44f8f7e3` 在原 `Content_Structure_Insight_Builder` 增加内部 `field_coverage($grant)`。沿用 Toolkit 读取和原计算，只取手动摘要和特色图是否设置，跳过正文统计、分类和评分。外层必须提供当前请求授权；本方法不授予外发权限。未注册新工具或 REST，尚无正式调用方。旧问答、巡检和在途回执不变；若联合验证无价值，撤回该候选，不保留闲置入口。

`tests/content-structure-insight-pack-rest-behavior.php` 用相同 6 条合成数据分别比对两条路径，每组 2 条。最早／中间／最新三组的手动摘要缺失率为 100%／50%／0%，特色图为 0%／50%／100%，与原统计逐组一致。另一例最早组总体 2、实抽 0，返回 `null` 而不是 0%。不能据此推断真实站点质量。

联用 Toolkit `9cc91fb`：新读取单次总体 ID 查询、单次有界取样、该夹具一次版本复核（大样本按批复核），不发模型请求。空总体不取样，查询失败、图片状态读取明确失败或撤权不交付。四包 REST 行为、CLI 模拟、PHPStan 和 4175 项静态断言通过。未验证真实站点、模型工具选择、费用、CI 或生产。下一步须先与 Addon/Cloud 核对只读授权、投递与签收，再用同题比较，不以此替代旧路径。

### 内容结构第二轮：仅 Toolbox 离线分流候选

合入 `823125ee` 的逐篇检查后，原 `site_content` 提示要求抽样问题走旧包。仅在已核验的日常单次分流且 Addon 声明 `can_read_field_coverage()` 时，允许按发布时间比较公开文章与页面的手动摘要、特色图覆盖情况。不能按指定日期、主题或单独文章类型筛选。不支持时保留原分流说明，不让客户端传工具名。候选将现有外发提示补充到字段和汇总范围，旧 v4 提示不能开启 v5 新任务；原票据仅轮询，不继承新范围。此改动不进入最近三篇的现场批次。

本地 `test:smart-ask` 模拟同题：能力关闭时可选原结构包；开启且模型选择 `site_content` 时一次分流、一次启动、无第二份回答；选择其他抽样任务仍由旧路径处理。PHPStan、静态断言及中文译文核对通过。模拟返回路由不等于真实选路，未验证界面、跨仓工具执行或签收。Addon/Cloud 尚须核对新提示与工具授权、拒绝旧客户端扩大范围、互斥和在途；不得从本候选推定已有外发授权。

## 1. 包是后端切片，不是站长产品壳

| 约定 | 含义 |
| --- | --- |
| Pack = 后端切片 | Builder + REST bridges +（可选）CLI + Guidance 术语；合同 id（如 `page_quality_insight_pack.v1`）**不对站长展示** |
| 正式 UI 现状 | 顶栏三 Tab（开始 / 站点与提问 / 图片处理）；智能提问在「站点与提问」内下拉选包；站点检查同页折叠。壳层见 [admin-ia-site-and-ask-v1.md](admin-ia-site-and-ask-v1.md) |
| 尚未做 | **单框一问 / 自动选包 / 多 pack 编排**（边界 §3.1 / §6.3 / §11.6：编排若做归属 Toolbox，本阶段不做） |
| 通道 | 一律 `hosted_ai_content_support.v1` + `write_posture=suggestion_only`；Cloud 失败只中文错误可重试，**不做本地假答复** |

四包对照（已接线）：边界 **§3.1**。

## 2. 写姿态与答法

- **`suggestion_only`**：不直写 WP；不自动建 Core proposal；最多可审阅 handoff 候选（既有治理链路）。
- **白话 Guidance**：扩展 `Insight_Pack_Answer_Guidance`（pack 常量 + glossary）；答复禁 snake_case 字段名、禁伪测速/排名/流量词；环境包用条件句（「可能拖慢」），禁断言式「会拖慢」。
- **环境包**：`measurement_kind=config_and_inventory_only`；无 Lighthouse/伪分数/密钥/路径/phpinfo/原始日志；勿在注释或字符串里写会被 wporg 扫描的 `wp-admin/includes/...` 路径字面量。

## 3. 自测与证据（本机，非生产）

| 项 | 约定 |
| --- | --- |
| 站点 | `magick-ai.local`（插件 symlink；WP-CLI 用户按站规，常见 `178`） |
| Cloud / 队列 | 需要真 Cloud 时用 **M4**；扩第三包前曾以 M4 `#1177` drain 为门禁，drain 验证后产品放开 |
| 证据目录 | `~/npcink-qa-evidence/<主题>-YYYYMMDD/`（json / md / log）；例如 `four-pack-hardening-20261022/` |
| 生产 | **未经用户点名，不改生产、不部署、不标 stale、不碰 `tmp/`** |
| 回归 | `composer lint:standards`（与 CI Static analysis advisory 同命令）+ `composer test:all`；对齐类警告用 `phpcbf`，勿改行为 |

各包 CLI 手册：`docs/insight-pack-cloud-qa-cli.md`、`content-structure-pack-cloud-qa-cli.md`、`page-quality-pack-cloud-qa-cli.md`、`environment-performance-pack-cloud-qa-cli.md`。

## 4. 卡住-run / 门禁（已发生过的事实）

- 边界曾约定：**卡住 Cloud run 未 drain 前不开第三包**。
- **2026-10-22：** M4 `#1177` drain 验证后产品显式放开；第三包（`#306`）与第四包（`#307`）已接线；四包 hardening（`#308`）；PHPCS 对齐（`#309`）。
- 本稿不提供生产 unlock 步骤；若再遇 stuck run，先在约定环境 drain / 取证，**不要**自行清生产 orphan 或改 Cloud。

## 5. 已知未做 / 旁路（勿当回归缺口误报）

完整记账见 [admin-ia-open-todos-2026-10-23.md](admin-ia-open-todos-2026-10-23.md)。摘要：

- 单框一问 / 自动选包未做；L3 结果维度 tab 待折叠（壳层 IA）。
- 生产 Cloud 可能仍旧（本机 M4 ≠ 生产）— **部署待用户决定**。
- Core handoff 英文、adapter 连接页 / WP AI 英文 success toast：已移交，本仓不动。
- year-0020 日期类显示问题、DB orphan runs（Cloud AI 未清）、mid-sync 短暂 502/busy：已知预期/旁路，非本包必修。

## 6. PR / 分支习惯（本切片相关）

- 从 `master` 开短分支；PR 正文 **Scope / Boundary / Verification / Risk**；检查绿后 **squash-merge**。
- 不 force-push `master`；不改 Toolbox 以外插件。
- github.com HTTPS 偶发不通时，可用 `gh` + `api.github.com` Git Data API 推送；SSH deploy key 可能绑其它仓，勿硬推。

## 相关文档

- [deidentified-assistant-boundary-v1.md](deidentified-assistant-boundary-v1.md) — 产品边界 / §3.1 四包对照表 / §11 政策
- [admin-ia-site-and-ask-v1.md](admin-ia-site-and-ask-v1.md) — Admin 壳层 IA（三 Tab、隐藏入口、检查→提问、降门槛）
- [admin-ia-open-todos-2026-10-23.md](admin-ia-open-todos-2026-10-23.md) — 开放待办 / 旁路记账
- [page-quality-insight-pack-v1.md](page-quality-insight-pack-v1.md) / [environment-performance-insight-pack-v1.md](environment-performance-insight-pack-v1.md) — 第三/四包契约
- [drafts/README-insight-packs-2026-10-22.md](drafts/README-insight-packs-2026-10-22.md) — 草案索引（正式稿以 `docs/*.md` 为准）
