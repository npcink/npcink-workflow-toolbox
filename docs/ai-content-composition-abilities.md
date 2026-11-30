# AI Content Composition Abilities

Status: active first-version contract.

**Availability:** Content guidance checks, the specialist discoverability brief,
and the article writing pack remain paused. The basic site-guidance read and
reviewed write-plan handoffs are separate. See [current availability](content-discoverability-context.md).

This document defines how other AI callers should compose Toolbox abilities
when they need external research, image candidates, vector context, content
guidance, or article planning.

## Product Rule

Toolbox supplies bounded context, evidence, and planning interfaces. Cloud-managed
web search and image-source search are general tool inputs; article drafting is only one consumer.
The Toolbox editor UI composes actions for the current article. It is not a
workflow runtime or a second registry of Toolkit abilities.

Toolbox does not become the article-writing brain, workflow runtime, knowledge
indexer, media importer, SEO writer, publisher, approval store, or audit truth.

## General Tool Usage

Use the low-level provider abilities directly whenever the workflow only needs
one kind of evidence:

- Cloud-managed web search for external source candidates, comparison material,
  current public references, support context, source coverage, or article
  preparation. Npcink Cloud owns web search provider configuration and
  execution;
- the fixed editor `zhihu_research` flow for Zhihu topic, question, viewpoint,
  and objection signals before drafting. It is still Cloud-managed web search
  evidence for the current query, not a local Zhihu provider integration,
  article rewrite tool, or publish path;
- the Dashboard `zhihu_hot_topics` topic pool for a Cloud-cached Zhihu hot-list.
  It is a trend and selection surface, not a factual source,
  article generator, scheduler, publisher, or WordPress write path. OpenClaw
  callers should use `npcink-toolbox/cloud-web-search` with
  `managed_source=zhihu_hot_topics`, `intent=zhihu_hot_topics`, and a neutral
  query such as `知乎热榜`; Toolbox promotes the Cloud `topic_candidate.v1`
  atom into `hot_topic_pool` for direct topic selection;
- `npcink-toolbox/search-image-source` for featured, inline, layout,
  presentation, reference, or media-planning image candidates;
- `npcink-toolbox/search-site-knowledge` for semantic site search, related
  content, writing context, internal-link candidates, refresh suggestions,
  image-context lookup, FAQ candidates, content gap analysis, or publish
  preflight duplicate checks from Cloud-managed site knowledge;
- `npcink-toolbox/answer-site-content` for one factual question with verifiable
  public site references. Use this instead of composing a retrieval pipeline
  for ordinary site Q&A. The removed `/vector-search` route is not an entrypoint.

Do not call article-specific planning abilities unless the workflow is actually
building or handing off an article.

## Content Support First

Choose an entrypoint for the task instead of calling a fixed chain:

- Use `npcink-toolbox/get-content-discoverability-context` for non-secret
  site-level guidance. This read is not a content check or specialist brief.
- Use `npcink-toolbox/search-site-knowledge` by ID for an integration that
  needs candidate evidence, related content, or internal-link hints. It is not
  offered beside the public-site answer in the general catalog.
- Use `npcink-toolbox/search-image-source` for existing image candidates.
  Request a new image only from the separate reviewed-prompt operator action.
- After human review, build the applicable Core plan. For example, use
  `npcink-toolbox/build-article-write-plan` for a supplied reviewed draft, or
  Toolkit's `build-image-candidate-adoption-plan` for a reviewed candidate.
  These are planning steps, not draft generation, approval, or execution.

## Fixed Button Mapping

OpenClaw natural-language recipes and Toolbox fixed buttons should compose the
same ability contracts. The channel changes, but the write boundary does not.

| Operator intent | OpenClaw route | Toolbox button flow | Final write path |
| --- | --- | --- | --- |
| Suggest taxonomy/tags | Adapter taxonomy terms recipe | Taxonomy/tag recommendations | Core proposal for `npcink-abilities-toolkit/set-post-terms` after review |
| Find internal-link opportunities | Adapter/site-knowledge support recipe | Internal-link candidates | No direct write; future reviewed content patch must go through Core |
| Research Zhihu audience questions and viewpoints | Cloud web search evidence recipe | Zhihu research | No direct write; source candidates only, with manual citation and human drafting |
| Review daily Zhihu hot topics | Cloud cached hot-list evidence recipe | Zhihu hot topics | No direct write; trend signals only, then manual topic selection and focused research |
| Find image candidates | Adapter image-source support recipe | Image candidates | No direct write until a candidate adoption plan is reviewed |
| Run publish/readiness preflight | Adapter site-knowledge/support recipe | Publish preflight | No direct write; returns warnings and operator tasks |
| Adopt one reviewed image candidate | Adapter `image_candidate_adoption_plan` recipe | Editor image adoption | Core proposal for media upload, metadata, and optional featured image |
| Repair hard-coded media URLs | Adapter read ability plus Core from-plan | URL repair proposal button | Core proposal for exact-match patch actions |
| Draft one reviewed article | Adapter `article_draft_plan` recipe | Article Write Plan fallback | Core proposal for `npcink-abilities-toolkit/create-draft` |
| Build article plus featured images | Adapter `article_media_batch_plan` recipe | Article/media batch fallback | Core proposal for draft, media upload, metadata, and featured-image abilities |

Toolbox may make these flows easier to click through, but it must not create a
separate workflow runtime, direct write path, or approval store for them.

The high-frequency WordPress entrypoint is the **Npcink Content Support**
panel in the post editor.

## Ability Roles

| Ability | Composition role | Output use |
| --- | --- | --- |
| `npcink-toolbox/get-content-discoverability-context` | `site_context` | Site-level content rules. |
| `npcink-toolbox/search-site-knowledge` | `site_knowledge_context` | Cloud-managed site search, related content, writing context, internal links, refresh suggestions, or image context. |
| `npcink-toolbox/get-site-knowledge-status` | `site_knowledge_status` | Cloud-managed site knowledge coverage and freshness status. |
| `npcink-toolbox/search-image-source` | `image_source_candidates` | External image-source candidates with attribution metadata. |
| `npcink-toolbox/build-article-write-plan` | `core_article_write_plan` | Reviewed draft plan for Core proposal intake. |
| `npcink-toolbox/build-article-batch-write-plan` | `core_article_batch_write_plan` | Reviewed draft batch plan for one Core batch proposal. |
| `npcink-toolbox/build-article-media-batch-write-plan` | `core_article_media_batch_write_plan` | Reviewed article plus image-source plan for Core-governed draft, media upload, metadata, and featured-image actions. |
| `npcink-abilities-toolkit/build-image-candidate-adoption-plan` | `core_image_candidate_adoption_plan` | Reviewed image candidate plan for Core-governed media upload, metadata, and optional featured-image actions. |
| `npcink-toolbox/build-site-knowledge-review-plan` | `core_site_knowledge_review_plan` | Blocked Site Knowledge review plan with preserved evidence refs and human title/content input still required. |

## Atomic Knowledge Outputs

Search-like surfaces should consume Cloud atomic output contracts rather than
inventing one-off result shapes:

| Atomic capability | Expected contract | Toolbox use |
| --- | --- | --- |
| Global web search | `source_evidence.v1` | External facts, citation candidates, comparison material, and support evidence. Zhihu full-web search is available through `managed_source=zhihu_global_search` when Cloud config enables it. |
| Zhihu search | `source_evidence.v1` plus optional `topic_candidate.v1` | Audience questions, viewpoints, objections, and writing angles |
| Hot list | `topic_candidate.v1` plus supporting `source_evidence.v1` | Daily topic pool before a draft exists |
| Direct answer | `grounded_answer.v1` | Short answer preview or FAQ/AEO draft from `managed_source=zhida_simple`, `managed_source=zhida_deep`, or `managed_source=zhida_deepsearch`; never final article text |

Toolbox should treat these as composable atoms. A higher-level flow may combine
hot-list candidates, Zhihu research, web evidence, and a grounded answer preview,
but the combination remains `suggestion_only`. The direct-answer atom must not
be accepted as final article text, and any write-like outcome must still route
through the existing local/Core review path.

## Output Contract

Provider-backed Toolbox payloads should include enough contract metadata for AI
callers to reason about them without reading private settings:

```json
{
  "artifact_type": "research_evidence|image_source_candidates|site_knowledge_context",
  "composition_role": "research_evidence|image_source_candidates|site_knowledge_context",
  "write_posture": "suggestion_only",
  "direct_wordpress_write": false
}
```

Planning payloads such as `article_write_plan` keep their existing artifact
type. The `content_discoverability_brief` payload is the primary lightweight
SEO/AEO/GEO contract and includes `primary_contract=true`, `seo`, `aeo`, `geo`,
`exceptions`, `special_cases`, `proposal_allowed_fields`,
`proposal_template`, and `candidate_suggestions`. All planning payloads must
keep the same direct-write-disabled posture unless a new governed contract is
accepted. Ability metadata carries the fuller boundary details such as provider
secret non-exposure and Core proposal write path.

## Search Usage

Cloud-managed web search provides external source candidates. This Cloud runtime
is general-purpose: support answers, competitive comparisons, source coverage,
briefing, product research, content planning, and article writing should call
the same Cloud search capability instead of integrating search provider APIs
directly or configuring provider keys in Toolbox.

Every AI caller should:

- preserve Cloud-returned provider/source names when present;
- cite or preserve source URLs in its evidence pack;
- treat Cloud-managed web search output as research material, not verified
  truth;
- avoid inventing facts beyond the source candidates and supplied context;
- send write-like outcomes to Core proposal flows.

The editor `zhihu_research` button is a fixed productized use of this same
runtime and should read Cloud `source_evidence.v1` / `topic_candidate.v1`
projections when present. Toolbox sends `managed_source=zhihu_research`, which
maps to Cloud runtime input `provider=zhihu` and `source_type=zhihu_research`.
The UI may show returned title, URL, source, author, content type, engagement
counts, and authority metadata as review signals. It must not expose a generic
provider picker, collect Zhihu credentials locally, mix global hot-list items
into the current query by default, copy source text into the draft, rewrite
Zhihu content as an article, or publish anything. It is useful before writing
when the editor needs real audience questions, common objections, angle
discovery, or citation candidates.

The Dashboard `zhihu_hot_topics` widget is a separate topic-pool surface.
Toolbox sends `managed_source=zhihu_hot_topics`, which maps to Cloud runtime
input `provider=zhihu` and `source_type=zhihu_hot_list`. Cloud may return cached
hot-list items and `topic_candidate.v1` projections so multiple WordPress
clients do not spend provider quota on each dashboard view. The UI should
present these as "what might be worth researching today", not as facts, drafts,
schedules, or publication instructions.

For broader source discovery, a feature can call the same Cloud web-search seam
with `managed_source=zhihu_global_search`, `intent=zhihu_global_search`, and a
review query. Toolbox maps that to Cloud runtime input `provider=zhihu` and
`source_type=zhihu_global_search`. The returned `source_evidence.v1` atom can
feed fact checking, citation collection, product comparisons, FAQ/AEO research,
or article background packs. It should not replace official-source review for
claims that will be published.

For short answers, a feature can call `managed_source=zhida_simple`,
`managed_source=zhida_deep`, or `managed_source=zhida_deepsearch` with the same
Cloud web-search seam. Cloud maps these to the Zhihu direct-answer lanes and
returns `grounded_answer.v1` when configured. Toolbox may show that answer as a
preview, FAQ/AEO candidate, or research conclusion candidate, but it must remain
`suggestion_only`; inserting it into a post still requires the local/Core review
path.

## Image Usage

`search-image-source` returns existing public-source or media-library
candidates. It never starts image generation. The separate operator action
`/ai/image-generation` starts reviewed-prompt Cloud generation without
importing media.

Every image candidate should be treated as `image_candidate.v1`. The contract
keeps `source_type`, `provider`, `provider_origin`, `download_url`,
`thumbnail_url`, `prompt`, `model`, `license_review_status`, attribution,
provenance, and warnings. Public image providers use `source_type=stock`;
generated-image candidates use `source_type=ai_generated`.

A writing AI may recommend a featured or inline image candidate, but every AI
caller must:

- preserve provider name and source URL;
- preserve `download_location`;
- preserve photographer attribution and source URL;
- avoid describing Unsplash, Pixabay, or Pexels as AI image generation;
- mark generated-image candidates as `source_type=ai_generated` and keep the
  prompt/model evidence plus human license review status;
- preserve any reviewed `file_name` so the governed media upload can use a
  customer-approved filename;
- avoid importing media or setting featured images directly from Toolbox.

AI-generated candidates are not public image-source search results. They remain
suggestion-only candidates until Core approval and a local WordPress media
write ability handles import. To adopt one reviewed candidate, callers should
build `npcink-abilities-toolkit/build-image-candidate-adoption-plan` and send the
returned `image_candidate_adoption_plan` to Core from-plan intake.

Cloud Site Knowledge agent handoffs are narrower. To review an evidence-backed
content gap or refresh suggestion, callers may build
`npcink-toolbox/build-site-knowledge-review-plan` and send the returned
`site_knowledge_review_plan` to Core from-plan intake. The resulting proposal
must remain blocked until a human supplies draft `title` and `content`; Toolbox
and Cloud must not approve, preflight, execute, or write WordPress content.

## Vector Usage

Prefer `search-site-knowledge` when the workflow needs current site context:

- semantic site search;
- related content recommendations;
- writing reference snippets;
- internal-link candidates;
- old article refresh context;
- image recommendation context.

The `/vector-search` route has been removed; integrations use
`search-site-knowledge` instead. Toolbox must not own embedding provider configuration, vector
database settings, content indexing, re-indexing, stale-index detection,
collection lifecycle, or full RAG behavior.

If Cloud returns `agent_handoff` for Site Knowledge, Toolbox may surface it as
a governed local handoff candidate. `handoff_type=proposal_input` means "review
this evidence before creating a Core proposal". Toolbox may prepare a local
candidate packet that keeps evidence refs, blocked outputs, and the next local
review action visible, but that packet is still not a Core submission, approval,
preflight, or WordPress write plan.

If Cloud returns `ai_generation_handoff` for image-source candidates, Toolbox
may show a reviewed prompt action for `/ai/image-generation`. The
operator must review or edit the prompt before dispatch. The result remains
`image_candidate.v1` evidence for local adoption planning; it is not media
import, featured-image mutation, approval, preflight, or a WordPress write.

## Handoff Rule

The final AI output should be one of:

- a draft candidate for human review;
- source/image/vector evidence packs;
- an `article_write_plan` for Core proposal intake.

Final WordPress writes still require Core proposal approval and reusable
WordPress abilities. Do not add direct publish, direct media import,
featured-image mutation, direct SEO mutation, `confirm_token`, or
`write_confirmed` behavior to Toolbox.
