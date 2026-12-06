# Smart Ask article-read dialog preview — 2026-12-04

Status: operator-approved isolated acceptance only. Not enabled on an ordinary
site, released, or authorized for more tools.

## Contract

- `NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW=true` opts in on `local` or
  `development` WordPress only. The existing admin REST permission stays in
  place. The preview also requires `edit_posts` and both registered read-only
  Toolkit abilities. Otherwise the existing Smart Ask route is unchanged.
- The existing model selector can choose `npcink-abilities-toolkit/search-posts`
  from the same first request. There is no separate intent round, arbitrary
  dispatcher, or added registry. Attachment, image context, local-only, and
  recheck requests keep their existing paths. Existing upload and punctuation
  choices remain available under their own opt-ins.
- When a detail in the same conversation identifies a more specific article,
  the model is instructed to use its title fragment as the search keyword and
  keep the original read intent and date bounds unless the operator changes
  them. No previous result list or cross-conversation memory is sent.
- Only a search keyword and tightly bounded date filters are allowed. WordPress
  computes `last_week` as the previous Monday–Sunday in its own timezone. The
  search is limited to `post`/`publish` and six candidates; protected or
  unauthorized posts are excluded. An incomplete or non-unique result cannot
  authorize preflight. An eligible post must be publicly viewable and satisfy
  both `read_post` and `edit_post`, checked again before preflight.
- The follow-up receives the same redacted operator input plus only `matches`,
  `truncated`, and (for one eligible post) an opaque `reference` valid for the
  current PHP request. No search-result titles, dates, IDs, links, excerpts,
  content, or preflight output are sent to Cloud. Both model requests use the
  existing signed `no_store` transport with no retries or candidate fallback.
- The second response can finish or use that precise reference for
  `npcink-abilities-toolkit/get-article-publish-preflight-context`. Toolkit
  validates and executes the read; Toolbox renders known blockers and warnings
  directly. No third model request, calendar/action projection, proposal,
  schedule, or write is available. That checklist is not permission to publish.
- A failed first request returns an error with no report. After a confirmed
  search, a failed or invalid follow-up retains only safe candidate information
  and indicates that no preflight ran. An unsuccessful Toolkit check is marked
  as incomplete, not as a clean check. The existing support copy keeps available
  Cloud run IDs and the sanitized diagnostic code.

## Acceptance scope

Log in to a disposable WordPress site and submit through the existing dialog.
Use synthetic posts and compare full post and post-meta snapshots before and
after. Test two natural phrasings of search plus preflight, search only,
multiple/zero results, write refusal, the default-off path, and injected
first/second-call failures. Confirm the actual Toolkit call sequence and check
the outbound payload for article data. Separate fake-provider browser checks
from real signed-model browser checks; neither is a production or usage claim.

## Local evidence (2026-12-04)

- Disposable WordPress 7.1.4, Toolkit 0.8.1, Cloud Addon source `8417ed18`.
  Browser acceptance with injected model replies: 14/14 preview-on and 2/2
  default-off. The injected second-request fault showed the confirmed candidate
  with “Publish preflight was not run.” An injected first-request fault showed
  no report. Raw IDs, invented references, draft overrides, truncated/multiple
  matches and a requested write did not trigger an unsafe ability call.
- Final browser acceptance using the existing signed connection and
  `gpt-6.2-sol`: 6/6. Both complete phrasings used two model calls and
  returned the same local checklist: body content blocked; excerpt, featured
  image, SEO title and SEO description warned. Their end-to-end times were
  17.474 s and 6.027 s; final Cloud runs were
  `run_93aede659319409b9b73f3f2d02d6e0f` and
  `run_fd70eb66f96947e987e3d3ae91c50a1b`.
- Before clarifying the follow-up instructions, one live response incorrectly
  stopped after the search (`run_eb0f52a3ba4d4818b5c1a226e846b936`), and two
  first requests hit approximately 15-second transport failures with no Cloud
  run ID. These samples do not establish a production reliability or latency
  target. There is no automatic retry.
- After redirecting the fixture login directly to Smart Ask to avoid the
  WordPress Dashboard's incidental Quick Draft, the full `wp_posts` and
  `wp_postmeta` snapshots were identical before and after both acceptance
  suites. No ordinary site or shared Cloud configuration was changed.
