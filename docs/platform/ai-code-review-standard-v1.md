# AI Code Review Standard v1

Status: active.

## Independent Codex fallback — 2026-12-18

When the external reviewer is unavailable, the operator allows a separate Codex
conversation to review the final committed diff. This is not a waiver, a retry,
or a model ID. Never use an earlier informal check or the developer's own review.
Keep high risk classified high. This amendment cannot authorize its own adoption.

1. The independent reviewer must not have authored or edited the change. Inspect
   the complete base-to-head diff, binary changes separately, tests and relevant
   boundaries. Report scope, limits, issues and evidence in the review thread.
2. The reviewer writes a fresh private JSON record outside Git. Use
   `contract: independent_codex_review.v1`, `success: true` for a completed review,
   `developer_thread` and `reviewer_thread` (distinct lowercase UUIDs), a nonblank
   diagnostic `provider_unavailable` without secrets, `base_sha`, `head_sha`,
   `diff_sha256` from the existing snapshot function, and `review` with nonempty
   `summary` and complete `findings` (same id/priority/file/problem/fix schema).
   Do not include a provider `model`. Keep raw thread IDs out of the PR.
3. The publisher must independently check the source conversation, actual authorship,
   final SHAs and findings against the record before publishing. IDs and hashes
   check consistency, **not identity**. If the source cannot be confirmed, stop.
   In `## AI Review Triage` add exactly one standalone line
   `Independent Codex review SHA256: <lowercase SHA256 of raw record bytes>` and
   one visible fix/accept line per finding. Use plain Markdown without fenced
   code blocks for this fallback; do not hide review evidence in comments. Pass `--local-review <record.json>` as usual.
   Re-review after any change to base or head. All CI, production approvals,
   protected merge checks and the original provider lane remain in force.

## Toolbox risk-based review — 2026-12-17

Under `## Risk` write exactly one line `Review risk: ordinary` or `Review risk: high`.
Classify the full diff, not filenames. Billing, permissions, secrets, migrations,
irreversible writes, major architecture and review-gate changes are high risk;
when unsure, choose high. High risk and production require independent AI review
with `--local-review <receipt.json>`. Ordinary changes need no external call.
Any supplied receipt must pass exact-diff and finding checks. Required CI,
branch protection and operator approvals are unchanged.
This supersedes earlier mandatory-review language. The following model and
receipt rules apply when review is requested or required.

## Authorized review model amendment — 2026-12-03

The operator explicitly authorized exact `gpt-6.2-sol` for locally initiated
AI code review. The existing Qwen, DeepSeek and exact `gpt-6.1-sol` allowances
remain unchanged. Both receipt generation and verification recognize the new
exact ID; no review or CI check is relaxed. Review credentials and endpoint
configuration stay outside Git and are not product runtime settings.

## Authorized review model amendment — 2026-11-13

The operator explicitly authorized the newly configured `gpt-6.1-sol` model for
local AI review. This exact model is allowed alongside existing Qwen/DeepSeek
model ids in request generation and receipt verification. Other GPT models are
not implicitly approved. The machine configuration remains outside Git; no
credential, endpoint or product runtime change is part of this amendment.
Exact base/head/diff binding, complete findings, triage, failure receipts,
request limits and required deterministic CI checks remain mandatory. Historical
Qwen/DeepSeek-only wording below is superseded for this one authorized model;
legacy script and receipt contract names remain unchanged. Requests identify the
client as `Npcink-Local-Review/1.0` for endpoint compatibility; no credential
or machine-specific information is included in that header.

## Active policy — 2026-11-03 operator decision

The operator retired GitHub/cloud AI review because its failures and waiting
cost exceed its value (2026-10-27). On 2026-11-03 the operator selected
DeepSeek after updating the machine API key and model. **Use locally initiated
AI review with the configured Qwen or DeepSeek model.**
This section supersedes every cloud delivery/wait/retry requirement below;
the rest of this document is historical implementation and lessons.
Deterministic required CI checks remain mandatory.

Run the bounded, single-call local reviewer using the existing machine review
configuration (credentials stay outside Git):

```bash
python3 scripts/local-qwen-review.py --base origin/master --head HEAD --output /tmp/local-qwen-review.json
composer pr:publish -- --title "..." --body-file /tmp/pr.md --local-review /tmp/local-qwen-review.json
```

The provider and model come from `~/.opencodereview/config.json`; a provider
label such as `qwen-shared` does not select the model family. Request generation
and receipt verification accept Qwen and DeepSeek model ids (case-insensitive
`qwen` or `deepseek` prefix followed by letters, digits, dots, underscores or
hyphens); other or malformed models fail closed. The script path, Composer
command and `local_qwen_code_review.v1` / failure contract names retain their
legacy spelling for consumer compatibility. They record the actual model,
including `deepseek-v4.1-flash-1017`, rather than relabeling it as Qwen. This
policy change does not relax exact-diff binding, complete findings or triage.

The receipt binds base SHA, head SHA, diff hash, model and complete findings.
Keep raw receipts locally and record model/receipt hash plus one `fix:` or
`accept:` line per finding under `## AI Review Triage`. A failed, truncated,
stale or malformed response is not a passed review. Material code fixes need
a fresh review of the final committed diff. No silent truncation or automatic
provider retry; split an oversized change. Local means the review is initiated
and recorded on the developer machine; the existing configured review endpoint
may still be hosted. It does not promise on-device model inference.

The diff hash always covers the complete Git binary patch. Provider input
contains every text hunk and full Git blob identities for binary changes;
opaque base85 payloads and reverse binary patches are not model review text.
Receipts list these paths under `binary_content_not_reviewed`. Record separate
visual or format verification for those assets in the PR; a zero-finding model
receipt does not certify binary contents. The 220,000-character text budget
continues to reject oversized text changes without truncation. Newly added text
files already appear in full in the diff and do not receive a duplicate
supplementary snapshot; existing small changed files still receive that context.

When a provider response cannot satisfy the review contract, the command exits
non-zero and writes a sidecar at `<output>.failure.json` (or a numeric suffix if
that path already exists). The sidecar contains the `contract`, `success:false`,
`recorded_at`, immutable Git identity, model name, a `failure` object with safe
code/path/message and optional provider HTTP status, plus `response` metadata.
Response metadata contains retained byte count, a SHA-256 hash of at most the
first 4 KB, the hashed-byte count, and completeness flags. The hash supports
diagnostic correlation; it does not store or reconstruct the response body text.
An oversized response records only the consumed prefix and marks it incomplete.
Transport failures use a fixed error code and omit connection details. It never
stores the provider body text, headers, credentials, or a successful review
receipt. The sidecar is diagnostic evidence and cannot be passed to the
publisher as `--local-review`.

Toolbox publisher accepts `--local-review` and verifies the exact diff and PR
triage without calling the legacy cloud gate. Other repositories may use this
same local script from a Toolbox checkout. A legacy publisher may temporarily
use its explicit `--no-review-because` compatibility option with the operator
policy and local receipt identified; never wait for or rerun cloud review.
Disable the existing OpenCodeReview workflow in enrolled repositories; retain
its source as retired history until a focused cleanup removes it. No CI secret
or provider setup is required for review. Do not re-enable it automatically.

Purpose: adopt `alibaba/open-code-review` (OpenCodeReview, Apache-2.0) as the
shared advisory AI reviewer across Npcink repositories, with one machine-level
local install, a single canonical workflow template, and per-repository CI
enrollment. It complements, and never replaces, deterministic gates.

## Rollout Closeout - 2026-09-29

All enrollments landed the same day; every PR below is merged and its topic
branches (local and remote) were cleaned up.

| Repository | PRs | Delivered |
| --- | --- | --- |
| `npcink-abilities-toolkit` | #141, #142, #146 | workflow, AGENTS.md gate, first closed-loop defect fix |
| `npcink-workflow-toolbox` | #151, #152 | this standard + template, AGENTS.md gate |
| `npcink-governance-core` | #83 | workflow + AGENTS.md gate |
| `npcink-ai-client-adapter` | #43 | workflow + AGENTS.md gate |
| `npcink-cloud-addon` | #189 | workflow + AGENTS.md gate |
| `npcink-ai-cloud` | #1049 | workflow + AGENTS.md gate |
| `npcink-eval-lab` | #80 | workflow (default branch `main`) |
| `npcink-device-inventory` | #6 | workflow |

First real-world catch and closed loop: the CI reviewer flagged on
`npcink-abilities-toolkit` #143 that a countable admin string used `__()`
with `%d` and no plural forms — a WordPress.org translation-readiness defect
outside the reach of PHPStan, `test:all`, and `check:wporg`. Because that PR
was already in auto-merge, the finding landed after merge; the pre-publish
local gate added the same day exists to catch this class earlier. The defect
was fixed in #146, which also added the missing zh_CN `Plural-Forms:
nplurals=1` header — `msgfmt --check-header` then surfaced and removed a
pre-existing invalid `msgstr[1]` on an older plural entry. The fix branch
re-ran the local gate and reviewed clean with the reviewer explicitly
verifying `msgid_plural` coverage. Cost observed: a 3-file/14-line review
used ~51K tokens in 77 seconds, versus ~1.43M tokens (91% cached) and 8.5
minutes for a two-file feature-sized diff.

Operational lessons recorded for future rollouts:

- Advisory review plus immediate auto-merge means CI comments can arrive after
  merge. The pre-publish local gate is the mitigation; do not make the LLM
  review a required check to "fix" this.
- The default 300s provider timeout is too tight for long agentic rounds on
  GLM-5.3; `providers.<name>.timeout_sec = 600` resolved intermittent
  `context deadline exceeded` failures.
- github.com git-over-HTTPS failed intermittently all day while
  `api.github.com` stayed reachable. The publisher's built-in retry plus
  patience loops (25-45s pauses, up to ~10 attempts) always recovered;
  SSH-remote repositories were unaffected.
- Repositories differ in GitHub's auto-delete-head-branch setting; verify
  remote branch state after merge instead of assuming either behavior.
- With parallel AI sessions active, all enrollment work was done in
  throwaway `/tmp` worktrees off freshly fetched `origin/<default>`; shared
  main worktrees were never switched. Watch for the default branch name
  (`main` on `npcink-eval-lab`).
- `pnpm run pr:publish` refuses in a worktree without `node_modules`; invoke
  the same `scripts/publish-pr.sh` directly there.

Deliberately deferred: Gitee-hosted repositories (GitHub Actions cannot run;
the machine-level CLI still serves them), lower-activity GitHub repositories
(`npcink-ad`, `npcink-pay-refund`, `npcink-site-toolbox`, and similar), and
the OCR-versus-triad comparison pilot in Layer 3 (the triad evidence lane
itself is defined since the 2026-10-09 record below).

## Verification Record - 2026-09-29

Local machine verification completed before this standard was written:

- CLI installed globally (`npm install -g @alibaba-group/open-code-review`),
  version `v1.12.10` (579b931), darwin/arm64.
- Prerequisites confirmed: node v22.22.3, git 2.54.0 (tool requires git >= 2.41).
- Delegation-mode mechanics verified keylessly against
  `npcink-abilities-toolkit`:
  - `ocr delegate preview` on the docs-only PR #135 range correctly excluded
    all three Markdown files (`unsupported_ext`, 0 reviewable).
  - `ocr delegate preview` on the code PR #134 range selected the two changed
    PHP files, and `ocr delegate rule` resolved a PHP ruleset that explicitly
    defers to PHPStan/PHPCS-enforced findings.
- Model-backed trial completed 2026-09-29 on the operator-configured
  `z-ai-coding` provider (`glm-5.3`, BigModel coding endpoint); `ocr llm test`
  passed including the tool-call round trip.
- Precision check: `ocr review` on the merged, CI-clean PR #134 range
  (2 PHP files, 113 changed lines) produced 0 comments after ~50 tool calls,
  in 8m32s, ~1.43M input tokens (~91% cache reads). No false positives.
- Recall check: a local-only throwaway branch with one probe file planting
  five WordPress defect classes (wrong capability, loose-`==` guard bypass,
  unvalidated request key with PHP 8.1 deprecation, dead try/catch that
  conflated DB failure with an empty result, unparameterized SQL, unescaped
  admin echo) was reviewed and the tool reported: the per-ID
  `current_user_can( 'delete_post', ... )` capability correction, a
  high-severity loose-comparison guard-bypass explanation, the missing-key /
  PHP 8.1 finding, and the dead try/catch finding whose suggested fix embeds
  `$wpdb->prepare` (covering the SQL-injection plant). The unescaped-echo
  finding is inconclusive: the round-2 request for that file failed with
  `context deadline exceeded` under the then-default 300s timeout.
- Tuning applied after the trial: `providers.z-ai-coding.timeout_sec = 600`
  to absorb long agentic rounds. Per-review cost on the coding plan is
  roughly 1.4M input tokens (mostly cached) and 8-10 minutes wall clock, so
  CI rollout keeps PR-event-only triggering and the docs-only auto-skip.

## Template Update - 2026-10-04

Incident: on `npcink-abilities-toolkit` PR #185 the OpenCodeReview run failed
provider-side and the failure was silent - no comments reached the pull
request, the workflow is advisory and never required, and the pull request
merged with no AI review delivered at all. The gap was only noticed during a
2026-10-04 usage audit. The run artifact (`ocr-review-result-*`) recorded
`status: failed`, `comments: 0`, and "all 3 file review(s) failed - check
your LLM configuration and API key": nothing was computed and lost, the LLM
calls themselves failed. Runs before and after the same window succeeded, so
the failure class is transient provider error, not configuration drift.

Template changes in this update (enrolled repositories re-sync their
`.github/workflows/ocr-review.yml` copies from the template):

- A failure-notification step (`if: failure()`) now posts one marker comment
  on the pull request when the review run fails, stating that no AI review
  was delivered and how to retry. Bot comments cannot re-trigger the
  workflow, so the step cannot loop.
- The runner is pinned to `ubuntu-24.04` ahead of the 2026-10-19
  `ubuntu-latest` -> Ubuntu 26 migration (actions/runner-images#14748);
  bump deliberately after revalidating the review action there.

Also recorded: the `actions/upload-artifact` Node.js 20 deprecation warning
comes from inside `alibaba/open-code-review@v1.12.10` and is not fixable in
this template; bump the action pin when upstream ships the fix.

Follow-up (same day): the pilot re-sync pull request
(`npcink-abilities-toolkit` #188) was itself reviewed by OpenCodeReview,
which caught that posting the marker comment requires `issues: write` —
the template originally granted only `pull-requests: write`, so the
notification step itself would have failed with 403 exactly when needed.
The template now grants `issues: write` and updates a single tagged marker
comment per pull request instead of adding one comment per failed attempt.

## Sync And Revalidation Round - 2026-10-04

Enrolled-copy re-sync to the updated template (same-day round):

| Repository | Pull request | Status |
| --- | --- | --- |
| `npcink-abilities-toolkit` | #188 | merged |
| `npcink-governance-core` | #86 | merged |
| `npcink-ai-client-adapter` | #65 | merged |
| `npcink-cloud-addon` | #210 | merged |
| `npcink-eval-lab` | #102 | merged |
| `npcink-ai-cloud` | #1060 | merged 2026-10-05; the master `backend-targeted (contract-3)` red was superseded by the aggregate `backend` gate design - resolved with #1078 (adjudicated 2026-10-09, see the 2026-10-08 round row) |
| `npcink-device-inventory` | #7 | open: `npm audit --audit-level=high` turned red on the unchanged dependency tree after a new advisory (green at enrollment #6 on 2026-09-29; diagnosis in the pull request) |

Every delivered review round was triaged - fixed, or declined with the
rationale recorded in the thread. Declines that will recur on future
rounds, recorded once here so they can be cited:

- **Workflow-level `issues: write` (least privilege).** GitHub Actions has
  no per-step permissions; splitting the notification steps into their own
  job is the only complete fix and was declined as doubling the workflow
  surface for a marginal delta: the pinned action already holds
  `pull-requests: write`, which by itself allows posting pull-request
  review comments. Declined on `npcink-governance-core` #86; the same
  finding recurred on `npcink-ai-client-adapter` #65,
  `npcink-cloud-addon` #210, and the pilot canary #189 and was declined
  there. The split-job hardening remains a valid future option.
- **Marker on `cancelled()` runs.** A cancelled run is always superseded
  by a newer run in the same per-PR concurrency group, which either
  delivers the review or posts the marker itself. Declined on the pilot
  #188 (round 3) and `npcink-cloud-addon` #210.
- **Hardcoded `github-actions[bot]` match.** The template posts with the
  default GITHUB_TOKEN, so the identity is fixed by construction;
  relaxing the match to any Bot would let other bots' echoes of the
  marker string be selected. Declined on `npcink-cloud-addon` #210.
- **Canary round nits** (concurrency group, docs-only preflight,
  `pr_number`-versus-refs precedence): declined on the pilot #190 with
  per-finding rationale in the threads.

Action pin style: the review action receives the LLM auth token, and the
tag pin was flagged twice in this round (`npcink-ai-client-adapter` #65,
low; pilot canary #189, high). Decision: the template adopts the
commit-SHA pin (`v1.12.10` resolves to tag object `b465046`, commit
`579b931` — matching this standard's verification record) together with
the next template revision, which is the planned runner-image bump; the
pilot's runner canary already pins the SHA and proves it works. Enrolled
copies move to the SHA pin in the same re-sync.

Ubuntu 26.04 revalidation (evidence, not projection): the `ubuntu-26.04`
label is selectable as of 2026-10-04 (GA image `20260927.149`,
Ubuntu 26.04.1 LTS; runner-images#14748 schedules the `ubuntu-latest`
flip for 2026-10-19 through 2026-11-19). Pilot canary runs
`37206797217` and `37222950038` show the SHA-pinned action downloading
and executing end-to-end on that image, including the
`workflow_dispatch` pr-number requirement, the range resolver, and the
review engine's zero-selection path (`files_reviewed: 0`, 0 tokens); the
second run failed only at its comment-upsert step for want of
`issues: write` in the canary itself (fixed by pilot #191). The canary
workflow (`.github/workflows/ocr-runner-canary.yml` in the pilot,
merged via #189/#190) is the standing tool for revalidating any runner
image before the template's `runs-on` pin is bumped: dispatch it with
the number of a freshly merged docs-only pull request.

## Template Update - 2026-10-05

Adopted per the recorded plan, one revision after 2026-10-04: the
template's runner pin moves from `ubuntu-24.04` to `ubuntu-26.04`
(closed green by pilot canary run `37258146682`), and the action pin
moves from the `v1.12.10` tag to its exact commit
`579b9319151aa734f2d25df6e59efa59eec5a577` (tag object `b465046`),
closing the supply-chain finding raised twice on 2026-10-04. Enrolled
repositories re-sync their `.github/workflows/ocr-review.yml` copies
the same day. Future action bumps record the new tag-to-commit pair in
the template comment and re-run the runner canary when the image
changes.

## Template Update - 2026-10-06

Two gaps closed after the 2026-10-05 usage audit on
`npcink-ai-client-adapter` found pull requests merged with no review
delivered (#66, #71) and delivered findings left untriaged (#74's five
findings, including a still-unaddressed `tee /dev/stderr` portability
flag):

- In-workflow retry. A transient run failure cost the whole round: run
  `37268559643` (PR #71) died in 12s on git transport (exit 128), the
  failure marker posted correctly, and the pull request still merged
  unreviewed with no recorded exception. The template now runs the
  review action up to three times per run: attempts 1-2
  continue-on-error with 45s/90s pauses, attempt 3 is allowed to fail
  the job so the failure-marker step still fires. GitHub Actions has no
  native step retry and no YAML anchors, so the duplicated steps are
  deliberate.
- Publisher delivery + triage gate. `npcink-ai-client-adapter`'s
  `scripts/publish-pr.sh` now calls `scripts/verify-ai-review.sh` after
  creating (or reusing) the pull request and before requesting squash
  auto-merge, mechanizing this standard's delivery-confirmation and
  triage rules on the exact head SHA. The gate waits for the successful
  `pull_request_target` review run and re-runs that same run once on
  failure (comment-triggered rounds cannot be correlated to a head by
  `head_sha`, so the run-id-preserving re-run is the machine retry).
  Every inline finding of the delivered attempt must then have one line
  in the pull request body's `## AI Review Triage` section:
  `<finding-id> fix: <what changed>` or
  `<finding-id> accept: <reason>`. The only path past an undelivered
  review is `--no-review-because "<reason>"`, which the gate appends to
  the PR body. Requesting auto-merge after delivery also removes the
  earlier "comments arrive after the merge" hazard that motivated the
  pre-publish local pass; see the cadence note below. Other enrolled
  repositories adopt the same publisher pattern at their own pace; until
  then their AGENTS.md local-gate wording stands.

## Platform Sync Round - 2026-10-08

The re-port and template re-sync promised above landed, plus an
unplanned review loop on the re-ported scripts:

| Repository | Pull request | Status |
| --- | --- | --- |
| `npcink-ai-client-adapter` | #90 | re-port + three delivered review rounds (6, 4, and 3 findings; every finding fixed or accepted with a recorded triage line) |
| `npcink-workflow-toolbox` | #213, #214 | composer process-timeout 900s; the same review-loop fixes as the canonical copy |
| `npcink-abilities-toolkit` | #211 | merged |
| `npcink-governance-core` | #93 | merged |
| `npcink-cloud-addon` | #242 | merged |
| `npcink-eval-lab` | #104 | merged (copy also moved to `ubuntu-26.04` from the lagged `ubuntu-latest`) |
| `npcink-device-inventory` | #11 | open: pre-existing `npm audit --audit-level=high` red in the `ele-rs` desktop tree (unchanged dependencies, documented since 2026-10-04); diagnosis on the pull request |
| `npcink-ai-cloud` | #1078 | merged 2026-10-08; adjudicated 2026-10-09: ci.yml now carries an aggregate `backend` job (`if: always()`, gating on classification) that reports on PR events and satisfies the protection rule's literal check name - verified green on #1090/#1091. The aggregate design is the standing answer; no further owner action required |

Hardening deltas from the re-port review loop (both gated copies now
carry them): the disarm state read captures stdout separately so a
failed read preserves the unknown sentinel (an assignment substitution
overwrote it), retries four times with growing delay, fails closed on
unreadable state for production bases, and fails outright when an armed
merge cannot be disabled; every `ocr-summary-run` tag in the rolling
summary must match the pinned run-attempt; heading checks use the
pr-body-contract word-boundary form (anchoring at the heading start
would reject the family's own "## Toolbox Boundary" templates); the
triage-section closing heading tolerates leading whitespace; the jq
guard genuinely precedes the `--self-test` dispatch; the rerun flag
uses a bash-3.2-safe guarded array; the observed `ocr-summary-run`
producer version is recorded with the pinned-action contract notes.

Operational notes: github.com HTTPS was down for the whole round, so
every push went through the Git Data API replay path (the playbook
addendum's composition); the fallback publisher used for the round
respects the gate's exit contract (disarms instead of arming auto-merge
past a failed gate); API brownouts (HTTP 500 on pulls PATCH) recovered
within minutes on both occurrences.

## Enrollment And Publisher Gate - 2026-10-07

`npcink-workflow-toolbox` (this repository) enrolled in Layer 2 and adopted
the publisher delivery + triage gate, the second repository after the pilot
`npcink-ai-client-adapter`:

- `.github/workflows/ocr-review.yml` copied verbatim from the canonical
  template (ubuntu-26.04, commit-SHA action pin, in-run triple retry,
  failure marker, `issues: write`).
- `scripts/verify-ai-review.sh` ported verbatim from
  `npcink-ai-client-adapter`; its producer-contract self-test joined
  `composer test:all` as `test:ai-review-gate`.
- `scripts/publish-pr.sh` now invokes the gate after pull-request creation
  and before requesting squash auto-merge, adds `--no-review-because`, and
  reuses an open pull request for the same branch instead of failing (the
  triage loop re-runs the publisher after fixes or body edits). The
  `publisher_sha256` in `pr-publishing-repositories.json` was regenerated
  for that change, and the PR template gained the `## AI Review Triage`
  section.
- The 2026-09-29 rollout delivered this standard and template here with the
  AGENTS.md local gate only; from 2026-10-07 the delivery-confirmation rule
  is mechanized at this repository's publisher too.

The enrollment pull request itself merges under `--no-review-because`:
`pull_request_target` executes the workflow file from the base branch,
where it does not exist yet, so no CI round can register for its own
enabling PR. The compensating local pre-publish review round covered it,
and the first ordinary pull request after the merge runs the full CI loop.

Two local rounds raised 23 findings on the new scripts; the load-bearing
ones were fixed in the same PR and the fixes are deltas against the
`npcink-ai-client-adapter` originals, which should re-port them:

- the publisher's open-PR reuse is scoped to the requested `--base`
  (one head can feed open PRs to different bases);
- the publisher disarms a previously armed auto-merge BEFORE the gate
  waits (a stale armed merge could otherwise merge the newer, untriaged
  head during the gate's polling, since GitHub keeps auto-merge enabled
  across head pushes, `--match-head-commit` is only checked at request
  time, and the review workflow is advisory and never a required check);
  the disarm is state-aware (`gh pr view --json autoMergeRequest`), retries
  once, and reports an undisableable armed merge loudly;
- the reuse path re-validates the four shared headings (and the
  production approval line) against the live pull request body, which can
  drift from the local `--body-file` between runs;
- the gate's summary reconciliation now fails closed when the rolling
  summary's `ocr-summary-run:` tag names a run other than the pinned one
  (an interleaved comment-triggered round edited it); an absent tag stays
  allowed because the observed skipped shape ships without one;
- the gate's completion budget is 50 minutes (150 x 20s), past the
  45-minute workflow timeout plus queue time;
- a cancelled review run is re-run in full (`gh run rerun` without
  `--failed`), because a cancelled run has no failed jobs to select;
- `--head-sha` accepts 40- or 64-character shas (SHA-256 object format);
- the jq dependency guard sits above the `--self-test` dispatch, and the
  exception-recording PR-body reads fail with the auditable message
  instead of a raw `set -e` abort;
- the self-test pins the gate-owned string surfaces too (28 assertions):
  the triage slice is scoped to its section, and the exception writer is
  idempotent, inserts under the existing header, and appends a new
  section.

The template's `timeout-minutes` also rose from 30 to 45 the same day: the
in-run triple retry can legitimately need ~33 minutes, and a timeout-killed
job ends cancelled, which skips the `if: failure()` marker step. The other
enrolled repositories re-sync their `.github/workflows/ocr-review.yml`
copies to the updated template at their own pace (their 30-minute copies
keep today's behavior until then).

The [PR publishing standard](pr-publishing-standard-v1.md) was updated the
same day: the publisher's pre-push checklist now records the open-PR reuse
behavior and the gate wait before the auto-merge request.

## Effectiveness Metrics - 2026-10-07

The deferred work from the pilot's hardening closeout ("OCR zero-findings
summary comment and the three monthly OCR metrics") resolved differently
than expected for its first half: the action already posts a sticky
`<!-- ocr-summary -->` conversation comment on every finished round,
including zero-findings completions ("Review complete: 0 finding(s)
across N selected item(s)") and selection skips ("Review skipped: no
items were selected" on docs-only diffs). No template change is needed
for zero-findings visibility - the summary comment is the mechanical
delivery signal in all finished outcomes, next to the
`<!-- ocr-review-failed -->` marker for failed runs.

On that basis this standard now carries a light monthly effectiveness
record: three numbers per enrolled repository, collected by hand, no
dashboard. Delivery rate (merged pull requests with at least one
delivered round over all merged pull requests), findings by severity
(delivered inline findings grouped by badge category and severity), and
the triage ratio ("Fixed in <sha>" versus "Declined" maintainer replies).
The numbers, the collection recipe, and the pilot baseline live in
[`ai-code-review-metrics.md`](ai-code-review-metrics.md); headline of the
pilot baseline (npcink-abilities-toolkit, pull requests #141-#210,
2026-09-29 through 2026-10-07): 65/68 delivered (96%; all three gaps
accounted for by record), 146 inline findings, 52 fixes against
9 declines.

## Eval-lab Triad Layer - 2026-10-09

Layer 3 moved from "deliberately deferred" to a defined optional
pre-publish evidence lane for large Toolbox pull requests (see Layer 3
above). Configuration validated end to end, in three steps:

- Initial single-lane validation: dry-run through the
  `eval:project:review:triad` composer wrapper; the operator MQZJ key
  then served exactly one upstream model (`gpt-5.5`, gateway-routed to
  a deepseek-family reasoning upstream), and the reasoning-budget
  failure mode was found and fixed (`npcink-eval-lab` #105:
  `max_tokens` override after reproduction showed
  `completion_tokens=3000`, all reasoning, empty content). The first
  provider-backed round on the onboarding-tour HEAD (`a47f4580`)
  delivered six advisory findings, recorded as post-merge evidence.
- Same-day consolidation onto one Qianwen compatible-mode key serving
  three families (`npcink-eval-lab` #106-#109): `glm-5.3`,
  `deepseek-v4.1-flash`, and `qwen3.8-max` all validated on JSON-mode
  probes; the full trio on toolbox HEAD at `max_tokens=16000`
  delivered complete reviews from all three families (8 findings
  each). glm-5.3 alone consumed ~12000 completion tokens on hidden
  reasoning before emitting JSON, so its per-profile default is 16000;
  the curl timeout rose 120s to 300s for the heavier reasoners; the
  gpt55/grok43/MQZJ lanes keep their profiles but currently hold no
  local credentials.

## Scope

This standard covers the same repositories as the PR publishing standard
(`npcink-abilities-toolkit`, `npcink-governance-core`,
`npcink-ai-client-adapter`, `npcink-workflow-toolbox`, `npcink-cloud-addon`,
`npcink-ai-cloud`). Repositories enroll one at a time; `npcink-abilities-toolkit`
is the pilot and enrolled first on 2026-09-29 after the operator confirmed the
model-backed trial. Independent repositories adopt it only after their own
review.

## Deployment Layers

### Layer 1 - Local CLI (one machine-level install, all repositories)

```bash
npm install -g @alibaba-group/open-code-review
ocr config provider   # interactive; operator types the API key
ocr config model      # interactive; includes a connectivity test
```

- The npm global prefix on the maintainer machine is `~/.hermes/node`; its
  `bin/ocr` is symlinked into `~/.local/bin`, matching how `npm` itself is
  already linked there.
- Configuration may instead be driven purely by environment variables
  (`OCR_LLM_URL`, `OCR_LLM_TOKEN`, `OCR_LLM_MODEL`, `OCR_USE_ANTHROPIC`) or
  non-interactively via `ocr config set`, for example a custom OpenAI-compatible
  provider with `custom_providers.<name>.url` and `.protocol openai`.
- Keys live in the tool's machine-level config or the operator's environment,
  never in any repository, prompt, or generated artifact.

### Layer 2 - Per-repository GitHub Action

The canonical workflow template is
[`ai-code-review-workflow.yml`](ai-code-review-workflow.yml) next to this
document. Enrolling a repository means:

1. Copy the template to `.github/workflows/ocr-review.yml` on a topic branch.
2. Add repository secrets `OCR_LLM_URL` and `OCR_LLM_AUTH_TOKEN` (operator
   types them into GitHub; the account is a personal user, so there are no
   organization-level secrets).
3. Add repository variables `OCR_LLM_MODEL` and `OCR_LLM_USE_ANTHROPIC`
   (OpenAI-compatible providers such as GLM use `false`).
4. Merge only after the secrets exist, so the first real PR run succeeds.

The template pins `alibaba/open-code-review@375f64cd6f67a48a135da83cfcf59c52669a09cb`
for `v1.13.3`; annotated tag object
`dd925205e108304bd4dd6cc0f8e8b7cf8dee77ea` peels to that commit.
Bump the pin deliberately, recording the new tag-to-commit pair, the same
way any other CI dependency is bumped.

The Action source pin does not pin the installed CLI. The template and
Toolbox workflow explicitly set `ocr_version: '1.14.4'` for every retry
attempt instead of accepting the Action's `latest` default. Update the Action
SHA and the CLI version deliberately and independently; keep all attempts on
the same CLI version. Existing repository copies are unchanged until synced.
The v1.13.0 and v1.13.3 Action definitions are byte-identical; updating the
source pin does not prove a fix for the observed CLI HTTP 400 failures or
restore advisory review delivery.

### Local-first configuration and CI mirror - 2026-10-13

The maintainer's local OpenCodeReview configuration is the source of truth for
local review. Use the Toolbox wrappers from the repository root:

```bash
composer ocr:config-check
composer ocr:local
```

`ocr:local` reads the active provider and model from
`~/.opencodereview/config.json` (or `OCR_CONFIG_PATH`) and runs a bounded
`origin/master..HEAD` review. It never prints provider keys. The local review
is an early signal; it does not replace the exact-head GitHub delivery gate in
the publisher.

GitHub Actions cannot read the maintainer's filesystem, so `OCR_LLM_MODEL`,
`OCR_LLM_USE_ANTHROPIC`, `OCR_LLM_URL`, and `OCR_LLM_AUTH_TOKEN` remain a
separate CI mirror. `ocr:config-check` compares the non-secret model/flag
metadata and reports the two secret names and update timestamps without
reading or printing their values. After a local credential or endpoint
rotation, synchronize the GitHub secrets explicitly and rerun the check.

This arrangement intentionally does not introduce a self-hosted runner or a
new provider-secret store. A GitHub Runner network failure still blocks the
publisher until CI connectivity is restored or a documented review exception
is recorded.

Operational evidence on 2026-10-14: the local preview selected four source
files successfully, but the Qwen review group and per-file fallbacks all
timed out after 13m43s with zero provider tokens and zero findings. The result
was retained under `/tmp` for diagnosis; this does not count as a delivered
review and does not change the CI gate.

### Layer 3 - Eval-lab triad pre-publish evidence (optional)

Large Toolbox pull requests - cluster splits, multi-module refactors,
release trains, or any diff the operator judges high-risk - may run the
`npcink-eval-lab` project-review triad as an optional second-opinion
evidence pass before `composer pr:publish`. The standing configuration
(since npcink-eval-lab #109) is one Qianwen compatible-mode key serving
three model families:

```bash
cd ~/gitee/npcink-eval-lab
COMPOSER_PROCESS_TIMEOUT=900 \
PROJECT_REVIEW_PROJECT=../npcink-workflow-toolbox \
PROJECT_REVIEW_MODE=head \
PROJECT_REVIEW_PROFILES=glm,deepseek,qwen \
PROJECT_REVIEW_MAX_TOKENS=16000 \
composer eval:project:review:triad
```

- `mode=head` reviews the HEAD commit patch; `mode=working_diff`
  reviews uncommitted work before staging. Profiles and budgets follow
  the eval-lab env contract (`.env.evaluation.local`, operator-typed
  keys only). Three sequential reasoning rounds exceed composer's
  default 300s process timeout, hence the `COMPOSER_PROCESS_TIMEOUT`
  prefix (or invoke the PHP script directly); the validated budget is
  16000 (glm-5.3 alone reasons ~12000 tokens before emitting JSON -
  see the 2026-10-09 record below).
- The triad is evidence, never a gate: it must not block publish and
  does not replace or weaken the OpenCodeReview delivery + triage gate
  at the publisher. Read its findings as a second opinion; when they
  inform a change, record the outcome in the pull request body the same
  way local `ocr review` findings are handled.
- Output stays local to the eval-lab checkout
  (`project-review/generated/project-boundary-review-triad.{json,md}`).
  Never paste provider keys or raw provider payloads into a pull
  request.

## Rules

- Advisory only. OpenCodeReview must never be added to a repository's
  required checks; required CI plus conversation resolution remain the merge
  gates. AI review comments are inputs to the operator's judgement, not
  blockers.
- No gate replacement. `composer test:all`, `phpstan`, `check:boundary`,
  `check:wporg`, release verification, and eval-lab evidence flows keep their
  existing authority. OpenCodeReview adds a second opinion on diffs; it does
  not certify contracts, boundaries, or release safety.
- Key discipline. Provider keys are typed by the operator only, per repository
  in GitHub secrets, and never copied into repositories, docs, eval artifacts,
  or PR bodies.
- Cost control. Reviews run on PR events and manual `/open-code-review`
  comments by MEMBER/OWNER/COLLABORATOR users only (built into the template).
  Docs-only diffs produce no LLM calls because unsupported extensions are
  excluded during file selection.
- No runtime ownership. OpenCodeReview is an external reviewer. Enrolling it
  grants no workflow runtime, scheduling, approval, audit, prompt, or provider
  routing authority to any Npcink repository, and does not create a second
  registry of any kind.
- Delivery confirmation. Advisory means a failed run blocks nothing, and a
  silent failure equals no review at all. Every merged pull request must have
  had at least one delivered review round (posted review comments, not merely
  a green or missing check). A finished round always leaves the sticky
  `<!-- ocr-summary -->` bot comment - on findings, zero-findings, and
  selection-skip rounds alike - so that comment is the mechanical delivery
  signal (see Effectiveness Metrics - 2026-10-07). A failed run leaves the
  `<!-- ocr-review-failed -->` marker comment; retry with
  a `/open-code-review` comment or record in the pull request why the change
  merges unreviewed. On `npcink-ai-client-adapter` (since 2026-10-06) and
  `npcink-workflow-toolbox` (since 2026-10-07) this rule is mechanized at
  the publisher (see Template Update - 2026-10-06 and Enrollment And
  Publisher Gate - 2026-10-07).
- Effectiveness metrics. Monthly, per enrolled repository: collect the
  delivery rate, findings by severity, and the fix/decline triage ratio
  with the recipe in [`ai-code-review-metrics.md`](ai-code-review-metrics.md)
  and append a dated record there. Three numbers, collected by hand - no
  dashboard, no automation - so "is it worth it" stays answerable from
  evidence instead of anecdote.
- Rollback. Remove the repository's workflow file and delete its secrets; the
  local CLI is independent (`npm uninstall -g @alibaba-group/open-code-review`).

## Local Usage Cheat Sheet

Run from any repository root after Layer 1:

```bash
ocr review                                  # uncommitted workspace changes
ocr review --from origin/master --to HEAD   # whole branch vs master
ocr review --commit <sha>                   # one commit
ocr scan                                    # whole-file audit, diff-free
ocr scan --path <dir>                       # one subtree
ocr review --format json --output result.json
ocr session list                            # resume long reviews with --resume
```

Cadence for solo AI-assisted development: on repositories with the
publisher delivery + triage gate (`npcink-ai-client-adapter` since
2026-10-06, `npcink-workflow-toolbox` since 2026-10-07), the mandated
check happens at `composer pr:publish` - the publisher waits for the
delivered review and verified triage before requesting auto-merge, so no
separate local pass is required. A local `ocr review --from origin/master
--to HEAD` round before opening the pull request remains optional extra
signal there, `ocr review` on uncommitted work stays useful before
staging, and repositories without the publisher gate keep the pre-publish
local pass mandated in their AGENTS.md.
