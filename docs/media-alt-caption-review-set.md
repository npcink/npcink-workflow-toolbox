# Media ALT/Caption Review Set

## 2026-12-24 后台 ALT 兼容链路退役决策（实施前归档）

基线 `e6e67cd9`（#534）。本节取代下文的后台兼容保留要求；下文仅为历史，不是启用指令。操作者确认开发期无真实用户，批准无实际消费者时移除。

- 旧链：媒体库快捷入口/工作台（11 月已撤）→ `POST /ai/site-helpers` 的 `media_alt_suggestions` → 当前文章、指定附件或样本 → 状态查询、必要时识别 → Toolkit 视觉审核集 → admin.js 复核、提交 Toolkit apply plan 至 Core。独立 `/flows/media-alt-caption-review-plan` 仅诊断预览，不是批准或执行入口。
- 证据：119 临时管理员在 1366×768 访问带/不带附件的旧链接均为压缩页，媒体列表及附件页没有旧按钮。真实缺 ALT 附件经 WP 内部分发旧请求仍返回 200；拦截唯一状态查询后 unavailable、候选 0，未采信传入的视觉证据。编辑 403、匿名 401。无外发、未写 ALT；共享识别仍 awaiting_confirmation，无运行号或待追加附件，未触碰。不是生产流量或全库在途清查。
- 对照 Cloud、Addon、Toolkit、Core、Adapter、Eval Lab 和 Toolbox 源码，未找到其他产品直接请求该意图或诊断路由。仅旧试用和批量评测依赖，随之移除；开放样本及验证入口退役的浏览器检查不依赖它。继续维护不可见的第二条识别和审核链路没有实际收益，旧内部调用将不再可用。
- 计划删除 Toolbox 上述意图、计划、专用采样、审核服务、渲染、交接、声明及脚本。保留文章 `image_alt_suggestions`，由用户确认后在编辑器保存；附件直接用 WordPress 原生 ALT。两者不等于批量自动填充。保留 flagged media 所需样本、共享识别/回执/队列、Toolkit 独立能力和 Core/Adapter 仍校验的 `media_alt_caption_review_set.v1` 证据。旧数据、授权、计费与已有提案不迁移、不清除、不放宽。
- 验证计划：旧意图须在取证前返回不支持，旧计划不注册，检查关联残留、编辑器和其他助手、权限及共享识别失败/在途行为，执行仓库测试和静态分析。仅实际批量需求无法由原生或文章入口解决，或有可复现的独立消费者受阻才重开。回退用 Git 反向撤销实施提交并重测契约，不回放任务或恢复隐藏 UI。

## 本地实施与复核（归档提交 `558c6ac` 之后）

- 已移除上列 Toolbox 后台链路、专用 UI/翻译、固定按钮及试用/评测导出。站点检查只引导人工检查附件和文章图片；历史动作名仅用于解释既有结果，不调用后台审核。停止接受该组的新 tally 标记，窗口汇总仅统计仍支持的组，不改存量记录。
- 本地 REST 控制器夹具：旧附件字段和仅旧意图均 400，状态查询 0、识别 0；路由清单与注册对照无旧计划。共享识别夹具：状态失败 0 次识别，匹配命中 0 次识别，指纹变化 1 次模拟识别且保留在途运行号。未发生付费、提案或媒体写入。
- `composer test:all`（静态 4165 项、固定按钮 144 项）、`composer analyse:php`、`composer validate --no-check-publish`、`composer check:wporg`、JS 语法、翻译编译及差异检查通过。119 临时管理员浏览器仅替换本地候选 admin.js/admin.css，1366/1100 宽下旧书签→压缩→水印→压缩，无页面异常或横向溢出；账号已清理，队列状态不变。**119 PHP 仍为旧版**，未验证新包安装、真实模型、站点检查文案实屏、生产或人工验收。普通用户可使用原生附件和文章编辑器，未提供批量替代。

## 历史记录


Status: reviewed candidate set plus governed missing-ALT proposal handoff.

## Backend ALT UI retirement — 2026-11-12 (latest)

The operator approved removing backend ALT as a product surface, superseding
this day's earlier contextual Media Library entry decision. Remove the ALT
workbench even for explicit/support URLs, plus Media Library bulk, row and
attachment-detail shortcuts. Image Settings retains watermark templates and
backup cleanup; default, retired and unknown tool URLs resolve to those settings.
Keep article-context ALT review/adoption and normal WordPress editor saving.
Existing REST/ability IDs, visual-evidence policy and governed handoff contracts
remain for compatibility; no new write lane, permission change, runtime/model
work or frozen-feature restoration. Earlier entry descriptions below are historical.

## Contextual entry amendment — 2026-11-12

This user-approved presentation amendment supersedes the standalone workbench
default below. Image tools now lead to Media Library selection; only the existing
explicit ALT tool URL renders the workbench. Media Library row, attachment and
bulk actions keep their selected-image links. A folded support link retains the
empty-selection recovery URL. The page is labeled Complete ALT for selected
images, with a count instead of raw IDs in the main flow. IDs and sample controls
are folded support inputs; empty selection cannot silently sample. Opening the
retained sample options explicitly enables that fallback. This is presentation
state, not write authorization or a changed REST contract.
Clearing manual IDs affects the current page; reload restores the URL selection.
Without JavaScript, selection information and links remain visible; draft generation
and sampling require JavaScript, as stated by the page's noscript notice.

Use editor contextual ALT for article images. Decorative images may correctly
keep empty ALT; filling attachment metadata does not promise to update every
saved article occurrence. Existing visual-evidence policy, missing-only governed
plans, human review and all current runtime pauses remain unchanged. No new model,
background cleanup, metadata writer or approval shortcut is introduced.

## Backend visual-evidence requirement — 2026-11-10

This operator-approved amendment supersedes the metadata-first backend defaults
below. `/ai/site-helpers` with `media_alt_suggestions` now requires real visual
evidence for every ALT draft, including images with rich titles/descriptions.
The shared Toolkit builder and editor contextual-ALT contracts remain compatible;
Toolbox applies this stricter backend presentation rule to their review artifact.

- Reuse only evidence accepted by the existing current-file fingerprint/lineage
  resolver. Otherwise call the existing Cloud Addon image-recognition helper,
  bounded to the review limit (default 5, maximum 10), rather than the scan size.
- Generate candidate text only from returned visual summary/scene/subjects.
  Metadata identifies and contextualizes the source; it cannot become an
  alternative candidate. Caller-supplied evidence cannot bypass recognition.
- Preserve `media_alt_caption_review_set.v1`, suggestion-only posture, editable
  drafts, visual confirmation and missing-only Core proposal handoff. No media
  writes, proposal approval/execution, new route, model or scheduler.
- The backend `source_policy` is `bounded_media_visual_evidence_required`.
  `visual_review` reports `ready`, `partial`, `processing`, `unavailable` or `not_needed`, plus
  requested/reused/recognized/unavailable/pending counts and an available Cloud `run_id`.
- An unavailable image has no ALT/caption candidate. Partial results retain
  successful rows and show the recognition failure above the result list.
  Processing results retain the run id and show a wait/retry notice, without
  claiming failure, adding polling, or exposing a metadata draft.
  Metadata-only success and the optional hosted text-helper fallback no longer
  serve this intent. The shared metadata builder remains for other consumers.

Verification is tracked in [the admin amendment](admin-ia-site-and-ask-v1.md#后台-alt-看图生成--2026-11-10).

## Visual projection / transport maintenance — 2026-11-10

The interactive resolver retains the same uploaded `source_artifact_id` for both
recognition and the existing Site Knowledge refresh. The projection keeps the
original attachment URL, current file fingerprint, and Cloud run/model provenance;
Cloud need not fetch a development-only WordPress URL to embed the source image.
An accepted sync request means queued, not persisted: reuse requires a subsequent
Cloud `ready` visual record matching the current fingerprint/verified lineage.
No local visual cache, extra model retry, queue, setting or WordPress write is added.

Installed development verification replayed the saved sunset recognition (no new
vision call), uploaded the same image and completed sync
`run_9894acd7792e45bca3da7f8579d8af5f`. A subsequent cache-only resolver read returned
`reused_count=1`, `recognized_count=0`, with no remaining recognition-required ids.
Attachment ALT remained unchanged. Controlled behavior also verifies a changed
file rejects old evidence and a recognition error queues no success projection.
Local evidence: `projection-repaired.json` and `cache-only-repaired.json` in the
2026-11-10 backend ALT acceptance artifact directory.

The Addon leaves ten seconds of HTTP transport margin beyond the unchanged
30-second vision execution budget; retry remains zero and fallback disabled.
A Cloud timeout preserves its original run id. The operator confirmed that local
model latency/capability variation is a development limitation, with third-party
APIs planned for production. Do not continue local-model tuning or repeated
quality evaluation for this repair. Production API quality/latency acceptance is
separate and has not been performed; changing providers is not timeout proof.

## Purpose

The media ALT/caption review set turns the existing **AI Site Helpers -> Media
ALT suggestions** flow into a bounded operator artifact. It helps an operator
review images and inspect possible ALT or caption text before a governed
handoff. Recent media-library sampling stays
available only as an explicit advanced fallback.

This is not a Toolbox-owned media metadata writer. The admin UI may submit one
fresh Toolkit `media_alt_apply_plan.v1` per visually confirmed missing-ALT row
through Adapter to Core. It must not send the legacy local preview, approve or
execute a proposal, poll execution, or write media metadata. Core remains the
approval truth.

## Contract

The local response artifact is `media_alt_caption_review_set.v1`.

It is returned inside the existing `/ai/site-helpers` response when the intent
is `media_alt_suggestions`.

Required posture:

- `write_posture`: `suggestion_only`;
- `final_write_path`: `core_proposal_required`;
- `direct_wordpress_write`: `false`;
- `proposal_created`: `false`;
- `execution_created`: `false`;
- `source_policy`: defaults to
  `current_article_media_metadata_only_no_pixel_vision`.

Other allowed source policies:

- `operator_supplied_media_metadata_only_no_pixel_vision` for editor or eval
  supplied bounded snapshots;
- `media_library_metadata_only_no_pixel_vision` only for the explicit recent
  media-library sample fallback.

Optional weak-metadata follow-up:

- `image_context_evidence_request`: `image_context_evidence_request.v1`;
- `runtime_owner`: `cloud_or_host_runtime`;
- `expected_response_contract`: `image_context_evidence.v1`;
- `no_local_model`: `true`;
- `no_media_write`: `true`;
- `direct_wordpress_write`: `false`.

Required operational fields:

- `eligibility_summary`;
- `selected_items[]`;
- `blocked_items[]`;
- `operator_next_action`;
- `retryable`;
- `retry_guidance`;
- per-item `status`, `review_reasons`, and `result_ref`.

Candidate quality fields are machine-readable review hints, not write
authorization. Each selected or quality-blocked row may include:

- `candidate_quality.score`;
- `candidate_quality.tier`;
- `candidate_quality.basis_summary`;
- `candidate_quality.primary_alt_candidate`;
- `candidate_quality.automation_recommendation`;
- `candidate_quality.visual_evidence_required`;
- flat compatibility aliases such as `candidate_quality_score`,
  `candidate_quality_tier`, and `automation_recommendation`.

`candidate_quality.automation_recommendation` is a legacy machine-readable
review hint, not an executable automation command. Values must remain in the
triage-only family, such as `visually_review_alt_caption`,
`request_visual_evidence_or_skip`,
`review_caption_manually_or_skip_alt_handoff`,
`confirm_context_terms_or_edit_alt`, and
`eligible_for_local_preview_after_visual_check`. Values that imply automatic
apply, auto-approval, Core submission readiness, write readiness, or proposal
readiness are not allowed in this contract. Flat aliases are read-only mirrors
of nested `candidate_quality.*` values; they
must not be treated as authorization inputs or stronger signals than the nested
values. `candidate_quality.*`, `candidate_quality_score`,
`candidate_quality_tier`, `automation_recommendation`, and any legacy
ready-for-handoff aliases are forbidden as Adapter/Core proposal inputs,
ability execution inputs, or WordPress write inputs.
`tests/run.php` statically guards the allowed triage-only recommendation family
and fails if the old Core-ready recommendation value returns to the provider
client.

The `eligibility_summary` may also include
`local_preview_candidate_count`, `context_confirmation_count`,
`caption_review_only_count`, `visual_evidence_request_count`, and
`insufficient_quality_count`. These counts help the UI and eval tooling route
operator attention, but every row still requires human visual confirmation and
any accepted missing ALT uses the Core-governed `media_alt_apply_plan.v1` path. New P0
responses must not emit deprecated ready-for-handoff aliases. If an old runtime
still returns such an alias, consumers must ignore it for button enablement,
Adapter/Core submission, proposal creation, auto-approval, and WordPress writes.
`local_preview_candidate_count` is also a UI triage hint only and is forbidden
as an input to any Core proposal, Adapter execution profile, ability execution
schema, or write decision.

The follow-up `/flows/media-alt-caption-review-plan` response remains
`media_alt_caption_core_handoff_plan.v1`. It is a preview-only diagnostic
and may include per-row `future_contract_preview` objects that point at the
future `npcink-abilities-toolkit/update-media-details` contract with only:

- `attachment_id`;
- `alt`;
- `dry_run=true`;
- `commit=false`;
- an idempotency key.

Every diagnostic preview must also carry
`submission_status: preview_only_not_submitted`,
`target_contract_status: future_or_unavailable`, `not_submittable: true`,
`proposal_created: false`, `execution_created: false`, and
`direct_wordpress_write: false`. Consumers must not send these legacy
`future_contract_preview` objects as Adapter/Core request bodies. Product
submission instead builds a fresh Toolkit `media_alt_apply_plan.v1` per
visually confirmed missing-ALT row and stops after Core proposal creation.

Caption, title, description, source, and attribution fields are not part of
the ALT handoff preview. If a later governed write path accepts those fields,
Core must keep the proposal in manual review or reject the candidate. Current
P0 previews must keep `proposal_created=false`, `core_submission:
preview_only_not_submitted`, and `direct_wordpress_write=false`.

## Source Boundary

The default review set uses only images already attached to, featured by, or
embedded in one current article. The admin form requires a Post ID for this
default path and records `media_scope: current_article_used_images` plus
`post_context`.

Each review item is still metadata-first:

- attachment id;
- source within the article, such as featured media or content image;
- title;
- caption;
- description excerpt;
- current ALT;
- filename;
- MIME type;
- thumbnail URL;
- attachment URL.

The advanced `media_scope: media_library_sample` fallback may inspect a bounded
recent media-library metadata sample when the operator intentionally chooses
that scope. It is not a site-wide batch runner, media-library indexing job, or
write path.

It does not inspect image pixels. Every selected item has
`needs_human_visual_check: true`, and operators must visually confirm ALT and
caption suggestions before any later handoff.

When metadata is too weak to produce useful candidates, Toolbox may include an
`image_context_evidence_request.v1` packet for up to 10 blocked items. This is
a bounded request artifact for a Cloud-owned or host-owned visual recognition
runtime. Toolbox does not run a local vision model, persist provider keys,
create a queue, create a Core proposal, or write media metadata from this
request. In short: no local vision model and no local write path.

If the Cloud Addon exposes `request_image_context_evidence()`, Toolbox may call
that named helper once for the bounded request and rebuild the local review set
with the returned `image_context_evidence.v1`. If the helper is missing or
Cloud returns an error, Toolbox keeps the request packet visible and the local
metadata-only flow still succeeds. The returned visual summary, scene, objects,
or visible text may become additional candidate basis, but the resulting
suggestions still remain review-only. The evidence is not treated as final
truth; every selected item still requires human visual confirmation against the
real image.

## Current P0 Behavior

P0 selects image attachments when:

- ALT is missing;
- ALT appears weak or filename-like;
- caption is missing;
- title appears filename-like.

Before an item becomes selected, Toolbox now applies a local candidate-quality
rendering filter. The filter removes ALT/caption candidates that only duplicate
existing title, ALT, or caption text; look like URLs, source attribution,
camera-default strings, or filenames; are generic placeholders; or conflict
with supplied metadata such as horizontal/vertical wording. This is local UI
triage, not Core policy ownership or final write validation. Items that need
review but have no usable metadata-only candidate are blocked as
`candidate_quality_insufficient` instead of showing low-value text to the
operator.

The same gate classifies candidate basis so operators can focus on the rows
that need real judgment:

- `visual_fact`: legacy compatibility value for unconfirmed external visual
  evidence produced from optional `image_context_evidence.v1` visual summaries,
  scenes, objects, or visible text. UI must render it as "external visual
  evidence, unconfirmed" or equivalent, not as established visual fact;
- `metadata_fact`: produced from existing ALT, caption, or description fields;
- `context_only`: produced from title, filename, or other context that may
  describe the asset but may not be visible in the image.

Location phrases and proper-name context from non-visual metadata are marked
with `needs_context_confirmation`, `candidate_review_status:
needs_context_confirmation`, and `candidate_confidence: context_required`.
The admin UI does not select those rows by default. An operator must either
confirm the location/proper-name context or edit it out before the row can be
counted for handoff. The follow-up handoff planner repeats the same gate and
blocks unconfirmed rows as `context_confirmation_required`, so the rule does
not depend on front-end behavior.

Rows that only have a caption suggestion and no usable ALT candidate are kept
as `candidate_review_status: caption_review_only`. They can help an operator
inspect the media record, but this ALT batch action does not count them as
ready handoff rows. Their next action is
`review_caption_manually_or_skip_alt_handoff`.

The quality gate also rejects runtime provenance text such as "Generated by",
model/provider names, prompt labels, dates, or Cloud execution descriptions.
Those strings describe how an image was produced, not what the image shows, and
must never become default ALT or caption text. The same rejection is applied
again when a selected item is turned into a local handoff preview so an edited
review value cannot reintroduce provenance copy. Toolbox never produces a
Core-submittable draft in this P0; future Core/Abilities write paths must
repeat the gate before accepting any proposal input.

The response defaults to a small review set and caps local selection at 10
items. Items outside the current selection, items with missing attachment ids,
items already complete for this P0, or items filtered by the candidate-quality
gate are reported as blocked items with a reason.

The admin UI renders the review set as:

- eligibility and blocked counts;
- ready/context/caption-only/visual-evidence quality counts;
- source policy and contract version;
- selected item rows with ALT candidates and caption candidate;
- candidate quality flags and filtered-candidate notes for audit/debug review;
- candidate score, tier, and review hint for triage;
- candidate fact type, confidence, and context-confirmation status;
- blocked item details;
- optional image context evidence request details for weak metadata;
- an explicit "No media metadata was changed" notice.

## Stage Closeout Decision

This stage should stop at the review-set layer for now.

The goal is not to make Toolbox automatically batch-edit the media library. The
goal is to turn media ALT/caption suggestions into a reviewable, governable
batch candidate surface:

1. Toolbox finds candidates, displays eligibility, selected items, blocked
   reasons, and review guidance.
2. Operators visually confirm suggestions against the real image.
3. Future accepted changes move through Abilities, Core, Adapter, and final
   WordPress ability callbacks.

The current review set is worth keeping because it is lightweight and useful:

- it gives operators a quick inventory of weak or incomplete media metadata;
- it proves the batch UX shape for eligibility, blocked reasons, selected
  items, retry guidance, and operator next action;
- it keeps AI output suggestion-only and makes sample limitations explicit;
- it creates a reusable pattern for later taxonomy/tag and internal-link review
  sets without adding write risk.

Full batch apply is intentionally deferred. Building it now would require a
cross-repo write path for media metadata updates, including Abilities schemas
and dry-run previews, Core proposal and preflight handling, Adapter execution
profile allowlisting, per-action results, and final WordPress callbacks. That
cost is not justified until real operator usage shows that media ALT/caption
review sets repeatedly produce enough accepted changes to need batch apply.

The current stage is considered complete when:

- `/ai/site-helpers` returns `media_alt_caption_review_set.v1`;
- the admin UI renders selected and blocked items;
- weak metadata can produce a bounded `image_context_evidence_request.v1`
  without local image recognition;
- every selected item requires visual review;
- the result states that no media metadata was changed;
- admin UI and translation strings use review/preview wording and avoid
  apply, approve, submit, update, ready-to-write, legacy ready-for-handoff,
  dry-run-preview-payload, or similar write-authorization wording for quality
  scores, review hints, counts, and preview rows;
- responses state that quality scores, review hints, and preview payloads do
  not authorize proposals, approvals, execution, or media writes;
- direct writes, proposal creation, queues, and derivative replacement runs
  remain disabled.

Do not add an "apply", "bulk update", "replace", "submit selected", or
"submit and update" button for ALT/caption metadata in Toolbox until the Future
Apply Path below exists. A P0 button may only prepare a local handoff preview
and must not call Adapter, Core proposal, approval, execution, or media write
routes.

## Restart Conditions

Restart the write path only when all of these are true:

- real usage shows frequent batches with meaningful selected counts, for
  example 20 or more reviewable items across ordinary media libraries;
- operators are accepting or lightly editing a material share of suggestions;
- `npcink-abilities-toolkit` has a media metadata update ability contract with
  dry-run preview;
- `npcink-governance-core` can intake, approve, preflight, and audit the media
  metadata proposal;
- `npcink-ai-client-adapter` has an explicit execution profile for the approved media
  metadata ability;
- the UI can still present partial failure, retry guidance, and no-write
  fallback states without becoming a queue or workflow runtime.

Until then, the useful next action is observation: use the review set against
real media libraries, inspect selected counts, suggestion quality, blocked
reasons, and manual review cost.

## Future Apply Path

Applying accepted ALT/caption changes requires a separate governed path:

The implementation order, candidate ALT-only schema, upstream acceptance
evidence, and Toolbox re-entry conditions are frozen in
[Media ALT Governed Write Implementation Gate](media-alt-governed-write-implementation-gate.md).

1. `npcink-abilities-toolkit` defines the media metadata update ability schema
   and dry-run preview.
2. `npcink-governance-core` accepts the proposal, approval, preflight, and audit
   truth.
3. `npcink-ai-client-adapter` relays the approved action through an allowlisted
   execution profile.
4. WordPress Abilities perform the final write callback.
5. Toolbox productizes that accepted path as a fixed operator button.

Low-risk automatic approval, if introduced later, belongs to
`npcink-governance-core` policy, not Toolbox. The first eligible shape should be
limited to filling missing ALT text only, after the candidate-quality gate has
passed, runtime provenance/source text has been rejected, the batch is bounded,
and Core can record old values, actor/source evidence, final values, execution
results, and rollback evidence. Overwriting existing ALT, changing captions, or
handling people/sensitive imagery should remain manual review by default.

Until that path exists, Toolbox must not directly write media ALT, caption,
description, replacement URLs, or attachment file data from this review set.

## Non-Goals

- no custom queue table;
- no background worker;
- no automatic media metadata update;
- no automatic proposal creation;
- no final WordPress write;
- no Adapter/Core proposal submission from the preview button;
- no claim that Toolbox itself has viewed image pixels;
- no local image recognition model or bundled vision dataset;
- no reuse of media derivative replacement execution for metadata writes.
