# Toolbox Admin IA — 开始 / 站点与提问 / 图片处理（v1）

状态：Active（IA-1 起；2026-10-22 折叠站点检查顶栏）。产品边界仍以 [deidentified-assistant-boundary-v1.md](deidentified-assistant-boundary-v1.md) 为准；视觉 token 见 [admin-ui-design-standard-v1.md](admin-ui-design-standard-v1.md)。当前展示规则以下方最新覆盖决议为准。

## 智能提问紧凑布局（2026-12-01）

普通提问和媒体库带图入口使用独立的紧凑标题行，可返回工具箱开始页。
空对话不占用滚动区；有问答时按内容展示，过长则在区内滚动。
历史栏在窄屏移到对话上方，保留原有浏览器存储和清空行为。
输入区默认单行，附件和发送按钮并排。带图入口仍使用媒体库图片上下文，
不与文件附件合用。本次不改支持页导航、请求合同或任何读写权限。

## 支持页任务优先（2026-11-27）

从支持详情或旧链接进入站点检查、巡检预览、站点画像时，只显示所选支持任务。
顶栏可返回普通「站点与提问」；检查结果的「去提问」仍携带可编辑的种子问题。
重扫说明和入口在检查结果层显示一次，问题卡继续保留各自的处理动作。
Npcink AI 概览在 480px 及以下纵向排列各行，保留原有表头语义与入口。
不改变检查规则、运行暂停、支持入口可见性或写入权限。

## Legacy backup settings removed — 2026-11-13

Operator-approved: remove the entire Image Processing backup-settings disclosure,
cleanup selector and save action, including empty containers and shared-backup
help text. This supersedes earlier instructions to retain that settings surface.
No replacement settings page is added. Existing stored options, per-record legacy
policies, the policy filter, Toolkit recovery and maintenance remain unchanged.
Seven-day replacement recovery/deadline, cleanup blockers and actual deleted bytes
remain beside the selected image. Watermark template management remains on demand.
See [PC verification and disposition ledger](legacy-backup-settings-removal-2026-11-13.md).

## Seven-day single-image recovery amendment — 2026-11-13

Operator-approved checked replacements now retain the original and old sizes
in place for seven days without a duplicate original. Toolkit owns the frozen
file group and existing maintenance cleanup; historical backups keep their
existing policies. Selected-image recovery status and a restore-proposal button
reuse Adapter reads and Core-governed writes. Failed checks retain old files
and show why; no immediate or guaranteed storage saving is claimed. Existing
approval, paused batch/legacy routes and Cloud boundaries remain unchanged.
See [lifecycle contract](processed-image-save-as-new-v1.md) and
[PC visual receipt](temporary-image-backup-visual-receipt-2026-11-13.md).

## Image task hierarchy — 2026-11-12 (latest)

The operator approved Image Processing with two peer tasks: Image compression
and Add watermark. Format conversion belongs only to compression. Selection is
an action step, not a navigation level. Backup cleanup is shared, collapsed
settings, not a peer task. The legacy `media-batch-optimize` id now opens the
compression view; `image-settings` opens watermark templates. Default, retired
ALT and unknown URLs open compression. Neither URL re-enables the advanced-media
runtime: compression shows a pause state before rendering execution controls or
reading recovery state; applying watermarks stays paused, while existing default
template selection, local preview and template editing remain available. Template
management is collapsed; the default selection and small preview stay visible.
Native task links also work without JavaScript. Existing Settings API saves,
permissions, backup records/policies, REST/ability contracts, editor ALT and all
runtime pauses remain. This does not add a standalone watermark writer or restore
retired single-image replacement. Future runtime restoration and new output-format
controls require a separate reviewed change; no inactive controls imply they work.
Earlier same-day navigation descriptions below are historical.

### 本次界面维护验证

- `composer test:all`（4,615 条静态契约及既有行为/边界门禁）、Composer 元数据、
  WordPress.org 源码规则、PHPCS、PHPStan 通过；未改写入权限和运行暂停策略。
- 安装态 `magick-ai.local` 验证两项平级入口、模板选择/本地预览、折叠管理和
  共用备份设置、切换保留未保存模板选择、旧地址回退、无 JS 导航与折叠。
  1440/390px 的压缩、水印及展开模板界面均无横向溢出；最终检查无 JS 错误，
  未发出图片处理、ALT 或提案请求，未保存测试设置或修改媒体。
- 首轮一次出现 WordPress 媒体页 `ClipboardJS is not defined`；诊断复跑及最终
  浏览器检查未复现。Toolbox 源码不引用该全局，未据此更改 WordPress 核心或屏蔽错误。
- 发布构建及最终 ZIP 的 runtime-only inventory 通过（118 个文件），中文 MO
  通过 `msgfmt --check` 并在安装态显示。截图不是图片压缩或加水印的执行验收，
  不证明生产部署或恢复已暂停功能。

## Backend ALT UI retirement — 2026-11-12

The operator approved removing backend ALT as a product surface, superseding
this day's earlier contextual Media Library entry decision. Remove the ALT
workbench even for explicit/support URLs, plus Media Library bulk, row and
attachment-detail shortcuts. Image Settings retains watermark templates and
backup cleanup; default, retired and unknown tool URLs resolve to those settings.
Keep article-context ALT review/adoption and normal WordPress editor saving.
Existing REST/ability IDs, visual-evidence policy and governed handoff contracts
remain for compatibility; no new write lane, permission change, runtime/model
work or frozen-feature restoration. Earlier entry descriptions below are historical.

### 本次验证

- `composer test:all`（4,614 条静态契约及既有行为/边界门禁）、Composer 元数据、
  WordPress.org 源码规则、PHPCS、PHPStan 均通过。
- 安装态 `magick-ai.local`：默认、旧 ALT 空选/所选图片地址、旧媒体库入口、
  未知地址及暂停优化地址均回到水印与备份；媒体库批量、行操作、附件详情均无
  Toolbox ALT 入口；无 JS 回退通过。1440/390px 无横向溢出、无 JS 错误，
  未发出 ALT 生成/规划或 Core 提案请求。
- 原有文章上下文 ALT 回归通过：13 个图片出现位置、分页保留手改值和装饰图、
  采用后普通 WordPress 草稿保存、匿名质量反馈关联、媒体库全局 ALT 不变。
  临时文章及登录文件均清理。此证据不证明模型质量、审批执行或生产部署。
- 发布构建和最终 ZIP 的 runtime-only inventory 通过（118 个运行文件），
  中文 MO 通过 `msgfmt --check` 并在安装态显示；未发布稳定版或部署生产。

## 当前覆盖决议 — 2026-11-12

用户同意手动站点检查退出默认操作区。开始页仅保留「去提问 / 去改图」两张卡；
「站点与提问」默认只显示自然语言提问。开始页折叠的「支持详情」提供
`toolbox_tab=site-and-ask&toolbox_support=site-check#npcink-toolbox-site-check`，
按需打开只读报告。普通页面不渲染检查区，而非用 CSS 隐藏。

旧 `toolbox_tab=operations-insights`、显式 `site_check_tab=current-check` /
`scheduled-review` 与带 nonce 的扫描/预览链接继续可达；无显式请求不运行扫描。
报告内「去提问 / 重扫」保持，刷新与页签导航保留显式检查位置。
`full_site_insights` 的可见性投影改为 `default_visible=false`；能力 ID 和 REST 不变。
底层采集器和摘要问答继续供智能提问按问题使用。Cloud 分析、自动巡检及其他冻结
功能不恢复；报告状态明确显示 Cloud 分析暂停。

此前 11 月 10 日决议继续约束单入口提问、画像/边界/JSON 支持路径和巡检预览。
以下旧版产品意图和历史记录不再授权默认站点检查或资料选择器。

### 本次验证 — 2026-11-12

- `composer test:all`（4,613 条静态契约及既有行为/边界门禁）、Composer 元数据、
  WordPress.org 源码规则、PHPCS、PHPStan 通过。
- 安装态 `magick-ai.local`：开始页两张卡、默认提问无检查区、折叠支持入口、
  支持地址刷新、旧顶栏/当前检查/巡检地址、巡检切回当前检查后刷新、检查后带问题
  返回提问均通过；无 JS 默认和支持地址通过。1440/390px 提问及结果维度截图无横向
  溢出。只运行本地只读检查，未点击 Cloud 或写入/交接动作；不证明模型回答质量。
- 发布构建和最终 ZIP 的 runtime-only inventory 通过（118 个运行文件），中文 MO
  通过 `msgfmt --check` 并在安装态显示。未发布 WordPress.org 稳定版或部署生产。

## 智能提问版式维护 — 2026-11-12

根据用户提供的后台截图，默认提问区去掉重复的「站点与提问」标题和说明；
单张卡片保留「智能提问」、背景准备说明、输入框和左对齐操作。
答案仅供参考的提示在操作行保留一次；「停止等待不会取消 Cloud 处理」仅在等待
期间随停止按钮出现，完成、失败、停止和超时后收起。答案区用分隔线衔接，去掉
内嵌答案框的重复边框；引用、依据、支持详情和检查带入问题继续保留。

此修改仅维护既有后台展示，不增加资料包、模型调用、自动重试、写入或恢复冻结入口。
`composer test:all`（4,614 条静态契约及既有行为门禁）、Composer 元数据、
WordPress.org 源码规则、PHPCS、PHPStan 通过。安装态 `magick-ai.local` 在
1440/390px 验证默认、等待、成功和失败版式无横向溢出，输入框与提问按钮左对齐；
停止、无 JS 和检查带入问题路径通过。三次提问采用浏览器拦截响应，不调用真实
Cloud，不证明模型回答质量。发布构建和最终 ZIP 的运行文件清单通过；未部署生产。

## 图片 ALT 入口收敛 — 2026-11-12

用户同意将存量图片 ALT 补全保留为媒体库上下文动作，取消独立审核工作台的
默认展示。图片页默认 `toolbox_tool=media-library`，提供媒体库选图指引及
水印与备份入口；普通页面不渲染 ALT 表单。既有
`toolbox_tool=media-alt-caption-review` 地址继续可达，媒体库行操作、附件详情和
批量操作继续带入所选图片；默认页折叠支持详情保留空选支持地址。

按需处理页改称「补全所选图片的 ALT」，默认显示所选数量；附件 ID、抽样参数
和技术边界收进支持详情。未选图时禁用生成；展开既有抽样选项后才启用空选抽样，
手动输入有效 ID 后也可生成。所选 ID 服务端回填，刷新和无 JS 均保留；清空手动
选择在当前页面不会从 URL 自动恢复；刷新仍按地址中的 ID 恢复选择。无 JS 只保留
选图信息和入口展示，生成和抽样操作需要 JS，页面有对应提示。普通文章图片优先
在文章编辑器结合上下文处理，装饰图
允许空 ALT。既有缺失项审批路径、视觉证据、权限和冻结功能保持。

验证：`composer test:all`（4,615 条静态契约及既有行为门禁）、Composer 元数据、
WordPress.org 源码规则、PHPCS、PHPStan 通过。发布构建和最终 ZIP 的运行文件
清单通过（118 个文件），中文 MO 通过 `msgfmt --check`。
安装态 `magick-ai.local` 验证默认入口无 ALT 表单、媒体库原生批量选图带入、
刷新与无 JS 保留、支持参数折叠、空选禁用/显式抽样、清空 ID、设置与旧地址兼容；
1440/390px 默认与选图页面无横向溢出，390px 折叠支持详情时可生成预览。
既有 1440/900px 预览、逐张确认、审批回执及识别失败/处理中状态通过。
生成与审批响应均由浏览器拦截，不运行真实 Cloud、Core 提案或媒体写入；
不证明模型质量、实际审批执行或生产部署。

## 产品意图（降门槛）

本系列（`#311`–`#321`）目标是**降低站长使用智能提问的门槛**：顶栏变少、稀疏散入口默认隐藏、开始页只留清晰下一步、检查结果一键带到提问。不改 pack REST / `suggestion_only` 边界；不把 Addon 控制面塞进 Toolbox。

## 目标树

```text
流程工具箱（Npcink AI → 流程工具箱）
├── 开始              toolbox_tab=start
│     ├── 去提问 / 图片处理
│     └── 支持详情（默认折叠）：画像偏好 / 站点检查 / 巡检预览 / Site Health
├── 站点与提问         toolbox_tab=site-and-ask
│     ├── 智能提问（单个自然语言问题，按需准备既有资料）
│     └── 显式支持或兼容地址才显示：画像偏好 / 手动检查 / 巡检预览
└── 图片处理           toolbox_tab=tools
      ├── 图片压缩（格式转换属于此任务；运行暂停）
      ├── 添加水印（应用暂停；模板选择、预览与编辑可用）
      └── 共用备份设置（默认折叠）
```

顶栏 **3** 个：开始 | 站点与提问 | 图片处理。不引入 Addon 式「连接 / 额度 / Checks」控制面入口。

## 命名

| 中文（站长可见） | 英文 msgid | 规范 slug |
| --- | --- | --- |
| 开始 | Start | `start` |
| 站点与提问 | Site & Ask | `site-and-ask` |
| 图片审核与设置 | Image Review & Settings | `tools` |
| 站点画像 | Site Profile | 面板内分区 |
| 智能提问 | Smart Ask | 面板内分区 |
| 站点检查 | Site Check | 支持视图（默认不渲染）；兼容查询 `toolbox_tab=operations-insights` → 落到 `site-and-ask` |

与 Cloud Addon「检查」区分：Toolbox 始终称 **站点检查**（运营只读检查），不是连接器 readiness。

## URL（开发期）

规范 `toolbox_tab`：`start` | `site-and-ask` | `tools`。
缺省或未知回落 `start`。`toolbox_tab=operations-insights` 仍接受，映射为 `site-and-ask`（含预览与 `site_check_tab`）。
`toolbox_tool` 不变；智能提问通过既有单入口按问题选择资料。旧开始页「去检查」使用的 `site_check_tab=current-check` 深链继续兼容，默认卡片已移除。

## 非目标（本笔记）

- 新增资料包或多包编排。
- 改 REST 合同或 suggestion_only 边界。
- 删除站点检查能力、改检查规则或恢复暂停功能。

## 默认隐藏 / 折叠（2026-10-22 产品决议）

UI-only；实现与文案保留，通过 `Settings::admin_ui_entry_hidden()` 不渲染：

| 条目 | 键 | 默认 |
| --- | --- | --- |
| 定时回顾「高级：本站检查设置」 | `scheduled_review_advanced_settings` | 隐藏 |
| 标记媒体回顾 | `flagged_media_review` | 隐藏 |
| 评论审核 / 分类标签 / 内链 三卡片 | `site_check_ops_review_cards` | 隐藏 |

站点档案 SEO / AEO / GEO / Boundaries 深偏好继续收在站点简介下方的 `<details class="npcink-toolbox__context-advanced">`，专项暂停期间主摘要为 **Content boundaries / 内容边界**，仅显示现有主题和表述指引；恢复专项时仍使用 Advanced（智能提问 packs 不变）。

## 开始页清理与下一步卡片（2026-10-22）

- 三张路由卡：**去提问** / **去检查** / **去改图**（`#315`）。去检查深链「站点与提问」并滚到站点检查折叠区。
- 站长向 chrome：去掉冗余能力健康摘要渲染、嵌套 readiness 卡片与嘈杂支持细节（`#316`–`#318`）；支持信息扁平展示。
- 站点检查 chrome：去掉返回顶栏链接与行话条带（`#319`），把注意力留在检查结果与「去提问」。

## 检查 → 提问（2026-10-22）

生成预览后主按钮 **Ask about this check / 去提问**（`#320`）深链智能提问：`ask_pack=site_ops` + `ask_seed`（种子问题可编辑）。站点检查与智能提问同页（`#321`）后 CTA 仍保留——这是「看完检查立刻问」的降门槛主路径，不是装饰。

## 折叠站点检查顶栏（2026-10-22）

去掉顶栏「站点检查」。当前检查 + 定期巡检收入「站点与提问」下部折叠区；检查 → 提问 CTA 保留。

## 结果维度折叠（已由 #313 实现，2026-11-02 复核）

本地检查生成预览后，默认展示概览和下一步操作；「内容 / 媒体 / 评论 / 结构 /
问题清单 / 证据 / 高级」页签收入「更多扫描视图」，点击才展开。Cloud detail 仍受
既有暂停条件控制。源码是 `includes/Admin_Page.php` 中的
`<details class="npcink-toolbox__ops-dimension-fold">`，没有 `open` 属性；
交付提交 `6b395f0b660ec1c9ddc9bb5e69368c3cfa0ecc8e`（[#313](https://github.com/npcink/npcink-workflow-toolbox/pull/313)）。
这只是详细结果的呈现方式，不改变检查项目、评分或模型调用。原待办已销账；本次
仅复核源码并更新文档，没有改 UI，也未重新验收安装站点。

## 开放待办

2026-11-09 操作指引维护：开始页与总介绍以本地检查、智能提问、ALT 预览为准，
不再宣传已暂停的媒体优化。智能提问保留四类摘要及独立公开内容问答；明确摘要
不含正文、环境清单不等于测速，增加「停止等待」及 90 秒浏览器等待上限。
停止或超时只结束浏览器等待，不取消 Cloud 工作、不重试、不接管运行恢复。
失败通过「给客服的信息」展示可用的 Cloud `run_id`，不再指向 Toolbox 不存在的
Checks 标签页。后台 ALT 预览与编辑器当前文章 ALT 应用的边界分别说明。

会话遗留与旁路清单见 [admin-ia-open-todos-2026-10-23.md](admin-ia-open-todos-2026-10-23.md)（L3 折叠已关闭；其余为单框选包、生产 Cloud 部署决策、year-0020、英文 toast 移交、orphan runs、mid-sync 502）。

## 后台设置维护 — 2026-11-10

本次只修复后台巡检发现的展示问题。顶栏「图片审核与设置」和内部「水印与备份」
明确现有范围，URL、选项名、权限和冻结开关保持不变。媒体详情不再指引已暂停的优化。

站点检查状态区区分「可扫描」「扫描暂不可用」「当前快照已生成」；成功后仍以
「去提问」为主动作，「重新扫描」为次动作。保留四包和公开内容问答，不调整选择逻辑。

备份 30 天呈现为固定策略，只有清理方式可改，按钮明确为「保存清理方式」。
水印的已保存状态改成静态文本；JS 初始化后仅在发生修改时显示保存/放弃操作，
保存区和删除撤销区使用正常文档流，不覆盖模板或预览。无 JS 时仍保留表单保存按钮。
选择 Logo 同样标记未保存，防止新的保存区隐藏规则遗漏此操作；撤销删除后同步隐藏过时的空列表提示。

不调整 Site & Ask 的模块顺序，不恢复隐藏能力，不删除已有配置、备份、历史或恢复路径。

### 本地验证与限制

`magick-ai.local` 通过源码符号链接运行。中英文分别在 1440×900 和 390×844
验证命名、固定保留策略、干净/已修改状态、仅预览、默认模板变更、放弃、新建、
Logo 选择、删除/撤销和原 Settings API 表单提交字段；没有横向溢出、JS 错误或
失败请求。`options.php` 提交在浏览器中拦截，没有持久修改设置；Logo 选择使用受控
媒体选择结果，没有上传。现有五个提问选项、专项隐藏和旧优化 URL 回落均保留。
临时登录/语言辅助文件清理。截图与结构化回执在 ignored `output/playwright/admin-maintenance-20261110/`，
不是发布产物；人类视觉验收和生产发布仍单独进行。

已有 Site Check browser smoke 通过本次状态/按钮断言后，在第 272 行要求本地
一定产生内链健康问题而失败。使用 `origin/master` 的 Admin_Page 源码，跳过其
已知旧状态断言后复现同一后续失败；不伪造站点内容来让它通过。相关记录见
[Known Issues](known-issues.md)。完整确定性门禁与本次专项浏览器验证分开报告。

确定性验证：`composer test:all`（4580 项静态契约及行为/JS/包门禁）、
`composer validate --no-check-publish`、`composer check:wporg`、PHPStan 和配置内
运行时 PHPCS 均通过。补充无 JavaScript 浏览器检查确认表单保存按钮仍然可用。

## 后台入口收缩第一批 — 2026-11-10

用户基于当前后台的用途审视，批准以下展示层收缩：

- 站点画像不再渲染「使用 AI 技术博客模板」，保留原模板实现、当前站点草稿和手动编辑。
- 移除画像区重复的「去智能提问」及其私有渲染方法；保留独立智能提问区和检查结果的带上下文提问。
- 站点检查内部的「定期巡检」显示为「巡检预览」，简短说明它只检查公开内容读取，
  不会开启自动巡检。原 `scheduled-review` 和兼容预览 URL 保持有效。
- 「水印与备份」先显示备份清理；水印工作台收入默认关闭的原生 `<details>`。
  暂停媒体优化时，在折叠标题下说明已有模板仍可编辑。展开后保留原模板预览、
  编辑、撤销与 Settings API 保存，备份和恢复路径保持原样。

继续使用既有后台组件。三个顶层页签、五个提问选项、REST/能力契约、权限、配置值、
历史和运行暂停均保持。第二批画像摘要/编辑交互不在本次切片内；当前变更也不是生产发布。

窄屏实测发现巡检预览说明被右侧按钮挤成窄列：仅在该工作区的窄屏样式中将按钮移到
说明下方，桌面仍在标题右侧。水印折叠标题显示原生展开/收起箭头，不引入新 JS。

验收：`composer test:all`（4583 项静态契约及既有行为/JS/包门禁）、PHPStan、
配置内 PHPCS、Composer validation、WordPress.org 规则和 `composer package:release`
均通过；发布副本和最终 ZIP 的运行时清单通过，压缩 CSS 已重新构建。
安装站点 `magick-ai.local` 的 zh_CN/en_US × 1440×900、390×844 检查通过：
五个提问选项、旧巡检链接、检查结果提问及种子、默认折叠、键盘展开、编辑/删除撤销、
无 JS 展开和保存入口均可用，新增说明不超过两行，没有横向溢出。
表单提交在 `options.php` 拦截并核对字段，未持久修改设置；没有调用提问模型或写入接口。
最终截图验收采用减少动画模式，页面 JS 错误为零。最初快速跳转曾触发 WordPress
原生跨页面转场的 `Transition was skipped`，原始回执保留，不把该轮记作通过。
证据位于 ignored `output/playwright/admin-entry-contraction-20261110/`，临时登录、
语言 helper 和本次登录会话均已清理；自然使用、人类视觉验收和生产发布仍单独进行。
旧完整 Site Check smoke 的站点样本假设问题维持原账，本次使用聚焦浏览器检查，未重跑该用例。

## 站点画像摘要第二批 — 2026-11-10

用户明确要求继续第二批。已有任意基本简介值时，站点画像显示两行内的「已保存画像」
摘要，通过右侧「编辑站点画像」展开原表单。摘要仅包含定位、受众、语气和主要关键词，
按纯文本转义；超长文本在界面收起，展开后仍能编辑完整原值。不新增必填项或摘要模型调用。
简介四项均为空，或 WordPress 报告设置错误时自动展开。使用原生 `<details>`，
键盘和无 JavaScript 时也可操作；收起不清空、不保存表单。

内容边界及技术详情保留现有默认折叠/隐藏。手动输入继续使用既有离页未保存提示；
本次补齐「根据站点内容生成草稿」和确认清空表单的 dirty 标记，避免程序填值后未保存提示遗漏。
取消确认不会清空或填充。摘要只读取已保存配置，折叠期间也不把未保存输入误报为已保存值。

保留原 Settings API 表单、权限、字段、sanitize 行为和全部存量配置。五个提问选项、
检查 → 提问、第一批入口收缩、「开始」导航、备份/恢复和各运行暂停继续有效。

验收：`composer test:all`（4586 项静态契约及既有确定性用例）、PHPStan、配置内 PHPCS、
Composer validation、WordPress.org 规则和 `composer package:release` 均通过。
JS/CSS 压缩产物重新构建，发布副本和最终 ZIP 的 117 文件运行时清单通过。
`magick-ai.local` 以受控配置分别验证 zh_CN/en_US、1440×900 和 390×844 的空白、
部分填写、长文本及设置报错状态；摘要两行、原文完整编辑、键盘、转义、未保存输入保留、
确认取消和无 JS 展开/保存入口均通过，没有横向溢出或页面 JS 错误。
另外通过真实 Settings API 提交一次临时简介修改，保存后和重新加载后的摘要均反映新值；
随后恢复原始 option，并核对精确相等。测试只产生该次设置 POST，无模型或治理写入请求。
临时配置/语言/登录 helper、本次登录会话及原配置备份均已清理。
源码绑定、截图及回执在 ignored `output/playwright/admin-profile-summary-20261110/`，
不是发布产物。初轮浏览器脚本对夹具长度的错误假设已修正为完整值比较，失败回执保留。
自然使用、人类视觉验收、生产和 WordPress.org 发布仍为独立事项。


## 后台 ALT 看图生成 — 2026-11-10

用户明确要求后台 ALT 必须实际识图，元数据不能代替图片理解。当前实现复用
Cloud 识图结果或为本轮选择的最多 10 张图片发起识图；元数据丰富也不跳过。
失败图片不返回元数据候选，部分成功保留有效草稿。基础介绍说明图片会发送到
Cloud，图片未变时可复用有效结果；失败提示常显，逐图原因留在结果详情。
权限、人工看图确认、缺失 ALT 才能提交 Core 的约束保持，其他冻结入口不恢复。

信息层级：常显为用途、数据发送范围、识图失败与下一步；按需为扫描参数和
逐图排除原因；技术证据保留 Cloud run id；删除“仅凭元数据也可生成”的旧说明。
本轮不改页面布局或增加设置。处理中单列提示并保留 run id，不误报失败，不新增轮询。
已有 ALT 仅缺说明文字的图片不能抢占本轮 ALT 识图名额。

验证：定向行为覆盖元数据丰富仍识图、视觉与元数据冲突、失败不回退、处理中、
部分成功、有效指纹复用、图片变化重识别、数量上限和说明文字不占 ALT 名额。
安装站点 `magick-ai.local` 的受控浏览器检查覆盖 1440/900px PC 下的成功、部分成功、
不可用和处理中；提示常显，无横向溢出及页面 JS 错误，未确认时不可提交。
原选择→人工确认→模拟 Core 回执检查继续通过；浏览器接口和 Core 使用夹具，
不把它们记成真实模型、真实 proposal 或最终写入证据。

真实 REST 调用使用一张本地落日海面照片（attachment 281023），Cloud 看图返回：
「红色太阳悬于海平线，橙红云霞映照海面。」与像素相符；原 ALT 未变。
首轮普通 30 秒请求超时且无候选；一次临时放宽 HTTP 等待到 45 秒的诊断请求
用时 9.681 秒成功（run `run_ba479469c9174d2bae4b9d8b5bcd5c07`），
随后普通预算请求用时 8.625 秒成功（run `run_f6b8b04ff78647c196886cd7bdb939cc`）。
未持久修改 Addon 超时配置，首轮超时原因未定，后两次成功不能证明根因已修复。

真实缓存复用尚未验收：第二次仍重新识图；只读检查显示该图片 Cloud 投影仍为
2026-10-30 的 `metadata_only`，没有可用视觉证据，因此正确拒绝复用。
保存的真实识图结果只做一次投影重放诊断（不调用模型），返回接收；随后只读结果
仍为旧投影。新结果持久化/投影归属 Addon/Cloud，记录到 Known Issues，
不新增本地证据库、重建索引、扩大模型研究或继续重复调用。

确定性门禁、PHPStan、相关 PHPCS、Composer validation 与 WordPress.org 规则通过。
截图和分层回执保存在开发机外部证据目录
`~/.codex/visualizations/2026/11/09/01a1be25-a365-77f3-8bd3-1b96e4c53e21/admin-alt-vision-20261110/`，
不会进入发布包。MO 经 msgfmt 编译；页面截图用于布局检查，未把二进制交给模型认作已审查。
源码、CI、合并、M4、自然使用、人类视觉验收和生产仍是独立状态；本轮未改 M4/生产主机。
