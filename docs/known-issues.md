# Known Issues

Status: single tracking point for accepted-but-unfinished items.

This file is the one place future sessions should check for open debt.
Items graduate out of narrative closeout records into this list, and a
closeout may not be archived until each of its unresolved items either
appears here or is explicitly closed with a resolution pointer.

Rule: every entry names its owner surface and its source record. Do not
resolve an entry by deleting it silently; move it to "Recently Closed"
with the closing commit or PR for one release cycle, then prune.

**Work admission — 2026-11-09:** apply the accepted
[development freeze](development-freeze-2026-11-09.md) before selecting an item.
This ledger preserves unresolved debt and historical evidence; older "next"
actions do not automatically enter the current queue. Maintain supported
behavior and safety/compatibility fixes. Expansion, paused-feature restoration
and repeated research stay frozen under the decision's restart rules.

## Open

- **Deferred visual audit coverage (Toolbox admin and editor, 2026-11-27).**
  Start action hierarchy, H1 translation and shared tokens were deferred;
  mobile editor sidebar entry and media compare/restore states were not
  verified. If new evidence shows a supported regression, the Toolbox surface
  owner should identify the installed revision, reproduce the actual entry
  and state, and verify the primary action and return path. Media runtime
  and restore ownership stay in their existing contracts; the freeze does not
  authorize reactivation or a new live audit. [Source and dispositions](visual-audit-maintenance-2026-11-27.md).

- **Formal Agent read-only task acceptance (Toolbox / Cloud / Toolkit).** The
  isolated signed proof used a fixture, not the formal tool composition path.
  Resume only for an agreed real read-only scenario on its target revision;
  [handoff and completion evidence](smart-ask-agent-handoff-2026-12-13.md).

- **Smart Ask representative usefulness / production API acceptance (Toolbox / Cloud, 2026-11-10).**
  The old routing blocker is closed below. Two bounded developer checks establish
  existing content/environment wiring, not arbitrary-question source selection
  or representative answer quality. The operator will use a third-party API in
  production; local model tuning and repeated evaluation are not scheduled.
  Record ordinary feedback and separately accept the configured production API.
  [Current evidence](maintenance-acceptance-2026-11-10.md) and
  [bounded acceptance checklist](#smart-ask-third-party-api-acceptance-checklist).
  The 2026-11-26 follow-up confirmed the local snapshot and fixture-backed
  browser flow, but the authorized M4 endpoint was unavailable: one live
  question failed before a usable answer or `run_id`, and the second was not
  sent. Do not retry until the owner restores the runtime and can provide
  request-level Cloud evidence; then replay only those two questions once each.
  On 2026-12-07 a temporary tunnel passed the existing site's signed preflight.
  A separate disposable fixture then completed one named-public-article question
  with effective-route verification, two exact citations and a browser source-link
  click; this closes that single isolated case only. Shared configuration, the
  existing-site installation, production API acceptance, retrieval coverage and
  representative usefulness remain open. See the [follow-up receipt](smart-ask-remaining-acceptance-2026-12-07.md)
  and the [December closeout matrix](smart-ask-closeout-2026-12-08.md). A single
  isolated category follow-up on 2026-12-08 passed its no-egress browser control;
  the live selector timed out on its only provider attempt, before the answer
  stage. Category usefulness remains unverified.

- **Smart Ask historical late reply (Toolbox / Addon / Cloud, updated 2026-12-08).**
  Cloud completed both segments of the historical upload request; WordPress
  did not receive the second complete reply before returning its failure.
  The exact transport error is unconfirmed. Do not replay the old request;
  on a new controlled recurrence, collect the exact timestamp, Cloud run IDs,
  actual HTTP attempts, and transport, edge and origin evidence.
  [Evidence](smart-ask-remaining-acceptance-2026-12-07.md).

- **Smart Ask image pilot release and expiry (Toolbox / Toolkit, 2026-12-08).**
  The #462 default-off pilot passed explicit Media Library selection, real
  Cloud conversion, separately approved replacement and restore on one local
  target with a temporary installation and synthetic image. The installation
  was reverted. The operator owns any activation decision; a later release
  requires target-version evidence, not another isolated regression by default.
  Toolkit owns retention and deletion; expiry simulation is not a real
  seven-day target receipt. [Local evidence and limits](smart-ask-closeout-2026-12-08.md#12-月-8-日原站单图验收).

- **Remaining audit maintenance (Toolbox tooling).** The PHPStan baseline has
  46 rules after [#427](https://github.com/npcink/npcink-workflow-toolbox/pull/427).
  Reduce one verified root-cause group at a time without weakening external-input
  guards or contract-pinned methods. The four insight-pack Cloud
  QA wrappers, the five-plugin acceptance, and the Site Knowledge Cloud Addon
  bridge smoke now require an explicit WordPress root. The last two are checked
  offline before any real WP-CLI use. Both related-reading browser smokes now
  require an explicit WordPress root and site URL, and use portable WP-CLI
  settings. The offline browser target gate verifies that a mismatch stops
  before fixture writes; real-site acceptance is separate. Revisit other
  machine-specific defaults in focused groups when they affect a supported
  command. PHPStan 2.3.7 landed independently in
  [#414](https://github.com/npcink/npcink-workflow-toolbox/pull/414) with the
  same 48 baseline rules at that revision. The first focused reduction proved
  that the Site Check handling panel always supplies its internally built
  `finding` array, including an empty array when there is no matching finding.
  Hold PHPCompatibility at 9.3.5; reassess only with a compatible stable release.
  PHP 8.0/8.4 deterministic CI and focused Smart Ask/Site Check fixtures on
  PHP 8.2.35/8.5.6 are not installed WordPress runtime evidence.
  [Audit dispositions](smart-ask-audit-closeout-2026-11-26.md).

- **Installed Site Check browser smoke finding assertions (Toolbox test, 2026-11-10, updated 2026-11-26).**
  `tests/smoke-site-ops-insights-browser.mjs` now asserts the
  internal-link health finding only when the scan-detail disclosure reports a
  positive issue count, and asserts the finding is absent when the count is
  zero. `composer smoke:site-ops-insights-builder` exercises both outcomes
  with deterministic fixtures. The browser smoke still observes the active
  site's bounded sample, not two controlled browser fixtures.
  Source: [focused admin verification](admin-ia-site-and-ask-v1.md#本地验证与限制).
  Do not change live site content or scanning rules to manufacture a result.

- **Media withdrawal compensation completed (Addon / Cloud, development, 2026-11-11).**
  Cloud [#1400](https://github.com/npcink/npcink-ai-cloud/pull/1400), Addon
  [#347](https://github.com/npcink/npcink-cloud-addon/pull/347) and
  [#348](https://github.com/npcink/npcink-cloud-addon/pull/348) are merged.
  The installed Addon now completes automatic missing-media repair while
  retaining matching failed writers separately from verified executor exits.
  The original 69-item intent is completed; its compensation run succeeded
  with zero Provider calls and the cleanup error is empty. Fresh signed presence
  and SQL confirm only two current media remain. All retained-media and
  non-media row hashes and the 26 local attachments are unchanged.
  **Remaining limitation:** 52 old writers have verified completion; three
  failed runs retain unverified exits and legacy history stays unknown.
  This confirms current cleanup, not permanent exclusion or proof that every
  historical executor ended. A later write is repaired by the existing hourly
  scan. The unrelated blocked article exclusion remains intact. Twenty-four
  current unindexed attachments, editor adoption and production acceptance
  remain outside this repair.
  See [completion evidence](maintenance-acceptance-2026-11-10.md#media-withdrawal-compensation-completion-2026-11-11).

- **Editor-loop maintenance and frozen recommendation follow-up (Toolbox, 2026-11-09).**
  Follow the [maintenance sequence](roadmap.md#current-delivery-order--2026-11-09).
  Next action: preserve ordinary use and reproduce a concrete editor failure
  or suggestion issue when one is reported; otherwise keep the baseline stable.
  Completion evidence for a repair is the smallest affected regression and
  applicable native-save/readback check, with source, merge, runtime and release
  states reported separately. Recommendation expansion remains parked.
  The frozen ranking baseline, real Cloud/editor checks,
  offline replays, cross-model reviews and the ordering/qualification fixes are
  already complete for the current revisions. Follow the [canonical evaluation
  disposition](recommendation-eval.md#internal-development-disposition--2026-11-02)
  and the [recommendation standard](related-article-and-internal-link-recommendation-standard-v1.md)
  before restarting; the former defines the no-repeat rule and restart triggers.
  Eval Lab owns comparable
  evaluation; Cloud owns retrieval; Toolbox owns editor projection and
  regression. Keep the remaining quality claim as `insufficient_real_gold`.
  A later admitted quality correction requires bounded new evidence and
  applicable editor regression; no evaluation is scheduled by this debt alone.
  The two recorded ordering/display and qualification fixes are integrated;
  follow concrete accepted/rejected recommendations from ordinary use before
  another correction when such use exists. This ledger does not schedule a new
  model campaign merely because general accuracy remains unproven. Existing pauses and the
  no-new-pack scope remain effective.

- **Content-loop remaining acceptance (WordPress AI / Addon / Cloud, 2026-10-30).**
  [Three-article developer acceptance and dispositions](existing-content-loop-acceptance-2026-10-30.md)
  closes this batch's summary/title/rewrite/native-save and browser-only title
  retry checks; representative quality, natural usage and adoption feedback
  remain separate. The 2026-11-02 operator disposition below closes original-file
  recovery for the 69 metadata-only images and removes local 2B capacity work
  from the current queue; historical failures remain recorded. Production is
  planned to use an online model API, whose capability is not established by
  those local results. Keep the existing public-site answer option bounded;
  stop expansion until an actual factual-lookup consumer exists. The operator
  owns pending backend visual acceptance. Retain missing/unverified old
  worktrees and live Local/M4 mounts until their exact cleanup conditions are
  proven. CMS source integration is tracked by Cloud #1327; see the dated
  record for independently measured local/M4/CI/merge states. No upload format,
  second CMS, local runtime or production deployment is authorized by this debt.

- **Recommendation/model-research closeout and conditional follow-up (2026-10-29).**
  The [current chat audit](session-research-closeout-2026-10-29.md) verifies its
  48 attached PRs merged; this is not a claim that every historical problem is fixed.
  [Eval's method handoff](https://github.com/npcink/npcink-eval-lab/blob/main/docs/reranker-research-handoff-2026-10-29.md)
  owns the stopped Laya/rerank trials, scoring/equivalence limits and concrete-use
  restart conditions. Cloud owns current-model/index acceptance; the 0.6B shortlist
  trial does not validate the concurrent 8B index. Toolbox owns display/editor
  regression; Typecho/Astro still require their own CMS adapter contracts and
  acceptance. No new inference, deployment or per-article human annotation is
  scheduled by this handoff. Existing article-assistance, site-effect, Cron and
  store-failure debt below remains with its named owner.
- **Five-session follow-up ownership (2026-10-26).** The
  [closeout audit](session-closeout-audit-2026-10-26.md) supersedes historical
  branch states and already-resolved Cloud/Apply blockers. The focused next
  step, updated by the operator on 2026-10-26, is
  [AI-led evaluation through Eval Lab](https://github.com/npcink/npcink-eval-lab/blob/main/docs/link-recommendation-eval.md#ai-led-development-and-usage-feedback).
  AI handles evidence, disagreements, scoped fixes and regression on named
  source/runtime revisions. The operator uses the product, provides ordinary
  feedback and makes final decisions; no five-case human worksheet is required
  to continue development. Check both wrong suggestions and useful positives.
  Preserve the frozen-v1 hold, exclude developer traffic, and keep candidate-review
  worksheets separate from independent gold. No production rollout or ranking
  campaign follows from this handoff.
- **Article assistance follow-up (Toolbox editor / Cloud analysis).** The
  [two formatting refusals](article-format-compatibility-2026-10-31.md) are resolved
  by protected opaque-block/fixed-layout handling (#356); original words,
  punctuation, links and media remain protected. The
  [56-call language evaluation](article-language-quality-evaluation-2026-11-01.md)
  (#358) retains one genuine style-only false alarm and four initial label errors.
  Its style regression and fresh controls passed the later frozen screen.
  [Logic/context-risk delivery](article-review-context-acceptance-2026-11-01.md)
  is merged in Toolbox #359 / Addon #339 / Cloud #1335: 9/9 useful positives,
  14 completed negative controls without hints, one news control unavailable at
  the 30-second provider deadline. That initial outcome is not changed. A later
  explicit one-call news recheck passed all three checks with zero hints in
  3.345 seconds; [separate evidence](article-news-control-recheck-evidence-2026-11-01.json)
  closes the missing news-result probe, not general availability or accuracy.
  Addon #340 adds receipt headroom, not retries or a longer model deadline.
  Real installed browser/no-store audit passed. Remaining: independent author
  feedback, general Chinese/long-article quality, untested content-risk categories,
  and availability under real workloads. Only ordinary future feedback should
  trigger more bounded evaluation; no full batch or silent retries are scheduled.
  Review remains author-only; no hidden saves or publication block.
  Real OSS writes/backup/restore and production release are explicitly deferred.
- **OSS/offload real-operation acceptance (site storage / Toolkit / Adapter / Core).**
  The [two-chat closeout audit](article-oss-session-closeout-2026-11-01.md)
  verifies the four original storage-preflight commits in master. Detection,
  fail-closed guards, sanitized shim evidence and mock planning are delivered;
  actual remote read/write/backup/restore and CDN consistency are deferred.
  The operator reaffirmed postponement on 2026-11-02: this is outside the current
  delivery queue and resumes only when explicitly requested.
  On an explicit restart, the site owner names the real offload plugin and
  disposable media, then verifies local-file retention and read readiness.
  Toolkit/Adapter/Core owners must prove governed replacement, backup/restore,
  drift and cache behavior with storage evidence before enabling each mode.
  Keep unsupported modes blocked and the media-optimization pause effective;
  Toolbox must not acquire an OSS SDK, credentials or a parallel media writer.
- **Site-effect verification remains a deferred design (Toolbox / Cloud).**
  The operator reaffirmed postponement on 2026-11-02: no implementation or
  verification is scheduled now; resume only on an explicit operator request.
  Existing Smart Ask consumes bounded deidentified packs. Deterministic
  before/after measurement, reviewed method references and comparable black-box
  rechecks still need their own evidence contracts. Environment inventory is
  not a speed measurement. Keep Cloud inspection/optimization pauses and the
  operator's no-new-pack scope; do not infer expansion authority from retained
  code. Source: [original plan](ai-site-check-effect-verification-plan-2026-10-14.md).

- **Next-phase actions for the following session** are consolidated in the
  [Session Handoff 2026-10-11](session-handoff-2026-10-11-hardening-release-next-phase.md):
  real hold-comment calibration feeding Cloud intent scheduling (historical priority;
  framework ready in eval-lab #110), the ③ media-ALT adoption gate (needs
  ~1 week of production use), the PHPStan ratchet, and the remaining cluster
  splits. Site Check browser verification is green. The former Cloud HTTP 502
  internal-link blocker was resolved during recommendation stage 0; real
  candidate retrieval, Apply/Undo, and disposable-draft native save now pass.
  See [Ranking Baseline v1](recommendation-ranking-baseline-v1.md). These older
  actions are conditional on current feature visibility/pauses; the focused
  next action is recorded above.
- **Refresh replacement safety and automatic delivery (Cloud / Addon).**
  The original 100/1,999 corpus gap is resolved by the
  [2026-10-28 bounded recovery](recommendation-corpus-recovery-2026-10-28.md):
  1,999/1,999 public sources, 2,217 public chunks, empty source-set differences,
  original 233 documents / 266 chunks and WordPress source fingerprints
  preserved. Historical Free plan decisions limit vectors to 100; the operator
  upgraded to Agency's 10,000. The earlier site-only `quota=ok` conclusion did
  not exclude account quota. The follow-on [refresh safety slice](recommendation-refresh-safety-2026-10-28.md)
  removes delete-before-quota behavior for refresh and adds explicit legitimate
  withdrawals; malformed/conflicting markers fail before mutation. 267 focused
  regressions and 23 M4 safety tests passed. Real single-article refresh and
  named Site Knowledge Cron each delivered one source with zero deletions;
  unrelated rows/chunks and WordPress source fingerprints were unchanged.
  Exact merge/runtime states are in the [receipt](recommendation-refresh-safety-evidence-2026-10-28.json).
  Expired historical inputs still limit the earlier root-cause claim. Explicit
  rebuild and SQL/vector partial-failure risks remain separate.
  Docker outage is resolved by an authorized restart with no deployment or
  index/volume deletion. The old run committed 11/25 documents, was repaired
  through the existing audited Cloud action, and only missing keys were sent.
  The [checkpoint](recommendation-corpus-recovery-evidence-2026-10-28.json)
  remains historical; [final evidence](recommendation-corpus-recovery-final-evidence-2026-10-28.json)
  records completion. The [knowledge-only Cron recovery](recommendation-knowledge-cron-recovery-2026-10-28.md)
  replaced the blanket local pause with a scope for the two existing knowledge
  hooks. Ordinary HTTP traffic ran overdue reconciliation and a post/page flush
  after the default 180-second debounce: two documents/chunks, zero deletions,
  empty buffer. Other 16 scheduled hook buckets remain paused and unchanged;
  deferred cleanup/monitoring is still a local environment concern. The advanced
  cursor remains intact with no currently eligible sources beyond it; a nonempty
  full-corpus sweep is unproven. Pseudo-Cron needs site traffic and running local
  services. Do not remove the scope or run all Cron to test knowledge.
  The corpus recovery changed indexes; the follow-on safety slice changes Cloud/
  Addon code. Neither operation writes WordPress article content. Owner: Cloud index/repair and Addon delivery; Eval Lab
  measures comparable relevance, Toolbox retains editor regression. No
  per-article human labels are required.
- **Site Knowledge status comparison truncation (Toolbox) — resolved in source.**
  The [1,000-ID bounds fix](recommendation-status-bounds-2026-10-28.md) preserves
  the intended request and indexed-ID response lists for the exact status
  contract; unrelated arrays retain their 80-item limit. Malformed/oversized
  replies and incomplete comparison receipts suppress article verdicts.
  Password-protected articles are excluded from the public comparison. Real
  REST integration on the original site moved from 80 compared IDs / zero rows
  to 1,000 compared IDs / 1,000 indexed rows, without source/index changes.
  The view remains bounded to the newest 1,000 eligible sources, not a whole-site
  ratio. This explains missing status rows, not the earlier Cloud corpus loss
  or ranking quality. Production release acceptance remains separate.
- **Recommendation relevance and anchor naturalness (Cloud ranking owner).**
  First consult the [2026-11-01 follow-up](https://github.com/npcink/npcink-eval-lab/blob/e4d7359b0e2dbc428abd463d7a1b90cefd68a82d/docs/link-recommendation-followup-2026-11-01.md):
  shared-placement candidate hiding and the ACF procedural-price mismatch are
  fixed, and the accepted Cloud merge has exact-SHA source checks. Historical
  findings below retain their original versions and do not reopen those fixes.
  Independent human gold remains absent; AI-led development continues under
  the operator's 2026-10-26 decision above. The 2026-10-17 twelve-article developer
  regression found weak related results for the short promotion and broad
  CMS/theme matches, plus exact but unnatural anchors such as `的HTML`,
  `有一定的`, and `售价：49美元`. Physical Apply safety does not establish
  editorial quality. Keep `related_content.v1` / `internal_links.v1` frozen;
  compare source/target/anchor evidence through Eval Lab before proposing a
  versioned ranking change. Developer events, including earlier unmarked smoke
  traffic, must be excluded from human adoption metrics; the current Cloud summary still
  includes developer traffic. Owner: Cloud evaluation, with Toolbox real
  editor regression. Source: [Real Article Regression 2026-10-17](archive/2026-10/recommendation-real-article-regression-2026-10-17.md).
  On 2026-10-27 the current shared M4 candidate contained only 100 public
  documents / 119 chunks and a dirty source receipt; most selected historical
  sources/targets were absent. The next semantic comparison requires a stable
  named runtime and corpus through the Cloud owner's existing process. Do not
  lower thresholds or add Toolbox indexing to compensate. The focused preview
  occurrence fix and unchanged 95-anchor/45-control replay are recorded in
  [Eval Lab's cycle](https://github.com/npcink/npcink-eval-lab/blob/main/docs/link-recommendation-preview-occurrence-2026-10-27.md);
  they establish review-context correctness, not relevance improvement.
  The next bounded cycle adds the [v3 caption guard](internal-link-anchor-eligibility-v3.md):
  7201 → 5280 `解决办法` at an existing caption position becomes manual review; 118 of
  119 development eligibility outcomes stay unchanged. Exact but generic
  `你也可以` and `管理工具` within `管理工具栏` remain unresolved; assess
  source task, destination task and useful-positive retention through Eval Lab
  before another product change. AI opinions are evidence, not human gold.
  The original 10-source/full-corpus holdout completed after the initial
  embedding timeout: all 80 eligibility outcomes/reasons unchanged, 26 eligible
  under v2 and v3. No new-caption case occurred; semantic quality remains open.
  The [cycle record](https://github.com/npcink/npcink-eval-lab/blob/59b31d6b38428c2123d6450940d8d64e570afba9/docs/link-recommendation-solution-caption-2026-10-27.md#服务恢复后完成留验)
  documents the isolated runtime difference and unchanged source/index/postmeta
  checks. No human adoption or release acceptance follows from this regression.
- **Editor intent convergence accepted 2026-10-07** and moved to Recently
  Closed; see [Editor Intent Convergence Decision](editor-intent-convergence-decision.md).
- **User-facing UX audit (2026-10-12) is in closeout.** The audit found four
  systemic patterns (dependency failures, browser-bound batch feedback,
  silent truncation/clamping, and mixed-language UI) plus the Site Check
  visibility decision. PRs #257–#263 delivered the dependency readiness and
  actionable copy, Site Check navigation, batch failure/cancellation feedback,
  internal-link/editor translation fixes, and editor image-sidebar feedback.
  Remaining work is browser verification, residual i18n cleanup, and the
  low-priority interaction polish recorded in the
  [Session Handoff 2026-10-12](session-handoff-2026-10-12-ux-audit-findings.md).
- **Cross-repo: Cloud Addon quota/attribution follow-ups for editor image
  access.** Tracked with the audit trail in
  [Scoped Editor Permissions Lessons 2026-09](scoped-editor-permissions-lessons-2026-09.md);
  the object-level audits live there, not here.
- **Guided fresh-install onboarding tour is implemented and awaiting
  operator-trial answers** ([Onboarding Tour Design
  v1](onboarding-tour-design-v1.md), shipped 2026-10-09): text-link entry
  on the getting-started card, five anchored notice steps, client-only
  `localStorage` state, no routes/writes/dependencies. Open: the trial
  questions (did operators start/finish, which copy was misread, can they
  name one suggestion-only guarantee) still run in the next operator
  trial. Source: [UX Hardening Development Lessons
  2026-10](ux-hardening-development-lessons-2026-10.md).
- **Cross-plugin "Core proposal" terminology** waits on the Operator
  Terminology Standard being accepted in all five repos. Source:
  [UX Hardening Development Lessons 2026-10](ux-hardening-development-lessons-2026-10.md).
- **Legacy Chinese-source msgids migrate file-by-file** under the
  [Translation Source Language Policy](translation-source-language-policy.md);
  bulk regeneration of the JED catalogs is forbidden by the same policy.
- **Security/performance review deferred findings (2026-10-11) — closed
  same day by PR #247.** Seven of the nine accepted low-severity items
  shipped (route allow-listing and spend coalescing, flow-cache user
  dimension, evidence `read_post` gates, dead helpers removed and the
  error sanitizer wired, version constant, Site Knowledge row caching,
  fingerprint memoization); the remaining two (sequential Cloud chains,
  bootstrap autoload weight) are analyzed-accepted with recorded reasons —
  the local chain lever belongs to npcink-cloud-addon, and lazy bootstrap
  wiring is deferred to the just-in-time cluster splits. Full record:
  [Security And Performance Hardening Closeout 2026-10](security-performance-hardening-2026-10.md).
- **Structure: staged splits; remaining clusters deferred to
  just-in-time.** The editor-content-support split landed three parts
  (text-utils, internal-links, audio-preferences) behind the JED
  translation policy; the Rest_Controller split is complete (520-line
  facade, 9 services); and the 2026-10-07 session extracted the Site
  Check render cluster from `Admin_Page.php` into
  `Admin_Page_Site_Ops_Panel` (4,620 -> 2,762 facade lines) with portable
  admin-page assertion sources. Still owed, deferred until product work
  per the just-in-time refactoring decision. The 2026-11-02 operator disposition
  makes these a conditional inventory: choose one cluster only when a concrete
  feature or defect touches it, its callers/boundary are understood, and existing
  behavior can be verified. The optional 2026-10-08 accelerated cadence does not
  create a weekly split quota. Remaining:
  `editor-content-support.js` clusters (image candidates, preflight,
  progressive, draft flows), `includes/Rest_Editor_Content_Support.php`
  (~3.2k), `assets/admin.js` (~9.1k), and the remaining `Admin_Page.php`
  clusters (review-set tools, media derivative controls, content context
  form), following [Provider Split Refactor Standard v1](platform/provider-split-refactor-standard-v1.md)
  (portable assertion sources first; part files must carry no
  translations unless a per-handle JED contract is added). Sources: the
  2026-10-03 systematic review, the first split session, and the
  2026-10-07 churn-ranked closeout.
- **Dated closeout records at the `docs/` root** (June-July 2026 records):
  the 2026-10-07 archival pass moved fourteen records (WordPress.org
  release readiness, the site-check and operator-path closeouts, the
  cross-repo 2026-07-08 series, media ALT governed closeout, and the
  five-plugin hardening closeout) into `docs/archive/2026-06|07/` with
  inbound links updated. A few dated summaries remain at the root
  (admin-operator-ux-cleanup, toolbox-fixed-button-reference-notes,
  reference-learning-synthesis, and the recent 2026-09/10 records);
  qualify each under the archive policy in
  [the documentation index](README.md) and move them only together with
  the links that reference them.
- **Extracted editor content-support service — remaining splits are conditional**
  under the split standard and the 2026-11-02 demand-driven disposition. Landed
  2026-10-08: paragraph-check and audio-text static clusters (session 1),
  the shared flow-cache base (Rest_Editor_Flow_Cache, chained through
  Rest_Controller_Support, carrying the transient cache, the
  cross-cluster input-scope/related-items/recommendation-candidate
  statics) plus the taxonomy-shaping cluster (session 2), summary-terms
  (session 3: strategy/metrics tables, Core-handoff candidates, term
  evidence, Toolkit taxonomy adapters, the related-post-terms context
  helper - Rest_Editor_Summary_Terms), writing-pack shaping (session 4:
  required fields, hosted output, field merging, payload/list
  normalization, related articles, request brief -
  Rest_Editor_Writing_Pack_Shaping), and the progressive recommendation
  cluster (session 5: recommendation-set envelope, content
  fingerprint/context contracts, local taxonomy profile, pure
  media/preflight candidate shapers, weighted token-match scoring -
  Rest_Editor_Progressive_Recommendations). Landed 2026-10-09: the
  media/ALT cluster (session 6) as the first instance service extending
  the cache base (Rest_Editor_Media_Alt: request media-items snapshot,
  attachment metadata + sanitization, contextual image ALT flow with
  explicit-consent visual evidence, visual context normalization,
  bounded image-source support query, Toolkit image-candidate review
  projection, and the media brief handler behind a one-line facade
  delegate; editor_media_library_candidates intentionally stays in the
  service per session 5's boundary). The service sits at ~3.0k lines.
  Remaining: the summary and taxonomy cached-flow orchestrators,
  inheriting the cache base and movable with the same pattern.
- **PHPStan baseline ratchet** (2026-10-06; tooling refreshed in PR #262):
  The 2026-11-02 snapshot had 100 level-5 findings across 75 baseline patterns;
  the current count is tracked under Remaining audit maintenance above.
  Declaring the five already-constructed Provider service properties
  removes 13 undefined-property findings from the previous 121/86 baseline.
  Passing the existing taxonomy/tag and internal-link review sets to response
  normalization removes two undefined-variable findings; both filter and Addon
  paths are covered by deterministic response fixtures without model calls.
  Correcting the image-candidate return PHPDoc removes three type findings;
  dropping the unused REST facade preflight property removes one more. The
  constructor still passes preflight directly to the editor service. Removing
  the unused audio/feedback facade dependencies removes the final two
  only-written-property findings. Total reduction this maintenance pass: 21
  findings and 11 baseline patterns; no rules or defensive checks were weakened.
  Delivered slices: [#368](https://github.com/npcink/npcink-workflow-toolbox/pull/368),
  [#369](https://github.com/npcink/npcink-workflow-toolbox/pull/369), and
  [#370](https://github.com/npcink/npcink-workflow-toolbox/pull/370), followed by
  the audio/feedback dependency cleanup.
  Keep the level and defensive input checks; remove only findings whose causes
  are fixed. Moving code between files does not count as reducing debt.
  The 12 unused-method candidates remain in the baseline (mostly `Admin_Page`
  media-derivative render helpers); inspect actual call sites before removal.

### Smart Ask third-party API acceptance checklist

See the [December follow-up evidence](smart-ask-remaining-acceptance-2026-12-07.md)
for the isolated category answer without a practical next step, the follow-up
selector timeout, and the named-source case. One named-source live question
passed in the disposable fixture: the model answered from the selected
published passage, both exact quotes rendered, and a real browser click
initiated navigation to the expected source URL (the destination was intercepted).
This closes that single representative case, not the other cases or shared
Cloud acceptance. The earlier 502 with successful Cloud execution is a
different observation.

Before running: the operator names the authorized test site, configured
provider/model and maximum request or spend budget. Use existing secure
configuration, not chat or Git. Record the installed Toolbox and Addon revisions
and verify live Cloud health, runtime identity, route/model and per-question
call bound through read-only preflight. A listening tunnel or cached verification
flag is not evidence of runtime health. For named-source checks, exercise the
Connector site-binding validation with a synthetic request and outbound network
blocked: the site URL from the WordPress request and the platform kind must
match the authenticated Cloud site. Use the same Addon-shaped request against
`/v1/runtime/resolve` in that fixture and assert the **effective** profile,
single authorized candidate, no fallback, and zero retries. In the verified
revision, `site_answer` resolves to `wp-ai.short-text` even though the envelope
carries `text.balanced`. Also require a no-egress synthetic execution through
quote verification and browser source-link activation before arming the same
fixture for a live question. An entitlement probe, a configured profile ID,
or a mocked quote alone does not establish live acceptance. If any preflight fails, do
not submit a question. Do not enable fallback, a paused path, or a write action
to make the test pass.

| Case | Acceptance |
| --- | --- |
| Media upload with a stated size, then recheck | Use the Web PHP-reported WordPress limit as ground truth. Both results use `upload_limit`; recheck reads the current limit again. No Cloud or environment pack call; no claim of a diagnosed root cause or completed upload. |
| Published article category distribution | Route to one content-structure summary, label `site_summary`, state the bounded sample, and give a practical next step. |
| Question about a known public article | Label `public_content` (「本站公开内容」); verify the link points to the named article, the quotes match the source exactly and the cited text supports the answer. Do not present the index as a live site scan. |
| Final upstream failure | Test with a controlled failure fixture, not a shared service outage. Preserve the previous successful result and draft details; no automatic retry, fallback or extra successful round. |

For live cases record sanitized inputs, expected and observed basis, browser
elapsed time, decision/answer Cloud `run_id` where present and observed attempt
count from authorized runtime evidence. Stop at the budget or an unsafe result;
if the provider call or billing evidence is unavailable, record it as unverified.
Keep operator usefulness feedback separate from technical pass/fail. This is
representative test-site acceptance, not a release or a broad model evaluation.

## Recently Closed

- **Smart Ask `text.ai` routing blocker (2026-11-10).** Cloud #1397 is merged
  and present in accepted M4 revision `45e3a24a0d5630b1998420a08b2173744d59308a`.
  One content-structure question and one environment question returned HTTP 200
  with successful decision and answer runs; original failure evidence remains
  in the operator convergence record. No privacy downgrade, local answer
  fallback, retry loop or model configuration change. This closes wiring only;
  representative usefulness and production API acceptance remain above.
  [Run receipts](maintenance-acceptance-2026-11-10.md#smart-ask).

- **Backend ALT projection reuse / HTTP margin repaired locally (Toolbox/Addon, 2026-11-10, current maintenance commit).**
  The earlier ordinary 30-second call timed out; later success did not prove its
  root cause. Separate sync failures were confirmed as
  `site_knowledge.image_embedding_source_unavailable`: Toolbox omitted the uploaded
  artifact, leaving Cloud to fetch a development-only WordPress URL. The resolver
  now forwards that artifact and run/model provenance. Installed saved-result
  replay sync `run_9894acd7792e45bca3da7f8579d8af5f` succeeded; a cache-only read
  returned one reused image and zero recognitions, with attachment ALT unchanged.
  Tests cover changed-file invalidation and no projection after recognition errors.
  Addon HTTP wait is 40 seconds for the unchanged 30-second model budget,
  without retry/fallback; timeout run identity is retained. The operator confirmed
  local-model limitations and plans third-party APIs in production. This closes
  these bounded code defects locally, not production API quality/latency acceptance
  or the unproven cause of that first transient timeout. No repeated local-model
  evaluation, index rebuild, M4 sync or production deployment was performed.
  Source: [maintenance evidence](media-alt-caption-review-set.md#visual-projection--transport-maintenance--2026-11-10).


- **Admin labels and overlapping watermark save controls (Toolbox admin, 2026-11-10).**
  The operator-approved [maintenance slice](admin-ia-site-and-ask-v1.md#后台设置维护--2026-11-10)
  names image/settings and content-boundary entries accurately, states the
  fixed backup policy, separates cleanup saving and keeps watermark controls
  in normal flow only for unsaved edits. Logo edits mark dirty; Undo removes
  the stale empty-state message. Snapshot success/error labels retain the
  existing Ask/Rescan actions. Frozen entry flags, data and permissions remain.
  Local zh_CN/en_US browser checks cover desktop/narrow layouts and intercepted
  Settings API submits; no saved settings, media or Cloud writes were made.
  Production, actual settings persistence and human visual acceptance are not
  certified by these browser checks.

- **Installed Plugin Check package policy findings (Toolbox, 2026-11-09).**
  Source repair [`db02bd1b`](https://github.com/npcink/npcink-workflow-toolbox/commit/db02bd1b216152ed233dc71fe0abb23e1da1f561)
  clears the two population-query errors and all five hook/uninstall warnings
  reproduced at baseline `859bf9b0`. Both sampling queries honor host filters;
  final samples remain unique planned published posts/pages. Public hook IDs,
  clamp limits and prefix-bounded uninstall cleanup stay compatible. Installed
  Plugin Check, focused tests and six real read-only filtering cases pass;
  no upstream HTTP or database mutation. See
  [diagnosis and verification](wordpress-org-release-gate.md#plugin-check-query-policy-repair--2026-11-09).
  This is source/distribution-check closure, not final ZIP installation/upgrade
  or WordPress.org release acceptance.

- **Premature site-media browser timeout (Toolbox editor, 2026-11-09).**
  [Follow-up trace and repair](site-media-timeout-followup-2026-11-09.md): Cloud
  search `run_11438123e32c4a5487db60ca4182c117` succeeded in 15.056 seconds,
  beyond the old 8-second browser deadline. Site-media now budgets 45 seconds
  for the two existing 20-second server reads plus margin; external image
  sources retain 8 seconds. The pre-repair behavior regression fails, the
  repair passes, and a real browser query returns HTTP 200. The independent
  absent-media-identity problem stays open above; full adoption is not claimed.

- **Historical-image recovery and local vision capacity work — disposed 2026-11-02.**
  The operator accepts all 69 images without originals/registered variants as
  metadata-only, with no recovery or replenishment planned. They retain no
  pixel-coverage claim. Local development 2B large/multiple-image timeouts stay
  as historical failures; local capacity optimization/benchmarking is no longer
  a task or a production blocker. Production will use an online model API; its
  actual integration is a separate future acceptance, not passed by these tests.
  Source: [dated image disposition](existing-content-loop-acceptance-2026-10-30.md#图片遗留问题).
- **Site Check L3 dimension folding — already delivered by #313.**
  Source commit `6b395f0b660ec1c9ddc9bb5e69368c3cfa0ecc8e` keeps the overview
  visible and places the detailed tabs inside the default-closed “More scan
  views” disclosure. The 2026-11-02 source check closes the stale IA TODO;
  [current IA and ledger](admin-ia-site-and-ask-v1.md) reflect the existing UI.
  This reconciliation makes no new runtime or installed-site acceptance claim.

- **Distinct recommendation choices and ACF task qualification — closed in
  source and recorded development acceptance, 2026-11-01.** Toolbox #357
  (`31d926d8`) deduplicates by canonical target URL while preserving placement
  conflict checks for explicit insertion. Cloud #1333 (`d3880d05`) requires
  monetary evidence for ambiguous `只需`/`仅需` promotion prefixes and retains
  useful field-development alternatives. Eval Lab's follow-up above records
  twelve saved-response replays, 59 focused tests, accepted M4 source, unchanged
  model/corpus, and exact-SHA CI. No fresh retrieval, Apply/save, natural-use
  accuracy or production release is claimed.

- **Internal-link candidate cluster and S2 URL fallback — closed 2026-10-14.**
  Candidate shaping, Toolkit delegation, graph evidence, and exact-anchor
  validation now live in `Rest_Editor_Internal_Links`; server-side URL
  normalization accepts the Toolkit artifact `target_ref.url`,
  `source_candidate_ref`, and nested `source.target_url`/`source.url` shapes
  before local published-post verification.

- **UX audit primary fixes — closed 2026-10-13 (PRs #257–#263).** Cloud
  readiness and dependency copy, Site Check default visibility, batch failure
  details and cancellation, internal-link/editor translation fixes, editor
  image-sidebar feedback, and the Dependabot/PHPStan maintenance refresh are
  merged. Browser smoke verification and the residual debt remain tracked in
  the open entries above.

- **The editor `整理` (format content) button label — closed as already
  fixed by PR #170's i18n pass.** The 2026-09-30 Open entry predated that
  pass; verified 2026-10-12 that no `整理` occurrence remains in any
  PHP/JS source (the label lives only in the zh_CN catalog, so the
  English UI renders English; `tests/run.php` already asserts the
  source-clean state). Retired from Open during the UX audit handoff
  session.

- **`plainTextFromHtml` innerHTML hardening — closed 2026-10-08 (PR
  #222).** The helper now extracts text from a detached document through
  `window.DOMParser().parseFromString(source, 'text/html')`, with a
  tag-stripping fallback for environments without DOMParser; the
  node behavior test `test:text-utils-inert-extraction` in `test:all`
  fails loudly if `innerHTML` extraction ever returns.

- **Security/performance review priority items — closed 2026-10-11 (PRs
  #242-#245, master 68ab2c4d).** Object-level `edit_post` guards on every
  post-context read; Cloud URL scheme normalization at the provider
  boundary plus JS `isHttpUrl` gates on every dynamic href; editor bundle
  post-type gating with minified release assets; and per-request
  maintenance/batching cost bounds. Record with standing rules:
  [Security And Performance Hardening Closeout 2026-10](security-performance-hardening-2026-10.md).

- **Master-history anomaly on `ec6a2a4f` (PR #238, 2026-10-09) — recorded,
  not actionable.** The squash merge of the docs-only triad PR #238 carries
  the wrong commit message ("refactor: extract the media/ALT cluster into
  Rest_Editor_Media_Alt (#238)", another concurrent session's branch message)
  after a shared-worktree publish; the merged content is correct and the
  real media/ALT split is PR #239 (`b7735c2b`). Rewriting pushed master
  history was rejected; the publishing standard now pins the squash subject
  to the PR title and requires publishing from the topic branch's own
  worktree (see
  [Pull Request Publishing Standard v1](platform/pr-publishing-standard-v1.md),
  Multi-Worktree Safety).

- **Site Knowledge status owner-matrix rows and the author/admin error
  audience split** — resolved 2026-10-07: the admin Site Knowledge status
  renderer now shows every ownership row Cloud reports (adding
  index-lifecycle, freshness-policy, diagnostics-detail, and
  embedding-execution owners) plus the freshness and diagnostics truth
  rows, pinned by a static contract so rows cannot silently drop again;
  both editor REST wrappers normalize permission failures for the acting
  audience (plain "This action needs a site administrator. Nothing was
  written." copy with the original REST denial and http status preserved
  on the error object), keeping the server-side scope boundary
  authoritative per ADR-018. Trial steps 9 and 10 cover both in the
  acceptance loop.

- **Sixteen non-default editor intents converged 2026-10-07**: the accepted
  [Editor Intent Convergence Decision](editor-intent-convergence-decision.md)
  retired the ten route-only intents from `/editor/content-support`
  (writing_support, both editor-route Zhihu aliases, article_checkup,
  title/summary suggestions, article_outline, taxonomy_tags,
  comment_reply_suggestion, discoverability) with zero family callers
  (verified across all five sibling repos), folded the local article-checkup
  prose signals into publish preflight as `local_article_checkup` plus a
  `prose_quality` review row, and removed the dead PHP branches, orphaned
  helper families, JS render paths, and their catalog entries. The editor
  allowlist is pinned to the twelve kept intents by a static contract.
  Source: [Pre-Release Hardening Closeout 2026-09-30](pre-release-hardening-closeout-2026-09-30.md).

- **Site Knowledge review UI smoke repaired and promoted into the default
  gate** — resolved 2026-10-07: the red assertion pinned four Admin_Page
  explainer phrases that an earlier admin-surface cleanup moved into the
  client-side governed-handoff renderer in `assets/admin.js`. The smoke now
  pins the current renderer copy (governed handoff section, prepared-
  locally-only and proposal-candidate-only notices, evidence-first next
  steps, explicit operator buttons), all 23 assertions pass, and
  `@smoke:site-knowledge-review-ui` joined `composer test:all` so the
  source-only smoke cannot drift red unnoticed again.
- **Live editor verification passed for the split bundle** — 2026-10-06:
  the standalone five-plugin site ran the progressive browser smoke in
  full (namespaces loaded, zero console/page errors, no-write assertions
  all green) and the internal-link batch variant passed its 18 behavioral
  assertions. The environment recipe is preserved here for repeat runs:
  `php -S` at 127.0.0.1:8090 with pretty permalinks, WP_PATH/WP_BASE_URL/
  WP_CLI_PHP/WP_DB_SOCKET env vars, and NODE_PATH+BROWSER_EXECUTABLE for
  Playwright.
- **0.4.0 shipped to WordPress.org** — SVN revision 3730454; the
  five-review-set arc is complete (media ALT, taxonomy/tag, internal-link,
  comment moderation, flagged media) alongside the Rest_Controller
  restructure, editor JS part-file split, and required static analysis
  gates.
- **`Rest_Controller::rest_route_scope()` full-coverage contract** —
  resolved 2026-10-07: `tests/run.php` now simulates runtime scope
  resolution (regex branches, literal routes, and the exact map) against a
  representative concrete path for every registered route, fails on any
  silent `cap.toolbox.admin` fallback, and requires the resolved scope to
  match `docs/route-boundary-table.json`. The first run exposed one real
  defect: the local-review route's scope-map key used the registered
  pattern (with the `(?P<artifact_id>...)` named group), which never
  matches the concrete runtime path `WP_REST_Request::get_route()`
  returns, so the route silently ran on the fallback scope; it now
  resolves through a runtime regex branch to its documented
  `cap.toolbox.workflow_suggest` scope (same `manage_options` default
  capability, corrected scope string for the host permission filter).

- **No live-site smoke against the split editor bundle** — resolved
  2026-10-06: the standalone five-plugin site above now runs the editor
  browser smokes green; the compensating `test:editor-js-undefined`
  audit gate stays as the static net.

- **Toolbox enrolled in Static Analysis Standard v1** — 2026-10-04,
  advisory-first per the promotion rule: dev dependencies, PHPStan level 5
  with WordPress stubs, PHPCS with the 8.0 floor, an advisory CI job on
  PHP 8.4, and five real first-run defects fixed in the introducing PR.
- **Roadmap had no release anchors** — resolved 2026-10-03 by the Release
  Anchors section in [roadmap.md](roadmap.md).
- **ADR number collision (two ADR-016 drafts)** — resolved 2026-10-03:
  the media backup cleanup boundary keeps
  [ADR-016](decisions/ADR-016-media-backup-cleanup-boundary.md), media
  recognition continuation was renumbered to
  [ADR-019](decisions/ADR-019-media-recognition-continuation-owner.md).
- **Twenty index-invisible documents (including ADR-015/016 and five
  platform standards)** — resolved 2026-10-03 by the documentation index
  update.
- **Weekly media fingerprint cron not named in scheduling notes** —
  resolved by PR #169 and the recurring WP-Cron exception section in the
  root `README.md`.
- **`load_plugin_textdomain` is intentionally not called**: WordPress.org
  hosting loads the bundled `languages/` catalogs for this plugin, and
  `tests/run.php` enforces that posture. The standing caveat is that a
  self-distributed (non-.org) package would need an explicit loader; no
  such distribution exists today.
