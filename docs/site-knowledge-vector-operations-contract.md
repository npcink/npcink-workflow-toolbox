# Site Knowledge Vector Operations Contract

Status: active.

This contract keeps Site Knowledge vector operations split across Toolbox,
Cloud Addon, and Cloud service surfaces.

## Ownership

Toolbox owns fixed workflow buttons that consume Cloud-managed Site Knowledge
results. It may search, read status, and build review-only planning artifacts.
It must not own vector indexing, embedding providers, collection lifecycle,
stale-index policy, rerank configuration, or deep index diagnostics.

Cloud Addon owns the WordPress-side connector, signed runtime transport,
bounded public-content refresh requests, shallow delivery status, and the
operator link into Cloud Site Knowledge. It must not expose collection
management, re-index jobs, stale-index policy controls, embedding-provider
settings, Qdrant endpoints, or local vector database settings.

Cloud Site Knowledge owns embedding, vector storage, collection lifecycle,
freshness policy, rerank, re-index, quota, and deep diagnostics.

## Local Permissions

Default Toolbox and Cloud Addon routes remain administrator-only with
`manage_options` unless a narrower host authorization model is intentionally
designed.

Toolbox fixed editor workflows may use Site Knowledge search results as
suggestion-only evidence. They must not trigger public refresh, rebuild,
delete, collection migration, or final WordPress writes from editor roles.

Cloud Addon initial delivery requires `manage_options` and a verified
Cloud connection. It reuses the automatic single-item writer; it does not
approve proposals, write WordPress content, or manage Cloud collections.

## Allowed WordPress-Side Operations

Allowed from Toolbox:

- `site_knowledge_search.v1` for semantic search, related content, internal
  link evidence, writing context, image context, FAQ candidates, content gap
  checks, and duplicate-risk checks.
- `site_knowledge_status.v1` for read-only Cloud coverage, freshness, progress,
  quota, bridge status projection, and the read-only
  `site_knowledge_cloud_boundary` owner/truth map. A bounded media workflow may
  also request existing visual evidence for up to 20 attachment IDs and reuse
  it only when the returned media fingerprint matches the current local image.
- `site_knowledge_status.v1` may include a bounded list of local public `post_ids`.
  Cloud returns only the matching `indexed_post_ids`; Toolbox combines that
  result with the same local manifest only when
  `indexed_post_ids_requested` confirms the complete comparison. Missing or
  mismatched evidence produces no article-level status rows. Toolbox combines
  the confirmed result with its local published-post manifest to expose article-level
  `indexed` or `not_indexed` status. Cloud remains index truth, while
  WordPress remains source-content and title/URL display truth.
- `site_knowledge_sync.v1` only with `sync_mode=refresh` for bounded media evidence.
  Toolbox does not collect or submit articles or comments.
- The existing Cloud Addon media Artifact upload for local image bytes when a
  matching visual-evidence projection is absent. The Artifact is short-lived
  transport for Cloud vision, not a WordPress media import, local cache, second
  queue, or durable media store.

### Editor retrieval evidence states

The `internal_links` editor artifact must expose retrieval state separately
from its applicable and reference-only candidate list:

| `retrieval_status` | `candidate_source` | Meaning |
| --- | --- | --- |
| `cloud_vector_evidence` | `cloud_vector` | Cloud returned usable Site Knowledge evidence; this is the only state that may be described as a vector recommendation. |
| `no_cloud_evidence` | `local_fallback` | Cloud returned no usable evidence and a bounded local candidate path may be present; never present it as a Cloud vector result. |
| `cloud_unavailable` | `cloud_unavailable` | Cloud transport or runtime failed; recommendation quality is not validated and the UI must expose the blocked state. |

The artifact must include `direct_wordpress_write=false`. Coverage comparison
is a separate operation:
an index coverage result does not prove that a recommendation request returned
usable vector evidence.

Allowed from Cloud Addon:

- Track `post` and `page` changes including loss of public visibility.
- Buffer affected public content ids for delivery durability.
- Send `native_article_change.v1` for one ID at a time through `POST /v1/runtime/execute`; withdraw it when no longer public.
- Show connector state, buffered public changes, last delivery, last error,
  next flush, and an explicit link to Cloud Site Knowledge.

## Forbidden WordPress-Side Operations

Toolbox and Cloud Addon must reject or omit:

- `sync_mode=rebuild`
- `sync_mode=delete`
- manual re-index jobs
- collection create, update, migrate, or delete controls
- embedding provider settings
- vector database endpoints, dimensions, and collection names
- stale-index policy controls
- local vector stores
- local indexing queues or scheduler truth
- direct WordPress writes from Site Knowledge results

## Jina And Rerank Boundary

Jina Reader, Jina Reranker, embedding-provider selection, rerank policy, and
vector scoring strategy are not active Toolbox runtime features. Toolbox may
display candidate ranking, freshness, coverage, or rerank status returned by
Cloud-managed Site Knowledge, but it must not expose Jina toggles, Reader
enhancement controls, local rerank provider settings, embedding model fields, or
collection lifecycle operations.

If a future workflow needs Jina Reader or Jina Reranker, the accepted contract
must live in Cloud or Cloud Addon first. Toolbox may then consume the returned
evidence as suggestion-only result detail, not as provider configuration,
runtime ownership, or indexing lifecycle control.

## Content Admission

Public refresh payloads may include only:

- published posts and pages;
- bounded text available to anonymous visitors, never raw editor content;
- stable source identifiers such as post id, post type, permalink, modified
  time, and content hash;
- payload limits and truncation metadata.
- bounded public image-attachment metadata, a byte-stable image fingerprint,
  and suggestion-only visual evidence. The same evidence may support both ALT
  review and semantic media retrieval; metadata-only changes rebuild
  embeddings without another vision request.

Public refresh payloads must not include:

- comments, drafts, private posts, password-protected posts, or trashed content;
- user emails, orders, memberships, form submissions, support tickets, or
  private CRM data;
- provider credentials, signing fields, nonces, API keys, cookies, or tokens;
- Core approval records, audit logs, or proposal truth;
- final WordPress write instructions.

Every WordPress-side Site Knowledge runtime payload must keep:

```json
{
  "data_classification": "public_site_content",
  "storage_mode": "result_only",
  "input": {
    "write_posture": "suggestion_only",
    "direct_wordpress_write": false
  }
}
```

## Product Surface Rule

If an operator asks to search, compare, find related content, prepare internal
links, or build a review plan, the entry can stay in Toolbox as a fixed
suggestion workflow.

If an operator asks to connect Cloud, start initial delivery, inspect delivery,
or confirm whether the bridge is healthy, the entry belongs in Cloud Addon.

Toolbox may display the Cloud/Add-on returned `ownership` and
`truth_boundaries` maps as status detail. Those fields are explanatory only:
they identify the local WordPress host, Cloud Addon, and Cloud service owners,
and confirm that Cloud can be index/freshness/diagnostics truth without becoming
a WordPress control plane, write owner, ability registry, or workflow registry.

If an operator asks to rebuild an index, change vector providers, change
collection settings, diagnose stale-index policy, or inspect vector operations
deeply, the entry belongs in Cloud Site Knowledge.
