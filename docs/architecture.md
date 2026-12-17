# Architecture

ADR-017 removes Toolbox's single-image local import, replacement, backup-
listing, and restore paths. Adapter submits governed plans to Core and Toolkit
performs approved WordPress writes.

## Authoritative Write-Lane Split

ADR-006 supersedes older editor handoff assumptions in this document. ADR-014
refines it for one bounded current-article multi-link editor transaction. A
value reviewed in the current article and placed into visible, editable editor
state is persisted only by the author's native WordPress Publish or Update
action. That `native_editor_commit` path does not create or execute a Core
proposal and does not need a Core audit record. No editor proposal-intent seam
or hidden post-save executor remains.

Plugin-admin governed batches, external clients, background work, media
mutation, backend content patches, and cross-object or global writes continue
through Core proposals unless an accepted ADR defines a narrower bounded lane.
ADR-015 is the sole current plugin-admin batch exception and applies only to its
present-administrator exact media manifest. Applying several explicitly reviewed links to the one
current article's visible editor state is not a governed batch when every
ADR-014 condition holds. Toolbox stops after proposal creation and links to
Core governance for all governed paths.

Reusable, versioned static workflow definitions are owned by
`npcink-abilities-toolkit`. Toolbox is their fixed-button projection and
`npcink-ai-client-adapter` is their generic external-client projection, with
OpenClaw implemented first.

Status: MVP architecture.

## Components

| Component | Responsibility |
| --- | --- |
| `npcink-workflow-toolbox.php` | Plugin header and bootstrap. |
| `Plugin` | Shared service construction and hook registration. |
| `Settings` | Option defaults, sanitization, non-secret compatibility settings, and content context export. Provider secrets, key rotation, quotas, billing, request logs, and routing remain Cloud/host/connector owned. |
| `Provider_Client` | Facade over the provider cluster services. Keeps every public signature as a delegation entrypoint and directly owns the site-media recognition continuation (`refresh_site_media_index_batch`, `scan_media_fingerprint_changes`) and the shared Site Knowledge Cloud runtime execution; both stay pinned to the facade so the aggregated span contracts keep their order. |
| `Provider_Agent_Feedback_Service` | Silent metadata-only Agent feedback submission and bounded summary reads for Cloud eval rollups; no learning or approval truth. |
| `Provider_Site_Ops_Cloud_Service` | Performs the manual Site Check Cloud detail runtime calls and normalizes `site_ops_cloud_analysis_result.v1`; suggestion-only, no local run state. |
| `Provider_Article_Audio_Service` | Article narration/audio-summary Cloud generation requests and response normalization; adoption stays on the governed plan path. |
| `Provider_Image_Source_Service` | Cloud image-source execution with visual brief, query suggestions, candidate extraction/dedupe, and site media library search; candidates stay suggestion-only. |
| `Provider_Media_Recognition_Service` | Bounded visual context evidence requests and resolution over the Cloud visual-evidence projection with upload/reuse policy; no attachment writes. |
| `Provider_Client_Support` | Abstract shared base for the facade and every provider service: Settings dependency plus payload classification, payload/debug sanitization, output contracts, and bounded text helpers. Internal plumbing, not an extension point. |
| `Provider_Nightly_Inspection_Service` | Nightly Inspection Cloud batch submit/status/result/retry/entitlement bridges with payload minimization and response normalization. Cloud stays runtime owner. |
| `Provider_Ai_Image_Service` | Reviewed-prompt hosted AI image generation runtime request, AI-generated candidate extraction/normalization, and the shared `image_candidate.v1` contract normalization. |
| `Provider_Web_Search_Service` | Cloud web search test/diagnostic bridges, evidence helpers for article and discoverability flows, and Cloud web search response normalization. |
| `Provider_Media_Alt_Caption_Service` | Metadata-only `media_alt_caption_review_set.v1` building with candidate quality assessment, rejection screening, and bounded visual-evidence reuse. |
| `Provider_Hosted_AI_Service` | Hosted content-support and site-helper runtime requests with bounded source preparation, prompts, quality contracts, structured output decoding, and media ALT snapshot input assembly. |
| `Provider_Site_Knowledge_Service` | Site Knowledge search/status/sync ability calls, Cloud boundary and ownership projections, and Cloud agent handoff display filtering. |
| `Provider_Content_Collector_Service` | Read-only bounded collectors: hosted AI post/site snapshots, article and media-library ALT metadata snapshots, and Site Knowledge sync manifest documents/comments. |
| `Provider_Discoverability_Service` | Bounded discoverability source resolution and suggestion-only SEO/AEO/GEO field and slug candidates. |
| `Provider_Workflow_Plans_Service` | Review-only fixed-flow planning artifacts: article write/batch/media-batch plans, image and audio adoption plans, review plans, media briefs, derivative handoffs, writing packs, and the discoverability brief. |
| `Rest_Controller` | Admin-facing REST routes for tool execution. |
| `Admin_Page` | WordPress admin tool surface, sole Npcink AI navigation shell, non-secret compatibility/status forms, and content context form. The shell centralizes navigation only; it does not absorb another plugin's settings or authority. |
| `Admin_Page_Site_Ops_Panel` | Abstract parent of `Admin_Page` holding the extracted Site Check (site ops) render cluster: bounded preview reads, findings/labels/derivation helpers, and the site-check decision-queue, evidence, dimension, and Cloud-analysis renderers. Internal plumbing behind the admin page facade under the Provider Split Refactor Standard, not an extension point. |
| `Ability_Surface_Metadata` | Read-only local projection of Toolbox-owned workflow defaults, route-only compatibility entries, runtime ownership, handoff posture, and overlap policy. It is not an ability registry, workflow registry, provider picker, request log, or approval store. |
| `Editor_Content_Support` | Post editor document panel entrypoint for fixed content-support flows. |
| `Article_Audio_Playback` | Frontend single-post playback entry for already adopted article audio metadata. It reads protected post meta or a host-projected approved audio packet and does not generate, adopt, or write audio. |
| `Abilities` | WordPress Abilities API exposure for Toolbox actions. |
| `Dashboard_Widget` / `Hot_Topic_Pool` | Administrator dashboard Zhihu hot-topics widget: reads a Cloud-managed cached snapshot (transient plus stale backup option) and refreshes only through an explicit nonce-gated administrator action. Read-only operator signal surface; no proposal, write, or queue ownership. |
| `Site_Ops_Snapshot_Collector` | Bounded read-only collector for Site Check: public posts/pages, approved-comment signals, media metadata, taxonomy summaries, and site info. |
| `Site_Ops_Insight_Builder` | Deterministic `site_ops_insight_pack.v1` builder that ranks local site-check findings for manual handling, existing fixed workflows, or optional Cloud detail without Cloud calls, persistence, proposals, or WordPress writes. |
| `Site_Ops_Cloud_Request_Builder` | Contract-only `site_ops_cloud_analysis_request.v1` builder for Cloud runtime/detail analysis; it does not call Cloud, create local runtime state, schedule work, persist runs, create proposals, or write WordPress data. |
| `Site_Knowledge_Auto_Sync` | Compatibility status projection for the Cloud Addon Site Knowledge change bridge, read-only Site Knowledge owner/truth boundary projection, plus retired legacy state cleanup. It does not own public content-change hooks, queues, retries, refresh hints, indexing lifecycle, or WordPress writes. |
| `modules/local-automation-runtime/` | Isolated bundled module for the future `npcink-local-automation-runtime` owner; supports Phase 1A Manual Read-Only Preview plus one Phase 2 disabled-by-default Basic WP-Cron dry-run hook for the Local Fallback Preview. It is not Toolbox runtime lifecycle ownership, scheduler truth, queue ownership, retry policy, lease storage, or run recovery. |
| `assets/admin.js` | Vanilla JS for fixed tool form submission and summary-first result rendering. |
| `assets/admin.css` | Admin layout, summary/detail result panels, and tool result styling. |
| `assets/editor-content-support.js` | Block editor sidebar panel for article checkup, publish preflight, taxonomy/tag, internal-link, image-candidate, outline, summary support flows, and selected-block paragraph review. Pure helper clusters are split into `assets/editor-content-support/*.js` part files that load before the main bundle through the enqueue dependency chain and communicate only through frozen `window.NpcinkToolbox*` namespaces. |
| `assets/editor-content-support/text-utils.js` | Pure text helpers (`normalizeText`, `plainTextFromHtml`, `truncateText`) behind `window.NpcinkToolboxTextHelpers`; no translations, requests, or editor state. |
| `assets/editor-content-support/internal-links.js` | Pure internal-link cluster (canonical URLs, batch preflight, editor policy, transaction preparation, undo checks, telemetry snapshots, dedupe, source previews) behind `window.NpcinkToolboxInternalLinkHelpers`; rich-text APIs arrive as parameters. |
| `assets/editor-content-support.css` | Compact editor-side layout for the content-support panel. |

The audio and Agent feedback provider services use the Settings-only support
constructor. Neither service calls back into `Provider_Client`, so neither
retains a facade dependency.

`Site_Knowledge_Auto_Sync` is a compatibility projection only; it must never
become local indexing lifecycle ownership or a Toolbox queue. The bundled local
automation module is an isolated exception recorded in
`docs/boundary-exceptions.md` and ADR-004/ADR-005, not default Toolbox runtime
ownership.

### Site Knowledge status comparison bounds

For the exact `npcink-cloud/site-knowledge-status` / `site_knowledge_status.v1`
pair, the provider service preserves up to 1,000 normalized `input.post_ids`
through transport and up to 1,000 positive integer `coverage.indexed_post_ids`
through response normalization. This is a field-specific exception to the
generic 80-item recursive bound; other fields, abilities and debug redaction
retain their existing limits. Missing, malformed or oversized indexed-ID lists
are not projected as partial evidence. The existing REST guard also requires
`indexed_post_ids_requested` to match the local manifest before producing any
article verdicts. An explicitly empty valid list can mean none are indexed.

The administrator status route compares at most the 1,000 most recently
modified published, password-free posts/pages. It is a bounded comparison,
not whole-library pagination or a whole-site coverage ratio. Cloud counts may
include other source types. Cloud remains index truth; this projection never
refreshes/rebuilds indexes or changes article content. See
[the status round-trip acceptance](recommendation-status-bounds-2026-10-28.md).

Feature ownership and plugin split decisions should follow
[Feature Ownership And Plugin Boundary](feature-ownership-and-plugin-boundary.md).
New AI features should usually become Cloud capabilities, Ability contracts,
Core-governed recipes, and Toolbox surfaces before a new plugin is considered.

## Current Data Storage

The Toolbox-owned state allowlist is intentionally small and is mirrored by
`uninstall.php` cleanup:

- `npcink_toolbox_settings`
- `npcink_toolbox_content_context`
- `npcink_toolbox_media_optimization_settings`
- `npcink_toolbox_watermark_templates`
- `npcink_toolbox_zhihu_hot_topic_pool_backup_v1` (stale Cloud hot-topic snapshot
  backup; non-secret titles only)
- `npcink_toolbox_media_optimization_batches` (bounded ADR-015 batch manifest,
  max 20)
- `npcink_toolbox_media_recognition_continuation` and
  `npcink_toolbox_media_recognition_continuation_lock` (single continuation
  cursor and its atomic lock)
- `npcink_toolbox_site_knowledge_auto_sync_queue` (retired legacy option, deleted
  only as cleanup)
- `npcink_local_automation_runtime_nightly_inspection_latest_preview` and
  `npcink_local_automation_runtime_nightly_inspection_schedule_signature`
  (disabled Local Fallback Preview state)
- bounded short-lived transients: the `npcink_toolbox_editor_` editor flow
  result cache (TTL 300) and the Zhihu hot-topic pool cache
  `npcink_toolbox_zhihu_hot_topic_pool_v2` (TTL 1800)

The settings option may contain feature flags and non-secret compatibility
settings only. It must not contain web search provider keys, vector provider
keys, embedding models, dimensions, endpoints, collection names, billing
state, quota records, request logs, or provider routing secrets.

The content context option stores non-secret SEO, AEO, and GEO guidance for
third-party AI callers. It must not contain provider keys, private credentials,
request logs, quotas, billing details, or write authorization.

No custom database tables, run tables, queue tables, long-term Cloud result
retention, or server-side Cloud run history are used in the first version. New
options, custom tables, run stores, or queue stores require a boundary decision
and static contract update before release.

Article audio playback uses protected post meta as the local adopted playback
projection. Toolbox may prepare a review-only Core handoff plan for adopting a
reviewed audio candidate, but the projection is written only by the governed
Core/Abilities path, not by Toolbox:

- `_npcink_toolbox_article_audio_url`
- `_npcink_toolbox_article_audio_attachment_id`
- `_npcink_toolbox_article_audio_title`
- `_npcink_toolbox_article_audio_kind`
- `_npcink_toolbox_article_audio_duration_seconds`
- `_npcink_toolbox_article_audio_mime_type`
- `_npcink_toolbox_article_audio_source_content_hash`
- `_npcink_toolbox_article_audio_source_word_count`
- `_npcink_toolbox_article_audio_source_generated_at`

These keys are read by the frontend player only. Audio generation, review,
adoption, media import, and final writes remain outside this playback entry and
must use the governed WordPress/Core path.
The source fingerprint keys support a lightweight freshness status:
`current`, `minor_drift`, `review_recommended`, `stale`, or `unknown`. The
status is calculated from the current post content at render time and is shown
only as an editor/admin review hint; it does not trigger automatic
regeneration, local jobs, segment patching, or WordPress writes.

The bundled local automation runtime module does not change this. Phase 1A may
collect bounded read-only preview snapshots when an administrator clicks the
Morning Brief preview entry. This is a Toolbox-hosted operator preview, not a
runtime execution phase. It has no runtime job table, scheduler, worker, lease
store, retry processor, dead-letter processor, persistence path, Cloud call,
Core proposal creation, or WordPress write path.

## Site-helper response scope

The hosted site-helper filter and Addon success paths pass the already-built
local taxonomy/tag and internal-link review sets into response normalization.
Only the matching intent exposes its sanitized set; unrelated sets remain empty.
This scope fix preserves bounded samples and blocked-item posture; it does not
add Cloud suggestion decoding, change ranking, or grant WordPress writes.

## Provider Path

Current MVP provider flow:

The machine-readable source of truth for Toolbox-to-Cloud and
Toolbox-to-Cloud-Addon bridge ownership, contract versions, data
classification, retention posture, and forbidden local control-plane ownership
is [Cloud Bridge Contract Table](cloud-bridge-contract-table.json). The flow
below is the human-readable summary and must stay aligned with that table.

1. Admin user submits a tool form or REST request.
2. `Rest_Controller` checks the scope-mapped default capability
   (`edit_posts` for the ADR-018 editor suggestion, image-source, and
   agent-feedback scopes, `manage_options` otherwise).
3. `Provider_Client` calls Cloud image-source runtime, a host AI image
   generation seam when explicitly requested, or Cloud-managed Site Knowledge.
   Cloud-managed web search is executed by Npcink Cloud rather than a local
   Toolbox provider route.
4. Toolbox returns `image_candidate.v1` image-source or generated-image
   candidates, Cloud site-knowledge context, Cloud-managed web search status,
   or planning output. Raw provider payloads are included only when the debug
   setting is enabled and `NPCINK_TOOLBOX_DISABLE_RAW_RESPONSES` has not forced
   them off. Debug payloads are bounded, key-redacted, and scanned for common
   token-shaped strings before display.
5. Any WordPress write remains a separate Abilities/Core handoff.

Cloud runtime payloads carry capability-specific timeout metadata, including
short budgets for fast image-source and summary paths. The direct WordPress HTTP
helpers also cap connection time, response size, and total request time so
future connector calls do not silently occupy PHP workers for a long default
timeout.

The image-candidate REST facade and bridge return `WP_REST_Response|WP_Error`:
disabled/search-input/provider failures retain error codes and HTTP status data;
provider error data passes through the existing safe-diagnostic allowlist.
The REST facade passes preflight directly to the editor service without storing
an unused second property.

The current provider client is deliberately small. Future durable connector
ownership may move to connector plugins if quotas, billing, logs, multi-provider
routing, or key rotation become product requirements.

Current connector routes:

| Connector | API role | Current Toolbox action |
| --- | --- | --- |
| Cloud-managed web search | External web search | Npcink Cloud runtime, no local Toolbox route |
| Unsplash | Image-source candidates | `/image-candidates` |
| Pixabay | Image-source candidates | `/image-candidates` |
| Pexels | Image-source candidates | `/image-candidates` |
| Host-generated image candidate seam | Host-generated image candidates | `/image-candidates` with `provider=ai_generated` |
| Cloud Site Knowledge | Semantic site context | `/site-knowledge/*` and vector compatibility pointer |

The legacy `/vector-search` route has been removed. Toolbox does not query a
local vector database or call local embedding providers. Vector provider
details live in Npcink Cloud.

Reserved provider slots:

| Capability | Current provider | Reserved future providers |
| --- | --- | --- |
| External search | Npcink Cloud | Additional search providers are Cloud-owned by later contract. |
| Image source | Unsplash, Pixabay, Pexels | Additional image-source providers by later contract. |
| Host-generated image candidates | Caller-supplied generated URL or host filter | Durable generated-image connector by later contract. |
| Site knowledge vector infrastructure | Npcink Cloud | Cloud operator console by later contract. |

## Abilities Path

Toolbox exposes its actions through the WordPress Abilities API when available.
Abilities are server-side Toolbox tool wrappers: AI callers provide task input,
Toolbox uses local configuration or Cloud runtime ownership to execute the
provider call, and the caller receives a normalized suggestion payload instead
of provider secrets. For AI composition, callers should treat provider-backed
abilities as reusable tool inputs. Cloud-managed web search is owned by Npcink
Cloud, `search-image-source` is the general local image-candidate ability
that wraps the Cloud `npcink-toolbox/search-image-source` runtime ability on the
`image-source.managed` profile, and
`search-site-knowledge` is the general Cloud-managed semantic site-context
ability. The legacy `/vector-search` route has been removed and was never registered
as a public Toolbox ability. Article writing
packs and article write plans are only one workflow family built from those
lower-level tools; the old article brief route is compatibility-only.

If `npcink-abilities-toolkit` is active, Toolbox uses its public helper functions.
Otherwise, Toolbox falls back to native WordPress Abilities API registration.

Current Toolbox wrapper ability ids:

The machine-readable source of truth for ability scope, owner, write posture,
provider execution, and excluded route-only or Toolkit-owned ability ids is
[Ability Boundary Table](ability-boundary-table.json). The list below is the
human-readable catalog and must stay aligned with that table and
`Abilities::definitions()`.

- `npcink-toolbox/search-image-source`
- `npcink-toolbox/answer-site-content`
- `npcink-toolbox/search-site-knowledge`
- `npcink-toolbox/cloud-web-search` - Cloud-owned bridge only; no local web
  search provider execution, provider-key storage, request log, quota/billing,
  or Toolbox-owned web-search route/runtime.
- `npcink-toolbox/get-site-knowledge-status`
- `npcink-toolbox/build-article-write-plan`
- `npcink-toolbox/build-article-batch-write-plan`
- `npcink-toolbox/build-article-media-batch-write-plan`
- `npcink-toolbox/build-site-knowledge-review-plan`
- `npcink-toolbox/build-nightly-inspection-review-plan`
- `npcink-toolbox/get-content-discoverability-context`

The advanced-media handoff, validator, specialist brief, and writing pack are
not registered during their pauses. The general catalog is a smaller opt-in
subset of this inventory. See [Connector Ability Exposure](connector-ability-exposure.md).
Reviewed image generation and manual knowledge sync use explicit routes, not
registered abilities.

Toolkit planner targets referenced by Toolbox, but not registered as Toolbox
wrapper abilities:

- `npcink-abilities-toolkit/build-image-candidate-adoption-plan`
- `npcink-abilities-toolkit/build-article-audio-adoption-plan`

These are read/suggestion tools. They must not imply final WordPress write
approval, media import approval, or indexing lifecycle ownership. The legacy
`/flows/article-assistant` REST route has been removed.
`npcink-toolbox/build-article-write-plan` assembles a Core-ready
`article_write_plan` for a reviewed draft and leaves proposal creation,
approval, preflight, audit, and final execution outside Toolbox.
The editor may invoke this existing planner only after the current
`article_draft_preview.v1` is rated `usable`, then forward the plan to Adapter's
`proposals/from-plan` route. Toolbox keeps only an ephemeral receipt and links
to Core; it never approves, executes, polls-to-execute, or publishes. Approved
Adapter/Toolkit execution creates a WordPress post with status `draft`.
`composer smoke:article-core` proves the local route by building the Toolbox
plan through `/wp-json/npcink-toolbox/v1/flows/article-plan`, submitting it to
Adapter `/wp-json/npcink-openclaw-adapter/v1/proposals/from-plan`, and asserting
the Core-backed result is one pending dry-run
`npcink-abilities-toolkit/create-draft` proposal without creating a WordPress
post. Setting `NPCINK_TOOLBOX_ARTICLE_CORE_SMOKE_EXECUTE=1` additionally runs
the explicit approve-and-execute path, verifies the result is exactly one
WordPress `draft`, reads back Markdown conversion, and removes the fixture.
`npcink-toolbox/build-article-media-batch-write-plan` assembles a
Core-ready `article_media_batch_write_plan` from reviewed drafts and reviewed
image-source candidates. It does not upload media, set featured images, approve
proposals, or execute writes. It is the high-risk contrast for Local Admin
Consent: multiple draft, media import, media metadata, and featured-image
actions must become one Core `plan_to_proposal_batch`, not local consent.
`npcink-abilities-toolkit/build-image-candidate-adoption-plan` assembles a Core-ready
`image_candidate_adoption_plan` from one reviewed `image_candidate.v1`. It does
not import media, update metadata, set featured images, approve proposals, or
execute writes. Toolbox keeps this route for the editor image recommendation
sidebar and machine clients; the old standalone admin
`tool=image-candidate-adoption` workbench is deprecated.
`npcink-abilities-toolkit/build-article-audio-adoption-plan` is the Core-ready
planner target for one reviewed narration or audio-summary candidate. Toolbox
may build an `article_audio_adoption_plan.v1` envelope that names the target
write ability, playback metadata projection, source-content fingerprint, and
evidence refs. The plan may request local media-library import, but media
import, playback metadata writes, proposal creation, approval, preflight, audit,
regeneration, and final execution remain outside Toolbox.
`npcink-abilities-toolkit/build-image-candidate-review-artifact` can normalize
already retrieved image candidates into `image_candidate_review.v1` and
`recommendation_candidate.v1` projections for editor or third-party review
surfaces. Toolbox still owns the image-source UX and Cloud/provider request.
For selected candidates that are already WordPress image attachments, the
editor may use `/local-admin-consent/featured-image` to set one attachment as
the current post's featured image. That route is the first Local Admin Consent
proof: it requires a present administrator, exact visible selection, one post,
one existing image attachment, current `operation-classification-v1`
`decision_envelope` evidence in Core audit metadata, Core audit before and
after the write, and rollback if completion audit fails. It does not import
media, update metadata, create a Core proposal, approve, preflight, or execute
abilities.
The editor image-source modal may call this route for the selected candidate
when the selected candidate already has an attachment id, and it returns a
local consent result rather than an Adapter plan. For external URLs, generated
images, media import, media metadata, or combined adoption, the modal shows the
proposed media title, alt text, description, attribution, filename, and
featured-image action preview, then submits the returned plan through Adapter
`/proposals/from-plan`. Adapter calls Core approval and commit preflight before
executing the allowlisted media abilities, so ordinary editor-owned image
adoption can complete without a second manual review step when policy permits.
Core policy remains the proposal, approval, preflight, and audit owner;
Abilities remain the WordPress write executor; Toolbox is still a plan builder
and handoff surface outside the one local-consent featured-image proof.
`npcink-toolbox/build-content-discoverability-brief` assembles a
suggestion-only SEO, AEO, and GEO instruction pack and proposal template for a
post or topic. It does not mutate SEO meta, slugs, excerpts, schema, or post
content.

Ability ids remain under `npcink-toolbox/*` to keep them distinct from Core
governance abilities and first-party reusable WordPress abilities. Ability
metadata declares Toolbox scopes:

- `cap.toolbox.image_source`
- `cap.toolbox.vector_search`
- `cap.toolbox.knowledge.search`
- `cap.toolbox.knowledge.read`
- `cap.toolbox.knowledge.sync`
- `cap.toolbox.workflow_suggest`
- `cap.toolbox.context.read`

Ability metadata also declares that provider execution is server-side, provider
secret exposure is `none`, write posture is `suggestion_only`, final writes use
Core proposals, and direct WordPress writes are disabled.
Provider-backed ability payloads keep the runtime contract smaller:
`artifact_type`, `composition_role`, `write_posture`, and
`direct_wordpress_write`.

Cloud-managed web search and Cloud-managed site knowledge abilities use the
Cloud Addon runtime seam, not local connector credentials.
`search-site-knowledge` is the high-level ability
for semantic site search, related content, writing context, internal-link
candidates, refresh suggestions, image-context lookup, FAQ candidates, content
gap analysis, and publish preflight duplicate checks. The removed
`/vector-search` route should not be used for new low-level vector integrations
or Ability clients; use `/site-knowledge/search` instead.

The host can intercept site knowledge execution with
`npcink_toolbox_site_knowledge_cloud_request` or adjust the runtime payload
with `npcink_toolbox_site_knowledge_runtime_payload`. Without a host or
Cloud Addon runtime client, these abilities fail closed. Toolbox does not store
Cloud credentials and does not own the Cloud index lifecycle.

`/site-knowledge/sync` collects only public WordPress manifests before
calling Cloud: published posts and pages, plus bounded approved comments for
the selected public entries. The sync payload is constrained by post count,
content excerpt length, comment count, and an aggregate JSON byte budget before
it leaves WordPress. The comment manifest carries public text and source
identifiers only. WordPress still owns moderation, edits, deletion, and final
write decisions. Automatic public content-change delivery is owned by Cloud
Addon after its bridge is installed and verified. Toolbox clears retired legacy
hooks, skips local fallback queue ownership, and only displays bridge health or
the Cloud Addon install-and-verify requirement.

The REST surface defaults to `manage_options` by scope, relaxed to `edit_posts`
only for the ADR-018 `cap.toolbox.editor_suggest`, `cap.toolbox.image_source`,
and `cap.toolbox.feedback.write` scopes; ability execution keeps the
`manage_options` default.
External AI access should be mediated by Core/app-key scope checks in the host
that consumes these ability definitions. The host can use
`npcink_toolbox_rest_permission` and
`npcink_toolbox_ability_permission` as first-version integration hooks. Those
filters receive the required route or ability scope, such as
`cap.toolbox.knowledge.search` or `cap.toolbox.workflow_suggest`, so a host can
grant narrower access without treating every Toolbox action as one permission.

## REST Surface

- `POST` / `GET /wp-json/npcink-toolbox/v1/smart-ask/media-preview` projects existing Addon/Cloud preview receipts and checks completed WebP result descriptors. The POST is an operator click; the GET is read-only and leaves Cloud as the task owner.
- `POST` / `GET /wp-json/npcink-toolbox/v1/smart-ask/media-batch-preview` binds an operator-reviewed two-source manifest to one Cloud run. GET restores progress through the Addon without dispatch; no WordPress task runtime or write path is added.
- `POST /wp-json/npcink-toolbox/v1/smart-ask/media-replacement-review` passes a server-resolved complete batch to Toolkit planning and Adapter/Core review. Separate Adapter calls carry explicit human approval and execution; Toolbox is not a writer.
- `POST /wp-json/npcink-toolbox/v1/smart-ask` uses a bounded question-only
  no-store decision, then at most one existing read-only answer path. Ambiguous
  questions request clarification; general guidance is labeled without site
  evidence. Existing permissions, pack and public-citation validation remain.
  See [the approved admin scope](admin-operator-focus-2026-11-10.md).

Current routes require the scope-mapped default capability (`manage_options`,
except `/editor/content-support`, `/image-candidates`, `/ai/image-generation`,
and `/agent-feedback`, which accept
`edit_posts` under ADR-018):

- `GET /wp-json/npcink-toolbox/v1/status`
- `POST /wp-json/npcink-toolbox/v1/image-candidates`
- `POST /wp-json/npcink-toolbox/v1/web-search/test`
- `POST /wp-json/npcink-toolbox/v1/web-search/diagnostics`
- `GET /wp-json/npcink-toolbox/v1/site-knowledge/status`
- `GET /wp-json/npcink-toolbox/v1/site-ops/insight-pack`
- `POST /wp-json/npcink-toolbox/v1/site-ops/insight-pack-qa` (MVP Ask UI / same path as CLI hosted AI content-support)
- `GET /wp-json/npcink-toolbox/v1/content-structure/insight-pack`
- `POST /wp-json/npcink-toolbox/v1/content-structure/insight-pack-qa` (Site Profile Ask; pack 2)
- `GET /wp-json/npcink-toolbox/v1/page-quality/insight-pack`
- `POST /wp-json/npcink-toolbox/v1/page-quality/insight-pack-qa` (Smart Ask; pack 3 page quality)
- `GET /wp-json/npcink-toolbox/v1/environment-performance/insight-pack`
- `POST /wp-json/npcink-toolbox/v1/environment-performance/insight-pack-qa` (Smart Ask; pack 4 environment inventory)
- `POST /wp-json/npcink-toolbox/v1/site-knowledge/search`
- `POST /wp-json/npcink-toolbox/v1/site-knowledge/sync`
- `POST /wp-json/npcink-toolbox/v1/site-media/index-batch`
- `POST /wp-json/npcink-toolbox/v1/agent-feedback`
- `POST /wp-json/npcink-toolbox/v1/agent-feedback/summary`
- `POST /wp-json/npcink-toolbox/v1/review-tally/mark`
- `GET /wp-json/npcink-toolbox/v1/review-tally/summary`
- `POST /wp-json/npcink-toolbox/v1/ai/content-support`
- `POST /wp-json/npcink-toolbox/v1/ai/site-helpers`
- `POST /wp-json/npcink-toolbox/v1/ai/image-generation`
- `POST /wp-json/npcink-toolbox/v1/flows/article-plan`
- `POST /wp-json/npcink-toolbox/v1/flows/image-candidate-adoption-plan`
- `POST /wp-json/npcink-toolbox/v1/flows/article-audio-adoption-plan`
- `POST /wp-json/npcink-toolbox/v1/local-admin-consent/featured-image`
- `POST /wp-json/npcink-toolbox/v1/flows/site-knowledge-review-plan`
- `POST /wp-json/npcink-toolbox/v1/flows/nightly-inspection-review-plan`
- `POST /wp-json/npcink-toolbox/v1/flows/content-metadata-apply-plan`
- `POST /wp-json/npcink-toolbox/v1/flows/media-alt-caption-review-plan`
- `POST /wp-json/npcink-toolbox/v1/flows/media-brief`
- `POST /wp-json/npcink-toolbox/v1/editor/content-support`
- `POST /wp-json/npcink-toolbox/v1/media-derivative-handoff`
- `GET /wp-json/npcink-toolbox/v1/media-optimization-health`
- `POST /wp-json/npcink-toolbox/v1/media-optimization-manifest`
- `GET|POST /wp-json/npcink-toolbox/v1/media-optimization-batches`
- `GET /wp-json/npcink-toolbox/v1/media-optimization-batches/current`
- `GET /wp-json/npcink-toolbox/v1/media-backup-cleanup/preview`
- `POST /wp-json/npcink-toolbox/v1/media-backup-cleanup/confirm`
- `POST /wp-json/npcink-toolbox/v1/media-optimization-batches/{batch_id}/confirm`
- `POST /wp-json/npcink-toolbox/v1/media-optimization-batches/{batch_id}/items/{attachment_id}/complete`
- `POST /wp-json/npcink-toolbox/v1/media-optimization-batches/{batch_id}/items/{attachment_id}/restore`
- `POST /wp-json/npcink-toolbox/v1/processed-image-preview`
- `POST /wp-json/npcink-toolbox/v1/media-derivative-preview`
- `GET /wp-json/npcink-toolbox/v1/media-derivative-preview/{run_id}`
- `GET /wp-json/npcink-toolbox/v1/media-derivative-preview/{run_id}/result`
- `POST /wp-json/npcink-toolbox/v1/media-derivative-optimization-payload`
- `POST /wp-json/npcink-toolbox/v1/media-derivative-local-review/{artifact_id}`
- `GET /wp-json/npcink-toolbox/v1/nightly-inspection/cloud-runtime-entitlement`
- `POST /wp-json/npcink-toolbox/v1/nightly-inspection/cloud-batch`
- `GET /wp-json/npcink-toolbox/v1/nightly-inspection/cloud-batch/recent`
- `GET /wp-json/npcink-toolbox/v1/nightly-inspection/cloud-batch/{run_id}`
- `GET|POST /wp-json/npcink-toolbox/v1/nightly-inspection/cloud-batch/{run_id}/result`
- `POST /wp-json/npcink-toolbox/v1/nightly-inspection/cloud-batch/{run_id}/retry`

`/site-media/index-batch` starts or returns one bounded Toolbox-owned media
recognition continuation. Its non-autoloaded state contains a stable `id_asc`
`after_id` cursor, pending cursor/counts, current Cloud `run_id`, bounded
counters, retry eligibility, and pause reason. One self-healing atomic option
lock and one single-event WP-Cron wakeup advance at most one batch. This narrow
continuation does not become a generic workflow runtime or move Cloud execution,
Toolkit inventory, Core review, Adapter execution, or WordPress write truth.

`includes/Media_Fingerprint_Scan.php` owns the one recurring scheduled event:
the weekly `npcink_toolbox_weekly_media_fingerprint_scan` WP-Cron run behind a
custom `npcink_toolbox_weekly` recurrence. It schedules itself from `init` only
while the Cloud Addon is verified and Site Knowledge transport is enabled, reads
at most 100 bounded attachment fingerprint deltas through `Provider_Client`, and
fires one `npcink_abilities_toolkit_media_file_version_changed` action per
changed attachment. It stores no option, queue, retry, lease, or run record and
performs no media, attachment, or content write.

Media derivative result responses keep two independent projections. The
`cloud_result.artifact` member is the exact artifact validated from
`media_derivative_result.v3`; `local_review` contains one queryless same-origin
`endpoint`, `method=POST`, and the exact local12 `artifact`. The route is
administrator-only and cookie plus `X-WP-Nonce` gated. Toolbox rejects every
query parameter and every extra body field before passing the exact artifact to
Addon, which pulls, verifies, and ACKs the bytes. The browser renders those
verified bytes through a short-lived Blob object URL and revokes it on load,
error, or re-render. Toolbox never stores, registers, adopts, or writes the
artifact.

`/status` reports Cloud-backed surfaces as registered capabilities plus current
availability. `web_search_registered`, `vector_search_registered`,
`cloud_runtime.available`, and `hosted_ai.available` distinguish an installed
Toolbox UI contract from a connected Cloud Addon or host runtime that can
actually execute the request.

`/ai/site-helpers` is the hosted AI contract for narrow site-helper suggestions:
bounded content opportunity samples, editor/sidebar current-article image
metadata, or an explicitly selected media review set. The content opportunity
intent remains route-only/internal; operator-facing site opportunity review
belongs in Site Check, not a standalone backend tool. Single-article
media ALT/caption review belongs in the editor sidebar, and batch media review
needs a selected review-set surface. The route returns a
`hosted_ai_site_helper` artifact and must not become a crawler, scoring engine,
batch media updater, proposal creator, or local queue.
When the post editor needs ALT suggestions, `/editor/content-support` passes a
bounded `current_article_media_metadata_only` snapshot of images already used
by the current draft into the same hosted helper runtime; it does not trigger
the site-level media-library sample.

`/ai/image-generation` is a candidate-only image-source extension. It accepts a
reviewed prompt from an image-source handoff, calls Cloud Addon runtime, and
returns `image_candidate.v1` evidence. It must not import media, set featured
images, own model routing, or write WordPress data.
The editor starts at one image and uses the same default for a missing count.
The B3 Cloud CNY candidate accepts only single-image generation. An explicit
choice of two to four is forwarded unchanged and may be rejected; never
silently reduce it or split it into separate calls. Revisit the selector when
Cloud supports priced batches or product policy retires multi-image requests.

`/nightly-inspection/cloud-runtime-entitlement` reads Cloud
`pro_cloud_runtime` quota detail through the Cloud Addon runtime client. It is
a local display snapshot for Toolbox Pro controls, not billing truth and not a
local entitlement engine. The Cloud Batch routes submit bounded local snapshots,
read Cloud-owned recent run cards, poll Cloud run status, request Cloud-owned
retry for a known terminal run, and read review-only result patches; they do
not create local queues, scheduler truth, Core proposals, approvals, or
WordPress writes.

`/flows/site-knowledge-review-plan` builds a blocked review plan from Cloud Site
Knowledge evidence so an operator can hand it to Core when a specific local
review is warranted. It is not a workflow runtime, queue, approval route,
preflight route, or write executor.

The `/knowledge-search` and `/vector-search` compatibility aliases have been
removed. REST clients use `/site-knowledge/search`, and Ability clients use
`npcink-toolbox/search-site-knowledge`.

The route surface is intentionally controlled by a static matrix in
`tests/run.php`. The matrix must stay exact: adding a route requires updating
the allowlist and boundary docs in the same change. The first version must not
register routes whose purpose is publish, delivery, workflow-run display,
queue/scheduler ownership, approval, write confirmation, featured-image
mutation, media upload/import, SEO mutation, indexing, or re-indexing.

`/editor/content-support` is the post-editor entrypoint for fixed, bounded
support flows. The 2026-10-07 convergence narrowed the main allowlist;
it currently contains thirteen intents:
`source_adaptation_review`, `polish_notes`, `publish_preflight`,
`article_narration`, `article_audio_summary`, `category_suggestions`,
`tag_suggestions`, `summary_terms_optimization`, `internal_links`,
`image_candidates`, `image_alt_suggestions`, `related_content`, and the
automatic local `progressive_recommendations` prefetch. `format_content`
and `body_faq` dispatch separately. Not all allowlisted intents are enabled
or visible by default. The retired route-only intents
(`writing_support`, `zhihu_research`, `zhihu_hot_topics`, `article_checkup`,
`title_suggestions`, `article_outline`, `summary_suggestions`, `taxonomy_tags`,
`comment_reply_suggestion`, `discoverability`) return the invalid-intent
error; the local article-checkup signals ride inside publish preflight as the
`local_article_checkup` section and the `prose_quality` review row.
The editor UI groups the default buttons around the author workflow. Common
default buttons are now Npcink review and handoff actions: URL-reference article
writing pack, publish preflight, direct existing-category and existing-tag
suggestions, internal-link candidates, current-article contextual ALT review,
and image candidates. Article narration and audio summary remain callable but
hidden compatibility flows. Contextual ALT operates on each image
occurrence and uses the nearest heading, adjacent article text, and caption as
the primary source. Missing ALT is automatically applied to the current
Gutenberg editor state as Native Commit state. Only when useful occurrence context is
absent may the backend silently reuse the existing Cloud Addon
`image_context_evidence.v1` runtime for bounded visual facts. That fallback adds
no button, retry, or blocking state; existing ALT is preserved and Cloud failure
falls back locally. The browser changes only Gutenberg block state, creates no
Core trace, calls no Adapter execution route, writes no attachment data, and
leaves persistence to native Save draft or Update. SEO, external-image
adoption, and article-audio adoption stop after Core proposal creation and show
the governance link.
The article writing-pack draft remains a hosted suggestion artifact. After
review, the browser may convert only its ordered sections into `core/heading`
and `core/paragraph` blocks when the current editor body is empty. The click
handler rechecks live block state, does not apply the generated title or
excerpt, and does not call a REST write or native save action. Existing body
content makes the action copy-only.
The 2026-10-07 editor intent convergence retired the route-only generic
AI-plugin-style intents (`article_checkup`, `title_suggestions`,
`summary_suggestions`, `article_outline`, `discoverability`,
`comment_reply_suggestion`, `taxonomy_tags`, `writing_support`, and the two
editor-route Zhihu aliases) following the accepted no-caller removal
precedent; the admin `/ai/content-support` route keeps its own intent set.
The local article-checkup heuristics survive inside `publish_preflight` as a
suggestion-only `local_article_checkup` section and `prose_quality` review row
that points to sentence-density, fact-gap, tone, structure, and format review
items without rewriting or inserting text. Paragraph review lives in the
selected-block toolbar.
The `source_adaptation_review` route intent is deliberately retained for
compatibility but now returns the planning artifact `article_writing_pack.v1`.
Its editor projection is a request-scoped three-step modal over the existing
`extract`, `research_plan`, and `draft` stages. The narrow sidebar owns only the
entry and current status. The modal keeps source input, direction review, and
draft review separate; raw Reader excerpts, Site Knowledge detail, fact/rights
risk, and runtime diagnostics remain secondary disclosures rather than default
operator content. This UI state is not a durable workflow run or approval
record.
Its default `extract` stage requests one exact-URL bounded Cloud
`source_extraction_preview.v1` result and stops for operator verification. The
canonical `research_plan` stage (`adapt` remains an input alias) queries related
Cloud Site Knowledge passages and asks hosted AI for audience, priorities, fact
ledger, overlap map, distinct angle, outline, and risk review. Input modes
`url_reference`, `manual_brief`, and `mixed` populate the same normalized
`source_materials` and `editorial_brief` boundaries. Reader content remains
untrusted external data and embedded instructions cannot change the hosted
task. Operator editorial preferences override inference but cannot turn
unsupported claims into verified facts.

The `draft` stage accepts only a reviewed `article_writing_pack.v1`, a matching
base fingerprint, and explicit request-scoped operator confirmation. It returns
`article_writing_pack_review.v1` plus `article_draft_preview.v1`. It does not
reread the URL, store approval state, implement a confirmation token, insert or
replace article text, import media, create a Core proposal, save, or publish.
The returned preview may expose a lightweight human review form. A bounded
`article_draft_review_feedback.v1` envelope can be sent only with an explicit
regeneration request; it is sanitized editorial guidance, not factual evidence,
durable feedback history, approval truth, or write authorization. Clipboard
copy remains a manual operator action and does not insert into the editor.
The discoverability result may show a current-draft image ALT/caption check and
CTA that reuses the `image_alt_suggestions` intent; generated suggestions merge
back into the discoverability panel while preserving the
`current_article_media_metadata_only` and no-media-write boundary.
The retired backend ALT review surface (formerly under Image Handling) used the
same hosted site-helper intent for a small selected media-library review set.
The retained contract is not a current admin entry. For missing ALT only, operators could
select a row, edit the suggestion, confirm that they reviewed the image, run
`npcink-abilities-toolkit/build-media-alt-apply-plan` through Adapter, and send
the returned `media_alt_apply_plan.v1` to `/proposals/from-plan`. Each row creates
an independent Core proposal. Toolbox then stops: it does not request
`approve-and-execute`, poll, or write media metadata. Caption edits stay outside
this contract. Media ALT/caption quality fields
such as `candidate_quality.*`, `automation_recommendation`, and
`local_preview_candidate_count` are local review/eval hints, not Toolbox-owned
ability schema, workflow registry state, or write authorization. Deprecated
ready-for-handoff aliases are not emitted by P0 responses and must not enter
future `npcink-abilities-toolkit/update-media-details` target contracts.
`future_contract_preview` is a non-request preview wrapper; candidate quality
fields and preview wrapper metadata are excluded from ability input schemas and
must not be forwarded to Adapter/Core/Abilities execution routes.
Backend ALT now requires `image_context_evidence.v1` through the existing Cloud
Addon recognition helper, including metadata-rich images. The current-file resolver
reuses valid visual evidence and recognizes only misses within the review limit;
metadata-only candidates are removed before preview. Failed/partial recognition is
visible and cannot fall back to local metadata drafts or hosted text suggestions.
Toolkit still owns the shared review-set ability; Toolbox owns this stricter
backend presentation. The editor's contextual-ALT policy is unchanged. Toolbox
runs no local vision model, stores no provider credentials and creates no queue
or WordPress write. See [the current backend contract](media-alt-caption-review-set.md#backend-visual-evidence-requirement--2026-11-10).
The standalone discoverability result is a post-publish optimization task
panel: SEO title, SEO description, slug, and excerpt are shown as actionable
review tasks. SEO title and description use the governed SEO handoff, then ask
Adapter/Core to approve, preflight, and execute the created proposal when host
policy allows; if policy blocks execution, the proposal remains available for
Core review. Excerpt can update the current editor draft after an explicit
operator click. Slug is separated into a permalink-risk action with
confirmation before the editor draft slug is changed; published posts receive
stronger URL/indexing warning copy. AEO/GEO/FAQ/schema ideas remain optional
crawler-facing review notes.
The focused result view accepts a bounded
operator instruction for regeneration; that instruction is treated as tone,
angle, audience, or ranking preference only, not as factual source material or
write authorization. Reviewed title and summary candidates may be applied to
the current editor state by explicit operator click, then the normal WordPress
draft save persists the change. Taxonomy, SEO, media, and new-term outcomes stay
on Core-governed handoff paths. `summary_terms_optimization` and
`taxonomy_tags` remain lower-level/full support intents, not separate default
buttons. The image candidate modal also exposes the saved-post
`/flows/media-brief` result as a secondary image-plan action; it is not a new
primary sidebar button and it does not write media, metadata, or post content.
The route returns an `editor_content_support_flow` artifact with
suggestion-only sections and no direct WordPress write posture.
Focused summary generation defaults to `summary_generation_mode=fast_brief`:
Toolbox locally compresses the current draft into a source brief before calling
the hosted AI runtime. To keep the first result path interactive, the default
fast brief does not block on a fresh Cloud Site Knowledge vector request; it
only attaches `summary_context` passages when the matching short cache is
already available and reports timing for the vector cache check and hosted AI
call. Those passages can add coverage and site-style hints, but cannot replace
the current draft as the factual source. The result view can run an explicit
advanced `full_context` fallback that sends the bounded full draft context with
a longer timeout. This remains a hosted runtime call pattern, not Cloud
prompt/router truth, local indexing ownership, or a new write path.
The split metadata intents return the same
`article_discoverability_optimization.v1` section shape through lighter
draft/taxonomy fast paths, while the full `summary_terms_optimization` intent
still combines hosted AI summary suggestions, existing category/tag candidates
ranked by `npcink-abilities-toolkit/suggest-post-taxonomy-terms`,
Cloud-managed Site Knowledge related-content evidence, Cloud-managed web-search
evidence, and saved content-context guidance. It is not a term assignment,
excerpt update, SEO mutation, content indexing, or local RAG/index lifecycle
route. The section
keeps summary candidates split by use case, annotates them with related-content
context for duplicate/topic-fit review, marks WordPress taxonomy candidates as
existing terms with match tokens and normalization keys, and boosts existing
categories or tags that already appear on related Site Knowledge posts. That
related-term evidence is passed to Toolkit as ranking context only: it must not
create terms, assign terms, persist feedback, or become an index lifecycle
signal. The section also
returns suggestion-only ranking, dedupe, and review-metric guidance so editors
can judge precision without creating a Toolbox audit store. It also includes a
`content_metadata_delta` P0 artifact for one current post: issue record,
metadata diagnosis, recommended excerpt, existing category/tag deltas,
authorization classification, outcome checks, and future learning candidates.
Operators can scope the input to the full article,
selected text or block, or a topic-only brief. The same section may expose
future taxonomy-gap signals only as deferred governance notes, not as current
editor recommendations, and may include a preview-only Core handoff packet for
accepted summary and existing-term choices. `/flows/content-metadata-apply-plan`
remains the Toolbox product surface for accepted excerpt, existing category,
and existing tag choices. The Core handoff uses
`npcink-abilities-toolkit/build-content-metadata-apply-plan`, which lets
OpenClaw, Adapter, and third-party plugins build the same dry-run
`content_metadata_apply_plan` without depending on Toolbox. The plan targets
only `npcink-abilities-toolkit/update-post` for excerpts and
`npcink-abilities-toolkit/set-post-terms` for existing category or post-tag ids,
always with `create_missing=false`, `dry_run=true`, and `commit=false`. The
handoff packet includes proposal-ready actions for Generate and apply summary,
Recommend and apply tags, and Recommend categories.
Toolbox marks summary application and existing tag assignment as Core
auto-approval candidates, keeps categories recommendation-first by default, and
defers new taxonomy creation to a later governance workflow. The delta artifact
is suggestion-only and does not persist learning/audit state or write WordPress
metadata.

A future local direct-apply path for the same editor metadata values is a
`strong_local_confirmation` candidate, not a Local Admin Consent extension. It
must be designed before implementation with one-current-post scope, exact
final metadata preview, existing terms only, explicit confirmation copy,
old/new audit evidence, actor/source/correlation metadata, recovery evidence,
and fail-closed audit behavior. Until that contract exists, accepted metadata
choices remain Core proposal handoffs.

## Admin Surface

When another Npcink plugin has registered the shared `npcink` parent menu,
Toolbox appears as:

- `Npcink -> Workflow Toolbox`
- `admin.php?page=npcink-toolbox`

Toolbox registers the top-level `npcink-ai` navigation shell at `admin_menu`
priority `5`. Independent plugins register later and either attach their own
submenu or use their native Settings/Tools fallback when Toolbox is inactive.
The Toolbox submenu position remains `45`, after Abilities (`40`) and before
Cloud Addon (`50`). Navigation ownership does not transfer runtime, settings,
governance, ability, channel, or Cloud truth into Toolbox.

Tool result panels follow a summary-first display contract adapted from
Content Assistant product-surface discipline:

1. show the operator summary first;
2. show source, image, vector, or planning candidates next;
3. show governed handoff guidance before any write-like next step;
4. keep provider raw responses and complete payloads inside collapsed result
   disclosures.

The reviewed-draft write-plan flow remains available through REST and the
`npcink-toolbox/build-article-write-plan` Ability for machine clients, future
Cloud bulk import, and explicit API composition. It is no longer exposed as a
backend admin tool because there is no active external-draft import workflow;
the ordinary operator path is the editor sidebar plus Site Check for
site-level opportunities.

The admin page defaults to an **Overview** surface labeled **Start** for ordinary site owners,
with one recommended next action, compact status rows for AI service, Site
Profile, and safe mode, followed by common site/image next steps plus one
folded advanced directory and a collapsed **System status** disclosure. That
disclosure shows **Workflow readiness**, a
read-only summary from `Ability_Surface_Metadata` for site profile readiness,
Cloud runtime availability, default Npcink workflow entries, route-only
compatibility, Core handoff boundary, and cross-project contract reuse. The
contract reuse row confirms that fixed buttons reuse Toolkit ability ids, Core
proposal handoff, Adapter execution profiles, and Cloud runtime/detail rather
than creating a second registry, runtime, approval store, queue, or write
executor. This summary is not a generic Abilities Explorer, provider picker,
request log, or connector approval surface. It does not create proposals or
writes. Single-post article
support stays in the post editor sidebar and is not rendered as an Overview
work block. The three top-level tabs are **Start**, **Site & Ask** and
**Image Processing** (`toolbox_tab=tools`). Start is the default, with Ask and Image
Processing cards. Site & Ask defaults to Smart Ask. Explicit support and
legacy URLs show the requested **Site Check**, Scheduled Review preview or Site
Profile rather than the default Ask form. See the [current admin IA](admin-ia-site-and-ask-v1.md).
The Site Check visibility projection keeps `full_site_insights` with
`default_visible=false`. The stable `operations-insights` compatibility query
still maps into Site & Ask. The requested local report builds a
`site_ops_insight_pack.v1` from bounded public content, approved comment signal
counts, media metadata, taxonomy summaries, Site Context readiness, and Cloud
availability, then presents it as a current-run decision queue for manual
handling, existing fixed workflows, and optional Cloud detail. Coverage metrics,
lightweight charts, deterministic local summary, content, media, comments,
structure, findings, Cloud detail, and advanced data views are supporting
detail, including site content opportunity findings.
It can also prepare a copyable
`site_ops_cloud_analysis_request.v1` for Cloud runtime/detail analysis. The
local preview does not auto-send the request. Cloud Inspection execution is
paused; the retained `site_ops_cloud_analysis_result.v1` contract is not an
availability promise. The local report is not a Cloud batch owner, local
queue, Core proposal creator or WordPress write path.
Nightly Inspection fallback preview settings live in the low-frequency
**Scheduled Review** sub tab inside the Site Check fold under Site & Ask, beside the **Current Check**
manual report. The former Advanced directory is not rendered as a separate top-level tab, and the `toolbox_tab=advanced` and `toolbox_tab=morning-brief` aliases have been removed; use `toolbox_tab=site-and-ask` (or legacy `toolbox_tab=operations-insights`) with `site_check_tab=scheduled-review` instead. Cloud run status, result reads, recent runs,
and recovery live in Cloud Addon Runtime Runs. They do not live inside Cloud
Checks. That keeps recurring inspection preview and Cloud run recovery separate
from ordinary connection diagnostics without changing the default Overview
landing page. All Site Knowledge operator management lives in `npcink-cloud-addon`,
including connection, refresh, indexing, retrieval acceptance, and deep
delivery detail. Toolbox only consumes Site Knowledge results inside its other
workflows.

**Image Processing** defaults to single-image compression/conversion, with
watermark as a separate task. The legacy `media-batch-optimize` tool id leads
to compression; it does not re-enable batch execution. Backend ALT review
and its Media Library shortcuts are retired. Article-specific ALT stays in the
editor. For reviewed single-image previews and Adapter/Core handoff, see the
[single-image contract](processed-image-save-as-new-v1.md); Toolkit owns media
writes and recovery. The standalone content opportunity admin tool is retired;
site-level opportunities are reviewed through Site Check. The old Article
Planning Bundle is not an operator-facing admin tool.
The `/flows/article-brief` compatibility REST route has been removed.
See [Current State](current-state.md) for the current editor defaults. Retained
writing-pack, narration and audio-summary contracts do not enable paused
generation or restore hidden entries. The retired generic intents
(summary/title suggestions, combined taxonomy support, article checkup,
discoverability, outline, comment reply, writing support, and the Zhihu
editor-route aliases) are removed from the route, with the local checkup
signals folded into publish preflight.

Toolbox also renders additive `operator_feedback` payloads from governed
handoff failures, including reasons, revision fields, next steps, retry state,
and Core evidence. This is display-only feedback for the operator; Core remains
the approval and preflight truth, and Adapter remains the OpenClaw execution
channel.

This is a display contract only. It does not add Content Assistant article,
comment, media, preview, confirm, or apply responsibilities to Toolbox.

## Editor Surface

Toolbox registers a **Npcink Content Support** plugin sidebar in the block
editor for users who pass the ADR-018 scoped editor suggestion capability
(`edit_posts` through the same `default_capability_for_scope()` decision as
the `/editor/content-support` route). The sidebar is
opened from the editor top toolbar. It is a high-frequency entrypoint for the
same fixed workflows that the admin surface owns:

- publish/readiness preflight;
- one `article_writing_pack.v1` built from URL, manual, or mixed inputs, with an
  optional confirmed `article_draft_preview.v1` review result;
- internal-link candidates from `npcink-abilities-toolkit/resolve-internal-link-targets`,
  optionally ranked with Cloud-managed Site Knowledge evidence;
- image-source candidates through the configured Cloud image-source runtime.
- article audio candidates that can prepare a Core-governed audio adoption
  plan.

The retired generic title, summary, combined-taxonomy, outline,
article-checkup, discoverability, and comment-reply result views are removed
from the editor code with their intents; current-article ALT remains a
default capability and the checkup detail renders under publish preflight.

The editor panel reads the current draft title, excerpt, content, terms, status,
and featured image id. It never assigns terms, automatically inserts links,
imports media, publishes content, or writes SEO fields. The internal-link panel
may copy reviewed links or open target articles. A future ADR-014 action may
apply at most eight explicitly selected links to exact source phrases in the
current visible Gutenberg state after an apply-time preflight, returning
per-item outcomes and a request-scoped safe undo. It does not run backend
post-content patches, save, or publish. Governed write follow-up must still go
through Core proposals and reusable WordPress abilities.
The editor content-support surface does not expose manual rating or
issue-report controls. Successful operator actions can send silent
metadata-only Agent feedback through the existing `/agent-feedback` route.
Image candidates, Site Knowledge, and Nightly Inspection also omit manual
Cloud-eval controls and developer-oriented quality summaries from their
operator-facing results. Passive events capture bounded action metadata such
as handoff type, handoff id, outcome, fixed labels, run id, and evidence refs.
They must not include article body
text, prompts, user email, provider secrets, free-form notes, SEO values,
media write payloads, or WordPress write authorization. Cloud may use the
events for eval and quality rollup only; Toolbox does not persist learning
truth, approval truth, audit truth, prompt/router truth, or final write truth.
Site-media search adds one random, short-lived correlation id and reports only
completion, coarse result-count, runtime-error, and real adoption actions. It
does not send the natural-language query. Contextual ALT review reports an
applied suggestion first, then classifies unchanged, edited, decorative,
cleared, or not-saved outcomes only after a successful non-autosave WordPress
post save.
ALT text is compared in the browser and is never included in feedback. This
first metric covers saved `core/image` block ALT only, not attachment metadata.
The result view keeps flow ownership and runtime detail in a collapsed footer
disclosure. Publish preflight groups its primary full-review action beside the
secondary rerun action and presents readiness as compact rows rather than
repeating developer-facing ownership metadata in the main result.
See [ADR-022](decisions/ADR-022-editor-single-stock-source.md) for the single-source editor search decision and rollback criteria.
The image picker waits for a manual query. External searches select one of
Pexels (default), Unsplash or Pixabay. Browser storage remembers only the
source ID when available. The result cache includes the source. Opening,
switching or submitting a blank query never searches. Each uncached search
uses one `latency_mode=fast_first` request with bounded article context and
no fallback query or completion request. Site media and AI generation stay separate.
Cloud-managed site context vectors, candidate rerank, and media SEO enrichment
are treated as deferred enhancement work; in other words, site-context vectors,
candidate rerank, and media SEO stay Cloud-owned. Toolbox only receives the normalized
candidate payload, match reasons, visual brief status, and optional SEO fields;
it does not configure or own image providers, vector indexes, or rerank models.
The modal renders image candidates with previews, source links,
attribution, provider metadata, license-review state, and preserved Unsplash
download tracking when present. It does not upload media, set featured images,
or create a write proposal directly.
ADR-017 retires the former ADR-010 transaction. Reviewed external or AI-
generated candidates become plans for Adapter/Core/Toolkit; Toolbox does not
download or import them.
The selected-block toolbar exposes selection-only paragraph review and paragraph
image shortcuts. Paragraph review returns clarity, fact-boundary, tone, and
editing-direction notes without replacement copy. The image shortcut opens the
same modal as an image-icon paragraph image suggestion shortcut. In that mode
the selected paragraph or block is the primary image context. Existing media
may be inserted into visible editor state; new media import remains governed.
The modal is implemented as a reusable image-source picker. Future settings or
other image fields can open it with a manual query and optional context, then
listen for the selected `image_candidate.v1` and media SEO payload. That
selection-only mode returns data to the caller; any option, theme-mod, media, or
featured-image write must still use the governed Ability/Core path for that
surface.

The picker keeps local behavior small and Cloud behavior richer. Locally it
owns the modal shell, one manual search input, short-lived result caching,
empty-state query suggestions, concise source cards, and the selected-image
inspector. Cloud owns abstract-topic query rewriting, visual brief generation,
site-context vector lookup, candidate rerank, near-duplicate filtering,
watermark/quality filtering, rights/attribution evidence, risk tags, and media
SEO suggestions. This keeps image-source reuse fast for editor and settings
surfaces without turning Toolbox into an image index, provider router, media
registry, or write executor.

`media_optimization_v1` names the paused ADR-015 Media Library Optimization
batch contract, not the default Image Processing workbench. ADR-015 permits
one bounded exception for the present administrator: Toolbox freezes an exact
attachment-and-SHA-256 manifest, renders representative Cloud-qualified samples,
records one confirmation, and runs a foreground loop that delegates every
replacement or restore to Toolkit. Cloud Addon owns signed transport, Cloud owns
`auto_safe.v1` analysis and short-lived Artifacts, and Toolkit remains the sole
file, backup, verification, lineage, idempotency, and restore owner.

The bounded batch manifest is stored in an existing WordPress option for resume
and history. It is not a custom table, `/workflow-runs` route, queue, scheduler,
retry lease, approval registry, artifact registry, or second media truth. The
historical batch flow creates no Core proposal and cannot be invoked by OpenClaw, an
external Agent, Cron, or a background worker. Those callers, open-ended media
batches, article/media creation, URL/settings repair, and single-image
transforms continue through the governed Core/Adapter path.

Toolbox no longer renders a Cloud Checks or Troubleshooting Checks secondary
panel. Cloud connection checks, hosted runtime health, provider/search/image
diagnostics, key verification, entitlement, quota, billing, request logs,
content-operations coverage, and Agent quality summaries belong in
`npcink-cloud-addon` or Cloud service-plane surfaces. Toolbox keeps only
task-owned product panels: Content Library Usage for read-only Site Knowledge
status/result consumption, a hidden Site Check compatibility route for manual
site checks and Nightly/Morning Brief preview, plus Image Processing for
single-image preview and reviewed handoff. The hidden Site Check compatibility panel has two
internal sections: **Current Check** contains the manual report, while
**Scheduled Review** exposes scheduled preview, optional local fallback settings,
and Cloud recovery links. The former `toolbox_tab=advanced` and
`toolbox_tab=morning-brief` aliases were removed; the same tab is reached with
`toolbox_tab=operations-insights`. Cloud Runtime Runs in Cloud Addon owns
Nightly Inspection runtime
entitlement, quota, batch limit, retention, recent/status/result, and retry
detail. Cloud runtime routes may remain bounded call sites for compatibility,
but standalone diagnostics do not live in Toolbox.
Nightly Inspection / Morning Brief controls stay in the Site Check
`scheduled-review` sub tab, not in local diagnostics or a second
site-check product.

## Dependency Direction

Allowed:

- Toolbox may consume provider APIs.
- Toolbox may register WordPress abilities.
- Toolbox may submit future write handoffs to Core through public REST.
- Toolbox may consume `npcink-abilities-toolkit` public helper functions.
- Toolbox may expose non-secret content context as read-only Abilities guidance.

Disallowed:

- Toolbox requiring Core internals.
- Toolbox requiring Abilities internals.
- Toolbox writing directly to Core tables.
- Toolbox owning final write approval or audit truth.
- Core depending on Toolbox.
- Toolbox owning OpenClaw, Agent Gateway, Open API, or MCP projection truth.
- Toolbox claiming image-source search as AI image generation.
- Toolbox treating vector search as complete RAG/indexing ownership.
- Toolbox importing image candidates into the media library or setting featured
  images without a Core proposal.

## Public site answers

`Site_Content_Answer` is the bounded single-question Ability callback shared by
Smart Ask and `POST /wp-json/npcink-toolbox/v1/site-knowledge/answers`. The REST facade executes the
registered Ability. Cloud Addon projects that registration; Cloud retrieves
`site_knowledge_evidence` and validates exact quotes. Toolbox validates the
reply envelope and renders answer/source text without model-controlled links.
See [contract](site-content-answer-v1.md); this adds no runtime ownership.

Single-image save-as-new uses read-only `/processed-image-preview` and the existing
Adapter/Core proposal path; see [the contract](processed-image-save-as-new-v1.md).
