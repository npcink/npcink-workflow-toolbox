# 脱密对话助手 — 产品边界 v1（已定稿）

> **Status:** 已定稿 v1（产品方 2026-10-20 按建议拍板 §11）  
> **Date:** 2026-10-20（Asia/Shanghai）  
> **Filename:** `deidentified-assistant-boundary-v1.md`（自 `*-draft*` 升格）  
> **Related:** [insight-pack-cloud-qa-cli.md](insight-pack-cloud-qa-cli.md)（巡检摘要验证）、[content-structure-pack-cloud-qa-cli.md](content-structure-pack-cloud-qa-cli.md)（内容结构验证）、[site-ops-cloud-analysis-contract.md](site-ops-cloud-analysis-contract.md)、[boundary.md](boundary.md)（Site Check 硬边界）、[cross-repo-boundary-matrix.md](cross-repo-boundary-matrix.md)、ADR-001 / ADR-008

---

## 当前 UI 覆盖决议 — 2026-11-10

用户同意[运营单入口问答](admin-operator-focus-2026-11-10.md)，覆盖下文旧版
「本阶段不做自动选包/保留选择器」约定。本次仅允许一次不含站点数据的 no-store
问题判断，随后最多消费一个既有来源；含糊/跨来源先澄清，不新增包、全包预取、
多轮聊天、通用 Agent、持久编排或写权限。四包禁止正文、独立公开资料问答的引用
校验与全部既有暂停继续有效。

2026-11-10 后续：用户只描述问题，相关背景由所选既有来源按需自动准备；不让用户
复制版本、插件、文章数量、已有配置或选择资料包。慢速/上传/资源类问题可先用
环境清单给第一步排障，不把“尚无测速”误判为无法使用已有背景。仅对系统读不到的
关键现象澄清，先答本次问题，不默认套用全站巡检或补资料模板。采集字段、隐私、
只读和最多一个来源的限制不变；环境清单依然不等于真实测速或原因确诊。

2026-11-25：同意在原卡片内加[同一问题的补充与复查](admin-operator-focus-2026-11-10.md#单入口问答合同)。
每次仍最多使用一个既有来源，只转交原问题和最多两条站长自述，不回传旧答案。
复查选到站点摘要时重新组装数据，不实际测试上传，也不刷新公开内容索引。
不新增持久会话、写入、审批或后台任务；Cloud 传输和原问答路径的存储策略不变。

图片或媒体上传失败的中英文等价问法走本地单值比较：先补齐可判断的文件大小，随后
只读取当前 `wp_max_upload_size()`（复查也只再读这一项），依据为 `upload_limit`，
不是 `site_summary`，也不是新的环境摘要。它不发送该问题到 Cloud、不实际上传、
不把限内或上限未知说成已检查环境或已确诊故障；其余问题保持原来的资料选择和传输。

2026-12-04 开发验收例外：仅当 WordPress 环境为 `local` 或 `development`，且在
服务端显式设置 `NPCINK_TOOLBOX_SMART_ASK_UPLOAD_LIMIT_PILOT` 为 `true` 时，
管理员的无附件、无绑定图片、非 `local_only` 问答可由 Cloud 选择 `upload_limit`。
不以问法命中作为试验开关，不读数据再选工具。引导模型从现有来源中择一；只有
返回经 Toolbox 校验的无参数 `upload_limit` 路由，才读取一次 `wp_max_upload_size()`。
只发一次已签名的 `no_store` 选择请求，零重试、无候选回退；上限字节数不发回 Cloud。
WordPress 本地按明确单位比较（MB 与 MiB 不混用）；文件大小不明时显示已知上限，
提示如果遇到上传失败，可补充实际文件大小。选择失败不会读取或猜测。答复不代表已上传、
环境检测或确诊。默认关闭，不改变生产、附件和本地专用路径，不新增能力注册表、提案、
写入或后台执行。

2026-12-14 续步例外：同时启用既有 `NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW` 时，
确定未超限、非复查且存在标记为只读的 Toolkit 环境快照，才允许再做一次模型决定。
沿用已脱敏问题与补充，仅新增 `file_size_within_wp_limit: true`，不转交上限数值、目录、
环境清单或工具结果。模型只能结束、请求现场报错，或用固定 `runtime` 参数读取一次
既有快照。只在本地使用上传基目录可写这一布尔值；不可写是观察到的障碍，目录可写也
不代表完整上传路径可用。第二次模型决定或读工具失败时保留第一份事实，提示检查未完成。
没有第三次调用或写入，不改变原有附件、图片、复查和共享环境路径。

同一开发验收另有独立默认关闭的 `NPCINK_TOOLBOX_SMART_ASK_ARTICLE_CHECK_PILOT`。
模型可选择 `article_check`，但不能传参。明确提供的一个 `#文章ID` 只在本地保留，
选择提示中替换为占位符。WordPress 在验证模型选择后只读取该 ID；检查限于当前用户
可读的公开、已发布、不设密码的文章，复用编辑器的重复中文标点规则。最多检查已保存
内容的前 64 KiB，截断时如实提示，不渲染文章、不返回正文、不再调用 Cloud。缺少或
冲突的 ID 要求澄清，草稿、私密或受保护的文章请走编辑器现有流程。

## 0. 本文定位

2026-10-30：智能提问新增的「本站公开内容」遵循独立的
[公开资料问答合同](site-content-answer-v1.md)，复用已同意交付的 Cloud Site Knowledge。
它不是脱密 pack，不改变本文四包的禁止正文规则，也不采集或上送本站正文。


- 这是**已定稿的产品边界**，不是第二控制面、不是 Ability/工作流注册表、不是审批库。
- 硬边界仍以 `docs/boundary.md` 与既有 Site Ops 隐私合同为准；本稿对齐「脱密 pack + 对话/CLI」方向。
- 与已合入 master 的 MVP（PR `#289`，加载/429 UX `#290`）及第二包接线 PR 对齐；第三包仍延后（见 §3 / §11）。

### 已断言（与 `#289` / `#290` 一致，可按实现核对）

| 断言 | 事实锚点 |
| --- | --- |
| 入口仓是 Toolbox | Admin + REST；Addon 不做第二产品面 |
| MVP 第一包 | `site_ops_insight_pack.v1`（本地 Collector → Insight_Builder） |
| 第二包（内容结构） | `content_structure_insight_pack.v1`（本地 Builder；Site Profile Ask） |
| 写姿态 | `suggestion_only`；不直写 WP；不自动 Core proposal |
| 运输 | 推理在 Cloud；签名/runtime 经 Addon |
| 通道 | `hosted_ai_content_support.v1`（验证用）；**不**走已暂停的 `cloud_inspection` / Site Ops Cloud detail |
| 验证面 | 巡检：REST + CLI + Site Check Ask；内容结构：REST + CLI + **站点资料** Ask（内部试用） |
| Ask UX | 进行中态 + Cloud 忙位/429 中文提示（`#290`） |

---

## 1. 目标

- 在 **Toolbox** 提供一处对话式排查入口，帮助站长/运营用自然语言理解「站点怎么了、先看什么、接着走哪条既有工作流」。
- 对话只消费**已脱密、有界的合同数据包**（on-demand pack），不把固定按钮矩阵扩成「通用 AI 控制台」。
- **Cloud** 只做托管推理 / 语义归纳（`suggestion_only`）；**写入**仍走 **Toolkit 能力 + Core 提案/预检/审计**（及既有 Adapter 通道）。
- **Addon** 仅作签名运输与 entitlement/health 读取，**不**新增第二套控制面、能力注册表、审批库或写路径。
- 助手**消费合同与投影**；`cloud_inspection` 等仍处可逆暂停时，不得绕过暂停去调用对应 Cloud 提交面。

---

## 2. 非目标

2026-12-01 附件例外：桌面智能提问可在浏览器读取并选取文件文本，经现有只读文本接口作答。格式、限制和数据边界见[附件合同](smart-ask-attachment-dependencies.md)。

2026-12-04 隔离浏览器例外：仅在显式开启的开发站点，用现有 Toolkit 能力验证「搜索已发布文章 → 按需做发布前检查」。第二次模型请求只接收匹配数量、截断标志和可选的一次请求内引用。检索出的文章字段与检查结果不发往云端。详见[预览合同](smart-ask-article-read-preview-2026-12-04.md)。

- 不做固定功能按钮替代品，也不为对话单独开「万能按钮」准入（ADR-008 / `fixed-button-contract-table.json`）。
- 不做第二套 Site Check / Nightly / 巡检 UI；不复活已暂停的 Cloud inspection 提交/重试默认入口。
- 不在 Toolbox / Addon / Cloud 任一侧建立：本地队列、自定义 run 表、审批真相、provider/model 路由真相、计费真相、WP 直写执行器。
- 不上传正文全文、评论原文、私信、邮件、IP、密钥、原始日志、未公开内容。
- 不把对话回复直接写成 WP 变更；任何写意图最多产出**可审阅的 handoff 候选**，由既有治理链路落地。
- **不新开完整多轮对话产品壳**；第三包门禁已在 M4 `#1177` drain 验证后放开（见 §6.2 / §11）；第四包「环境与性能清单」已接线（配置/清单 only，非测速）。

---

## 3. 数据包清单（完整 v1 意向；MVP 仅巡检摘要）

完整 v1 按需拉取下表；**当前已接线：「巡检摘要」+「内容结构摘要」**。其余三包仍为意向清单；未点名的 pack 不预取。**不做第二套完整对话壳。**新字段必须先补合同再接线（Reuse first）。

| 用户可见名 | 状态 | 意图 | 优先复用（投影既有真相，不新造） |
| --- | --- | --- | --- |
| **巡检摘要** | **MVP 已接线**（`#289`） | 当前本地巡检结论与优先处理队列 | `site_ops_insight_pack.v1`；本地确定性扫描；**不**默认触发已暂停的 Cloud inspection |
| **内容结构摘要**（第二包） | **已接线** | 内容形态与结构量级 / SEO·内容健康类脱密摘要 | `content_structure_insight_pack.v1`（发布计数 / taxonomy shape / 公开标题样本；非正文）；仍 `suggestion_only` |
| **页面质量摘要**（第三包） | **已接线（本 PR）** | 页面基础完备度（简介/封面/过短/标题层级/文内缺 alt 等抽样） | `page_quality_insight_pack.v1`；分层抽样；`suggestion_only`；**非** Lighthouse/测速 |
| **环境与性能清单**（第四包） | **已接线（本 PR）** | WP/PHP/插件主题版本与粗信号清单 | `environment_performance_insight_pack.v1`；`measurement_kind=config_and_inventory_only`；**非**测速 |
| 站点概况 | 延后 | 站点身份与就绪度一览 | insight pack 内站点/上下文摘要；Site Context / Cloud readiness 投影 |
| 近期错误 / 健康信号 | 延后 | 有界健康与失败信号 | ops health / 连接与 runtime 失败投影（错误码级，非 raw log） |
| Cloud 连接与用量状态 | 延后 | 连接是否可用、窄配额 / entitlement | `cloud_runtime` / nightly entitlement 窄读；非计费后台 |

> **已定：** 五包名称为完整 v1 意向清单；**第二包「内容结构摘要」已接线**。**第三包「页面质量摘要」**（`page_quality_insight_pack.v1`）在 M4 `#1177` drain 验证后由产品显式放开（2026-10-22），本 PR 接线。**第四包「环境与性能清单」**（`environment_performance_insight_pack.v1`）本 PR 接线；`measurement_kind=config_and_inventory_only`，非测速。

## 3.1 四包对照表（已接线）

| 包 | 目的 | 抽样 / 清单 | 明确不做 |
| --- | --- | --- | --- |
| `site_ops_insight_pack.v1`（巡检摘要） | 本地巡检结论与优先处理队列 | 本地 Snapshot 有界样本（公开帖/媒体/评论信号计数） | 不写 WP；不默认走已暂停 `cloud_inspection`；不上传评论原文/PII |
| `content_structure_insight_pack.v1`（内容结构） | SEO / 内容健康类脱密结构摘要 | 发布日分层抽样（默认约 60）；公开标题 + 结构布尔/比率 | 不上传正文；不谈流量/排名；不自动改元数据 |
| `page_quality_insight_pack.v1`（页面质量） | 单页基础完备度（简介/封面/过短/标题层级/文内缺 alt） | 同分层抽样；`title_samples` 含 `title`/`title_length`/`word_count`/`missing_alt_count` | 不跑 Lighthouse；不写 SEO；不声称排名；不自动修复 |
| `environment_performance_insight_pack.v1`（环境与性能） | 环境/配置清单与粗信号建议 | **无内容抽样**；WP/PHP/内存/主题/插件≤40 + 调试/对象缓存布尔；`measurement_kind=config_and_inventory_only` | 不测速、不伪分数、不改配置、不上传密钥/路径/phpinfo/原始日志 |

> Ask 通道四包均为 `hosted_ai_content_support.v1` + `suggestion_only`；Cloud 失败不做本地假答复。正式 UI 仍为智能提问选择器（本阶段**不做**自动选包 / 单框编排）。



---

## 4. 红线 — 什么可出站 / Cloud 可见什么

继承 `site_ops_cloud_analysis_request.v1`、Site Check（`boundary.md`）与 Snapshot `privacy` 标志。对话 / insight-pack-qa 上行载荷适用同一套。

### 4.1 不得离开站点（不得进入 Cloud 推理载荷）

- 文章/页面**正文**、修订差、私有草稿全文；
- 评论**原文**、作者邮箱、评论 IP、User-Agent；
- 用户邮箱/电话、登录名以外的可识别 PII；
- provider / API **密钥**、签名材料、原始请求日志；
- 未批准或非公开内容；媒体原文件二进制；
- 原始私密 URL、会话 cookie、完整数据库/配置导出。

本地 Snapshot 对评论侧已声明：`comment_text_returned=false`、`author_email_returned=false`、`ip_address_returned=false`、`user_agent_returned=false`（见 `Site_Ops_Snapshot_Collector`）。

### 4.2 允许进入脱密包 / Cloud 可见（有界）

- 公开聚合计数、taxonomy 形状、脱敏 finding 摘要；
- 错误码与高阶连接/就绪状态；
- 已批准评论的**信号计数**（非原文）；
- 操作员在 Ask/CLI 中输入的**问题文案**（与 pack 一并送 Hosted AI；仍不附带上述禁止字段）。

### 4.3 Cloud 返回约束

- `write_posture=suggestion_only`
- `direct_wordpress_write=false`
- 不自动创建 Core proposal
- 不发明 finding / 凭据 / 私密内容（Ask 系统提示已约束）

运行时禁止塞入 Cloud `RuntimePayload`（`extra=forbid`）的键：`summary_prompt_mode`、`http_timeout_seconds`、`connect_timeout_seconds` — 见验证手册。

---

## 5. 仓职责（边界，非第二控制面）

| 仓 | 职责 | 明确不做 |
| --- | --- | --- |
| **Toolbox** | 对话/Ask UI、pack 本地组装、展示建议与既有工作流深链；**v1.1 多 pack 编排归属 Toolbox** | 不拥有审批/审计真相；不直写 WP；不把 Addon 当第二产品面 |
| **Cloud Addon** | 签名运输、`execute_runtime`、entitlement/health 只读桥 | 无第二控制面、无能力/工作流注册表、无 WP 写 |
| **Npcink Cloud** | 托管推理与语义归纳、用量/entitlement 证据 | 无 WP 控制面真相；不绕过暂停键；不发明 finding |
| **Toolkit** | 可复用 Ability / 计划合同；写回调只在宿主批准上下文下 | 无 provider 路由、无队列/调度真相 |
| **Core（+ Adapter）** | 提案、审批、预检、审计；对外客户端写通道 | 无托管模型执行、无 Toolbox UI 状态 |

---

## 6. MVP / 完整 v1 / v1.1

### 6.1 MVP（已合入 `#289` + `#290` — 当前验证切片）

**目标：** 用最小竖切验证「脱密 pack + 一问一答」是否值得继续扩包。

| 项 | MVP 范围（已实现） |
| --- | --- |
| 入口 | **智能提问** → 选择「本次站点检查」（站点检查→当前检查 有「去智能提问」链接）；另有 REST + CLI |
| 唯一 on-demand pack | **`site_ops_insight_pack.v1` only** |
| 其它四包 | 全部延后（§3）；第二包见 §11 |
| Cloud | `hosted_ai_content_support.v1` + 本地 pack；`suggestion_only`；禁止 WP 写；不建 Core proposal |
| `cloud_inspection` | **只吃本地 pack**；不调用 `run_site_ops_cloud_analysis` /「Use Cloud detail」 |
| 输出 | 自然语言建议（Markdown 安全渲染）+ `run_id`；写意图不执行 |
| UX | 进行中态；忙位/429 中文提示（`#290`） |
| 明确未做 | 完整多轮对话壳、pack 多选 UI、新审计表、新固定按钮、Addon 第二控制面、第二脱密包代码 |

验证手册：[insight-pack-cloud-qa-cli.md](insight-pack-cloud-qa-cli.md)。

### 6.2 完整 v1（第二包已接线）

- 按 §3 / §11：第二包 **内容结构摘要** 已接线；第三包 **页面质量摘要** 已接线；第四包 **环境与性能清单**（`environment_performance_insight_pack.v1`）本 PR 接线。
- 仍尊重 `cloud_inspection` 等可逆暂停。
- Ask（巡检）与 Generate site check **双轨并存**；内容结构 Ask 挂在 **站点资料**，与巡检 Ask 入口分离（见 §11）。

### 6.3 v1.1（已知缺口，不阻塞 MVP）

- ~~环境版本 pack~~ → 已接线为 `environment_performance_insight_pack.v1`（配置/清单，非测速）；
- 真实错误面（结构化近期错误，仍禁 raw log/密钥）；
- 对话侧多 pack 编排与引用证据协议（**编排归属 Toolbox**；Addon 仅 `execute_runtime`）；
- 通用用量摘要；完整 CPT census。

---

## 7. 已接线挂点

| 路径 | 现状 |
| --- | --- |
| 巡检只读拼包 REST | `GET …/site-ops/insight-pack`（`manage_options`） |
| 巡检 Ask / QA REST | `POST …/site-ops/insight-pack-qa` |
| 巡检实现 | `includes/Rest_Site_Ops_Insight_Bridges.php` |
| 巡检 Admin 薄 UI | **智能提问** → 选择「本次站点检查」 |
| 巡检 CLI | `scripts/insight-pack-cloud-qa.sh` / `.php` |
| **内容结构只读拼包 REST** | `GET …/content-structure/insight-pack`（`manage_options`） |
| **内容结构 Ask / QA REST** | `POST …/content-structure/insight-pack-qa` |
| **内容结构实现** | `includes/Content_Structure_Insight_Builder.php` + `Rest_Content_Structure_Insight_Bridges.php` |
| **内容结构 Admin 薄 UI** | **智能提问** → 选择「内容结构」（站点画像 有「去智能提问」链接；与巡检共用一个提问壳） |
| **内容结构 CLI** | `scripts/content-structure-pack-cloud-qa.sh` / `.php`；手册 `docs/content-structure-pack-cloud-qa-cli.md` |
| **页面质量只读拼包 REST** | `GET …/page-quality/insight-pack`（`manage_options`） |
| **页面质量 Ask / QA REST** | `POST …/page-quality/insight-pack-qa` |
| **页面质量实现** | `includes/Page_Quality_Insight_Builder.php` + `Rest_Page_Quality_Insight_Bridges.php` |
| **页面质量 Admin** | **智能提问** → 选择「页面质量」（白话标签；合同 id 不对站长展示） |
| **页面质量 CLI** | `scripts/page-quality-pack-cloud-qa.sh` / `.php`；手册 `docs/page-quality-pack-cloud-qa-cli.md` |
| **环境与性能只读拼包 REST** | `GET …/environment-performance/insight-pack`（`manage_options`） |
| **环境与性能 Ask / QA REST** | `POST …/environment-performance/insight-pack-qa` |
| **环境与性能实现** | `includes/Environment_Performance_Insight_Builder.php` + `Rest_Environment_Performance_Insight_Bridges.php` |
| **环境与性能 Admin** | **智能提问** → 选择「环境与性能」 |
| **环境与性能 CLI** | `scripts/environment-performance-pack-cloud-qa.sh` / `.php`；手册 `docs/environment-performance-pack-cloud-qa-cli.md` |
| 既有本地预览 | Generate site check 仍可用；与两路 Ask **三轨并存、不合并 UI** |
| 暂停的 Cloud detail | `cloud_inspection` 仍暂停；两路 Ask **均不**走该路径 |

---

## 8. 入口约定

- **巡检摘要：** Site Check → Current check 提问条（内部试用）。
- **内容结构摘要：** 统一在 **智能提问** tab（`toolbox_tab=smart-ask&ask_pack=content_structure`）；站点画像只放「去智能提问」链接。
- **完整多轮壳：** 不做（本阶段）；Ask ≠ Generate；两路 Ask 共享 hosted AI 通道，**不合并 UI**。

---

## 9. 实现切片进度（边界文档视角）

| 切片 | 内容 | 状态 |
| --- | --- | --- |
| A. 本文档 | 边界已定稿 v1 | **本 PR** |
| B. 只读 pack REST | `GET …/insight-pack` | **已合入 `#289`** |
| C. Admin 薄 Ask | 站点检查提问面板 | **已合入 `#289`**；文案去「开发测试」随本 PR |
| D. Cloud suggestion_only | Hosted content-support + pack | **已合入 `#289`** |
| UX 加载/429 | Ask 进行中 + 中文忙位 | **已合入 `#290`** |
| E. 深链增强 | 答复内系统深链编排 | 未作为独立切片强绑 |
| 第二包 UI/REST | 内容结构摘要 | **本 PR 接线**（REST + Site Profile Ask + CLI）；见 §11 |

---

## 10. 与相关文档的关系

- 操作约定（非政策）：[insight-pack-dev-notes-v1.md](insight-pack-dev-notes-v1.md)（包=后端切片、suggestion_only、白话 Guidance、本机自测与证据、不擅自改生产）。
| 文档 | 关系 |
| --- | --- |
| `docs/boundary.md` | 硬边界权威；本稿不得放宽 |
| `docs/site-ops-cloud-analysis-contract.md` | Site Ops Cloud detail 合同；MVP Ask **不**走该提交面 |
| `docs/insight-pack-cloud-qa-cli.md` | 人/AI 验证手册与 REST/CLI 操作说明 |
| `docs/ai-site-check-effect-verification-plan-2026-10-14.md` | 更广的体检/复测规划讨论；**非**本稿实施授权 |
| `AGENTS.md` Session Startup | 指向验证手册 + 本稿 |

---

## 11. 已定政策（原「待确认」已关闭）

产品方 2026-10-20 按建议定稿：

1. **五包 / 第三包：** 「巡检摘要」+「内容结构摘要」已接线。第三包 = **页面质量摘要**（`page_quality_insight_pack.v1`，页面基础完备度 de-id，`suggestion_only`）。**门禁更新（2026-10-22）：** 产品在 M4 `#1177` drain 验证后显式放开第三包；第四包 = **环境与性能清单**（`environment_performance_insight_pack.v1`，配置/清单 only，`suggestion_only`，非 Lighthouse）。
2. **授权 / 审计 v1：** 记录 `run_id` + 操作者 + 时间即可；能力门槛 = WP `manage_options`（经 `cap.toolbox.admin`）；**不另造角色、不新建审计表**。
3. **Cloud 失败降级：** 失败只展示**中文错误 + 可重试**；**不做**本地假答复 / 纯本地规则默认答复，避免双真相。
4. **Ask 文案：** 去掉「开发测试」；Ask 为**内部试用就绪**。完整多轮对话壳本阶段不做。
5. **Ask ≠ Generate：** 两条入口、共享 hosted AI 通道；**不合并 UI**；长期双轨并存。
6. **v1.1 编排归属：** 多 pack orchestration 落 **Toolbox**；Addon 只 `execute_runtime`；**不写第二控制面**（细节若需可另开 ADR，不阻塞本定稿）。

---

*本稿为脱密对话助手产品边界已定稿 v1。实现切片 B–D / 加载·429 已随 `#289` / `#290` 合入；第二包（内容结构）已接线；第三包（页面质量）与第四包（环境与性能清单）已接线。*

### 2026-12-21 四类问答共用结果读取

从 `c9e53dec` 起的本次整理，将四个 REST bridge 字节相同的私有答案读取移至 `Insight_Pack_Answer_Guidance::extract_hosted_ai_answer_text`。仍依次读取 output_text、assistant 消息、嵌套输出、message，缺失返回空串。四个入口仍各自授权、取数、脱敏和处理错误；不合并包或扩大请求。四组 REST 行为测试及六个优先级/空值样例验证。回退对照 `c9e53dec`；仅在有真实响应合同分歧时考虑分开解析。

### 公开报告 QA 范围修正（变更前归档，基线 949911e2）

- `Rest_Site_Ops_Insight_Bridges::qa_payload`（后台和 `scripts/insight-pack-cloud-qa.php`）把 WordPress 发布合计当作筛选总体并要求模型复述。合成发布 4 篇文章、1 个页面，仅取得 1 条时误称范围内 5 篇；零条缺提示。拟改为明确按修改最早优先的内容窗口，发布合计独立列示，非空答复由宿主附范围，保留空答失败。
- `Rest_Content_Structure_Insight_Bridges`、`Rest_Page_Quality_Insight_Bridges` 的 `compact_pack_for_qa`（CLI 也调用 REST 处理器）原样转发状态表、摘要草稿数和标题样本对象 ID。模拟请求确认包含这些字段。两包仅做公开结构和质量建议，不回写、不按 ID 追读；拟只保留发布统计、样本与质量依据。参照 [WordPress REST 字段选择](https://developer.wordpress.org/rest-api/using-the-rest-api/global-parameters/#_fields)，由发送端限定字段，不用问题关键词决定权限。
- 本地完整报告、Toolkit 读取、原授权与发送前复核、在途回执、计费及暂停边界不变，不新增查询或重发。验证单条、零条、查询失败、撤权、空回答与实际模拟消息。仅有明确消费者确需被撤字段且通过用途与授权审查才重开；异常时回退对应实现提交，不能自动切回宽投影或重投。

实施记录（归档 `f7d2b028` 后的本地候选）：三包已按上述范围修正。独立和配对 Toolkit `0cb2374` 的离线夹具通过；单篇成功一次最终版本复核、一次模拟发送，查询错误、旧版本、换站、换用户和发送前撤权均零发送。巡检空窗口仍允许分析其他信号，一次模拟发送，明确内容不足；空答仍失败。CLI 成功含本地范围，无效或繁忙回执各一次，不重投。结构与质量请求保留发布数和公开标题，不带状态表、草稿数或样本 ID。本地 `composer test:all`、PHPStan、PHPCS、WordPress.org 检查通过。没有新增写入或后台任务；未验真实模型、费用、正式回执、客户端自主选择或现场全量。
