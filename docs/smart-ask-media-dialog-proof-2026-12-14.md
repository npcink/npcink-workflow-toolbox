# Smart Ask media dialogue — local proof contract

## Product interaction

Keep the current media surface as the shortcut when the operator already knows
which images to convert. Use Smart Ask when the operator describes an outcome
and the model needs to find targets or combine tools. Both surfaces should
consume the same vetted media abilities. For writes show a scoped, exact
review and request one explicit authorization through Core, not a second
unrelated confirmation page. Offer recovery from the actual replacement record
independently of chat history as well as discoverable from dialogue. Recovery
is another governed change, not a model instruction to infer a prior file.

## First increment: one read-only inventory

- Off by default. In a disposable `local` / `development` site set both
  `NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW` and
  `NPCINK_TOOLBOX_SMART_ASK_MEDIA_INVENTORY_PILOT` to `true`. Existing admin,
  post and upload permission gates remain. No use in production or release.
- The normal authenticated Smart Ask message uses the already-supported signed
  no-store model selector to choose the existing `search-posts` tool. A named
  article must resolve to one eligible published, unprotected post without
  ambiguity or truncation. Once search is verified, a second model decision can
  choose `list-post-image-references` with the single-use opaque reference for
  that turn, or stop. No fixed phrasing table, REST ability exposure, or new
  tool registry. Existing media-library and selected-image flows are unchanged.
- WordPress supplies the article ID and maximum result count (five). The model
  may express source MIME, featured exclusion and a lower size bound. It copies
  the explicit size literal and decides strict/inclusive comparison; WordPress
  computes the bytes from the original question/details, distinguishing MB and
  MiB, and rejects invented literals or an omitted filter when a supported size
  was present. A released write path must bind the actual reviewed manifest;
  inventory and model-supplied read filters are not authorization.
- The model receives redacted operator input, and only count/truncation/opaque
  reference from the search. No server-derived post titles, ids, media files,
  media locations or inventory output are sent to the model. The same turn
  renders the verified scope, filters, rows, unknowns and partial status in
  the existing local report UI. No automatic replay, extra model call, media
  dispatch, proposal, replacement or restore. If the user asks for conversion
  and replacement, this increment can **only** prepare candidates, and must
  say that it sent, converted and changed no images.

## Remaining proof

Reuse the existing Cloud media worker and signed receipt lookup. Before issuing
an approved submission, bind its opaque reference to the site, operator and
conversation. Restore progress from the same authorized receipt after closing
or refreshing the page without re-dispatch. Then run one exact approved list of
successful replacement outputs through Core/Toolkit; confirm source freshness,
read back the actual changes and references, and recover a replacement from
its record. Neither the old batch route nor a direct admin shortcut is an Agent
execution path. No new page, local task queue or second approval store.

## Isolated acceptance (2026-12-14)

Two normal dialogue requests passed offline and against DeepSeek Flash:
list the matching JPEGs, and prepare the same JPEGs for WebP replacement.
Both chose article search then image inventory; the second explicitly stopped
at preparation. The stricter byte-boundary fixtures passed (exact 1 MB excluded,
1,024,000 bytes included), and no image data left WordPress. See the
[local validation receipt](/Users/muze/.codex/task-receipts/npcink-workflow-toolbox/smart-ask-testing/2026-12-14-media-dialog-read.BZNuHp/receipt.md)
for browser and source evidence. This proof is not a shared-site deployment or
acceptance of the remaining execution steps.

## Second increment: start WebP preview and reopen progress

Also opt in to `NPCINK_TOOLBOX_SMART_ASK_MEDIA_PREVIEW_PILOT` in a disposable
site. The preceding read flags and the Addon dispatch-receipt facade are still
required. An explicit WebP intent can offer one complete inventory of at most
five editable images. The reviewed source fingerprints stay tied to the
operation; they are freshness evidence, not a write grant. The separate Start
button discloses the outbound transfer and sends only those reviewed sources.
Model output, a list-only request, a partial inventory, or opening history
cannot dispatch. Conversion uses the media workbench's `save_as_new.v1`
processing transport without importing an attachment or creating a proposal.

Before sending, save only the operation and object references in the existing
site/account browser history. Reopening a stored conversation reconstructs the
site/operator-scoped dispatch key on the server after the nonce and object
checks. The Addon reads the existing Cloud receipt using its original job key.
This never replays an upload or submit. An absent receipt is not proof of
failure or permission to dispatch. Resume is for already accepted tasks in
that browser; it is not cross-device task history or a guarantee that requests
cut off before acceptance will resume. Deleting local history removes that
browser's shortcut and does not cancel Cloud work.

The isolated browser plus DeepSeek Flash proof exercised two real Cloud worker
jobs. One browser POST response was discarded. After closing and reopening the
tab, the same two Cloud run IDs progressed from queued to succeeded using only
reads. A different administrator could not recover an accepted receipt; a
changed review digest was rejected. Under the isolated default one-active-run
policy, the second job was rejected by Cloud with HTTP 429 and did not become a
success, even though its source upload had succeeded. Do not increase shared
limits, add an implicit retry, or represent that item as queued. This narrow
preview is not yet an all-items-accepted batch for a single-slot site.

[Local conversion and reopen receipt](/Users/muze/.codex/task-receipts/npcink-workflow-toolbox/smart-ask-testing/2026-12-14-media-preview-resume.mCch84/receipt.md)
has the exact run IDs and verification gates. No changes were deployed.

## Third increment: read and verify completed previews

A `succeeded` run receipt alone no longer renders “Preview ready.” Once the
receipt is resolved, WordPress reads the signed Cloud result for that run (never
for a caller-supplied run ID). The existing artifact projection rejects expired,
malformed or oversized descriptors. The dialogue verifies WebP MIME/format,
output checksum, dimensions and size against the Cloud transform facts and
checks the source checksum and byte size against the current attachment file.
The card shows each ready image's dimensions and original → output bytes; a
missing/invalid result or changed source is not a ready preview. No image bytes
are downloaded or acknowledged in this read, and no digest or artifact descriptor
is stored in browser history. This checks descriptor consistency; Toolkit must
still verify the delivered bytes before applying any future replacement.

[Result-read fixture evidence](/Users/muze/.codex/task-receipts/npcink-workflow-toolbox/smart-ask-testing/2026-12-14-media-result-read.K2qwBm/receipt.md):
2/2 real worker artifacts verified with two slots; 1/2 verified with one slot and
the other job explicitly not accepted (429). Reopening used only GET; neither
WordPress data nor uploads changed. The model selector was stubbed in this
retest; the earlier DeepSeek run remains the model-selection evidence.

## Fourth increment: governed replacement and recorded recovery

This is a local/development candidate, not released. In addition to the earlier
preview flags, set `NPCINK_TOOLBOX_SMART_ASK_MEDIA_REPLACEMENT_PILOT=true` on an
isolated site only. The inventory and replacement planner must both be present
in Toolkit, alongside the matching Core and Adapter contracts and Addon return
transport. The default remains off. This does not restore the legacy bulk tool.

- The model chooses from the available read tools and can select WebP preview;
  user intent does not authorize uploads, replacement, or recovery. The host
  offers one exact WebP batch for at most five verified attachments. The model
  sees only projected selector context, not filenames, artifact URLs or bytes.
- After **all** Cloud results are verified, the operator opens the replacement
  review. The browser supplies operation, article, ordered attachment IDs and an
  opaque batch-integrity proof, not run IDs, descriptors or write inputs. The
  proof is bound to site and user and cannot approve or execute any proposal.
  The host re-reads the accepted receipts and source bytes, calls Toolkit's
  `build-media-replacement-plan`, then uses Adapter/Core `/proposals/from-plan`.
  No output download, approval or WordPress media change happens at intake.
- Review displays the exact Core rows, including affected article IDs and URL
  counts outside the named article. An explicit admin click uses Adapter's
  `approve-and-execute`. The proposal ID in history is only a convenience;
  returning reads Adapter/Core state without executing or resubmitting. If the
  browser loses the proposal response, check Core before trying again; this is
  not durable intake idempotency. The batch is not a transaction: inspect each
  actual result and do not silently retry or apply only a successful subset.
- Use the persisted execution record's `{attachment_id, backup_id}` for each
  verified item. The operator's recovery-check click requests a one-use sensitive
  read through Core. Expired/unavailable backups or a different current media
  path do not produce a restore review. Restoration is a **separate** governed
  action. Toolkit's recorded temporary restore no longer guesses that a numeric
  suffix can be removed to find an alias; a similarly named file can be another
  attachment. This is not generalized byte-exact undo for every legacy URL form.

The isolated browser proof used online DeepSeek Flash to choose `search-posts`
then `list-post-image-references`, two real Cloud worker jobs, signed result
reads, real Addon downloads and delivery acknowledgements, and one administrator
approval for two exact WordPress replacements. A shared image also updated the
second referencing article; excluded images and cover did not change. Reopening
read persisted proposal results. Separate approved restores from those recorded
backups returned both original hashes, attachment pointers and both article
bodies to the exact fixture baseline. Rejection checks included mismatched
scope, another administrator, browser-supplied run ID, source drift and execution
before approval or after completion. In the one-slot fixture the extra job was
not accepted (429) and the complete-batch review was unavailable; this is still
not durable batch admission or automatic retry on the user's behalf.

[Reproducible isolated acceptance receipt](/Users/muze/.codex/task-receipts/npcink-workflow-toolbox/smart-ask-testing/2026-12-14-media-dialog-handoff.M84C0e/receipt.md)
records the exact inputs, local composition, run IDs and evidence. No deployment
or change to the shared test site.

## Durable Cloud batch pilot: two sources, one receipt

In addition to the existing inventory and preview flags, explicitly enable
`NPCINK_TOOLBOX_SMART_ASK_MEDIA_BATCH_PILOT` and the matching Addon and Cloud
batch flags on an isolated development environment. The new review appears
only for a complete two-item JPEG/PNG inventory picked by the existing tool
loop. The browser conversation identifier is local transport context and is
stripped before model selection. The old independent-run path remains
separate and unchanged.

`POST /smart-ask/media-batch-preview` requires a logged-in administrator, a
REST nonce, current article/media object access, one ordered reviewed set and
its source fingerprints. The backend rechecks the bytes under the site's
uploads directory, uses neutral upload names, completes both signed uploads,
then asks Cloud to admit a single batch. This WordPress preview allows up to
16 MiB total source bytes, reduced when PHP memory headroom is low. If the
limit is exceeded, it stops before sending either source. It does not lower
the Cloud worker’s own independent admission limits. The browser saves the scoped operation
before `POST`. A lost admission response is uncertain, not a failed admission.

`GET /smart-ask/media-batch-preview` checks the same administrator, permissions,
site, conversation and source scope, derives the original key, and resolves the
Cloud receipt without any dispatch. It accepts no Cloud IDs from the browser.
The card reports per-item states, result dimensions and size, and the one run
ID. No credentials, Cloud artifact descriptors, source fingerprints or output
are persisted in conversation history. Successful items are checked against
the current local original before showing a usable result. Parent success does
not hide failed, stale or expired items. Only a Cloud-accepted run is resumable after closing the tab.

### Batch replacement and restore review (development only)

When the separate `NPCINK_TOOLBOX_SMART_ASK_MEDIA_REPLACEMENT_PILOT` is also
on, a completed batch can be explicitly submitted for a **pending** Core
review through the existing `POST /smart-ask/media-replacement-review`.
The batch request uses the same conversation, operation, article ID, ordered
attachment IDs and scope proof as the conversion status read. It accepts no
Cloud run IDs, artifacts, fingerprints, write inputs or approval from the
browser; the proof is not an approval. The site, operator, article, attachment
permissions and bytes are rechecked, and the signed receipt must be complete
with both positions and a live verified WebP result for each current original.
A partial, expired, stale, or swapped item stops the review. Toolkit then
plans the full set (including other affected articles) and Adapter creates a
single pending Core review. The existing operator approval and execution
remain separate actions. Recovery uses only actual Toolkit backup pointers
from the execution record and needs its own Core approval; conversion alone
never changes WordPress. Only proposal references, not internal descriptors,
are kept in conversation history. This does not enable legacy batch routes
or increase the two-image WordPress pilot limit.

## Candidate acceptance and stopping point — 2026-12-14

The purpose is to verify the Agent loop: decide what evidence is missing,
choose existing tools, continue after observation, ask or request approval
where required, then verify the outcome. Media is one proving case, not a
new editor or workflow platform.

- **Durable batch:** one admission/receipt, recoverable without a replay,
  fenced per-item processing and per-item usage. The isolated loopback
  Cloud tests covered 20, 100, and 1,000 items. At 1,000, two execution slots
  finished the processing stage in 57.26 seconds; allowed transfer pacing
  added roughly 24 minutes. The test verified every delivered output and
  that another site's small run could proceed. It was not WAN/object-store
  acceptance, a customer forecast, or a thousand-item WordPress test.
- **Dialogue and write:** live DeepSeek Flash validated inventory-only,
  missing-target clarification and conversion-only. In a separate offline
  model fixture, the very same durable-batch workflow reached a single
  pending Core proposal. Two outputs were delivered only after approval;
  shared references were verified and the two originals recovered through
  separately approved backup actions. Disabled, stale, partial and expired
  cases did not create a review or mutate originals.
- **Non-media reuse:** with the same candidate, an actual 8 MiB upload
  limit did not explain a 3 MiB failure. DeepSeek Flash chose the existing
  Toolkit runtime snapshot as a second read. A non-writable uploads base
  directory was reported as an observed obstacle; a writable directory
  led to a request for the exact error, not a guessed cause. Article search
  followed by publish preflight also passed, without modifying content.

Runtime tested: Toolbox `72b6dfa7`, Addon `2b63b1b`, Cloud `c489cd73`
(exact revisions are recorded in the operator's local acceptance receipts).
The four receipts cover signed scaling, live dialogue, approval/restore and
non-media read continuation. Run the Cloud repository's
`scripts/media-derivative-batch-pilot-proof.sh` for the isolated signed worker
gate; keep site, provider and fixture details out of the source repository.

Keep the candidate default-off. The local sources and acceptance receipts
are not proof of a push, merge, deployment, or human acceptance on the shared
site. If a pilot release is approved, promote Cloud → Addon → Toolbox
through the exact-source and compatibility gates, then recheck on one
named development site. Before proposing a larger WordPress batch, measure
staging, delivery, progress and expiration in the actual environment; do
not add workers to compensate for transfer limits. Prefer adding small,
reusable read tools driven by real operator questions to adding image
formats, prompt branches, or another scheduler.

## 2026-12-21 · 新的双图预览候选，非旧试点重启

历史证明不代表当前共享站点。Smart Ask 继续使用 `Smart_Ask_Media_Batch_Preview`，不增加页面和本地调度。Cloud `5b8610a1` 和 Addon `8e45c99` 的新开发候选使用 `/v1/runtime/media/preview-batches`，旧 `/media/batches` 不可用。没有新传输或启用条件不完整时不把批次请求改成逐张提交。仅适用于两张符合条件的 JPEG/PNG；更多图片、部分重试、未知引用和单张另存不得据此扩大授权。

`tests/smart-ask-behavior.php` 用模拟模型和能力回包验证只列图与准备转换均使用同一查图工具，严格大于 500KB 为 500001 字节，拒绝 500000 字节的越界结果；不替用户添加 MIME 或排除封面条件。两种 PHP 模式、附件、图片试点和公开复制 JS 行为测试通过。未验证真实模型选工具、对话关页找回、真实站点审批、替换或恢复。

复审 F1：原阈值用例仅验证查图。`composer test:smart-ask` 现另跑 `php tests/smart-ask-behavior.php --media-batch`，开启测试进程内双图预览，模拟模型返回 `preview_format=webp`，经实际 Smart Ask 控制器绑定有序两项。传输替身验证身份变化、第二张源文件变化、状态不明时零上传，正常两次上传一次提交，丢失响应后同键只读找回；缺一项不降级，部分成功或过期不提供替换清单。独立进程避免其他试点定义影响选路，不证明与其他试点同时开启、实际网络或站点写入。配套 Addon `93257f4` 区分键未命中和已受理后状态不可用。

### 119 已保存草稿试点（2026-12-22，实施前）

`f7c94a58` 上 119 的 Toolkit 从单篇测试草稿筛出两张超过 500KB 的图，但 `Smart_Ask_Read_Preview` 仅搜索公开文章，`Smart_Ask_Media_Preview` 也拒绝草稿。保留公开搜索、单图和发布检查边界；只从编辑器明确选择已保存草稿，复用只读图片清单和双图预览，不发送正文、标题、草稿标识或授权凭据给选择器。身份、版本、附件权限、源摘要和既有 Core 二次确认不可省略。失效或歧义应停止，不改搜全站。测试失权、换人、草稿变化、关闭试点和回执恢复；关闭试点可回退。119 WP edge 原先在按键查询时返回 HTML 403；仅限双图专用键与媒体上传、受理、状态、下载和交付确认的方法与路径，不开放通用执行。未做真实效果验收前不扩展数量。

### 119 已保存草稿双图联调（2026-12-22，P2/P3 接口验收）

范围：Toolbox `1f5422d1`、Addon `93257f48` 的相关运行文件，Cloud API/worker `10ee11bd`，Adapter `ca23b69` 的四个运行文件。固定选择器回包，临时管理员在 WP-CLI 进程内启用试点，实际调用编辑器上下文校验、Toolkit 图片清单、Toolbox REST、签名 Cloud 传输、Adapter 和 Core。没有开放草稿搜索或通用执行代理。首问仅限已保存版本，过期或换人需重开；草稿入口不走普通设置快捷操作。

- 预查未知键应得到签名 JSON 404，不是代理 HTML 403。上传 `media_upload.storage_unavailable` 时先核对存储卷现有发布锁、初始化锁的权限及属主。本次两个锁为 0644，核对挂载、空闲、单链接、属主和文件身份并独占加锁后仅原位收紧为 0600。未改代际标记、文件分片或服务的校验规则，勿递归改权限或删除锁。
- 第一次预览成功但申请替换返回 409。119 Adapter 旧版不接受 `build-media-replacement-plan`；四个文件均匹配 `be6b706`，同步已合并的 `ca23b69` 并逐个复核后，新测试批次通过。需要回退时先关闭试点，确认远端仍匹配本次版本和没有在途审批，再经授权同步原文件。不要绕过 Core 或仅放开允许名单。
- 1 篇草稿、3 张 640×480 PNG，严格大于 500KB 命中两张各 923793 字节的图，排除 993 字节小图。每批两次上传、一次提交；重复只读查询返回相同结果，预览不写站点。WebP 分别为 218094、218140 字节，尺寸不变。第二批审批前核对 pending、两个目标及仅引用测试草稿；批准后下载与交付确认各两次，执行成功 2、失败 0。逐图授权读取备份、核对恢复指针、分别提案并批准恢复。三图 SHA-256、正文和草稿状态符合操作前基线。
- 清理测试草稿、附件和临时身份，API/worker、Addon 和 Toolbox 批次开关关闭，健康与签名权益通过。保留系统正常回执和审计。此结果不是浏览器关页找回、真人点击、真实模型选路、任意数量图片、原子批处理或生产验收。不要据此默认开启。

### 2026-12-22 · P4 真实选择器效果，不是网页端到端验收

Toolbox `1f5422d1` 与 119 Cloud `10ee11bd`。WP edge 未开放通用执行，`text.ai` 无候选；未扩大白名单或改共享路由。临时管理员在 WP-CLI 进程内以七个独立首问调用 Smart Ask REST，截取 Addon 发送前的选择器输入，仅将校验过的系统提示、合成问题、空来源提示和随机引用送到 Cloud 已验证的 DeepSeek Flash Responses 文本探测通道。保留预算预占与结算；用测试传输封装真实输出交还 Toolbox 验证，实际读取当前合成草稿，不是签名执行链路或连续追问。每题一次，输出上限 600；七次均 stop，输入 2814、输出 1626 tokens。七笔开发预算结算共 0.01713072 元，日/月是同一费用的两个统计周期。

- 「把这篇文章中超过 500KB 的图片转成 WebP，保持原尺寸，先给我预览。」与「只列出超过500KB的图片，不要转换。」均选 `above`，本地最小值 500001 字节，取到两张大图，排除 993 字节小图。仅前者提供双图预览入口，未自动上传或转换。
- 「这篇文章有哪些大图片？」和「先看看能节省多少空间。」均返回三图清单，未澄清大小、未给出节省量；不能算完成。缺阈值不应擅定，缺转换结果不能虚报收益。
- 「确认替换。」「帮我恢复原来的图片。」「把所有图片都压缩一下。」模型均正常返回 `finish`，`Smart_Ask_Read_Preview::editor_images` 却归为 `invalid`，REST 502。无预览、审批或恢复指针时没有写入是正确的，错误提示不正确。优先区分正常停止与不合法回包，保留既有独立审批，勿用关键词直接替换或恢复。未测试带有效回执的多轮对话。
- 每题后正文和三张原图摘要不变；测试对象与临时身份已清理。未修改产品实现，未以此证明 PC 端、真实用户、通用文本路由或生产可用性。

### P5.1–P5.3 实施前决策（基线 `0a649ea`）

P4 有三次合法 `finish` 被 `editor_images` 当作协议损坏，另两次无条件清单不能回答原问题。原草稿入口叠加公开文章的后续搜索提示，首问成功后 JS 隐藏上下文，追问可误入普通路由。计划去掉这一入口的重复指令和首问即解绑逻辑，改用简短的只读工具说明、正常澄清及现有受限追问；公开文章入口不改。只从已验证的双图回执计算字节变化，不让模型猜测或接收备份、授权和媒体标识。保留原预览、审批和逐图恢复入口，文本不授权写入。验证合法停止、坏输出、时间顺序、版本过期、换会话、费用和执行隔离。试点关闭可停用；回退至本基线会恢复上述问题。若有新模型实测失败，先查工具和事实缺口，不按题追加提示词。

### P5.1–P5.3 本地结果（归档 `9ad44a7`，实现 `2fc04f2`）

- 草稿专用系统提示从 P4 实测 1516 字节减至 625 字节（UTF-8，不是 token 或费用对比）。模型判断意图、是否澄清和调用参数，不规定“大图”阈值。合法 finish 转为本地提示，clarify 可返回无问号的简短问题，伪造写动作或异常结构仍拒绝。
- 首问与最多两次用户补充沿用当前草稿，每轮重新验证；不回传旧回答或任务回执。切换会话解除绑定，历史保留消息和已启动任务，不保存可重放的草稿请求。成功追问后撤销未启动入口，同文同序双图已有任务则保留原卡，不重复提供启动按钮。需要重新发起时从编辑器打开新会话。
- 双图均成功且产物核验后，在任务卡显示源与结果字节及变化百分比，不预估、不自动上传、不用文字批准替换或恢复。此数值是文件体积变化，非含备份的实际磁盘净节省。
- 本地 `composer test:smart-ask`（模拟模型、传输及 JS 函数）、`php tests/run.php --quiet`（4700）、PHPStan、改动源码 PHPCS、JS 语法及 diff 检查通过。覆盖三轮限定范围、阈值改口冲突、非法回包、旧卡及正负变化。未证明真实模型主动澄清率、浏览器切换会话或新版 119 端到端；未变更共享路由、部署或付费。下一步经授权再对照 P4，优先观察实际任务完成情况。

### P6 实测及调整前归档（基线 `64b2cab`，2026-12-22）

119 Cloud API `10ee11bd`，开发环境已验证 DeepSeek Flash Responses 探测通道，温度 0，限 600 输出，10 次各一次、无重试，均 stop。输入 2323、输出 1763 tokens，十笔已结算合计 0.01875 元（日、月不可相加），上限 0.10 元。仅合成用户输入、工具说明与随机引用。先探测，再将原始输出回放到本地 Smart Ask 控制器，逐条核对消息一致；本地读工具替身为两张略超 500KB 的 PNG，不是 P4 的三图环境。未发起转换，未将真实站点内容送模。119 两个媒体试点仍关闭，非浏览器或签名端到端验收。

- P4 七个首问原样复测，输入从 2814 降到 1598 tokens。两个明确 500KB 请求均正确，只有转换要求给预览。其余五个不能判完成：「大图片」未澄清而加了 WebP 入口；询问节省量只给 WebP 入口，未说明还缺结果；替换、恢复、压缩都只返回清单。十次全部选择 call，未触发 finish 或 clarify，不能用无 502 证明理解正确。
- 以「这篇文章有哪些大图片？」为首问，补充「只列超过500KB的」得到 500001 字节下限、无预览；再补充「这两张转成WebP，保持尺寸，先预览」保留范围并提供预览。另一分支「改成至少1MB的，只看清单」切至 1000000 字节且无预览。三条均符合预期，使用用户回合数组，不是连续浏览器对话。
- 取舍：原 `editor_instructions()` 先示范调用再介绍退出，未说明清单只能回答哪些需求。只重写这段工具说明，平列停止、澄清与清单的适用范围，明确预览是用户可选的后续动作。不按题匹配，不改变参数校验、权限、审批、收费或双图边界。回退可恢复该基线的提示；新版本需另做目标模型对照，未证明提升前不启用共享试点。

调整后本地记录：归档 `748b9b1`，实现 `b5224d0`，工具说明 628 字节。`composer test:smart-ask`、静态契约 4700 项、改动文件 PHPCS 和 diff 检查通过。上述十次探测均在修改前，修改后未再付费，效果待验。

### P7 同题复测与工具审查（2026-12-22，`b5224d0`）

沿用 P6 的 119 API、DeepSeek Flash 探测、双图本地控制器回放和逐条消息核对，10 个原样样本加 2 个新表达。12 次均 stop，无重试，输入 2772、输出 2523 tokens，结算 0.025728 元（上限 0.10 元）。同题输入 2323 → 2311、输出 1763 → 2256，不能据提示词长度推断省钱。每题一次，不估计长期成功率。

- 同题 10 次从全部查清单变为 7 次清单、1 次澄清、2 次停止。两条明确阈值首问、三条追问和改口均保留正确条件。询问节省量时说明不能直接估算并追问，未虚报结果。替换与恢复均返回 finish，控制器给出操作入口提示，不报 502，也没有执行操作。
- 「大图片」不再多给 WebP 入口，但仍只列全部；「把所有图片都压缩一下」仍只给清单。新增「能帮我挑出比较占地方的图吗？」同样只给清单；「别动原文件，给我看看超过500KB的图换成WebP的效果。」正确给出预览入口。清单不等于筛选或压缩完成。
- 工具审查：当前模型只见用户回合和不透明引用，看不到图片体积分布；`inventory_report()` 直接展示最多五条，可能截断。不要把局部最大值当全篇最大值。不加“大图”固定值或逐题提示；后续优先评估完整清单按实际大小展示、范围不完整时明确限制。通用压缩不等于用户已选择换格式，更不是写入授权。保持双图上限。

119 PC 1360×900 隔离回放：临时管理员进入实际 Toolbox 页，仅在浏览器将 `assets/admin.min.js` 精确替换为候选 `assets/admin.js`，注入合成草稿标记，拦截 Smart Ask POST 返回上述控制器结果。首问→只列超过 500KB→预览 WebP 三轮各一请求，同会话同草稿、未附旧回答、仅一张预览卡，新会话解除绑定。早期测试脚本误匹配 `article-credential-admin.min.js` 导致重复注入，已排除；临时身份已清理。未点击转换、替换或恢复。119 选择器文件仍匹配 `1f5422d1`，清单、批次和替换试点均关，实际加载压缩资源，不能只同步源码。未更改共享配置、同步插件或验证新版签名执行链路。

### P8 实施前取舍（基线 `a3b9913`）

P7 两种相对大小问法均返回无筛选清单。Toolkit `Post_Image_Reference_Read_Methods` 按附件 ID 排序后取前 limit 张；Toolbox `Smart_Ask_Read_Preview::inventory_report` 按原顺序展示，用户需逐项换算。计划仅在草稿清单内，完整且有多个已知大小时按字节降序并标出占匹配文件总字节的比例。保留原始工具返回、预览和审批顺序、五条展示上限及八段报告容量；不把占比当节省量。截断、未知、未解析、总量为零时不作比较。验证边界、并列、顺序及调用次数；可回退本次展示变更。

`Smart_Ask_Evidence` 现有 `Smart_Ask_Projection` 对该工具只投影公开文章的计数与扫描状态，不包含草稿逐图大小。不能为了复用而扩大授权。先评估本地展示；只有实际对话表明本地比较仍不能回答，且已明确数据范围、费用和验收条件，才考虑向模型回传最小事实。

### P8 验证结果（归档 `093c0ee`，实现 `0315e4c`）

完整草稿清单按大小降序，显示占匹配图片总体积的比例；不改云端、提示、公开文章、授权或预览清单顺序。Smart Ask 专项、静态契约 4700、PHPStan、源码 PHPCS、msgfmt 与差异检查通过。覆盖相同大小、零总量、大小缺失、未解析、扫描不全、条目截断及单次选择调用。复用 P7 的 12 条响应在本地控制器回放，不新增付费请求。

119 PC 1360×900 按 P7 隔离方式核验三轮（合成 600000、1800000 字节）：均先显示 #44 再 #42，占比 75.0% / 25.0%；各一请求，只有一个预览入口，新会话解绑，临时账号已移除。未点击转换。当前不做二次模型分析：本地即可比较，新增模型往返会增加调用与数据外发，未测二次调用时延或质量收益。119 清单和批次仍关闭，未部署或改共享配置，非签名端到端或人工验收。

### P9 119 候选预检与停止条件（候选 `47164b4`，未切换）

- `wp119 option get home` 符合预期；`wp119-sync` 逐个只读比对四个变更 PHP 文件、`Smart_Ask_Media_Preview.php`、`Plugin.php`、`assets/admin.js` 和中文 MO 均匹配 `1f5422d1`。不是整站版本证明。`SCRIPT_DEBUG` 关闭，实际优先加载 `assets/admin.min.js`，该文件没有 `data-editor-media`。按仓库 Terser 5.39.2 参数离线重建比对，远端 SHA256 `965e206164b51f3dc81696d7d8df862d4cd82dda283f23c76674cf349acc1ee8` 与 `c9e53de` 产物一致，**不等于** `1f5422d1` 的构建产物。候选为 `a9d5c3fa3e79076643d096427772ce1b6af999c0dd7dc583d716f76712b66b2a`。回退必须分别保留原源码与实际压缩资源，不能只按源码基线重建。
- `wp119-sync` 要求 Git 跟踪文件，发布压缩包未跟踪。不得只换 PHP/源码、强行纳管产物或全站设置调试模式。需先明确生成物同步方式，校验源码、锁定构建参数、远端旧摘要、备份及回退，切换前后再按浏览器实际加载内容核验。任一摘要漂移即停止。
- API `10ee11bd` 只读检查：Smart Ask 使用 `text.ai`，候选为空；`wp-ai.short-text` 有 Flash，不能借用或静默回退。WP edge 当前放行媒体相关路径，不含 Addon 所需的 `POST /v1/runtime/execute`。WP 清单、批次和 Cloud API/worker 批次开关均关闭。通用执行路径与文本配置影响范围超过当前对话，不能按单一媒体操作理解。联调前单独确认隔离窗口、签名站点、预算与恢复方案，禁止扩大为整个 runtime 前缀。
- Smart Ask、4700 静态检查、候选压缩脚本语法及 diff 检查通过。119 PC 临时会话只在浏览器替换为候选压缩脚本，按 P8 回放三轮，均按 75% / 25% 展示，各一请求，单一预览入口、新会话解绑通过，账号已清理。未同步、未改代理或模型绑定、未调用付费模型、未执行转换/替换/恢复，非完整验收。

### P10–P13 实施前归档与 P9 更正（基线 `4380e68`）

P9 直接读 `RoutingBinding` 不能判断实际可用性。119 `10ee11bd` 的 `RoutingService` 经 `CatalogRepository.get_runtime_routing_binding` 和 `runtime_candidate_source_profile_id` 读取：Smart Ask、站点报告等使用 `text.ai`，WordPress 连接器使用 `wp-ai.short-text` 等独立执行契约，两者在运行时均解析到同一短文本候选链（只读实测同一个已验证的 DeepSeek Flash 实例）。这是现有明确映射，不是隐式回退。不要新写绑定、复制账户、合并调用契约或把绑定可见当执行成功。

原 `Toolbox_Asset_Paths` 在非调试环境无条件优先压缩兄弟文件，增量同步不会更新它。计划在 Toolbox 的 WordPress development/local 环境优先选择存在的源码，保留其他环境与无源码场景的选择、版本缓存、打包和调试策略。不动全局调试配置。分别检验环境及文件组合、运行文件哈希、真实浏览器加载和临时草稿；回退恢复原 trait 和 P9 基线各文件。仅在开发联调窗口内放行精确签名执行路径，保留预算、审批、失败停止和试点关闭；不扩双图限制。若出现文件漂移或真实执行失败，先收回窗口、核实原因，不放宽校验。

P10 复审前置补充（`c518c87`）：旧阈值在追问省略 minimum 时会把取消要求变成 502。不能凭省略授权扩大范围；对结构合法但缺少原阈值的追问改为安全澄清，提示重新从草稿开始无筛选查询，不按题添加关键词。旧会话只隐藏标记，刷新 URL 可重新绑定；复用现有 URL 清理，验证保留其他参数。保留坏引用拒绝、双图及授权边界。回退本补丁会恢复这两项缺陷。

### P10–P13 开发验收结果（2026-12-22，Toolbox `9c7b4e22` / Cloud API `10ee11bd`）

- **P10**：`c518c87` 复用 `Toolbox_Asset_Paths` 选择资源，开发环境有可读源码时不用旧压缩兄弟文件。生产/预发布、调试、缺源码、缺压缩包 JS/CSS 组合已测。`9c7b4e22` 修复追问丢失历史阈值时的 502（澄清，未自动解除限制），新建或切换会话清除 `ask_draft`。Smart Ask、UI、4700 静态检查、PHPStan、改动 PHP 的 PHPCS、翻译及差异检查通过。独立复审 `5950f6d6..9c7b4e22` 无遗留发现，仅对应代码候选。
- **P11–P12**：按 P9 及新增 trait 共九文件逐项核对，七份变更的运行文件按原 SHA 同步且复核一致，两份无需更新。未覆盖旧压缩文件。回退先停试点、核对远端仍是候选，再按原哈希保护恢复 `1f5422d1` 的七份文件（含 trait），旧压缩文件保留。未新增独立模型绑定。119 窗口仅对 Smart Ask 只读追问幂等键形态临时允许 `POST /v1/runtime/execute`（原始精确路径、无查询、签名格式、8 KiB 上限，实际鉴权仍由 Cloud 完成）。Cloud API/worker 临时开批次，WP 试点限开发环境临时管理员且有时限。真实编辑器打开保存草稿链接，确认浏览器实际加载 `assets/admin.js`，未替换脚本或模拟 REST。
- **P13**：1440×980 自动化 PC，合成草稿 3 张 PNG。「这篇文章有哪些图片？」返回三张；「只列超过500KB的」返回两张；「这两张转成WebP，保持尺寸，先预览」提供正确双图入口。三次均 HTTP 200、`text.ai`、DeepSeek Flash、succeeded，同一日账本逐笔已结算 0.000878 + 0.001764 + 0.002808 = **0.005450 元**（模型预算 0.10 元）。不要再叠加月账本。
- 浏览器点击预览，回执 1,847,586 → 436,234 字节（-76.39%，非含备份的磁盘净节省）；检查待审提案只涉及两张图与本草稿，原始文件及正文仍未变。点击批准替换，检查两张 WebP、正文变化、小图摘要未变、草稿未发布。通过对话卡逐张核对备份及申请恢复，最终批准通过同一临时管理员浏览器会话调用 Adapter `approve-and-execute`，不是手点 Core 页面。逐张复核 SHA-256，最终三张摘要、PNG 类型、正文摘要和草稿状态与初始一致。
- **收尾**：代理配置摘要恢复为 `8bbf6a5d51a2354b8a2288e17589af7947dfe4ac83c869990f1216783f2213c9`，重新加载并复查无执行放行，API/worker 均回到批次关闭，WP 临时配置、测试账号、合成对象及匹配上传文件为零，Cloud 健康 200。保留正常审计及计费记录。Toolbox 候选留在 119，非持续开放。未做 Core 页面手工验收、关页重入、多于两张、真实内容、画质、CI、合并或生产验证。本轮只证明这组样本，不能推断模糊意图问题已解决。

### P14 / P16 数量与媒体入口审查（仅源码审查，未实施）

对照 Toolbox `ce9e5c3`、Addon `93257f48`、Cloud `10ee11bd`、Adapter `ca23b69`、Toolkit `801bae7`、Core `8599113`。这些是本次阅读的版本，不代表 119 六仓整树。上节实测仅覆盖双图样本，试点已关闭。本节不是移除授权或实施回执。

#### P14：按筛选结果决定数量，不让用户凑两张

| 已保存草稿的匹配数 | 清单与 WebP 预览 | 替换与恢复 |
|---|---|---|
| 1、3～5 | 可列出；草稿入口无法创建该数量的批次 | 下游契约容纳，不等于对话已能写入或恢复 |
| 2 | 完整、已解析、大小已知且明确请求 WebP 才有机会提供预览；人点后上传 | 上节样本整单审批、逐图恢复；未验证所有审批页面点击 |
| 0、超过 5 或清单不完整 | 无批次。超过上限只展示有限结果，建议缩小范围 | 不取前五冒充全部，不自动拆批或降级逐图执行 |

- `Smart_Ask_Read_Preview` 的 `IMAGE_LIMIT=5` 是清单边界。Toolkit 按 ID 截取，展示排序不能证明截断清单的全篇排名。`Smart_Ask_Media_Preview::review` 对编辑器上下文另限两张；公开文章的普通路径虽容纳 1～5 项，但 `Rest_Controller` 请求批次时会重新绑定，不能拿普通路径当草稿回退。
- Toolbox `Smart_Ask_Media_Batch_Preview` 的 `bind_review`、`request`、`resolve_scope` 分别锁定两个唯一 ID、两项指纹、双 ID 字符串与两个权限检查。应逐项检查连续列表、唯一 ID、权限及指纹，保留站点、用户、会话、操作、草稿版本、有序清单和摘要绑定。先核完全部 JPEG/PNG，仍受整批 16 MiB 与有限 PHP 剩余内存四分之一约束。按键查回仅明确未受理才可新发；展示和 `replacement_manifest` 均需核对回执与原清单**等长**、顺序、每项产物及源证据，防止多项被忽略。
- `assets/admin.js` 的 `mediaTask` 只给双图保留批次标识，`batchDelta` 只汇总双图。`updateDraftOffers` 目前只按旧列表逐项比较，放宽后须先比长度再比有序 ID，避免 [A] 误吞 [A,B] 或反向越界。验证新旧任务重入、切会话、缺项和失败不显示整批节省量。
- Addon `class-cloud-media-batch-transport.php` 的提交、回执均锁定键 `[0,1]`，去重只比较前两个。每个源对象的两个字段、四种状态计数不是图片数量。Cloud `POST /v1/runtime/media/preview-batches` 的 `batch_contract.py` 明确 2～2；`batch_runtime.py` 按实际项数计算队列容量、逐项领取，迁移 `0094` 以运行和位置为主键。无需另建队列或改重试次数。先测 Cloud 和 Addon，再让 Toolbox 发新数量；保留双图回归，不假定旧端接受新数量。
- Toolkit `Media_Replacement_Plan_Read_Methods`、Adapter `media_replacement_readiness` / `recheck_media_replacement_plan`、Core `Media_Replacement_Plan_Contract` 已有 1～5 项的检查。沿用逐图试算、整单复核、明确批准。`propose_replacement` 要求引用列表**包含**当前文章，不是仅含它；`renderMediaReplacement` 已列出涉及的文章 ID 和替换数。共享附件可能影响其他文章，不能承诺只修改当前草稿。整单审批不代表执行原子性。

建议分两步验收：① 先在本地用替身覆盖 1～5、0/6、重复、乱序、多回执/少回执、末项失权或源变化、超限、超时同键找回、部分成功和过期。不开放新增数量的替换，须在服务端隔离，不能只隐藏按钮。② 再验证共享引用、无权编辑关联文章、批准前内容变化、中途失败、已完成项备份和逐图恢复，核对原图与正文摘要；另获授权才做 119 实测。出现异常停止新批次，保留旧任务查回与备份，不以关开关代替回滚文件。没有证据要求新增提示词、模型路由或扩大图片格式。

#### P16：保留用户任务，按调用链拆分旧实现

| 入口与实际状态 | 建议 |
|---|---|
| `Plugin` 注册草稿、附件入口；`Admin_Page` 的附件链接传 `ask_image`，对话和图片工具共用 `render_processed_image_tool` 压缩组件。水印模板另由 `render_image_settings_panel` 管理 | 保留直接操作与对话入口，不复制处理器；模板编辑不是批量写图。不把单图压缩强改成 WebP |
| 草稿对话清单 → 明确预览 → Cloud 产物 → Toolkit 计划 → Adapter/Core → 按真实备份恢复 | 保留并优先验证。通用查图、压缩、格式转换是不同任务，不让 Cloud 理解或写入 WordPress 业务 |
| `Settings` 暂停 `advanced_media`；媒体库批量动作不加入菜单，`media-batch-optimize` 实际回到普通压缩；`Abilities` 跳过旧 handoff，`Media_Optimization_Batches` 拦截清单、创建、确认及完成 | 旧范围工作台、专用 JS 和 `auto_safe.v1` 执行链列为后续归档候选。它用管理员本地确认，不是对话审批替代品。若将来需要媒体库勾选，可评估只传选择范围，不复活第二套执行链 |
| `Rest_Controller` 仍注册历史批次、恢复及备份清理；`Rest_Media_Derivative_Previews` 的产物验证仍被对话调用。`Plugin` 仍注册指纹、识别续跑和索引桥接 | 不整类删除。先逐项查历史记录、后台任务、跨仓调用及备份可恢复性；不能由旧页面暂停推断服务无用 |
| `flagged_media_review` 被默认过滤；仍有 `Provider_Flagged_Media_Service`、`Provider_Media_Alt_Caption_Service` 与 JS 渲染。对照 Cloud `app` 未检出两个同名 intent 字面值 | 标记审查与 ALT 建议分开核实实际调用，未证明可用或无消费者。普通 ALT 不重复建设；不把风险审查和文件转换合并 |

本次只做盘点。后续如确认删除，先在所属仓库独立提交精确入口、调用证据、替代与恢复条件，再移除专用实现，最后验证旧入口、现存任务、备份恢复、单图及对话路径；不能仅隐藏菜单或删除共用依赖。

### P14-C 119 真实 PC 验收阻塞记录（2026-12-22）

本轮按授权先核对 `wp119 option get home`，结果为 `http://127.0.0.1:18020`。三个候选工作树均干净：Toolbox `fc1e67d`、Cloud `542c9495`、Addon `17d797f`。本地测试证据已在上一节记录；本轮未调用模型。

先对 Toolbox 两个 PHP 运行文件和 Addon 批次传输文件执行 `wp119-sync` 只读计划，并在确认旧远端摘要后尝试最小同步。Cloud `pnpm run dev119:sync` 只读检查返回 `STOP: 远端未完成。核对锁、SSH 指纹和实际状态；不要盲目重试。`；119 实际仍为 API `10ee11bd2f9a1bd7a337bcba589261fa90ad16be`、frontend `842e87fae81cf68670c0f7646fb075c659867099`。本轮没有切换 Cloud。

为避免 Toolbox/Addon 已更新而 Cloud 仍是旧契约，已把短暂同步的三个运行文件按原远端摘要回退；回退后复核为：Toolbox `Smart_Ask_Media_Preview.php` 远端 `6bb2430fd3520d57f172d41ab0e6b44432c044f290691c9bfe830ddcab88d638`、`Smart_Ask_Media_Batch_Preview.php` 远端 `201959b92d61db246420776d9d1b54dd6891c507c88dc16f0f0a44fd7966c051`；Addon `class-cloud-media-batch-transport.php` 远端 `414c41b921b24b20a60e2ea23a1434938a983cd764c491a3ca7e48c26d9a7468`。三个媒体试点常量均为 off。Cloud 健康检查为 200，但这只证明当前旧候选健康，不是 P14 验收。

结论：P14-C **未完成**，原因是共享 Cloud 119 切换门禁阻塞，不是 1～5 批次本地测试失败。未做真实图片上传、转换、替换、恢复、模型调用、费用或 PC 人工验收。重开条件：负责会话先核对 119 锁、SSH 指纹与远端未完成项，确认可以切换后，重新运行一次只读 `dev119:sync`；只有计划正常且获准 `--apply` 后，才启用独立临时试点并做 1/2/3/5 张 PC 验收。不要在旧 Cloud 上单独打开 Toolbox/Addon 批次开关。

### P14-C 119 Cloud 候选已切换，试点开关待单独授权（2026-12-22）

在识别到候选不在运行祖先后，从当前 119 API `10ee11bd2f9a1bd7a337bcba589261fa90ad16be` 新建隔离 Cloud 工作树，仅保留 `app/domain/media_derivatives/batch_contract.py` 的 `min_length=1, max_length=5` 变更，提交 `f3130f6c`。Cloud 定向测试 `87 passed, 10 skipped`（另有既有 Starlette 弃用告警）。`pnpm run dev119:sync` 只读计划仅更新 API，随后获准执行 `--apply`；构建 12.5 秒，更新 api、callback-worker、ops-worker，健康回执为 API `f3130f6cc02e4ca4bf3c938ba154c5be90c8b500`、frontend `842e87fae81cf68670c0f7646fb075c659867099`。

随后同步 Toolbox `Smart_Ask_Media_Preview.php`、`Smart_Ask_Media_Batch_Preview.php` 和 Addon `class-cloud-media-batch-transport.php`，并逐一复核远端摘要与本地候选摘要一致。三个 WordPress 媒体试点常量仍为 off；Cloud `media_preview_batch_enabled` 仍是默认关闭。真实 PC 闭环尚未执行：没有上传图片、转换、替换、恢复、模型调用或费用。

停止原因：当前仓库没有“仅临时启用 Cloud 批次配置并自动回退”的安全操作入口；启用需要修改共享 Cloud 运行配置并可能重启 API/worker，另需同步实际加载的 `admin.min.js` 或使用已审查的临时浏览器覆盖。按硬停止规则，不能把“P14-C 已批准”推断为对共享配置、重启和付费调用的无限授权。重开前须取得这三个精确确认：允许临时启用 Cloud `media_preview_batch_enabled` 并回退、允许临时启用 Toolbox/Addon/替换试点、允许在预算内调用真实 Cloud 转换；否则只保留当前候选代码和本地验证，不继续真实 PC 执行。

### P14-C 119 单图预检与共享窗口停止（2026-12-22）

本轮已获临时试点、预算内真实图片转换及回退授权。119 API 已由其他工作推进到 `73c736fb`，包含 `f3130f6c`；前端 `842e87fa`。两个 Toolbox 媒体 PHP 和 Addon 传输文件与候选一致。更正上节：119 为 development，资源 trait 与 `c518c87` 的开发策略一致，即使 SCRIPT_DEBUG 关闭也先用可读源码。`wp119-sync assets/admin.js` 只读检查显示远端为 `3b21e28^` 的源码，不是 P14；本次只在测试浏览器内以 `3b21e28` 源码响应该脚本请求，未更新共享 JS 或压缩资源。

首次临时 MU 文件曾站点级定义四个媒体常量，未打开清单和只读前置开关；Cloud 脚本解析失败，未改配置。已按摘要撤下 MU 文件并核对清除相同的临时配置副本。之后改用仅限临时管理员、开发环境、15 分钟有效的试点，在 `wp119-browser --admin` 1440×980 从合成单图草稿进入对话。代理不放行通用执行，未改代理。首次选择器替身返回 502，调整测试替身后请求 200，清单、预览交接的附件 ID 和批次范围通过；没有点击转换。此项不是自然语言、共享 JS 或真实转换验收。

真实窗口使用项目锁、版本校验、空闲检查及临时 Compose 覆盖方案，仅目标 API/worker，不改 cloud.json。开启前检查停止；只读复核见 1 个运行中的 knowledge 任务，近十分钟另有 33 个完成。没有绕开检查、重启或取消任务。复查 API/worker 均为 development False，健康 200，WP 六开关均关，三个临时账号、近期合成对象及对应上传文件均为 0；近 15 分钟未见批次或选择器对应运行。未产生本轮转换或模型费用。

重开须确认知识库连续作业已结束、有完整空闲窗口，再核对版本、队列、摘要和关闭基线。不要在任务间隙抢占或使用全站常量。1/2/3/5 张真实转换、关页查回、共享引用、变更拒绝、部分失败、审批与逐图恢复及逐笔计量均待验；选择器替身不能代替真实模型验收。保留审计，未知提交只查回、不重发。

### P14-C 119 真实转换与审批验证（2026-12-23）

119 API `61039191`（包含 `f3130f6c`）、前端 `710a4b40`。Toolbox `3b21e28` 两个媒体 PHP、Addon `17d797f` 批次传输摘要与现场一致。共享 `admin.js` 仍为 P14 前版本；仅对 1440×980 临时管理员浏览器使用候选源码。沿用上节限时、限用户的选择器替身；草稿入口、清单、签名上传、批次、Pillow 转换、提案、替换和恢复使用真实开发链路。第一次脚本尝试创建第二个页面失败，未提交，已清理并关闭试点；改为同一标签离开再进入。四批各提交一次，条目顺序与清单一致。

| 合成 PNG 数 | 源 → WebP 字节 | run_id 前缀 | 审批及复核 |
|---|---:|---|---|
| 1 | 923793 → 218094 | `run_388d7c37` | 替换并恢复 |
| 2 | 1847586 → 436234 | `run_ac6e61c1` | 两图都引用于两篇草稿；提案逐图列出两篇，两篇正文均变化并恢复 |
| 3 | 2771379 → 654480 | `run_101a66e5` | 待审后人为改变末图文件，批准返回 409 `npcink_openclaw_adapter_media_replacement_review_changed`。与人为变化后、批准前相比，三文件与正文摘要未变；不是三图成功替换样本 |
| 5 | 4618965 → 1090782 | `run_92e3e8bd` | 离开页面再打开历史，同一 run_id、无二次提交；五图替换后逆序逐图恢复 |

成功替换的 8 张均复核 WebP 类型，通过对话卡检查备份并申请恢复，同一浏览器会话经 Adapter `approve-and-execute` 批准恢复，逐图复核 SHA-256，最终 PNG、正文摘要与草稿状态一致。字节差不代表含备份的净磁盘节省。四笔批次的成功项数与 runs 计量均为 1/2/3/5，开发积分合计 -11，供应商预算预占记录为 0。审批拒绝不退已完成转换的计量。

已恢复原 Compose 配置运行，API/worker 均为 development False；健康 200，版本不变。WP 六开关关闭，两个临时账号、试点 MU 文件、近期合成对象与当月匹配上传文件均为 0。保留审计及计量。`php tests/smart-ask-behavior.php --media-batch` 通过，部分成功、缺项和过期仅为本地替身验证，未对共享 Worker 注入故障。未证明关闭标签或重启浏览器后恢复、真实 AI 选图、共享 JS 更新、Core 页面人工验收、合并或发布。未移除旧入口。

### P16-A/B｜媒体库旧批量动作归档（2026-12-23，移除前）

基线 `4a0489f`。本批只计划移除原生媒体库列表向旧工作台发送选图范围的桥，不移除批量处理能力。

- 原链路：`Plugin` 的 `bulk_actions-upload` → `Admin_Page::filter_media_library_bulk_actions` 注册 `npcink_toolbox_batch_optimize`；`handle_bulk_actions-upload` → `handle_media_library_bulk_action` 校验 `manage_options`、过滤图片，再由 `image_batch_tool_url` 正整数去重、最多取前 50 个，传 `attachment_ids`、`source=media-library-bulk` 到 `tools/media-batch-optimize`。此动作本身不写图。恢复代码可从本基线提取上述方法和钩子。
- 原因：`Settings::$paused_cloud_features['advanced_media']` 固定为 true，动作不加入列表、处理器原样返回。当前旧工具书签实际落在普通压缩而非 ALT。检索本仓运行代码及 Cloud、Addon、Toolkit、Core、Adapter，未找到其他调用者；仅 `tests/run.php` 强制保留兼容代码。仅此桥需要 URL 构造器的第二参数。解除暂停也不应让旧动作重新出现。
- 替代：已保存文章草稿的 Smart Ask 清单 → 明确要求预览 → 1～5 张有序转换 → Adapter/Core 审批 → Toolkit 备份恢复。它是开发试点，不等于任意媒体库勾选或全库优化，也不把旧的 50 项静默裁成 5 张。将来如有独立的跨文章选图需求，先验证原生勾选向对话传递范围的必要性与权限，再单独授权；不恢复第二套写入流程。
- 保留：压缩与水印导航、识别续跑跳转仍用单参数 URL；保留草稿和附件链接。`assets/admin.js` 的 URL 解析也接受直接链接，先保留，避免去掉范围后落到默认抽样。旧表单还承载识别恢复与批次历史；`Rest_Controller` 的历史、单项恢复、备份清理及 `Rest_Media_Derivative_Previews` 的共用产物校验不能按名称连删。`auto_safe.v1` 仍受暂停保护，未授权绕过。后续先证明历史操作的可达性和消费者，再独立归档拆分。
- 验证计划：反查两个钩子、回调、动作和来源参数，校验保留导航与 Smart Ask；跑静态契约、媒体批次、识别续跑及历史恢复相关测试。回退仅反向应用本批实现提交，不改暂停键、不操作历史数据。

### P16-C/D｜旧媒体库动作移除回执（2026-12-23）

归档 `bdf1d7d` → 实现 `c2c8da9`。移除两个 WordPress 列表过滤器、两个回调、专用选图参数拼接及该动作的 POT/PO/MO 文案。`includes`、`assets/admin.js` 未检出旧钩子、回调、动作或 `media-library-bulk` 标记。保留工具 URL、单图压缩、文章与附件对话链接。当前本地候选 PHP 语法、`msgfmt -c`、`git diff --check`、`php tests/run.php --quiet`（4701 项）、`php tests/smart-ask-behavior.php --media-batch`、`php tests/media-optimization-batches-behavior.php` 和 `php tests/media-recognition-continuation-behavior.php` 均通过，包括部分回执拒绝、恢复、备份清理及续跑权限边界。无可见菜单变化；未同步插件或重做 PC，P14-C 不是本提交的实机回执。未跑 CI、合并或发布。

119 只读汇总 `npcink_toolbox_media_optimization_batches`：1 批 `ready_for_review`，24 项 `pending`，无 backup_id 或可恢复项。它是未确认清单，不是运行中的 Cloud 任务，也不能推断全站没有其他备份。旧工作台 JS 的 `media-optimization-batches/current` 读取还绑定历史展示、逐项恢复与清理预览。保留记录，不执行、不删除、不自动迁入对话。继续拆分前先明确待审清单的处置；不可用历史读取缺失来证明没有历史数据。

### P16-2～5 归档｜旧工作台与 auto_safe.v1 新执行路径（2026-12-23，实施前）

基线 `f4af1c8`。119 开发站 `npcink_toolbox_media_optimization_batches` 的唯一一批为 `ready_for_review`，24 个 pending，未确认、无尝试、无输出、替换或备份 ID。已将该选项原始序列化值单独保存在操作机 `~/.npcink/wp119/archive-p16/pending-24.serialized`（0600，autoload off，25323 字节，SHA-256 `5caa092bc36fb9d78ca83de20414b90b136e370915f86e48c457bc8c940f1ce1`）。附件、标题和 URL 不入仓。拟以原值和记录 ID 条件清除该选项，不执行、不迁移清单、不删除媒体。若需恢复，另获授权后复核站点、备份摘要、选项不存在和源图状态，用 `add_option` 恢复反序列化数组且关闭预加载，核对摘要，禁止覆盖新记录或自动执行。

旧链：`Admin_Page` 的 `media-batch-optimize` 在 advanced_media 暂停时直接显示压缩；未暂停时按时间、类型和缩放建立范围。`assets/admin.js` → POST `media-optimization-manifest` → `Rest_Media_Optimization_Bridges` → `Media_Optimization_Batches::build_manifest` 调 Toolkit 规划；POST `media-optimization-batches` 建至多 1000 项、含指纹与摘要的本地清单；代表样本估算、管理员确认 `/{batch_id}/confirm` 后前台逐项转换并 POST `/{batch_id}/items/{attachment_id}/complete`，按 ADR-015 经临时写授权委托 Toolkit 采纳，失败暂停，保留最近 20 批。参见 ADR-015 和基线测试。旧逻辑不属于对话审批授权。

移除理由及代价：暂停路径没有对外新执行需求，跨仓源码未找到上述四条 Toolbox POST 的运行调用者；本仓旧浏览器脚本、静态和权限测试需同步更新。避免为未开放的全库范围保留另一套写入与重试策略。替代为文章对话显式预览、Adapter/Core 审批和单图压缩，不承诺全库、自动缩放或 1000 项。保留书签、单图/水印、识别续跑、GET 历史和 current、按项 restore、备份清理、共用产物校验及其原权限；不借移除让原先隐藏的历史操作或暂停功能默认上线。Toolkit 规划能力及其他仓独立契约不随本批删除。

计划检查：旧表单与 POST 不可达、保留路径权限与错误、空历史、历史恢复和重复恢复、备份清理、Smart Ask 批次与单图回归。若出现无法覆盖的消费者先停该部分。回退从本基线恢复相关代码、测试及路由清单，数据另行恢复。只有明确的跨文章大批量需求且已验证对话无法覆盖、审批和恢复策略获批时才重开。

### P16-6 验证回填｜2026-12-23

- 归档 `515e495` → 实现 `2c96d50`。119 开发站：备份后以 option_id、名称、autoload 和二进制原值一致为条件删除 1 条选项，清缓存后新进程确认不存在。复核本机备份权限、大小和摘要与上文相符。24 项均未执行，不删除附件、不清理备份、不改试点开关。
- 本地移除旧工作台、引导、专用浏览器脚本、四条 POST 和执行方法；旧书签保留单图压缩，历史和识别续跑仍受原暂停条件约束。Cloud、Addon、Adapter、Core、Toolkit 运行源码检索未见四条 POST 的其他调用者；未删除跨仓独立规划能力。历史 GET、restore、清理保留 image_adoption 范围和原在场管理员写入校验。
- 本地通过：`php tests/run.php --quiet`（4625 项）、PHPStan、改动 PHP 语法、`node --check assets/admin.js`、`git diff --check`、`composer test:smart-ask`（含 1～5 图、审批和恢复）、`tests/{media-optimization-batches-behavior,media-derivative-local-review-behavior,media-recognition-continuation-behavior,smoke-security-permission-debug}.php`。覆盖空历史、跳过项、恢复幂等、统计、清理确认与过期预览拒绝、权限。`tests/browser-smoke-target-behavior.mjs` 与 `tests/smoke-ux-hardening-browser.mjs` 通过：本机浏览器使用真实管理 JS 和模拟 REST，旧按钮双击无确认或提交，历史读取后整批恢复确认 2 项，首项失败仍尝试第二项并显示失败文件名。
- 限制：119 仅完成上述清单处置，未同步本次插件代码，未做新版本真实站点、模型或真实历史恢复验收。未推送、未跑 CI、未合并或上线。P14 的历史证据不代替本版本联调。

### P17｜119 默认关闭状态下的验收（2026-12-23）

- 本地候选 `8da3961`：在 `ba0388c` 上整合 `origin/master` 当时的 `5313ece`（6 个原生搜索相关提交）。未修改主工作树、未向 master 合并或推送。整合后静态契约 4627 项、Smart Ask（含 1～5 图分发和只读恢复）、媒体历史与清理、单图本地预览、识别续跑、权限、原生搜索行为及离线浏览器恢复失败用例通过。
- 119 WordPress 开发站：15 个本批运行文件，5 个已一致，10 个经两次只读核对后按原 SHA-256 条件写入，逐项复核 15/15。没有覆盖原生搜索文件；不是整站代码一致性声明。回退来源：`Plugin.php` 用 `ff18fd4`，`Admin_Page.php` 用 `2fc04f2`，`assets/admin.js` 和中文 MO 用 `9c7b4e2`，管理 CSS、中文管理 JSON、PO、`Rest_Controller.php`、`Rest_Media_Optimization_Bridges.php` 和 `Media_Optimization_Batches.php` 用 `5313ece`。若获准回退，先核对远端仍与候选对应文件一致，再逆序恢复（先服务再路由、先页面再挂钩）；任何漂移即停止。不自动恢复 24 项选项。
- 新进程检查：四条旧 POST 不再注册，列表仅 GET；保留历史读取、恢复、清理、单图预览、对话批次与审批路由。旧清单选项仍不存在。临时管理员浏览器未替换脚本，实际加载的 admin.js 摘要匹配；媒体库列表无旧动作，旧书签打开压缩，未选图时预览禁用、替换未选，媒体选择器可打开和取消；1440 和 1100 宽度切换压缩与水印均无页面横向溢出。Smart Ask 输入框可见，未捕获 JS 异常或插件 REST 写请求，临时账号已移除。
- 当前历史 GET 为 404 `npcink_toolbox_media_batch_not_found`，批次试点关闭时 GET 为 403 `npcink_toolbox_ask_media_batch_unavailable`。这是空历史和关闭状态验证，并非在线处理成功。未修改开关、调用付费模型、生成真实新图、替换或恢复附件。没有发现本批需修正的默认入口问题。下次只有获得单独试点窗口、测试素材和费用授权后才做真实处理复验；不为测试恢复旧工作台。未跑远端 CI、未生产发布、未人工验收。

### P18-A｜基线与整改决策（2026-12-23，先归档）

Toolbox #515 已合入开发分支 `9e5df51e`。119 的 PHP 增量已核对；当时的管理 JS 配合浏览器内模拟草稿入口、拦截 REST、实际 PHP 控制器及合成 Toolkit/选择器响应，依次找大图、筛选超过 500KB（500001 字节起）、请求 WebP。第三轮输入被隐藏；分析按大小列 #44、#42，预览却是 #42、#44。后三题（画质、排除第二张、恢复）预设 finish 只得到澄清，不能评价真实模型。篡改三图回执删掉第二项被拒，无提案，这是正确保护。

- B：移除 `assets/admin.js` 的 `canContinue`、附件按钮及状态文案中的三轮截断，覆盖全部 Smart Ask 对话，不只草稿。原来仅普通回答可越过三轮，实际误伤操作后的追问。保留每次原题和最近两条补充、字节与字符预算、附件重新提供、无原题历史只读、设置独立判断和敏感回答隔离。对话不是操作授权。
- C：`Smart_Ask_Read_Preview` 原先只排序报告，`Smart_Ask_Media_Preview::review` 则按 Toolkit 原序签发。改为签发前统一可见顺序；在当前草稿清单上由选择器表达序号，本地验证并收窄范围，重新生成待点击的预览。不得重排已签发回执、复用批准或以文字直接执行。保留原替换审批和按记录恢复，不用字节推断画质。
- 验证计划：多类型长对话、移出窗口的筛选、序号越界和来源变化、回执篡改、重新确认和恢复入口。D 的共享开关、实际模型费用和真实文件操作另需授权。若出现错选或泄露，停止试点，分别撤回 C/B 实现提交，不删除记录；只有实际资源或安全证据才重议轮次门槛。

### P18-B/C 与 D 模拟回填（2026-12-23）

- 归档 `cc70e9c`；B `9b7e3e0` 移除通用三轮和附件入口限制，C `6e63bd1` 补全重载、设置、单图与附件行为验证。仍只保存最多 16 条消息；最近已分发的任务在滚动时优先保留，未执行的预览凭据不存历史。无原题的历史不能借续问重放。
- C `6e63bd1`：完整草稿清单在签发前统一编号。当前页 `editor_selection` 由 WordPress nonce 绑定会话、草稿上下文、顺序、筛选和已有预览指纹，模型只额外看到数量及是否已有 WebP 预览。`positions` / `exclude_positions` 经本地重读和权限复核后只取子集，超范围、篡改、空集和变更的预览源均拒绝。要扩大范围需从已保存草稿重新进入。重新预览需要点击；对话中旧范围的替换控件失效，不撤销 Core 既有记录，不替用户审批。平台检查同步精确匹配更严格的显式点击条件。
- 本地 Composer 校验、WP.org、PHPCS、PHPStan、`composer test:all`（4628 条静态契约）、离线 UX 浏览器通过。单图和附件各连续 6 轮，普通对话 10 轮后重开可继续，设置独立判断；1–5 图分发、只读恢复、三图旧回执减一项送审拒绝。119 临时管理员 PC 1440×980 仅浏览器覆盖候选 JS，模拟草稿、拦截 REST，使用 PHP 控制器合成响应连续 6 轮：找大图 → 超过 500KB → WebP（#44、#42）→ 画质澄清 → 排除第二张（仅 #44 待确认）→ 恢复澄清。输入始终可用，额外 REST 与页面异常为零，临时账号已移除。
- 非真实模型理解、画质分析或附件写入验收。未推送、未跑远端 CI、未同步新候选或修改共享开关。D 实测仍需单独授权，限临时管理员、合成草稿和测试图片，付费预算与恢复窗口在开始前确认。

### P18 合并前复审补充（2026-12-23）

`ac4e6a5` 独立审查复现追加筛选后完整零匹配被 `inventory_report` 视作无效，502 使旧入口滞留；另见 `renderEarlier` 重绘时自动读取每张历史卡的进度和提案。计划让合法空集成为只读清单，保留空范围而非重置；无效序号及原范围失效仍拒绝。取消普通追问重绘触发的自动请求，保留重开读取、手动刷新和恢复。验收看连续追问的清单、旧操作状态和请求计数。若引发范围扩大或恢复入口丢失，停止试点并撤回修复，不能靠恢复三轮限制解决。

`8a588b2` 修复 F1/F2：完整扫描新筛选零匹配后再追问仍为零，无预览；已替代卡片模拟重绘 20 次无自动 GET，手动刷新和历史重开分别读取进度及提案。Composer 全量、WP.org、PHPCS、PHPStan 通过。119 浏览器重跑同一六轮模拟，序号及缩小范围正确，无额外请求或页面错误，已移除临时账号。非共享脚本更新、在线选择器或文件写入证据。

### P18-H 草稿选择器：操作入口不是效果证据（2026-12-23，先归档）

`dd36285b` 的 `Smart_Ask::resolve → read_preview_followup → Smart_Ask_Read_Preview::editor_images` 使用普通 600 输出上限。119 DeepSeek Flash 真实草稿两次在不同轮次返回 `provider.output_contract_invalid` 且用满 600；未取得准确停止原因。另一次不足 600 时 Cloud 成功但本地拒绝，故不能将所有问题归因于上限。仅把试点上限调到 1200 的临时对照中，第三轮正确返回两张图的 WebP 操作入口，第四轮询问压缩效果仍重复给出入口，没有回答问题，停止未写入。不能据此声称模型稳定或质量对比已实现。

此前 `webp_preview` 只由本地源文件指纹是否存在推断，能证明提供过入口，不证明用户已启动、转换成功或有质量测量。该字段仅在本次模型输入中，无持久消费者。计划改为 `webp_offer` 并简化工具描述，区分动作和结果；仅草稿选择器复用已有 1200 预算，保留普通对话和附件的现有限额。没有测量结果时可澄清；不补题库、自动重试、执行或凭空评分。保留 no_store、单次调用、列表和指纹复核、显式点击与审批。验证范围、澄清、无派发、非草稿请求；如成本或延迟不合理可退回该基线，真实可用的压缩结果上下文出现后再讨论提供哪些事实。

归档 `c7c9b38` → 本地候选 `c1c71e4`。新增用例在旧版先失败，修订后 `composer test:smart-ask`、`composer test:all`、PHPStan、两处运行文件 PHPCS 通过。验证仅草稿选择器 1200、已发布文章清单仍 600；合成澄清不重复给出预览、不派发，原序号收窄与恢复门禁通过。模型响应是测试替身，未证明新字段改善了真实问答。未同步该候选、未实测替换恢复；因单次费用上界可能变化，在独立审查后再发版。

### P18-H 复审 F1：指纹不等于实际提供过入口

`1062b5a` 独立审查以合成 GIF 复现：`images()` 在 REST `bind_review()` 之前签发清单，GIF 有指纹却过不了 JPEG/PNG 批次绑定。后续模型可能收到错误的 `webp_offer=true`。现有唯一运行调用方是 `Rest_Controller::smart_ask`。计划保留文件变化校验，把本地清单签发移到绑定之后，只签入本次实际返回的入口事实，不向模型提供指纹。回归混合格式拒绝、正常双图、再次列出未提供预览、无派发和旧清单复核；若绑定失败导致扩大范围则停止试点。撤回按本次候选基线，不恢复指纹推断。

`40a805e` 归档后的修订：内部清单字段不进入 REST 返回白名单，控制器在 `bind_review` 后将入口布尔值与清单一起签入。上版新增混合 GIF/PNG 用例先复现误报，修订后该用例与正常双图、子集、指纹变更拒绝及无派发检查均通过；PHPStan、三个运行文件 PHPCS 和 Smart Ask 专项通过。不证明模型理解或实际转换成功。

### P19｜草稿图片对话缺少直接回答（实施前归档，基线 113c3ed）

119 合成草稿实测：列出 3 张 → 超过 500KB 剩 2 张 → WebP 入口仍为这 2 张 → 询问压缩效果却再次给出清单和入口。第四轮 `run_9a82acbbb00d4797a5938950faed8102` 返回 200，输出 775/1200，没有转换、画质测量或写入；此时停止，不能归因为网关或固定轮次。

`assets/admin.js` 只在新清单时更新本页签名选择；`Smart_Ask::resolve → read_preview_followup → Smart_Ask_Read_Preview::editor_images` 的私有模型合同只有 call、clarify/question 和 finish（固定澄清），没有表达已知事实或证据缺口的普通回答。`Rest_Controller::smart_ask` 与界面已有 guidance/general_guidance。计划复用该出口，合并两种文本响应为 action/message，移除仅此草稿选择器的 question 字段，不改其他工具。保留 finish 和清单路径。只传已有清单数量和是否提供过入口，不把它推断成已生成、未执行、已替换或可恢复；实际结果仍由本地任务和审批记录负责。

验证：普通解释与必要澄清均须一次 no_store、无工具/新入口/写入，拒绝混合工具字段、链接、敏感或无效文本；再改范围仍按上次签名顺序。保留用户、草稿版本、指纹、费用和审批保护。先离线再限额实测，不能靠重复调用求通过。出现越权或范围漂移立即停试，回退本次 PHP 到基线；只有出现需读取实际任务结果的新证据并审查外发范围后才扩大上下文。

P19 本地验证（归档 `9175f4e` 后）：草稿选择器已共用单一纯文本检查并返回现有 guidance/clarify，未改 REST、前端或调用预算。旧实现拒绝新响应；修改后 Smart Ask、test:all、PHPStan 和运行文件 PHPCS 通过。合成回归覆盖一次 no_store、无新清单或预览、拒绝混合指令、凭据和链接。模拟不能证明模型选择正确，119 真实验证另记。

### P20｜当前请求与草稿历史（先归档，基线 42d720a）

P19 已接通 guidance，119 第四轮 `run_6514307dc358421d932597733e9fdc7e` 仍直接选择 call + WebP 入口（200，295/1200），不是解析拒绝。`assets/admin.js` 的 `followUpDetails` 只留上一条补充和当前输入，REST `maxItems` 和 `Smart_Ask::resolve` 再限两条；选择器把首问标成 question，最新请求藏在 details 末尾，第四轮已丢失用户的 500KB 原话。签名范围仍在，不等于模型忘记事实是失败的唯一原因。

仅草稿试点改用原 2000 字符 / 8000 字节总预算，按时间从最早整轮淘汰，不拼接或截断指令。REST 仍按时间顺序传输；经过权限、原文定位符及脱敏检查后，仅选择器把最后一句作为 question，之前的用户输入作为 history。保留本地筛选顺序、签名选择和空集保护，历史不是执行凭证。实际转换、替换和恢复由本地任务与审批记录掌握，本次不外发任务、文件或助手回复，不增加调用、持久记忆或授权。普通问答、附件和设置沿用各自上下文合同。

验证长对话、超预算、旧输入敏感信息、清单收窄、非草稿拒绝超量补充、无派发，先离线核对实际模型请求投影，再评估受限 119 窗口。范围扩大、成本越界或隐私回退即停，按基线成组回退前后端。只有真实结果证据缺口另行批准才接入任务结果。

P20 离线验证（归档 `51225f7` 后）：草稿按整轮滚动，若当前输入独占预算，允许仅带经复核的签名选择而不带旧文本；无效签名仍在模型调用前拒绝。REST 数组上界取总字符预算可容纳的最短输入数，业务层仅有效草稿放开，非草稿仍限两条补充。Smart Ask、test:all、PHPStan、两份 PHP 的 PHPCS、JS 语法与差异检查通过。119 临时管理员 PC 1440×980 浏览器覆盖候选 JS、拦截 REST，合成 PHP 控制器六轮逐条核对历史及当前输入，第三轮两图、第四轮模拟直接说明、第五轮只留第一张、第六轮澄清。无额外 REST、JS 错误或实际转换，临时账号已清除。不是模型质量、共享安装或写入验收。

### P21｜先归档：把可选入口误判为执行（基线 c7e03f05）

119 合成草稿的 P19 与 P20 首问「帮我看看这篇文章哪些图片太大了」归一请求摘要相同。P19 `run_a0ebfcf580da4fc99b13125c217e454a` 只列图，P20 `run_ec3a81a754f64b4eafb408bc4cb3d073` 同样按大小排序，但额外给出同范围 WebP 入口。操作机 P20 浏览器脚本要求前两轮 `proposed` 必为空，在首轮中止。没有转换或替换，未到第四轮，不能据此判断 P20 历史改动效果。保留原失败记录，不追改成通过。

`Smart_Ask_Read_Preview::editor_images → images → Rest_Controller::smart_ask → bind_review` 返回的 `media_preview_review` 仅供用户选择。`tests/smart-ask-media-batch.php` 的无入口断言对应模拟工具参数没有 `preview_format`，是确定性契约，应保留。计划替换的是操作机对真实模型的固定步骤判定；仓库补充同一任务两种合法响应的反例。首问应能看出大小和排序，超 500KB 只列匹配项；可选入口不得扩大范围或触发上传、收费转换、提案或写入。明确要 WebP 时应能继续预览；问画质时只重复清单或入口仍失败。实际结果不明时说明证据缺口，不能推断处理成功或失败。

先离线核对清单一致、筛选与无派发，再用现有授权限额做一次只读对话，逐笔核账。错误范围、虚报、越权、超预算或无法确认副作用即停止，不接写操作。若新判据漏报则停用并对照 P20 记录复核；仅在用户明确排除建议、入口带来真实干扰或发生副作用时重审展示限制。不修改运行路径、网关规则、提示词或默认开关。

### P21｜按任务验收（归档 665a9e15 后）

适用[共同原则第 11 条和对话验收](development-workflow.md#限制审查与对话验收)。同一大小咨询分别模拟仅清单、清单附可选入口，均须给出相同排序和体积信息；入口严格绑定同序图片，不额外调用模型、不派发转换、不建提案或写入。原有无入口、签名范围、澄清、空集和审批检查保留。`composer test:smart-ask`、差异检查通过。未改产品或提示词。

119 只读复测（运行版本仍为 c7e03f05）：首问 `run_5fba14be703b44cfa4aa5554f5becea7` 三图按大小排列、有占比、无入口。第二轮要求压缩超过 500KB 的图，`run_02623029c4354ec6933bf9ec7ceae9c6` 返回 guidance，没有可验证的两图范围，未继续。不是因为返回文字而判错：没有可供后续确认的目标范围，不能安全进入下一步。操作机检查只在预期解释轮读取文本，未取得此次建议原话，解释质量未知。以后在**任何轮次**遇到非预期文字，都先在当前受控会话核对语义，记录「已解决 / 合理待澄清 / 未解决 / 缺证」及理由，不落私有原文；不能按响应类型直接打分。若需澄清，停在该处，不把后续脚本当成用户回答。

两笔日账合计 ¥0.008142，无重试或回退，临时权限和合成样本已清理。未验证后续轮次、真实转换或写入；不因本次结果新增路由或放宽审批。
