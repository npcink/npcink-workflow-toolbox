# 编辑器分类与 ALT 审阅去重｜实施前归档 2026-12-24

> 后续决定：[Toolbox 后台 ALT 兼容链路退役](media-alt-caption-review-set.md)。下文后台生成与预览的验证仅是历史，不恢复；文章编辑器和独立 Toolkit 契约不因此撤销。

基线 Toolbox 7470d173、Toolkit 801bae7。范围为两仓只读 PHP 回调、编辑器消费者、ALT 服务与对应测试。非发布，不改 REST 注册、授权、模型、媒体写入、知识库、站点设置或持久数据。跨仓顺序 Toolkit 在先，Toolbox 在后；不因本地试验调整发版矩阵。

- Toolbox `Rest_Editor_Content_Support::editor_taxonomy_term_candidates` 先经 `Rest_Editor_Summary_Terms` 调 suggest-post-taxonomy-terms，再调 build-taxonomy-tag-review-set；后者在 Toolkit `Taxonomy_Read_Methods` 内重新排名。`77222810` 接入第二个入口，旧版兼容由 `Rest_Editor_Taxonomy_Shaping` 另组清单。替代：审阅回调仅由本地 PHP 调用显式请求带回同次 taxonomy_terms；普通单参数能力输出不变，Toolbox 拆出候选，不嵌套重复返回，不接受客户端提交的排行。
- Toolbox `Provider_Hosted_AI_Service` → `Provider_Media_Alt_Caption_Service` 视觉证据 → Toolkit build-media-alt-caption-review-set。注册缺失、错误与错误格式均返回 null 后走本地重建；cross-repo-boundary-matrix 原定兼容首个发布窗口，tests/run.php 仍强制存在。替代：未注册先阻止识别；错误或不合约时返回不可用，不重建。保留 d627e2d1 视觉限定、异步等待与人工确认，站点级分类样本不是编辑器候选。
- 均为同步组装，无独立队列或迁移；不重放、撤销或清理在途识别。检查真实回调、单次排名、缺能力/错误、限额、视觉证据缺失和无写入；上线前另验在途回执与站点版本。旧 Toolkit 不满足时停止而非自动改投。回退先撤 Toolbox 再撤 Toolkit；仅真实不可升级消费者或可复现回归重开，不保留双实现。

## 本地实现回执（非站点验收）

两仓 `composer test:all` 通过。本机 PHP 加载实际 Toolkit 方法和 Toolbox 消费者、模拟 WordPress 与视觉服务：分类、标签各一次 get_terms，返回 2 项候选（选中 1、阻塞 1），不重复嵌套；仅排名跳过未消费的 count，保留分页清单总数。ALT 成功、拒绝、等待、部分、匹配指纹零新增请求及变更后重新识别通过。旧 PHP 回调缺候选拒绝，不切回本地。没有 119、CI、真实模型、实际计费或发布验收。

## 第二批实施前归档：授权及环境采集

基线 Toolbox aa430a7c、Core 8599113、Toolkit e5ec250。公开正文读取涉及另一会话正在替换的 Addon 交付与 Toolkit 自主读取，不交叉改动；需等合并版本与独立安装、REST 禁用、分页、匿名可见性验证后再决定是否抽取。绝不把索引授权沿用为问答授权。

- ADR-003：Toolbox Operation_Classifier 镜像 Core，二者同 v1 但 import_media/adopt_reviewed_image 在 Core 归为批量，两者均要求提案。仓内实际写调用仅 Rest_Local_Admin_Consent 现有单图特色图，PHP 对照两份完整决策严格相等。替代为 Core 已有分类器，缺失时拒绝；保留对象权限、管理员、图片类型、两次审计和失败恢复。Rest_Editor_Content_Support 仅描述无写入建议，Provider_Workflow_Plans_Service 只接受必须提案的计划，不需要策略镜像。无独立在途记录。验证缺 Core、拒绝、完成、回滚以及无 Core 的只读路径。原镜像用 Git 保存，不移除历史审计或降低权限。
- 环境 REST GET、QA 及 CLI 经 Rest_Environment_Performance_Insight_Bridges → Environment_Performance_Insight_Builder 在本地另查五组事实。Toolkit 已有 get-environment-snapshot（dac6203），含相同列表过滤器、autoload 汇总。改为与 Smart Ask 一样经 WP 能力验证并只取已有五组，限定旧输出字段，禁止新字段随快照外发。原始 WP_DEBUG_DISPLAY 与两开关共同生效不同：保留页面现有生效语义。保留原脱敏、显示及独立 Cloud 授权。缺能力或拒绝不能改走本地、不能发模型请求。验证默认及开启调试、上传大小、字段边界和拒绝。
- 回退按批撤销 Toolbox 实现提交；仅实际安装依赖、权限或契约回归重开。无持久化更改，不改 Core、共享配置、119 或发布。另核对 ADR-023：ee967145 已退役每周媒体扫描，不再清理或恢复。

第二批本地回执：Toolbox `composer test:all` 和 PHPStan 通过。独立进程加载真实 Core 分类器，模拟 WP 及审计，覆盖缺 Core、对象无权、请求审计失败、完成审计回滚及成功；另用拒绝夹具覆盖不准本地写。实际 Toolkit 快照方法配模拟 WP，扣除 run_id 与生成时间后新旧包逐字节相等；两种 WP_DEBUG、上传限制、插件列表 10/40/80 及模拟缺能力、拒绝、额外字段通过。未在 119 实际写入或发模型请求。原始环境开关与生效含义分开，筛选与外发仍由 Toolbox 承担。

## 第三批实施前归档：分层采样

Toolbox d1e0e3de。`1b359d6c` 先加入内容结构采样，`caa32167` 增加页面质量包时复制。两个 GET 和 QA 分别经 Rest_Content_Structure_Insight_Bridges / Rest_Page_Quality_Insight_Bridges 到各自 builder；`cb50b6f0` 的查询安全维护已同时涉及两份代码。并未证明单次操作会生成两份报告。合并两份采集实现为共享 PHP trait，使用原查询、分层、分类统计和加权逻辑，保留两个样本上限过滤器、报告格式、页面独有标题及 ALT 检查、权限与外发限制。不引入共享缓存、调度或存储，没有在途数据迁移。对照报告、空样本、非公开/重复查询行、样本权重及两个 QA 行为，失败则撤销本批实现；仅出现不同采样契约的实际要求才分开。

第三批本地回执：两个 REST 行为脚本、静态契约、PHPStan 和改动 PHP 实现的 PHPCS 通过。两个夹具报告分别与本批修改前逐字节相同（不含时间与运行编号）。未测线上调用量，不主张两次独立请求只查一次。补充第一批旧版/错误回调的负例，整理前两批 PHP 格式。

## 媒体调查追加：503 不等于未命中（实施前）

Toolbox 23f79766，模拟已授权后台 ALT，附件 42，状态端返回 WP_Error 503，视觉回调计数 1、最终 ready。Provider_Media_Recognition_Service::resolve_media_image_context_evidence 只在返回数组时读缓存，但失败后继续把所有项当 miss 上传识别。不是线上扣费证据。改为错误时在上传之前停止，交互沿用不可用结果，后台交给现有 retry_or_pause，不另调度。没有撤销授权、清理数据或重放历史任务。正常查询空结果、指纹变化、已完成回执、只查不识别、搜索本身均保持原路径。回归对照上传/识别/投影计数；若宿主证明有独立识别且无需状态查询的正式授权路径再复评，回滚撤销本次实现。

媒体本地回执：同一 503 夹具从 1 次识别、ready 变为 0 次、unavailable；交互和后台错误测试均无上传、识别、投影。已有证据命中、换图、失败不投影通过。索引进度与查询失败不是同一状态；上游已归一为空列表的缺字段响应不在此证明范围。Toolbox `composer test:all`、PHPStan、识别服务 PHPCS 通过。无实际扣费数据。

## 成因与下次验收

- 迁移只验收了新入口能用，未验收旧入口退出。`77222810` 增加审阅时旧排名仍执行，首发兼容又被静态测试固定。第一批 Toolkit `8d6255b` → `e5ec250`，Toolbox `58ad5c43` → `aa430a7c`。以后在边界矩阵列明剩余调用方和退出条件，测试同一任务的调用次数、缺依赖时零外发、旧路径无引用，而不是要求存在兼容函数。
- 按页面各自复制导致规则分叉。环境开关原值与实际生效值不同，授权镜像同版本也有证据字段差异；采样查询修复要改两处。第二批 `0ebfdfcf` → `d1e0e3de`、第三批 `7c77a174` → `23f79766`。以后用实际生产者做输入输出对照，消费端仍独立验证权限、字段范围和写入审计。
- 读取异常与确实无记录落进相同分支。第四批归档 `da414072`。费用相关路径至少分别验证命中、未命中、查询失败和已有回执，断言副作用次数，不只看最终是否成功。

合入前先独立审查权限与写入路径，再按 Toolkit → Toolbox 验证真实能力注册、旧版依赖、在途回执及中文提示。公开正文读取等单知识库改动收敛后再对照独立安装、匿名 REST、前台回退、分页和授权；不在本批删除。历史运维脚本未证实重复执行业务，不据文件名移除。

## 后续复核：公开正文与并行集成

- Toolkit `e5ec250` 的 Smart_Ask_Projection 是交互单篇详情，按调用权限取匿名 REST、支持 UTF-8 字节续读，匿名前台备用读取仅限 local/development。Addon 单知识库候选 `45fbbe0` 的 change bridge 是已授权批量采集，按 ID 分批、控制响应大小、核对撤回和交付许可；其同站 HTTPS 前台备用读取不带相同环境限制。两者只对 401/403/404/405/410 考虑备用读取，不能把索引授权给单篇问答，也不能把批量同步改为逐篇查询。未发现两者共同维护第二份持久正文的证据。保留两入口，修正对 Toolkit 前台回退适用环境的描述；真正独立安装、生产环境差异和 WordPress 多页正文仍未验收。仅在发现同任务重复读取、可见性偏差或共同依赖已验证时重开。
- 本地分别通过 Toolkit `tests/smart-ask.php` 和 Addon `tests/behavior-site-knowledge-change-bridge.php`，均为模拟 WordPress。Toolbox `81ed33ae` 与单知识库 `519c5c15` 文本合并无冲突却重复定义权限夹具，`75c20d4f` 隔离后临时组合的四个行为脚本和静态契约通过。`8ab6a843` 的 Toolbox `composer validate --no-check-publish`、`composer test:all` 通过。119 只比对文件，未同步或验收；新增采样文件、旧分类器移除和插件加载顺序须一并检查，不能逐文件覆盖共享环境。

## 2026-12-24 补充归档：不完整的媒体查询回执

Toolbox `695159a5`，同一 ALT 夹具：503 已是 0 次视觉调用，`ready` 但缺少 `media_evidence_items` 却调用 1 次并显示 ready。Cloud `site_knowledge/service.py` 正常状态返回列表，空列表表示没有证据。`Provider_Site_Knowledge_Service` 将缺字段和错误类型归一为空列表，使 `Provider_Media_Recognition_Service` 的上传前检查失效。不是实际收费证据。

仅在指定附件的状态查询中，拒绝把不完整或不属于本次请求的证据当作未命中；沿用现有不可用及后台错误处理，不改文章覆盖、批量调度、计费、指纹、权限和真实空列表语义。检查缺字段、非法项、正常空列表、复用、换图和在途任务。若有真实旧端合同另行评审，不用自动回退恢复识别。回滚仅撤本次实现提交，无数据迁移。

本地回执：缺列表用例由 1 次识别降到 0 次、unavailable；缺失、非数组、非法行、错误附件均在交互和后台无上传、视觉调用或投影。合法空列表、同指纹复用和换图回归通过。Toolbox 完整测试、PHPStan 和该服务 PHPCS 通过。

119 开发只读抽样：2026-12-23 04:01:25 至 12-24 04:01:25 UTC。CLI events 与分窗 runs 按站点和运行关联，107 次运行、52 次有调用、66 条供应商记录。14 次双调用均为检索向量化和重排；无记录到的重试或回退。28 次同步的索引记录无新增、删除或供应商调用，不能据此认定调度多余。1 次内容辅助输出合同失败，有技术计量，不代表扣费。不能从这些元数据判断跨运行语义重复、跨任务正文复用或实际账单；未触发模型、重建或写站点。

## 审查后归档：在途 ALT 与特色图恢复

基线 `5f667a46`。独立故障注入 F1：视觉已 processing，Toolkit 可调用但返回错误，旧消费端丢 run_id 并提示重试。保留原 Cloud 回执和等待提示，禁止据此生成本地清单、提案、自动轮询或再次提交；已有后台续查与手动全新请求分开验证。F2：完成审计失败后恢复旧图未成功，旧路径仍报告已回滚。恢复前检查当前值，避免覆盖已观察到的并发修改；恢复后复读，无法证实时明确失败并带关联信息。不改变 Core 权限、写入范围或审计所有权。验证无旧图、恢复失败、并发修改与原有成功路径；读后写非原子，不保证消除竞态。回退撤销对应修复，只有实际回执或恢复语义改变才重审。

F1/F2 本地验证：审阅错误与错误格式均保留 processing 和运行号，单次 1 个受理请求、0 个自动重投、无建议或交接。1366×768 Chrome 离线渲染夹具（模拟壳依赖）确认等待提示、支持详情编号、没有提交按钮，非整站视觉验收。后台续查原用例通过；没有增加客户端重试或持久化，不能保证两次独立手动扫描合并。模拟 WP 与真实 Core 分类器验证恢复原图、原无图、恢复失败、删除失败及回调期间并发改图。完整测试、PHPStan、两份 PHP 实现 PHPCS、JS 语法通过。新异常提示中文与真实站点未验收。

## 实施前归档：同一视觉候选只评一次

基线 Toolkit e0cba3b、Toolbox b10ab744。后台 ALT 的 Provider_Media_Alt_Caption_Service::build_visual_media_alt_caption_review_set 调 Toolkit build-media-alt-caption-review-set 后又对入选项执行 candidate_quality、上下文分类和评分。不是两次模型调用。原因是默认审核还允许文件名、标题等，后台只能采用本轮视觉证据。计划在原只读能力增加可选 visual_only 布尔输入，默认不变；Toolkit 仅用匹配的视觉证据产生并评估候选，Toolbox 在请求前确认支持、核实来源和回执，移除二次评分及专用方法。保留普通元数据审核、视觉请求去重、宿主展示统计、写入前拒绝规则、权限、人工复核与在途运行号。无数据迁移，不扩展 Cloud 或 Addon 依赖。

先验证默认行为、伪造字段、无证据、失败与未命中、匹配复用、异步、部分结果、旧版不发请求及无写入。先升级 Toolkit，再升级 Toolbox；回退先撤 Toolbox 实现再撤 Toolkit。仅真实消费者出现不兼容或来源判断错误时重审，不恢复本地候选生成。匿名单篇与批量交付仍按原决策隔离，不以共享读取为由增加插件安装依赖。

### 本地验证｜Toolkit 8cb6ff4 + Toolbox 38acaac4

两仓 `composer test:all`、PHPStan、Toolbox 变更服务 PHPCS 通过，未放宽结构门禁。Toolbox 中运行 `NPCINK_TEST_TOOLKIT_ROOT=../visual-once-toolkit php tests/provider-services-behavior.php`（指向配套源码目录）：真实能力定义和 PHP 回调，模拟 WordPress 与识别服务。一张图 1 次识别请求、1 次审核，消费 Toolkit 90 分；独立桩 87 分原样保留。无二次候选评分、提案、执行或写入。元数据混入拒绝，权限不足、缺插件或未声明 visual_only 时 0 次识别；部分结果、已受理后审核失败保留运行号且不重投。查询失败、回执缺失或错配 0 上传/识别；确认未命中可首次识别，相同指纹复用 0 新请求，换图重新识别。普通审核仍接受元数据。Toolbox 已无候选构造评分、上下文分类与视觉证据二次合并方法；仍按最终选中项汇总，Provider_Workflow_Plans_Service 仍复核实际拟采用值。

Addon da893d6 独立归档源码运行 `php tests/behavior-site-knowledge-change-bridge.php`（包含 typed-presence 和 receipt-recovery，不能拆开运行）及 `php tests/behavior-site-knowledge-runtime-bridge.php`，分别 4501、23 条 ok。首建与增量不重复发送、授权变化停止、撤回优先、丢响应按原身份查回执不重发。非 Cloud 实例联调；未修改 Addon 或索引。

仅本地离线证据；未测真实 WordPress、费用、部署、CI 或人工验收。

## 编辑器视觉识别回执｜第一批实施前归档（2026-12-24）

基线 Toolbox `98c3ddb`，Addon `ea768f0`。`image_alt_suggestions` → `Rest_Editor_Media_Alt` → `Provider_Media_Recognition_Service`。离线同图两个位置一次查询：查询失败和确实未命中均提示两处需要识别；同意后全部命中、零识别却报告 `explicit_visual_recognition`。原因是编辑器丢弃来源、计数及运行号，按授权和有无摘要推测执行。旧后台批量 ALT 不恢复。

计划取消二次判断，沿用服务端已校验的命中、未命中、在途和新增事实；查询不可用时只允许重新查询，不把授权当执行。按附件记录请求、按出现位置审阅；不接收浏览器伪造证据，不扩展授权、外发、计费或持久化。保留文章语境优先、显式同意、人工应用、原生保存。验证同图、空结果、失败、部分成功、缓存、在途、真实新增及无写入，回退只撤本批实现，不重放已受理请求。只有实际回执契约变化或可复现误判时重审。

第一批本地回执：真实 Provider 与编辑器 PHP、模拟 Addon，查询失败无识别入口、确实未命中可确认；同一附件两处一次查询，缓存命中 1、上传与新识别 0。排队保留 run_id；两图部分返回 1，另一项不可用，不自动重投。`composer test:all`、PHPStan、改动运行 PHP 的 PHPCS、JS 语法通过。Chromium 隔离渲染真实 ALT 组件（模拟 WP 控件，1366/1100）：失败/在途刷新只查当前页，只有明确未命中可点识别，缓存不显示识别。非真实站点、模型、CI、生产或人工验收。跨请求并发保护另验。

### 后台媒体回执（基线 797d7c3f，变更前归档）

Cloud b2173105 的 `_project_background_media_evidence` 已写视觉证据。旧 `advance_cloud_run` 又按游标重新扫整页并同步，混合页仅带新结果却覆盖已命中项、丢失复用计数。托管站点的通用写入还会被 Cloud 拒绝。复用现有 status 的 `media_delivery`（仅生产托管返回），不新增协议。托管批只消费匹配的已完成投影；旧站点仍需 Addon ea768f0 `dispatch_toolbox_refresh` 独立校验撤回和匿名元数据（视觉输入不含这些字段），只交付新成功项。不得将匿名文本交给模型或替代原生图片生命周期。

验收计划：混合页、全命中、旧在途、错配、部分失败、权限中断；保持原游标、失败不重投。未验证不视为上线。若真实回执缺失先停查，只有元数据交付缺口证据才重开；用 Git 回退，不删除已有索引。

第二批本地验证（归档 0eb7294b；已整合 #541 7e2fe86d）：Toolbox `composer test:all`、PHPStan、变更实现 PHPCS 通过；Cloud b2173105 后台离线测试 7 通过。托管混合页 1 命中 + 1 成功，累计 2、追加同步 0；错运行/附件/投影/数量保留原运行和游标；旧目标批只补 10，不重发 1–9，后续 11–12。读取的 `media_delivery` 只判断通用写入是否适用，不授予原生交付权限。终态失败不自动再提交。无新 Cloud / Addon 协议。旧在途无托管标记仍走受控桥接；Addon 的匿名元数据指纹与文件字节身份不同、撤回和在途交付由桥接负责人核对，不能用视觉回执证明原生索引成功。未作共享环境、真实扣费或生产验证。

### 同图在途保护（变更前归档）

离线实测真实 Provider_Client + 按上传键分配 artifact 的桩：附件 42 同一字节，后台受理后缓存仍空，编辑器确认产生第二次请求，幂等键不同。仅证明可重复提交，不代表实际重复扣费。计划移除在途时直接再提交的分支，复用同站 continuation 锁及本批附件指纹；先查有效证据，未命中遇在途只刷新，不继承权限或暴露其他人的运行号。验证锁争用、相同/不同字节、失败和释放。Git 回退；仅在真实跨站/并发缺口出现时再评估新机制，不另建调度或账本。

第三批本地验证（归档 eca0b1e9，实现 a596764c）：已受理同指纹的后台任务，编辑器刷新和明确确认均新增上传 0、识别 0，不传后台运行号；不同字节重新要求确认。锁冲突不释放他人的锁，cron 延后唤醒。保护限于同站现有锁与保留的后台回执，不是跨站锁或供应商扣费证明；编辑器先完成但异步投影尚不可见的窗口仍需独立交付证据。旧在途无指纹时保守等待。

整合 #541 后 `composer test:all`、PHPStan、变更 PHP 实现 PHPCS、文章搜索授权、翻译专项 149 项、隔离 Chromium 1366/1100 四状态均通过。用合并后的 PO 编译 MO，两父版本已有非空词条逐条校验无差异。交接知识库负责人：沿用 status.media_delivery 与 result.site_knowledge_projection；请核对旧桥接 `media_document` 重算元数据指纹与字节指纹的区别、撤回竞态、原生交付及补漏，勿据视觉成功推断原生交付。未变更 Addon、Cloud、共享 119；未做真实付费、CI、部署或人工验收。

### 回执串联复核（eeaf23ff，修复前）

实际 Cloud `image_context_evidence/service.py` 把运行号放在 result.run_id。原 advance_cloud_run 仅检查外层，`inner_run` 负例复现：内层属于另一运行仍推进游标。原 absint 还会把非规范附件身份和负数转换为有效数字。计划对新批次严格核对内层运行号、附件、进度及投影；旧在途兼容缺失的可选字段但不接受冲突。异常只重读原回执，不重投。若协议有变先核对真实响应；Git 恢复不触碰历史数据。

串联复核结果（归档 246a347a）：真实 Toolbox continuation + Provider_Client + ALT 编辑器，模拟 WordPress、Toolkit 与 Addon 外部接口。托管混合批 42 命中、43 未命中，后台受理后编辑器再确认，合计上传 1 / 识别请求 1 / 通用同步 0；同样旧站点仅追加 43 一次元数据交付；托管全命中三者均 0。8 类错配（含内层错号、缺号、非规范附件号和负进度）均不推进游标、不重投。`composer test:all`、PHPStan、变更实现 PHPCS 通过。次数为模拟接口边界观测，不代表真实计费或索引完成。
