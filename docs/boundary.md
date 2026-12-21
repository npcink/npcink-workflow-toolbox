# Npcink Toolbox Boundary

SEO/AEO/GEO specialist surfaces are temporarily paused from 2026-10-18.
Their stored settings, historical records, implementation and contract ids are
retained; allowed ownership descriptions below do not enable those surfaces.
Generic content assistance and existing WordPress governance remain unchanged.
See [pause implementation](seo-specialist-pause-implementation-2026-10-18.md).

ADR-015 permits one narrow present-admin write lane for `auto_safe.v1` Media Library optimization. Toolbox owns only the frozen local manifest, foreground progress, and confirmation receipt. Cloud owns derivative analysis and short-lived Artifacts; Toolkit owns every replacement, backup, verification, lineage record, and restore. This lane creates no Core proposal because the exact manifest is strongly confirmed once by the present administrator. It is unavailable to agents, background execution, Cron, or arbitrary media transforms, and does not change Core or Adapter contracts.

ADR-017 retires the Toolbox single-image import, replacement, backup-listing,
and restore routes. Those writes use Adapter, Core, and Toolkit.

The [single-image save-as-new core flow](processed-image-save-as-new-v1.md) adds
only a narrow preview route and a reviewed-artifact submission to Adapter/Core.
`npcink-abilities-toolkit/import-cloud-media-derivative` owns creation of a new
attachment by default. An unchecked replacement option submits the existing
`npcink-abilities-toolkit/adopt-cloud-media-derivative` instead, with a reviewed
source fingerprint. Toolkit retains replacement, backup, reference repair and
restore ownership; Toolbox has no executor or approval bypass. Legacy Toolbox
replacement routes and batch remain paused. A proposal receipt is not a saved
attachment or completed replacement. New checked replacements opt into Toolkit-owned
seven-day recorded-file retention/cleanup. Recovery status is an Adapter ability
read; restore is only a Core proposal. Historical policies remain unchanged;
Toolbox adds no maintenance task, filesystem deletion or approval truth.

Npcink Toolbox owns product-facing tools and fixed-flow buttons.

The local article credential check is a security/privacy maintenance surface.
It owns only bounded local detection, editor-state replacement for the current
article, and administrator-only read-only site scan results. It does not own
secret revocation, credential rotation, article batch replacement, Cloud
privacy certification, or a general personal-data inventory.

ADR-006 is the active authority for choosing between native editor commit and
Core-governed handoff. ADR-014 refines that authority for one bounded
current-article multi-link editor transaction. The former proposal-intent and
post-save execution routes have been removed.

Owned here:

- Cloud-managed web search status and handoff guidance;
- image-source candidate actions;
- vector search actions;
- Cloud-managed site knowledge actions for vector search;
- fixed-flow buttons that return planning artifacts;
- local operations insight previews that turn bounded public content,
  approved-comment signals, media metadata, taxonomy summaries, and context
  readiness into `suggestion_only` findings;
- non-secret content discoverability context for SEO, AEO, and GEO suggestion
  workflows;
- operator-facing admin UI for the toolbox.
- one editor-side staged composition that first reviews exact-URL
  `source_extraction_preview.v1` evidence, then joins Cloud Site Knowledge
  passages and hosted suggestions into `article_writing_pack.v1` without
  fetching URLs locally. `url_reference`, `manual_brief`, and `mixed` extend the
  same contract. A stateless, operator-confirmed review envelope may admit one
  synchronous `article_draft_preview.v1`; the preview remains suggestion-only
  plain text. After review, one explicit `native_editor_commit` action may load
  sections only into an empty current Gutenberg body; it never saves, replaces
  an existing body, or publishes.
  After a preview is rated `usable`, a separate explicit governed action may
  reuse `npcink-toolbox/build-article-write-plan` and submit the plan through
  Adapter to Core. Toolbox then stops at the proposal receipt and Core link; it
  does not approve, execute, poll-to-execute, save, or publish. Approved
  Toolkit execution creates only a WordPress `draft` for later human review.
  URL/mixed drafting also fails closed when the reader does not meet the small
  documented source-body gate; operator confirmation cannot override that
  evidence failure.

Not owned here:

- Core governance truth;
- final WordPress write approval;
- reusable first-party WordPress ability definitions already owned by
  `npcink-abilities-toolkit`;
- reusable, versioned static workflow definitions already owned by
  `npcink-abilities-toolkit`;
- workflow runtime, queues, or MCP control-plane state;
- long-term provider billing, quota, and request log ownership.
- content indexing jobs, re-indexing, and vector collection lifecycle in the
  current stage.
- final SEO meta, slug, excerpt, FAQ, schema, media, or post writes without
  Core proposal approval.
- OpenClaw, Agent Gateway, Open API, or MCP projection truth.

First-version write posture:

1. Run research, image-source, or vector-search actions.
2. Return suggestions and handoff notes.
3. Expose operator-filled content context as read-only Abilities guidance.
4. Expose provider-backed actions through server-side Toolbox abilities without
   exposing provider keys to AI callers.
5. Let external AI workflows compose context, Cloud-managed web search,
   image-source, and vector abilities as inputs, not as write authority.
6. Use WordPress abilities and Core proposals for final WordPress writes.
7. Render article audio on the public post only after approved audio has been
   adopted into local WordPress metadata; the playback surface is read-only and
   does not call Cloud, create proposals, import media, or write post meta.

## Native Editor Commit Boundary

Toolbox may place an author-reviewed value into the one current article's
visible, editable editor state. If that value is persisted solely by the
author's normal WordPress Publish or Update transaction, the operation is a
`native_editor_commit`: it does not call Core or Adapter and requires no Core
trace.

This is not a direct-write exception and not a fifth Core classification.
Toolbox itself does not commit backend state. ADR-014 permits one explicit
action to apply at most eight individually reviewed links to the current
article's visible editor state, with apply-time preflight and per-item results;
that interaction is not a governed batch solely because it has multiple
selections. The rule is invalid if the action uses a hidden post-save executor,
a direct write route, another object, media import or mutation, global settings,
taxonomy creation, external/background execution, cross-post insertion,
backend content patching, or another governed batch. Those operations remain
`core_proposal_required`.

The operator-approved [related-reading editor contract](related-reading-editor-v1.md)
also permits one explicit insertion of up to eight reviewed article links as
ordinary editable heading/list blocks in the current article. This uses the
same native-editor lane, not a frontend dynamic recommendation system. It never
saves or writes another article.

## Plugin-Admin Batch Boundary

Batch surfaces may submit reviewed plans to Core, then must stop and navigate
or link to Core governance. They must not approve, execute, or poll-to-execute
the submitted proposals inside Toolbox.

Hard blocks:

- Toolbox must never implement `confirm_token`, `write_confirmed`, hidden
  write confirmation, or a local approval-state store.
- A writing-pack confirmation is valid only as a request-scoped editor review
  envelope for one synchronous draft preview. It is not reusable authorization,
  Core approval, durable state, or permission to mutate WordPress.
- Toolbox must not add direct publish, media import, media metadata mutation,
  SEO mutation, post-content mutation, or featured-image writes outside the
  single Local Admin Consent featured-image exception recorded in the Boundary
  Exceptions Registry and ADR-003.
- Toolbox must not create a second ability registry, workflow registry,
  approval store, queue, scheduler truth, run-recovery workspace, indexing
  lifecycle owner, or provider-secret store.

## OpenClaw Button Surface Boundary

Toolbox may turn repeatable OpenClaw flows into WordPress admin buttons. This is
a UX projection of the same local ability and Core proposal contracts, not a
second recipe owner.

The safe pattern is:

```text
OpenClaw natural-language request
or Toolbox fixed button
-> Adapter/Core capability discovery
-> Toolbox or Abilities suggestion/read ability
-> reviewed plan or candidate artifact
-> Core proposal
-> approval and preflight
-> WordPress ability write
```

Toolbox buttons must reuse the same ability ids, artifact contracts, and Core
handoff routes that OpenClaw recipes use. They may collect operator inputs,
display candidates, build preview artifacts, and submit reviewed proposals, but
they must not own OpenClaw projection truth, approval truth, prompt/model
routing truth, media registry truth, or final WordPress write execution.
Media ALT/caption review-plan is an explicit P0 carve-out: its current button
may prepare only a local preview and is excluded from generic reviewed-proposal
submission language until a separate governed media metadata write path is
accepted.

For batch operations, OpenClaw/Adapter must prove the governed execution
contract before Toolbox productizes it. The required proof includes bounded
scope, selected actions, execution profile allowlist evidence, Core approval,
commit preflight, per-action status/result payloads, retry guidance, and final
Abilities callbacks. Toolbox may then render that accepted path as a fixed
best-practice button. It must not implement a separate batch writer, queue, or
direct attachment replacement path.

## AI Tool Composition Boundary

Toolbox may expose tool abilities needed by external AI workflows. Article
writing is one consumer, but the same abilities should also serve research,
comparison, support, media planning, page layout, source coverage, and other
bounded suggestion workflows.

- site content context;
- context validation;
- Cloud-managed web search evidence for any workflow that needs source
  candidates;
- Cloud-managed site knowledge for semantic search, related content, writing
  context, internal-link candidates, refresh suggestions, or image context;
- Cloud-returned Site Knowledge/vector evidence exposed locally as
  suggestion-only ability results for style, related articles, internal links,
  or image recommendation context;
- image-source candidates;
- suggestion-only SEO/AEO/GEO briefs;
- reviewed article write plans for Core handoff.

Toolbox must not own the drafting model, workflow runtime, content indexing,
local vector database, embeddings, RAG runtime, media import, featured-image
setting, SEO mutation, publishing, approval, or audit trail. The final output of
a composition run is a draft candidate, research evidence pack, image
recommendation, discoverability suggestion, support/reference pack, comparison
notes, or Core-ready plan.

Cloud-managed site knowledge may run through the Cloud Addon runtime seam or a
host-provided site knowledge filter. Toolbox remains the local Ability
registration and contract surface. Cloud may manage embeddings, vector storage,
indexing, reranking, and status detail, but it must not become a second
WordPress write owner, second ability registry, or local control plane.
Automatic public content-change delivery belongs to Cloud Addon when its Site
Knowledge bridge is installed and verified. Toolbox must not keep a legacy
standalone fallback queue; it may only show bridge health, clear retired local
auto-sync state, and keep explicit manual refresh/search surfaces. Toolbox
must reject local Site Knowledge `rebuild` and `delete` sync modes; those
operations belong in Cloud Site Knowledge.

## REST Route Boundary

The first-version REST surface is an allowlist, not an open namespace. Allowed
routes are limited to status, bounded provider-backed tool actions, and fixed
planning flows:

The machine-readable source of truth for route scope, owner, and write posture
is [Route Boundary Table](route-boundary-table.json). The list below is the
human-readable allowlist and must stay aligned with that table and
`Rest_Controller::rest_route_scope()`.

Default REST capability maps by scope under ADR-018:
`cap.toolbox.editor_suggest` (`/editor/content-support`),
`cap.toolbox.image_source` (`/image-candidates` and `/ai/image-generation`,
the editor modal's candidate-only transport), and
`cap.toolbox.feedback.write` (`/agent-feedback`) default to `edit_posts`;
every other scope and the `cap.toolbox.admin` fallback keep `manage_options`.
The `npcink_toolbox_rest_permission` filter remains the authoritative host
channel for tightening or broadening any scope. Editor-role users therefore
cannot submit adoption, metadata-apply, or other `/flows/*` handoffs in the
first scoped version; those actions stay administrator-facing.

- `/status`
- `/smart-ask/media-preview` — development-only dispatch of reviewed WebP previews and site/operator-scoped receipt and validated result reads. No final approval, WordPress write, or local queue.
- `/smart-ask/media-batch-preview` — separate development-only two-source Cloud preview; explicit start and site/operator/conversation-bound receipt reads. No Toolbox queue or direct WordPress write.
- `/smart-ask/media-replacement-review` — development-only exact-batch handoff to Toolkit planning and pending Core review through Adapter. No direct file delivery, write, approval, queue, or runtime ownership.
- `/smart-ask` — administrator-only question-to-evidence selection; one no-store
  question decision and at most one existing read-only answer path, or one
  local Toolkit setting preview. A separate explicit click calls the existing
  Adapter admin action; Core approves, Toolkit validates and executes. No new
  evidence pack, agent runtime or write authority. The development-only
  [single-image pilot](smart-ask-image-pilot-2026-12-03.md) may use that one
  text decision to offer the existing preview, never to send image bytes or
  start a write. A checked replacement submits only a Core proposal. The
  selected-image recovery UI can request and use a single Core read grant after
  the operator explicitly authorizes it; reading is not permission to restore.
  See [the approved admin scope](admin-operator-focus-2026-11-10.md).
- `/image-candidates`
- `/web-search/test`
- `/web-search/diagnostics`
- `/site-knowledge/status`
- `/site-ops/insight-pack`
- `/site-ops/insight-pack-qa`
- `/content-structure/insight-pack`
- `/content-structure/insight-pack-qa`
- `/page-quality/insight-pack`
- `/page-quality/insight-pack-qa`
- `/environment-performance/insight-pack`
- `/environment-performance/insight-pack-qa`
- `/site-knowledge/search`
- `/site-knowledge/sync`
- `/site-media/index-batch`
- `/agent-feedback`
- `/agent-feedback/summary`
- `/review-tally/mark`
- `/review-tally/summary`
- `/ai/content-support`
- `/ai/site-helpers`
- `/ai/image-generation`
- `/flows/article-plan`
- `/flows/image-candidate-adoption-plan`
- `/flows/article-audio-adoption-plan`
- `/local-admin-consent/featured-image`
- `/flows/site-knowledge-review-plan`
- `/flows/nightly-inspection-review-plan`
- `/flows/content-metadata-apply-plan`
- `/flows/media-alt-caption-review-plan`
- `/flows/media-brief`
- `/editor/content-support`
- `/media-derivative-handoff`
- `/media-optimization-health`
- `/media-optimization-manifest`
- `/media-optimization-batches`
- `/media-optimization-batches/current`
- `/media-backup-cleanup/preview`
- `/media-backup-cleanup/confirm`
- `/media-optimization-batches/{batch_id}/confirm`
- `/media-optimization-batches/{batch_id}/items/{attachment_id}/complete`
- `/media-optimization-batches/{batch_id}/items/{attachment_id}/restore`
- `/processed-image-preview` (single-image read-only core flow)
- `/media-derivative-preview`
- `/media-derivative-preview/{run_id}`
- `/media-derivative-preview/{run_id}/result`
- `/media-derivative-optimization-payload`
- `/media-derivative-local-review/{artifact_id}`
- `/nightly-inspection/cloud-runtime-entitlement`
- `/nightly-inspection/cloud-batch`
- `/nightly-inspection/cloud-batch/{run_id}`
- `/nightly-inspection/cloud-batch/{run_id}/result`
- `/nightly-inspection/cloud-batch/{run_id}/retry`

Do not add Toolbox REST routes for publishing, delivery, workflow runs, queues,
schedulers, approvals, write confirmation, featured image setting, media
upload/import, SEO mutation, content indexing, or re-indexing without a new
boundary decision.

`/editor/content-support` froze a twelve-intent allowlist in the 2026-10-07
editor intent convergence: the route-only generic intents (`writing_support`,
`zhihu_research`, `zhihu_hot_topics`, `article_checkup`,
`title_suggestions`, `article_outline`, `summary_suggestions`, `taxonomy_tags`,
`comment_reply_suggestion`, `discoverability`) are retired and return the
invalid-intent error, per
[Editor Intent Convergence Decision](editor-intent-convergence-decision.md).
The admin `/ai/content-support` route keeps its own hosted intent set, and the
local article-checkup signals continue inside publish preflight as the
`local_article_checkup` section with a `prose_quality` review row. Restoring a
retired intent requires a new boundary decision naming its operator surface. Write-like outcomes must be prepared as suggestions or Core
proposal handoffs, not executed by Toolbox.

The sole media-recognition continuation is a narrow exception to the general
scheduler/runtime prohibition. It may keep one non-autoloaded stable `after_id`
cursor, pending counts, current Cloud `run_id`, bounded retry state, one atomic
lock, and one single-event WP-Cron wakeup. It may call only Addon facades and
must not inspect Addon options, credentials, runtime clients, provider truth,
or legacy Addon plan state. It owns no generic queue, Cloud execution truth,
Core review, Adapter execution, or WordPress write.

The weekly media fingerprint scan is the one recurring WP-Cron exception.
`npcink_toolbox_weekly_media_fingerprint_scan` may register one custom
`npcink_toolbox_weekly` recurrence and one recurring event from `init` only
while the Cloud Addon is verified and Site Knowledge transport is enabled, and
it clears its own schedule when disabled or deactivated. Each run reads at most
100 bounded attachment fingerprint deltas through the existing Site Knowledge
projection and emits one `npcink_abilities_toolkit_media_file_version_changed`
action per changed attachment for Toolkit recognition staleness. It performs no
Cloud vision call, media or attachment write, queue, retry, lease, run record,
or WordPress content write, and it is not generic scheduler or runtime
ownership.

**2026-12-21 · Internal candidate.** The current Addon no longer defines the
four functions for article audio, Site Ops analysis, Nightly Inspection submission
and retry. The corresponding Toolbox Providers no longer call them or construct
transport-only envelopes. Existing filters remain behind the pause, not as a
fallback to a paid model. Reconnecting cannot restore service. Keep local checks,
reviewed adoption and historical reads. For the old call sites see Toolbox
`8feea387` and Addon `23e9e43`; reopening requires a new scope decision and a
verified end-to-end contract, not a settings change.

Nightly Inspection has no Cloud history list. The local collection route,
provider filter and browser cache were removed with the Addon transport.
The remaining permission-gated reads cover known run IDs and entitlement only.
Submission and retry stop before collecting a snapshot or contacting Addon.
A result merge with a supplied Morning Brief is only a local
response preview. No bridge stores Toolbox run history, creates Core proposals,
or writes WordPress data.

`local_admin_consent` is now implemented only for one narrow proof:
`/local-admin-consent/featured-image` may set one existing WordPress image
attachment as the current post's featured image after a present administrator
clicks a visible selection. The route must classify the operation as
`local_admin_consent`, send the current `operation-classification-v1`
`decision_envelope` as Core audit evidence, record Core-owned audit before and
after the write, and roll back if completion audit fails. It must not import
media, update media metadata, create a proposal, approve a proposal, execute an
ability, or process multiple posts or multiple images. All other accepted
write-like changes keep using Core proposal handoff or Adapter/Core/Abilities
user actions until a separate boundary decision defines the specific local
write and audit contract.

ADR-017 supersedes ADR-010 and ADR-011. Toolbox has no single-image local-write
route. Image import, candidate featured-image adoption, attachment replacement,
and restore use the Adapter/Core/Toolkit governed path. Cloud remains
candidate/runtime transport only and receives no WordPress write authority.

`/flows/article-plan` prepares a Core-ready `article_write_plan` for
`npcink-toolbox/build-article-write-plan`. It is a planning artifact route,
not a WordPress write route and not a Core proposal execution route.

`/flows/article-audio-adoption-plan` prepares a Core-governed
`article_audio_adoption_plan.v1` from one reviewed audio candidate. It may
describe playback metadata projection, evidence refs, and the target Toolkit
audio adoption ability, including whether the adopted audio should be imported
into the local WordPress media library. Toolbox itself must not import media,
update article-audio post meta, execute a write ability, or patch post content.
The current-article editor may submit the reviewed plan as a Core proposal,
show the receipt and Governance Core link, then stop. It does not retain the
proposal id on the draft or treat the adoption click as approval.
It may include lightweight source-content freshness evidence such as content
hash, word count, and generation timestamp so Core/Abilities can later decide
whether the adopted audio is current, lightly drifted, review-recommended, or
stale. Toolbox must not use that evidence to auto-regenerate audio, run
background refresh jobs, or patch audio segments.

The high-risk contrast for Local Admin Consent is the article/media batch
handoff. `npcink-toolbox/build-article-media-batch-write-plan` may group
reviewed draft creation, media upload, media metadata, and featured-image
actions into one Core `plan_to_proposal_batch`, but it must not use
`/local-admin-consent/featured-image`, record `local_admin_consent.*` audit
events, create posts, import media, or set featured images during proposal
intake.

`/flows/site-knowledge-review-plan` prepares a Core-ready but blocked
`site_knowledge_review_plan` from a Cloud Site Knowledge agent handoff. It may
preserve evidence refs and describe one non-ready draft-review action for Core
from-plan intake, but it must not generate article content, approve proposals,
pass preflight, or execute WordPress writes. The resulting Core proposal still
requires human `title` and `content` input before any later approval path can be
considered.

`/ai/content-support` sends one bounded suggestion request to the Cloud hosted
AI runtime. It returns review-only content-support suggestions and must not
create proposals, approve proposals, publish content, or write WordPress data.
Its default user-facing intents are local article checkup, title/summary
suggestions, compact outline support, selection-only paragraph review, and
summary/category/tag review support. Article checkup is a full-draft diagnostic
surface for sentence density, fact-gap, tone, structure, semantic consistency,
and format issues; it must point to review locations and editing direction
without rewriting, inserting, or replacing body text. They obey the
[bounded review report](article-review-report-v1.md): punctuation
corrections belong to the author, evidence navigation only selects an existing
block, and partial or stale findings cannot claim a comprehensive check.
Formatting preserves words, digits, symbols, punctuation, links and multimedia;
it may adjust only the bounded layout and CJK/Latin-or-digit spacing contract.
These helpers must stay lightweight
and must not be presented as one-click long-form article generation. Default
draft-support results must include a small quality
contract: expected output shape, operator review checklist, and reject-if rules
for full-article output, unsupported claims, or write-like actions. Summary
and terms optimization may suggest excerpts, categories, and tags, but it must
not update excerpts, assign terms, mutate SEO fields, own taxonomy governance,
own content indexing, store acceptance/audit truth, or be treated as full RAG.
Its precision helpers may expose ranking signals, dedupe guidance, matched
tokens, input scope, proposed new-term review notes, preview-only Core handoff
packets, a `content_metadata_delta` issue/diagnosis/delta artifact, and
suggested review metrics, but those remain operator-review aids. Related Site
Knowledge results may contribute existing category/tag evidence from their
current local WordPress posts to improve candidate ranking, but that evidence is
ranking-only context: Toolbox must not create terms, assign terms, persist
feedback, update the index, or treat related-content terms as automatic truth.
`content_metadata_delta` is the P0 feedback-loop contract for one current post:
it may preserve observed signals, context refs, existing-term recommendations,
authorization classification, outcome checks, and future learning candidates,
but it must not persist a learning store, write audit truth, update excerpts,
assign terms, or create terms.
The Core handoff packet may label proposal-ready actions for Generate and apply
summary, Recommend and apply tags, and Recommend categories. Auto-approval
eligibility belongs to Core policy; Toolbox must not auto-approve, create
terms, assign terms, or update excerpts itself. Proposed new terms are deferred
to a later taxonomy governance workflow; they are not current editor shortcut
candidates or apply-plan inputs. The only apply-oriented local Toolbox surface is
`/flows/content-metadata-apply-plan`; its Core handoff ability id is
`npcink-abilities-toolkit/build-content-metadata-apply-plan`. The route still
returns read-only planning output: it packages reviewed excerpt, existing
category, and existing tag choices into dry-run Core handoff actions and rejects
missing term creation by keeping `create_missing=false`.
Existing category/tag candidate ranking is sourced from
`npcink-abilities-toolkit/suggest-post-taxonomy-terms`; Toolbox only supplies
editor context, related-term evidence, and the review UI. When available,
`npcink-abilities-toolkit/build-taxonomy-tag-review-set` builds the reusable
`taxonomy_tag_review_set.v1` review artifact; Toolbox may keep a compatibility
fallback from Toolkit suggestion rows, but it must not create terms, assign
terms, call Cloud runtime, create proposals, or write taxonomy metadata.
Image ALT/caption review follows the same planning boundary. Backend Image
Handling may use bounded recent media-library metadata, but it is not a batch
runner or write path. For image attachments whose live ALT is empty, an operator
may edit the draft, explicitly confirm the image visually, and submit one
`npcink-abilities-toolkit/build-media-alt-apply-plan` per selected row through
Adapter `/proposals/from-plan`. Toolbox stops after Core proposal creation. It
does not approve, execute, poll, retry, or write media metadata. The legacy
`/flows/media-alt-caption-review-plan` remains a local diagnostic preview only
and is not the proposal contract.
`candidate_quality.*`, `automation_recommendation`, and
`local_preview_candidate_count` remain local UI/eval triage hints; they confer
no ability execution, proposal, or write rights. Deprecated ready-for-handoff
aliases are not emitted by P0 responses and must be ignored if old runtimes
return them.
Internal-link support returns `internal_link_candidates.v1` with reviewable
targets, anchor suggestions, and placement hints from
`npcink-abilities-toolkit/resolve-internal-link-targets`. Toolbox supplies
editor context and optional Cloud Site Knowledge related-content evidence, but
it does not own candidate assembly, backend post-content patching, or a link
graph control plane. The editor sidebar may offer explicit copy-link and
open-target actions. Under ADR-014, a future editor action may also apply at
most eight individually reviewed links to exact, unchanged phrases in the one
current article's visible Gutenberg state after rerunning fail-closed preflight.
It must not save, publish, patch another post, or continue in the background;
the human editor still owns the draft and its native WordPress save.
Publish preflight may aggregate summary, taxonomy, image, internal-link,
duplicate-risk, and SEO readiness into `pre_publish_review.v1`, but that
artifact remains advisory. SEO metadata support is limited to a single current
post `seo_meta_handoff_preview.v1` proposal payload that the editor may submit
through Adapter. For this single current-post SEO title/description action, the
author's explicit editor click approves the proposal for the next native
Publish or Update. Toolbox stores only the bounded proposal id on the draft;
after that save succeeds, it asks Adapter
`/proposals/{proposal_id}/approve-and-execute` to complete Core approval,
preflight, audit, and allowlisted Abilities execution. It must not execute on
the adoption click. If policy blocks execution, the proposal stays in Core
review and Toolbox does not retry automatically. Toolbox must not batch SEO
changes, mutate SEO plugin fields directly, or write schema/GEO metadata
directly.
The standalone discoverability button may render post-publish optimization
tasks and expose the same SEO Adapter/Core apply action. Excerpt and slug
suggestions may update the current editor draft only after an explicit operator
click; slug application must show a permalink-risk confirmation, with stronger
warning for already published posts. Answer-summary, GEO-summary, and schema
suggestions remain review notes or copyable candidates unless a separate
governed write path exists. The [current-article FAQ action](editor-body-faq-v1.md)
may additionally append explicitly selected, reviewed Q&A as visible native
blocks in the one current editor under ADR-006, without any Toolbox persistence.
A future direct apply path for one current post's excerpt plus existing
category/tag ids must not be treated as Local Admin Consent expansion. It
would first require a `strong_local_confirmation` UX and audit contract with
exact final metadata values, old/new evidence, actor/source evidence,
confirmation text, recovery evidence, and fail-closed audit behavior. Until
that contract exists, accepted metadata choices stay on the Core proposal path.
Site-level and media-helper AI routes must be added as separate narrow
surfaces; they must not be hidden compatibility modes inside the draft-support
route.
Comment reply suggestions in the editor are a review-only projection over
`npcink-abilities-toolkit/build-comment-mention-reply-suggest`; Toolbox supplies
the current article context and selected or operator-supplied comment text, but
does not publish replies, approve comments, mutate comment status, or own
comment workflow governance.

## Site Check Boundary

**Visibility amendment — 2026-11-12:** manual Site Check is support-only.
The default Start cards and Site & Ask working area do not promote or render
it. Folded Start support details and explicit compatibility URLs may open the
existing report. Smart Ask may consume its existing pack without a manual scan.
This changes no read/write authority, permissions or runtime pause.

The **Site Check** panel is the operator-facing decision router for the fixed
Toolbox button surface. It builds one administrator-requested local
`site_ops_insight_pack.v1` preview. The underlying contract keeps the Site Ops
name for compatibility, but the product surface is a site-check action, not a
general analytics workspace: it may read bounded public posts/pages, approved
comment signal counts, media metadata, category/tag summaries, Site Context
readiness, and Cloud availability. It must not return comment author emails, IP
addresses, user agents, or full comment text.

The output is a read-only site-check report: a current-run ranked review list,
treatment paths, evidence summaries, impact, recommended actions, safe
first-action links, blocked items, and handoff candidates that route the
operator to manual handling, existing fixed workflows, or optional Cloud
detail. Coverage metrics, lightweight charts, deterministic local summary,
content findings, media findings, comment findings, and structure findings are
supporting detail, not a separate analytics product. It is not a site automation runner. The local preview does not call
Cloud, schedule jobs, persist run state, create Core proposals, submit Adapter
actions, mutate comments, update media, write SEO fields, create taxonomy
terms, or publish content. First-action links may open existing WordPress
admin objects or detail panels only; they must not execute changes. Explicit Cloud detail may add semantic,
cross-run, trend, AI-summary, and external-data detail, but Cloud remains
runtime detail and must not become a second WordPress write owner, approval
store, or control plane.

When Toolkit is installed, the same explicit local check may project its
bounded deterministic internal-link graph evidence for published posts. This
is a review-only content finding with affected-post references and an editor
next action; it is not an HTTP broken-link crawler, scheduler, queue, durable
scan store, automatic insertion, redirect, proposal, or WordPress write path.

Toolbox may prepare a copyable `site_ops_cloud_analysis_request.v1` from the
local pack. Even if an administrator explicitly clicks an old **Use Cloud detail**
link, the retired analysis transport must not dispatch the request.
It may include aggregate post/page, media, taxonomy, and approved-comment
signal counts plus local finding summaries. It must not include full comment
text, comment author email, comment IP address, user agent, provider secrets,
private content, request logs, queue instructions, local scheduler
instructions, or WordPress write actions. The historical Cloud result was
`site_ops_cloud_analysis_result.v1`, with `write_posture=suggestion_only` and
`core_proposal_created=false`; Toolbox must not create local queues, local run
tables, retries, scheduler truth, Core proposals, or WordPress writes.

`/ai/site-helpers` sends one bounded site-helper request to the Cloud hosted AI
runtime. Its first intents are `media_alt_suggestions` and
`content_snapshot_suggestions`. The accepted `comment_moderation_suggestions`
intent, its `pii` no-store lane, and the Site Check comment moderation review
section are implemented per
[Comment Moderation Review Set](comment-moderation-review-set.md): they send
only approved-would-be-public pending-comment fields, never comment author
email, IP address, or user agent, and return a suggestion-only
`comment_moderation_review_set.v1` without changing comment status. The
accepted `flagged_media_suggestions` intent and its Image Handling review
surface follow [Flagged Media Review Set](flagged-media-review.md): they send
only bounded recent media metadata (no pixels), ride the same `pii` no-store
lane, return a suggestion-only `flagged_media_review_set.v1` with
`media_unchanged`, never delete or replace media, and record the dual-branch
deletion policy (no-backup direct delete for confirmed illegal content;
backup-recoverable governed deletion for general non-compliant content) as the
specification input for the future Toolkit/Core path. The editor uses current-article media metadata
for single-post image text review; the backend uses only an explicit small
media-library sample for batch review-set selection. Cloud owns the AI output
and the result is suggestion-only. This route must not claim full-site
crawling, site-health scoring, analytics/indexing coverage, image-pixel
inspection, media-library batch updates, local queues, proposal creation,
approval, or WordPress writes.
The backend admin surface exposes selected media ALT/caption review sets. The
`content_snapshot_suggestions` intent remains route-only/internal for bounded
public samples, while operator-facing site opportunity review belongs in
Site Check. Those samples may support reviewable update, linking,
expansion, or image suggestions only; they are not full-site audits, content
generators, local crawlers, or write plans.
Current article media ALT support belongs in the editor sidebar; backend batch
media ALT support must stay on the explicit selected review-set surface and
must not become a whole-library update path.
When the editor sidebar needs image ALT support, it may pass only the current
article's featured image and image-block metadata through `/editor/content-support`;
that narrow snapshot must not become a media-library scan, batch update path,
or direct media metadata write. For current `core/image` occurrences, the
browser may automatically fill only missing ALT in the in-memory Gutenberg
draft as Native Commit state, without a Core proposal or audit. Article context
remains the local truth for image purpose. When
that context is absent, Toolbox may silently consume the existing Cloud Addon
`image_context_evidence.v1` suggestion-only runtime as bounded visual facts; it
must not retry, block the editor, expose provider controls, overwrite existing
ALT, or treat Cloud output as write truth. The browser writes no attachment
data and requires native Save draft or Update for persistence.

`/ai/image-generation` is a legacy-compatible route name for one reviewed-prompt
hosted image candidate request through Cloud Addon runtime. Toolbox should
prefer `npcink_cloud_addon_execute_toolbox_image_generation_runtime()` when the
addon provides it, then normalize the Cloud result into candidate-only
`image_candidate.v1` evidence. It must not import media, set featured images,
own prompt/model routing, store provider credentials, approve proposals, or
write WordPress data.

`/flows/image-candidate-adoption-plan` prepares a Core-ready
`image_candidate_adoption_plan` from one reviewed `image_candidate.v1`. It may
describe media upload, metadata, and optional featured-image write actions for
Core proposal intake, but it must not import media, update attachment metadata,
set featured images, approve proposals, or execute writes. This route remains
available for editor-side image adoption and machine clients; it is not a
standalone Toolbox admin workbench, and old admin
`tool=image-candidate-adoption` links should be treated as deprecated.
Editor image candidate review may delegate already retrieved candidates to
`npcink-abilities-toolkit/build-image-candidate-review-artifact` for a shared
`image_candidate_review.v1` artifact and recommendation projection. Toolbox
still owns the image-source UX and Cloud/provider request; Toolkit does not
search providers, generate images, download files, import media, or write
WordPress state.
`/local-admin-consent/featured-image` remains the historical existing-
attachment proof. Candidate import and all other durable media writes use the
governed path.
Editor-side adoption may submit that plan through Adapter `/proposals/from-plan`,
display the Core receipt and governance link, then stop. Core stays the
approval, preflight, proposal, and audit owner, and Abilities stay the final
WordPress write executor. Toolbox must not retain the proposal on the draft,
approve, execute, poll, or run an automatic retry loop.

`/flows/site-knowledge-review-plan` prepares a blocked Core review handoff from
Cloud Site Knowledge agent evidence. It may preserve evidence refs, blocked
outputs, and human-required title/content fields for Core review, but it must
not approve, preflight, execute, schedule, queue, or directly write WordPress
content.

`media_optimization_v1` is the fixed governed name for the image optimization
workflow. The default Media
Library Optimization workbench instead follows ADR-015: it freezes a bounded
attachment-and-SHA-256 manifest, shows Cloud-qualified samples, and requires one
present-administrator confirmation before Toolkit executes each replacement or
restore. It creates no Core proposal and is not available to agents, Cron, or
background execution. The workbench must not add a generic workflow runner,
persistent run table, Toolbox media registry, retry worker, queue, scheduler,
or second media write implementation.

`/media-derivative-handoff` prepares one-run ability input for
`npcink-abilities-toolkit/build-media-derivative-cloud-request` from Toolbox media policy defaults
and operator overrides. Crop overrides are bounded to common aspect-ratio
requests and remain preview/proposal input only. Watermark overrides must distinguish text and
image/logo modes: text watermarks pass text/font/color/background/margin fields
without requiring a logo artifact, while image/logo watermarks use the Toolbox
configured logo source or another reviewed image source before Cloud dispatch.
It is a planning artifact route. The admin media
derivative preview surface calls the Toolbox-owned `/media-derivative-preview`
projection, which executes the Toolkit read ability locally and delegates all
signed runtime transport and result reads to Cloud Addon. The Cloud result
projection consumes only the validated `media_derivative_result.v1.artifact`
shape. Toolbox projects the local review POST transport separately and never
adds it to the Cloud artifact. The `/media-derivative-optimization-payload`
projection delegates proposal-payload
construction to Cloud Addon for governed flows. Single-image replacement and
restore continue through Adapter/Core/Toolkit. The preview surface
may POST `/media-derivative-local-review/{artifact_id}` for operator review.
That queryless route requires an authenticated administrator and `X-WP-Nonce`,
accepts only `{artifact: exact local12}` JSON with a matching path artifact id,
passes it to Cloud Addon for verified receive and delivery ACK, and returns
no-store/nosniff bytes. The browser uses and revokes a short-lived Blob object
URL; it accepts no query parameter, self-signed authorization, remote URL,
token, or storage locator. The local review endpoint is not a public Cloud URL
or a WordPress media write. Toolbox must not
store site media policy truth, own Cloud credentials, create an artifact
registry, approve proposals, execute proposals, replace attachment files, or
update attachment metadata.

The dedicated batch admin surface calls Toolkit's read-only media planning
ability for the administrator-selected time and image-type range. Toolbox owns
only the frozen local manifest, foreground progress, and confirmation receipt.
It invokes Toolkit's existing adoption and restore abilities item by item;
Toolkit remains the sole owner of attachment files, metadata, references,
backups, final verification, and lineage history. The local batch record is a
resumable foreground execution and history record, not an approval queue,
scheduler, media registry, or independent write executor.

After a local media replacement has been approved and executed, the admin
surface may ask Adapter to run `npcink-abilities-toolkit/build-media-reference-repair-plan`
and submit non-empty exact-match `patch-post-content` actions to Core
`/proposals/from-plan`. Toolbox must not search-replace post content directly,
rewrite sized variants automatically, or treat the repair plan as write truth.

For plugin/theme settings that contain hard-coded media URLs, the admin surface
may ask Adapter to run `npcink-abilities-toolkit/build-media-settings-reference-repair-plan`
with local exclusion filters such as blocked formats and minimum dimensions,
then submit non-empty exact-match `patch-setting-value` actions to Core
`/proposals/from-plan`. Toolbox must not update options, theme mods, serialized
settings, or excluded small/logo/icon media directly.

## Content Context Boundary

Toolbox may store the non-secret `npcink_toolbox_content_context` option and
expose it through `npcink-toolbox/get-content-discoverability-context`.

The context can include site positioning, audience, brand voice, keywords,
allowed claims, forbidden claims, exception/special-case rules, SEO rules, AEO
rules, GEO rules, and fields that third-party AI may suggest in a
proposal-ready payload.

The context must not include provider keys, private credentials, request logs,
billing details, quotas, or final write authorization. Third-party AI callers
may consume it as suggestion-only guidance; they must not mutate it or use it
as permission to bypass Core governance.

## Connector Boundaries

### Cloud-Managed Web Search

Npcink Cloud owns external web search provider configuration, execution, and
provider routing. Toolbox must not store local web search provider keys,
register a local web search REST route, or expose a local web search ability.
Toolbox must not treat search results as verified truth; Cloud search results
are source candidates for operator review. Cloud-managed web search is a
general-purpose evidence input, not only an article drafting helper.

### Image Source Providers

Unsplash, Pixabay, and Pexels own public photo/source search.

Toolbox may search and display image candidates from configured image-source
providers. Toolbox must preserve photographer attribution and source URLs.
Unsplash responses must also preserve `download_location` for future import
flows. Toolbox must not describe this as image generation, import media, set
featured images, or turn image-source search into a provider routing control
plane. In the post editor, the image-candidate modal may expose a secondary
	saved-post media brief action as image planning context for source search,
	hosted image candidate requests, and media SEO review. That action remains
	suggestion-only and must not become a separate write surface, media import
	path, or featured-image setter.

Host-generated images are a separate explicit operator action, not a provider
mode for source search. Through `/ai/image-generation`, Toolbox may dispatch a
reviewed `ai_generation_handoff` through the Cloud Addon runtime client and
return suggestion-only candidates with `source_type=ai_generated`, prompt/model
evidence, and human license review status. This is not a registered local
ability or a search fallback. Toolbox must not own AI image model
routing, prompt management, provider credentials, billing, media import,
featured-image setting, or approval truth.

### Cloud Site Knowledge

Npcink Cloud owns vector storage, embedding provider configuration,
embedding dimensions, indexing, rerank, quotas, and detailed run health.

Toolbox may collect bounded public WordPress manifests, request Cloud sync,
show Cloud-returned status, and search Cloud-managed site knowledge. Manual
sync stays on the explicit, permission-gated `/site-knowledge/sync` route,
not in the read-only ability catalog. Addon automatic delivery is unchanged.
Toolbox must not store vector provider keys, provider endpoints, collection names,
embedding model settings, or vector database lifecycle controls.

Toolbox may also render Cloud/Add-on returned `site_knowledge_cloud_boundary`
detail as a read-only owner/truth projection. That projection may name the local
WordPress host as source/final-write owner, Cloud Addon as delivery bridge
owner, and Cloud service as index/freshness/diagnostics owner. It must not add
rebuild/delete controls, local indexing queues, collection lifecycle controls,
or a second WordPress control plane.

## Cloud Diagnostics Ownership

Toolbox does not own a Cloud Checks or Troubleshooting Checks product surface.
Cloud connection checks, hosted runtime health, provider/search/image-source
diagnostics, entitlement, quota, request logs, key verification, and service
monitoring belong in `npcink-cloud-addon` or Cloud service-plane surfaces.

Toolbox may show Cloud availability as read-only readiness state inside a
specific product workflow and may disable Cloud-only submits when the Cloud
Addon transport is unavailable. It must not render a local Cloud diagnostics
console, provider catalog, support-check workspace, or compatibility copy of
Cloud Addon Monitoring.

Toolbox product surfaces stay task-owned:

- **Content Library Usage** owns read-only Site Knowledge status/result
  consumption and review handoff context. Cloud Addon owns connector state,
  refresh, indexing, and delivery detail.
- **Site Check** owns the support-only manual read-only site report, retained
  Cloud detail contracts under their runtime pause, and the path to
  low-frequency scheduled review.
- **Scheduled Review** owns the Nightly/Morning Brief implementation details:
  scheduled-review preview and optional local fallback settings. Cloud Addon
  owns Nightly Inspection run status, result reads, and recovery.
- **Image Processing** separates compression (including format conversion) and
  watermark templates, with shared folded backup cleanup. Compression and applying
  watermarks stay runtime-paused; only saved template settings/preview are active.
  Backend ALT UI
  and Media Library shortcuts are retired (2026-11-12); article ALT belongs in
  the current article editor. Existing media review and governed handoff APIs
  remain compatibility contracts, with their permissions and write boundaries.

Cloud web search, image-source, and site-knowledge runtime routes may remain as
bounded call sites for those product workflows, but their standalone diagnostic
UI belongs outside Toolbox. Standalone diagnostics do not live in Toolbox.

## Scheduled Review Surface

The **Scheduled Review** surface is a low-frequency sub tab inside Site Check,
beside the **Current Check** manual report. The former Advanced and Morning
Brief entries may remain only as compatibility routes into Site Check; they
must not render separate directories that list Site Check detail and Scheduled
Review preview as parallel choices. Scheduled Review owns the
Nightly/Morning Brief preview entry and optional local fallback preview
settings. There is no Cloud run history workspace.
Scheduled Review must not live inside Cloud Checks and must not be presented as
an ordinary connection diagnostic or as a second site-check product.

The default Scheduled Review view should show one primary action: preview the
scheduled review. Site Check remains a support-only manual report; ordinary
work starts in the editor, Smart Ask or image review.
Local fallback settings should stay folded behind an advanced disclosure inside
Toolbox because they control only the WordPress-side WP-Cron dry-run fallback.
They should not migrate to Cloud Addon, where operators manage Cloud runtime
state, retention, and recovery instead.
Toolbox may retain compatibility routes for existing Nightly Inspection Cloud
callers, but the visible recovery workspace should link operators to Cloud
Addon. Cloud remains
runtime/detail owner and Toolbox must not become a local billing ledger,
entitlement engine, retry queue, scheduler truth, local run history, Core
proposal creator, or WordPress write owner.

The connector surface must not become provider billing, quota, key-rotation,
request-log, marketplace, provider-routing, vector-provider, or vector
lifecycle ownership. Those are Cloud or future connector-owner concerns, not
the Toolbox MVP settings surface.

## Public-site factual answers

`POST /site-knowledge/answers` and the administrator-only Smart Ask option consumes the existing Cloud-owned Site
Knowledge index through the registered `npcink-toolbox/answer-site-content`
ability. Toolbox sends only the question and its declared task contract; Cloud
retrieves consented public post/page passages, verifies citation identity and exact
quotes, and returns suggestion-only content. This is separate from deidentified
insight packs; their no-body rule remains unchanged. No local corpus collection,
index lifecycle, model routing, queue, writes or approvals are introduced.
See [the API and evidence contract](site-content-answer-v1.md).
