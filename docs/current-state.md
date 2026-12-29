# Current State

Reviewed: 2026-12-08. This is the session map, not a behavior contract or a
release ledger. Follow [AGENTS.md](../AGENTS.md) for startup, read
[Boundary](boundary.md) before editing, and apply the
[development freeze](development-freeze-2026-11-09.md) before selecting work.
Use the owning contract below when summaries disagree.

[Native search pilot: evidence, boundaries and stop conditions](native-search-enhancement-2026-12-17.md) — opt-in local/development Posts and Media Library description search; off by default. Start with the 2026-12-23 closeout for current boundaries, evidence and troubleshooting.

## Product Snapshot

- **Editor:** Npcink Content Support defaults to `post` and `page` (host filter:
  `npcink_toolbox_editor_supported_post_types`). The maintained loop is formatting,
  Article Check with contextual ALT, site citations/related reading and image
  candidates. The [FAQ action](editor-body-faq-v1.md) previews suggestions for
  the current body and appends only author-selected items. The
  [credential check](article-credential-check-v1.md) is local; Article Check and
  FAQ also recheck derived outbound text in WordPress. Reviewed edits are saved
  only through the author's normal WordPress Update or Publish. The
  [single-code-block formatting pilot](editor-code-format-pilot-v1.md) is opt-in.
- **Admin:** Start, Site & Ask and Image Processing (`toolbox_tab=tools`). Start
  offers Ask and Image Processing, with lower-frequency actions under support
  details. Ordinary Site & Ask is question-first; explicit support and legacy
  links open the requested Site Check or Site Profile.
  Image Processing hosts single-image compression/conversion and watermark
  previews with reviewed Adapter/Core handoff; Toolkit owns media writes and
  recovery. Backend ALT review UI, legacy replacement routes and batch execution
  are not restored. See the [admin IA](admin-ia-site-and-ask-v1.md) and
  [single-image contract](processed-image-save-as-new-v1.md).
- **Pauses:** Cloud inspection, source drafting, new audio generation, advanced
  media batch/legacy execution and SEO/AEO/GEO specialist surfaces stay paused.
  Supported local checks, existing playback, recovery, ordinary editor tools
  and Site Knowledge remain separate. See [runtime pauses](reversible-feature-pauses-v1.md)
  and [specialist pause](seo-specialist-pause-implementation-2026-10-18.md).
  Retained routes, code and docs are not proof of enabled features.
- **Version and evidence:** GitHub source, local WordPress installation and the
  WordPress.org package are distinct. See [Version and Evidence Identities](version-and-evidence-identities.md).

## Repo Map

| Work area | Start with | Code entry |
| --- | --- | --- |
| Article editor | [Editor intent decision](editor-intent-convergence-decision.md), [Article Check](article-review-report-v1.md), [native editor write lane](decisions/ADR-006-native-editor-commit-and-governed-batch-handoff.md) | `includes/Rest_Editor_Content_Support.php`, `includes/Editor_*`, `assets/editor-content-support.js` and its helper directory |
| Smart Ask | [P22 dialogue architecture review](smart-ask-dialogue-review-p22.md), [Opt-in evidence pilot](smart-ask-evidence-pilot.md), [Integration lessons and acceptance](smart-ask-integration-lessons.md), [Operator scope](admin-operator-focus-2026-11-10.md), [deidentified boundary](deidentified-assistant-boundary-v1.md), [public site answers](site-content-answer-v1.md), [isolated article-read preview](smart-ask-article-read-preview-2026-12-04.md) | `includes/Smart_Ask.php`, `includes/Site_Content_Answer.php`, `includes/Rest_*_Insight_Bridges.php` |
| Manual Site Check | [Admin IA](admin-ia-site-and-ask-v1.md), [ADR-023: retired scheduling, quotas and weekly scan](decisions/ADR-023-retire-internal-scheduled-inspection-surfaces.md) | `includes/Admin_Page_Site_Ops_Panel.php`, `includes/Site_Ops_Insight_Builder.php` |
| Image Processing | [Single-image contract](processed-image-save-as-new-v1.md), [runtime pauses](reversible-feature-pauses-v1.md) | `includes/Admin_Page.php`, `includes/Rest_Media_Derivative_Previews.php`, `assets/admin.js` |
| Permissions and provider work | [Boundary](boundary.md), [route table](route-boundary-table.json), [architecture](architecture.md) | `includes/Rest_Controller.php`, `includes/Rest_*_Bridges.php`, `includes/Provider_Client.php`, `includes/Provider_*_Service.php` |

## Verification

- `composer test` (or `php tests/run.php --quiet`) checks static contracts. Use
  the result for the revision under review rather than a fixed count on this page.
- `composer test:all` is the default gate. For PHPStan, PHPCS, exact-diff AI
  review, and the difference between CI jobs and merge-required checks, see
  [Development Workflow](development-workflow.md#ci-and-merge-protection) and the
  [active AI review standard](platform/ai-code-review-standard-v1.md).
- Installed-browser, live WordPress and Cloud acceptance smokes are separate.
  Verify the target and revision and follow the corresponding workflow before
  running them. No local check alone proves deployment or representative quality.

## Open Debt

[Known Issues](known-issues.md#open) is the open-debt ledger. Read only the
relevant entry and its evidence. In particular, Smart Ask's representative
production API acceptance remains open even though one isolated named-public-article
case passed; see the [live acceptance blocker](smart-ask-audit-closeout-2026-11-26.md#live-api-acceptance-follow-up)
and the [December closeout matrix](smart-ask-closeout-2026-12-08.md).
The [Agent direction](decisions/ADR-021-agent-as-product-north-star-and-bounded-mvp.md)
and [December 13 handoff](smart-ask-agent-handoff-2026-12-13.md) distinguish
read-only tool composition from experiments, deployment and user acceptance.
The visual audit's bounded fixes are merged; the
[disposition](visual-audit-maintenance-2026-11-27.md) identifies deferred or
unverified states. Neither outstanding acceptance nor file size authorizes
expansion, paused-feature restoration or a structural rewrite.

Use the [documentation catalog](catalog.md) for dated closeouts and evidence.
See the [2026-12-03 ability and permission handoff](ability-governance-closeout-2026-12-03.md)
for the merged Toolbox / Toolkit / Adapter / Core changes and acceptance limits.
Keep new entries here limited to current defaults, code entry points, gates
and links; put dated results in their owning record.

## 2026-12-24 · 编辑器自备模型试点（实施前归档）

批准范围仅为已有三项编辑器功能的独立使用验证。基线 `b10ab744`：`Editor_Body_FAQ` 直接使用 Addon 的 content support，`Editor_Content_Format` 接收 Cloud v2 候选，`Rest_Editor_Content_Support::editor_related_reading_candidates` 查询 Cloud 知识库。无 Addon 时 FAQ 返回 503；官方 `ai/*` 托管上下文不能冒用。已有第三方模型的站长需要免装 Addon 使用这三项，不是要自建供应商平台。

计划：仅在开发环境由管理员明确选择本站连接器 DeepSeek Flash，保留原入口和编辑权限。WordPress AI Client 管密钥与模型，Toolbox 管任务和候选验证，不把 Cloud 的 no_store、费用或外发同意移给第三方。一次操作只能提交给一个接收方，不重试、不隐式切换；不建立索引。FAQ 复用原文校验；正文仅普通段落分段及中西文间距，受保护内容不交给模型；相关文章由原生查询提供公开标题，模型只能选择编号。不得把本地候选伪装成向量证据。只有作者手动保存才能持久化。

原有托管服务仍有其他调用方、计费与不同的数据契约，不移除。若试点通过，退出试点限制前再核对统一调用边界、真实受益、在途回执及第三方日志策略；不新建第二组按钮或长期双发。验证共存与无 Addon、拒绝及空结果、失败无回退、写入次数。默认不启用；回退到基线前等在途结束，不重发未知结果。只允许合成数据，验证预算合计 ¥1；未授权上线。

### 2026-12-24 · 自备模型试点实测（本地候选，未同步）

- 归档 `3e414dbe`，工作分支 `codex/editor-own-model-1224`。原编辑器面板的勾选仅在 local/development、管理员、已注册 DeepSeek 连接器时可见，默认关闭，不存设置。注册不等于密钥可用。`/editor/content-support` JSON 显式携带 `site_model=deepseek-flash`、整数 `post_id`，需 REST nonce、编辑建议及当前文章编辑权限。`body_faq` / `format_content` 只接受附加的 `content`；`site_related_content` 仅用 `title`，独立 intent 防止旧服务将其当成 Cloud 查询。其他功能、未勾选请求仍走原路径，不能宣传全插件脱离 Cloud 或支持任意模型。
- `Editor_Site_Model` 使用 WordPress AI Client 指定模型，不读写密钥。只接受完整结束；错误不切换供应商。正文整理只发送最多 1200 字的可往返纯段落，不处理富文本或受保护块；仅允许汉字和字母/数字间加空格及句末分段，沿用双端校验与编辑器撤销。FAQ 复用原文证据、显式勾选追加。相关文章仅筛最近 8 篇公开文章/页面，非全库召回，模型仅见标题、返回最多 3 个下标；复用本地公开性、权限、链接及插入前复核。`wordpress_titles` 不标向量，不走 Cloud 推荐反馈。查询失败报错，无候选不调用；未覆盖大型站召回、并发撤稿竞态。响应 no-store 不代表第三方不保留数据。
- 119 WP 7.2、DeepSeek 插件 1.0.3：共存时指定 Flash 基础生成 1 次；独立 CLI 进程跳过 Cloud Addon、其他 Npcink 插件及已安装 Toolbox，内存加载候选服务和其余 Toolbox 依赖。合成用户、文章缓存和 posts_pre_query 结果，HTTP 白名单与每进程一次提交限制。FAQ 1 次返回 2 条；相关文章 1 次选中借书证指南、未选饼干配方；正文整理 4 次独立试验：首次无改动，两次候选未过校验（捕获一次把 TEST119 拆开），明确字母数字不可拆后 `TEST119书屋每周开放3天。` → `TEST119 书屋每周开放 3 天。`，代码块未外发且原样保留。不是自动重试。共 7 次有 HTTP 200 / stop 回执，输入 924、输出 184 tokens，按官方高峰未命中价估算 ¥0.00332，非账单。前置脚本曾误把消息内容数组当字符串，拦截阶段中断、无 HTTP 回执，修正后才放行。未发送站点真实文章、未发布、未改共享配置或重建索引。
- 本地 `composer test:all`、PHPStan（复用主树依赖）通过；`tests/editor-site-model-fixture.php` 随 `tests/editor-content-support-behavior.php` 执行，覆盖权限、查询错误与空集、候选过滤、非法编号、截断和无回退；`tests/editor-body-faq-behavior.mjs` 覆盖显式选择及失败不重发。非完整插件安装、SQL 召回、HTTP 路由或浏览器人工验收。未做 CI、共享部署、合并或生产发布。下一步先核对 119 同文件差异与同步授权，再做 PC 编辑器复核；无新增授权不外发真文、不重复付费。回退关闭勾选并等在途结束；不要把超时当作未计费。

### 2026-12-24 · 自备模式第二轮实施前决策（恢复点 b4de9346）

批准在三项既有任务内消除试点的人为限制，不改变 Cloud 侧。`site_related_content` 先取最新八条再排序，旧文必失；改为按当前标题和已有分类标签查 WordPress 公开内容，限定每次查询及交给模型的候选量，而非限定时间。沿用标题最小外发和本地验证；没有内容证据授权，不把数据库原文、摘要或会员内容传给模型。仅借鉴 grep 检索思路，不运行命令、不复制文章或维护索引。原生文章列表搜索依赖 Addon 和向量授权，不能复用于独立模式。

`Editor_Content_Format::site_candidate` 原来回传全文，超过 1200 字直接拒绝且实测出现编号被改写；改为本地处理可验证的间距，模型只提交句界编号，避免复制全文和隐式多次收费。FAQ 不套用托管请求的 4000 字和封包限制。仍受编辑器安全容量与供应商上下文限制，不截断、不静默分批。`Editor_Site_Model` 退出固定型号布尔选择，采用显式注册供应商和文本模型，运行前复验，无自动发现外发或自动计费；旧试点未同步、无正式用户，不保留双协议。独立入口沿用当前管理员开发门禁，完成授权、费用及安装验收后再决定是否开放。Cloud 不移除，保留付费、索引、撤回和在途路径。验证历史命中、未命中与查询失败、长文、编号越界、模型撤回、权限、零写入。回退先停新请求、核对在途再恢复基线；只在召回、容量或超时实证阻塞时重开索引或分批方案。

### 2026-12-24 · 第二轮候选实测（取代第一轮试点说明，归档 0a49bd30）

[架构与用户选模入口](architecture.md#编辑器自备模型与轻量检索) · 此轮编辑器选模与 `site_models` 已由下方方案二取代；检索与生成证据仍保留。

- `Rest_Editor_Content_Support::site_related`：删除最近八篇逻辑。读取已保存标签、分类，当前标题借用 `support_tokens` 和可用的 ICU 分词，最多三次 `WP_Query` 词面查找（标题、摘要、正文）和一次分类/标签并集查询，每次最多 12 条，不限文章日期。候选按 ID 去重，复用站内公开链接核验。只把当前标题和最多 48 个合格公开标题发给模型选 0–3 个编号。不是全文外发、向量检索或全库遍历保证；无同义词召回保证，大站 LIKE 性能未测。无结果 0 次生成；查询异常、模型不可用、越界或重复编号都不改用 Cloud。原 Cloud 八条向量证据路径仅供托管用户。
- 正文整理：简单段落、标题、列表项、引用中普通段落的中西文间距在本站处理；复杂标记、链接、代码等保守跳过。仅普通长段（至少 200 字且有可分句界）请求一次分段，模型只能返回已有句界编号。无全文重写、无后台分批或失败自动补发。FAQ 自备模型只提交正文一次，沿用证据核验和手动追加。两者保留最多 50000 字符安全边界（整理含区块标记，FAQ 按正文），原始请求和模型输入分别受 262144 字节上限及模型实际能力约束。超限、截断或候选异常不应用；不承诺任意模型能容纳长文。原 Cloud FAQ 契约不变。
- `Editor_Site_Model`：不再固定 Flash。在原 REST 入口使用 `site_models` + `site_model=<provider>` 获取文本模型，生成使用 `site_model=<provider>/<model>`，只允许 WordPress 注册的非 npcink-cloud 连接器；模型列表可能联系供应商，不含文章，不等于生成。开发站管理员显式选来源和型号，生成前复查连接、型号、权限，最多一次生成。未自动切换、未额外存密钥、未新建索引或定时任务。连接撤回前已发出的请求不保证撤销收费，超时先核对原回执。
- 119 隔离进程跳过其他 Npcink 插件，候选服务内存加载，生成 HTTP 全部拦截；真实连接器列出 DeepSeek Flash、V4 Pro。WP_Query 生成的 SQL 在 18 行合成派生表上查到被 17 条新记录排在后面的 2016 年文章，3 个词检索、1 次模拟生成；无关标题 2 个词、0 次生成。中文派生表触发 wpdb 字符集表解析错误，未作真实中文 SQL 验收；独立中文 posts_pre_query 夹具暴露「书」「屋」拆分，修复后检索「冬季」「书屋」「借阅」。200 个短段落补 600 个空格，0 次生成，代码不变。2 万字分段用 1 次模拟响应选择两处，另一次无效编号被拒绝；2 万字 FAQ 1 次模拟响应，完整输入。无真实文章外发、无新增付费生成、无内容写入。不是新模型效果证明。
- `composer test:all`、PHPStan（主树依赖）、修改过的运行 PHP 的 PHPCS 通过，新增 spacing smoke 单独在 119 内存候选通过。PC 临时编辑账号用本地候选 JS 和模拟配置/响应检查无 Addon 选择器：不自动选模型，列表请求仅带意图、文章 ID、供应商，无正文；账号已清理。未做正式管理员端到端验收。119 的 `includes/Rest_Editor_Content_Support.php`、`npcink-workflow-toolbox.php` 摘要仍与基线不同，不覆盖。未合并、未部署、未开放生产；普通客户尚不能直接使用此候选。下一步由共享环境写入方核对两文件差异与在途请求，合并现场改动后再测授权、实际插入和撤销。其他供应商需独立验证 JSON 输出与上下文，不宣传通用兼容。

### 2026-12-24 · 编辑器选模迁移前归档（方案二）

基线 `19e23e8e`：`ContentSupportControls` 在编辑器中临时选提供方和型号，通过 `site_models` 读目录，`site_model` 指定接收方。仅本地候选；未部署，无正式客户端。站长确认编辑人员不应每次选模。计划移到 Toolbox 现有内容偏好页，单一站点选择供相关文章、正文整理和文末 FAQ 使用。移除编辑器选择器和目录 intent，保留请求中的型号仅作旧页面一致性校验，不能决定路由。保留原托管路径，不继承其他插件授权，不改密钥、文章、历史数据和其他功能。开发环境由管理员配置，已获编辑建议和目标文章编辑权限的人员使用，启用前说明费用与外发范围。

验证：仅管理员可读取目录和保存；缺权限、错误 nonce、选项失效、漏传与伪造选择均不生成、不切换接收方；无匹配和查询异常分开；旧页刷新，已发请求不重放。检查三项、Cloud、旧引用和写入次数。回退先停新请求、核对在途再恢复基线，不删数据；仅在有真实多模型切换需求或上游提供独立授权的通用选择接口时重审。此条为计划，不是上线记录。

### 2026-12-24 · 方案二本地候选（迁移前归档 `29924a80`）

- 入口及单一配置见[架构](architecture.md#谁决定用哪个模型)。已移除编辑器两个下拉框、临时状态、`site_models` 目录 intent，运行代码无旧调用。保留托管与自备三项请求；原目录查询移至管理员 AJAX，编辑器仅校验选择。停用不删除连接器或其他功能。未改变 Cloud 和官方 AI 插件设置。
- 本地 `composer test:all`、PHPStan、修改的运行 PHP 的 PHPCS 通过。编辑权限夹具覆盖三项共用型号、越权与旧页、撤销、禁用、查询失败和空结果。无候选、拒绝及纯间距均 0 次生成；需模型的单项最多 1 次模拟生成，0 次文章写入。1280px Chromium 使用候选 PHP 表单、admin.js 和模拟目录验证初始 0 查询、选择 Pro、空目录、失败、Cloud、停用与表单提交值，未在 WordPress 真保存。
- 未同步 119，未修改共享配置、代批、付费调用或发布。尚需整合共享现场变更，再验收管理员实际保存、Toolbox 调用方审批、编辑角色真实生成与在途回执。生产未开放自备模型。

### 2026-12-27 · 编辑器 AI 服务开发主线交接（取代上方候选状态）

- [#548](https://github.com/npcink/npcink-workflow-toolbox/pull/548) `8b990633` 整合 `216996bc` 与当时主线；[#549](https://github.com/npcink/npcink-workflow-toolbox/pull/549) `51bde9e2` 完成[快速上手与选模引导](architecture.md#编辑器自备模型与轻量检索)。两次 squash 的文件树均与对应 PR 头一致。以主线为准，不重新套用早期补丁。仅撤销引导可回退 #549；涉及运行路径时先核对授权、在途请求和已保存选项，不重放生成。
- 本地完整回归、WordPress.org 检查及 #549 PR 和主线 CI 通过。119 隔离空站验证快速上手 → 原服务表单 → WordPress 连接器；用户确认双入口和无画像的配置界面。此次导航未保存服务、未生成。临时站已停止；不代表常驻站已更新或生产开放。
- **交总规划统一验收**：仅在获准的开发站核对 Toolbox 调用方审批、真实 DeepSeek 目录、管理员选择保存及刷新；另获外发和费用许可后，用编辑角色在无 Cloud Addon 时逐项验收相关文章、正文整理和文末 FAQ。对照所选型号、实际请求与回执，分别记录零调用和一次生成，核对无隐式回退、无自动保存、撤权与在途行为。另验已连接 Cloud 和完整内容偏好旧入口。早期 Flash 试验及模拟 Pro 目录不能替代这轮验证。
