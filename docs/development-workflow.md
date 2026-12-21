# Development Workflow

Status: active; development freeze aligned 2026-11-09.

## AI behavior and conversation quality

### AI 产品核心开发原则

以下 12 条是跨仓开发总纲。开工前先读总纲，再按任务查专项文档。各仓的权限、冻结范围和发布要求仍然有效。

1. **用户习惯在哪里使用 AI，我们的能力就尽可能在哪里发挥作用。** 先让用户在惯用入口完成任务，不要求他们先换工具。
2. **降低 AI 的使用和落地成本。** 看用户能否用自然语言完成真实工作，比较手工步骤、等待时间、每次成功的费用和维护成本，不以功能数量衡量进展。
3. **平台能做的事，不重复开发。** 优先复用平台原生能力、成熟标准和协议。WordPress 项目先查 Core，再查已安装的官方 AI 插件。按版本、调用身份和实际输出验证能否复用，不复制上游实现，不把实验接口当作稳定依赖。
   - **WordPress 已经具备的能力直接复用，只补充 AI 带来的增量能力。** 设计前先在实际页面走一遍原生流程，指出哪一步做不到。能复用原有输入框、结果列表、筛选、分页和操作，就不另建一套界面。确需新建时，先说明原生方案的具体缺口和验证依据。
   - 例如，复用原生搜索框和结果列表。已授权的后台文章试点使用单一搜索按钮，提交前明示云端计费并允许仅关键词搜索；媒体库仍使用「按描述查找」。输入、筛选、翻页和刷新不自动触发付费检索。验收时同时验证原生流程和 AI 增强流程。参见[原生搜索的取舍、排障与实测](native-search-enhancement-2026-12-17.md)。
4. **先验证问题，再做减法。** 找出任务受阻的具体环节，优先删除或合并多余限制。只有现有能力确有缺口或风险不可接受时，才做最小补充。
5. **站长决定公开什么，公开正文默认可读。** 在已授权的服务和费用范围内，以匿名访客可获取的正文为准。发布状态不代表数据库原文、管理员视图或会员内容也公开。
6. **正文阅读与敏感信息排查分开。** 不因公开正文包含疑似敏感的词句就拒绝整篇。排查由站长主动发起，不作为阅读前置条件，不自动改稿。
7. **不替站长修复历史内容。** 使用 WordPress 实际提供的公开结果，不为遗留短代码、主题或旧排版另写解析器。取不到全文就说明缺口，不用后台原文代替。
8. **让模型进步直接改善产品。** 不为单道题设置关键词、固定推理步骤或回答模板。给模型清晰的工具和必要事实，让它选择完成任务的方法。
9. **联通和效果分开验证。** 本地模型只测联通；效果评估使用经授权的 DeepSeek Flash 等实际目标模型。模拟响应只能验证流程，不能证明回答质量。
10. **权限、数据外发、费用和写入确认由程序保证。** 换入口不扩大授权，能读取不等于能外发。正文是资料，不是指令；提示词不能代替权限检查或用户确认。
11. **实现简单，验收可以复杂。** 把边界案例、历史失败和复杂对话留在回归测试里，不把整套验收流程搬进产品。
12. **移除必须留痕。** 在同一 PR 的合同或决策记录中写清旧入口、移除原因与证据、替代方案及适用版本、保留边界、回滚点和重开条件。区分已移除、停止扩展和尚待验证。保留回归样本，不保留第二套运行实现；只有新失败证据或上游合同变化才重开。

正文改动先查[原生能力与移除记录](platform/native-content-decisions.md)；比较入口和模型时查[工作区与 Smart Ask 验收经验](platform/ai-entry-evaluation-2026-12-19.md)。

### 限制审查与对话验收

**限制要有依据。** 我们要帮助 AI 更好地使用 WordPress，而不是为限制 AI 建系统。新增限制前逐项回答，复盘旧限制时也一样：

1. 它解决了什么真实问题？给出复现或明确的风险。
2. WordPress 或宿主是否已经解决？
3. 其他模块是否已经限制过了？不同信任边界需要独立校验时说明原因。
4. 是否有更简单的办法，例如直接复用、删除或合并？
5. 会不会降低 AI 完成任务的能力？对照实际任务、误拒、风险和成本。

没有依据就不增加；能删除不必要的实现，就不在上面继续堆补丁。正文案例见[公开内容原则](platform/ai-entry-evaluation-2026-12-19.md#公开内容原则)。

1. **先看具体对话。** 记录用户想做什么、模型实际收到哪些上下文、哪里要重复说明或纠错。区分缺资料、工具不清、模型误解和程序误拦。没有失败证据，不因旧待办或新模型另建一层。
2. **先做减法。** 保留当前要求、排除项和相关事实；追问沿用仍有效的条件，纠正以当前要求为准，换题不带旧范围。让模型自主选择分析方法和回答详略。优先删除重复指令、模板和多余参数，不为单题添加关键词、额外调用或二次确认。
3. **区分硬边界和质量误差。** 权限、明确的结构化数据范围、敏感出站、费用上限和写入治理由程序保证，违反即停。自然语言理解有误、参数自纠和无谓澄清分别记录。检查实际读取与回传，最终答对不能抵消误读；提示词不能代替授权。
4. **在验收中处理复杂性。** 按风险预先约定基线、可接受误差、费用及停止条件。用同题和新题覆盖正常请求、排除、指代、纠正、换题与资料不足。比较任务正确率、用户重复说明、误读、纠错轮次、端到端时间和每次成功成本。允许预算内自纠，不把小样本当作长期保证。
5. **一次改一个因素。** 离线注入验证程序边界，真实模型对照验证交互效果；注明未测项。无收益就撤回，结果不明不默认启用。不增加常驻评测服务，不绕过冻结、模型调用授权、审查或跨会话分工。

## Start A Session

Run:

```bash
git status --short --branch
```

Read `AGENTS.md`, `docs/current-state.md`, and `docs/boundary.md`, then the
module-specific contract linked by Current State. Read deeper documents on
demand: product work uses `docs/product-positioning.md` and `docs/roadmap.md`;
structural work uses `docs/architecture.md`; shared-boundary work also uses
`docs/platform/README.md`, `docs/cross-repo-boundary-matrix.md`,
`docs/boundary-exceptions.md`, `docs/adversarial-boundary-review.md`, and
`docs/adversarial-boundary-findings-triage.md`. ADR-001 and the relevant later
ADRs explain accepted decisions. Historical handoffs are evidence, not the
current task queue.

Before choosing a slice, apply the
[development freeze and maintenance scope](development-freeze-2026-11-09.md).
An old TODO, missing ordinary-use feedback or a large file alone does not
authorize development. Concrete supported-behavior and safety/compatibility
repairs may proceed within existing contracts; feature expansion and paused
restoration follow the decision's explicit restart rules. Preserve existing
four-pack Smart Ask and separate public-content answers without expanding them.

Then state the focused module, relevant boundary, and intended narrow gate
before editing. Create topic branches from the latest `origin/master`, keep
one module per session, and preserve other chats' worktrees and installations.
Current pauses in `docs/reversible-feature-pauses-v1.md` and
`docs/seo-specialist-pause-implementation-2026-10-18.md` apply to all optional
runtime smokes documented below; retained commands do not authorize restoration.

## Default Gate

Article-formatting/review work also follows
[Article Review Delivery Rules and Lessons](article-review-delivery-lessons-v1.md):
preserve original content, distinguish fixture/CLI/installed-browser evidence,
bind runtime claims to source receipts, and refresh canonical status pages at
closeout. Branch cleanup must preserve active installations and other chats.

Run:

```bash
composer test:all
```

This runs PHP syntax linting, static contracts, deterministic PHP/JS behavior
tests, and the configured isolated smoke fixtures. Optional installed-browser,
WordPress, and live Cloud acceptance remain separate evidence.

For a focused redline vocabulary check, run:

```bash
composer test:boundary-vocabulary
```

For the six-project ownership baseline and bounded editor migration-debt check,
run:

```bash
composer check:platform-contracts
```

The gate validates local authority documents, the six-project matrix, Toolkit
workflow-definition ownership, generic Adapter direction, Cloud boundaries,
and requires legacy editor post-save execution markers to remain absent from
production source. Missing sibling checkouts are reported as
skipped; a present but drifting sibling contract fails the gate.

This source-only gate keeps the highest-risk boundary terms discoverable:
write-confirmation contracts, local vector/RAG ownership, old menu labels,
local web-search ability wording, image-source versus generated-image wording,
and premature Jina runtime claims.

## Metadata Gate

Run when changing Composer metadata:

```bash
composer validate --no-check-publish
```

## AI Write Classification Release Regression

Before a release candidate or after changes touching AI-assisted write
entrypoints, rerun the three-lane classification regression on the local
`magick-ai` smoke site:

1. **Editor or generic AI plugin acceptance.** A present author may review
   visible AI plugin output in the WordPress editor and save or publish through
   the normal editor controls. Core proposal and audit counts must remain
   unchanged before and after that editor action.
2. **Local Admin Consent featured image.** Run:

   ```bash
   WP_PATH="/path/to/local/site/app/public" \
   WP_CLI_BIN=/opt/homebrew/bin/wp \
   WP_CLI_PHP="/path/to/local/php" \
   WP_DB_SOCKET="/path/to/active/mysql/mysqld.sock" \
   composer smoke:local-featured-image
   ```

   The PHP and MySQL socket overrides are needed when the LocalWP defaults in
   `composer.json` point at an older runtime. The smoke fixture supplies the
   `wp_rest` nonce, same-origin header, and logged-in cookie required by the
   present-admin route guard.

   Expected result: no Core proposal is created; the run records one
   `local_admin_consent.requested` event and one
   `local_admin_consent.completed` event with the current
   `operation-classification-v1` `decision_envelope`; the sampled featured
   image is restored.
3. **High-risk article/media batch.** Run:

   ```bash
   WP_CLI_BIN=/opt/homebrew/bin/wp composer smoke:article-media-batch-core
   ```

   Expected result: the batch is classified `core_proposal_required`, creates
   Core proposal evidence, performs no WordPress post/media writes, and emits
   no `local_admin_consent.*` audit events.

   All required abilities are checked through WordPress's global Abilities
   API. Only `npcink-abilities-toolkit/*` abilities must also exist in Toolkit's
   private callback registry; the Toolbox planner is not owned by Toolkit.
   By default the smoke purges its returned proposal ids, their audit rows,
   and `proposal.plan_ingested` audit rows scoped to the returned batch ids.
   Verify proposal/audit counts and existing-row fingerprints before and after
   the run, including a failure after intake, when closing a fixture-cleanup
   change. `NPCINK_TOOLBOX_ARTICLE_MEDIA_BATCH_SMOKE_PURGE=0` deliberately
   preserves evidence for debugging and must not be used for a clean closeout.

This gate is not a new product feature. Do not add summary/category/tag
generation, a second write path, a local queue, workflow runtime, Cloud
WordPress writes, or Core final execution to satisfy it.

## CI and Merge Protection

The `PHP contracts` job runs the default suite and WordPress.org guard.
`Static analysis (advisory)` runs PHPStan, PHPCS and the default suite on PHP
8.4. Keep running the analysis for affected changes: an advisory job still
reports failures. Workflow job names and comments do not define GitHub merge
protection.

On 2026-11-27, GitHub's `master` branch protection reported strict required
status checks `PHP contracts` and `PR body contract`; no branch ruleset added
a required status check. Recheck the live rule before changing a check name
or publishing gate. This observation does not change either configuration.

## Local AI Review

Under `## Risk` write exactly one line `Review risk: ordinary` or `Review risk: high`.
Classify the full diff, not filenames. Billing, permissions, secrets, migrations,
irreversible writes, major architecture and review-gate changes are high risk;
when unsure, choose high. High risk and production require independent Codex review
with `--local-review <receipt.json>`. Ordinary changes may omit review.
Any supplied receipt must pass exact-diff and finding checks. Required CI,
branch protection and operator approvals are unchanged.
See the [active review policy](platform/ai-code-review-standard-v1.md).

Use only a separate Codex conversation that did not author the change. Never
call third-party code reviewers or accept provider receipts. Verify the source
conversation, bind the record to the exact base/head/diff and triage all findings.
See `docs/platform/ai-code-review-standard-v1.md`. The legacy verifier filename
is for Toolkit compatibility only. No provider configuration is needed.

## Commit Scope Gate

Before staging, inspect the worktree:

```bash
git status --short --branch
git diff --stat
```

If unrelated local edits already exist, name them and leave them unstaged. Do
not use `git add -A` for mixed worktrees. When a file contains both current-task
and unrelated hunks, stage only the intended hunk with `git add -p` or
`git apply --cached`.

Before committing, verify the staged scope:

```bash
git diff --cached --stat
git diff --cached --name-only
```

After committing, verify the actual commit:

```bash
git show --name-status --stat HEAD
```

If unexpected files or hunks entered the commit, immediately run
`git reset --mixed HEAD~1` and recommit the correct scope. This keeps the
working tree changes intact while fixing the commit boundary.

## AI Development Quality Gate

For AI-assisted changes, start with the
[AI Development Quality Workflow](ai-development-quality-workflow.md) and fill
the [AI Change Envelope Template](ai-change-envelope-template.md) before
editing. The envelope must name the target repositories, focused module,
non-goals, expected files, areas that must not change, required gates, and
rollback plan.

Run a fast cross-repo status matrix before and after multi-repo work:

```bash
composer quality:matrix
```

For a faster next-action readout, run the observation brief:

```bash
composer quality:observe
```

It reuses the same read-only matrix data and summarizes the decision queue:
failed gates, dirty worktrees, branches behind upstream, branches ahead of
upstream, and clean repos. Use it before planning a new slice so the next action
is obvious without manually reopening every repository.

Before a multi-repo release or milestone closeout, run the gate matrix:

```bash
composer quality:matrix:run
```

This command does not require Docker on the MBA/M5. The five WordPress
repositories and the development-only Eval Lab run their configured local
gates. Cloud source evidence comes from
the required GitHub checks attached to the exact clean Cloud `HEAD`; dirty,
unpushed, pending, or missing evidence is reported as `needs_validation`.
When a normal sibling checkout contains unrelated work, select a known clean
worktree explicitly instead of moving or guessing source:

```bash
NPCINK_REPO_FAMILY_ROOT=/Users/muze/gitee \
composer quality:matrix:run -- \
  --repo-path=npcink-ai-cloud:/absolute/clean/npcink-ai-cloud-worktree
```

`--repo-path=<repo>:<absolute-path>` may be repeated. Each override must be a
Git worktree root whose `origin` matches `npcink/<repo>`; reports identify each
path as `default` or `override`. Invalid, missing, relative, duplicate, or
wrong-repository overrides fail as command-usage errors. The matrix never
auto-selects another worktree.

When the milestone also requires M4 runtime acceptance, run the explicit
revision-bound gate:

```bash
composer quality:matrix:m4
```

It first requires the exact-SHA GitHub source gate, then requires M4 to report
the same accepted, clean revision before running the full remote contract/domain
gate. It never deploys or synchronizes M4. A stale runtime reports
`needs_deploy`, while unavailable GitHub, SSH, or M4 evidence reports
`blocked_environment`; neither is mislabeled as a code-test failure.

When you need the same decision queue after running gates, use:

```bash
composer quality:observe:run
```

`composer quality:matrix` is status-only. `composer quality:matrix:run` runs the
configured source gates, and `composer quality:matrix:m4` adds explicit M4
runtime acceptance. Add `--fail-on-dirty` for release closeouts that must prove
no repository has hidden local edits:

```bash
php scripts/cross-repo-quality-matrix.php --run-gates --fail-on-dirty
```

The commands do not fetch, stage, reset, deploy Cloud, synchronize M4, or mutate
WordPress. An explicit `--output=PATH` may write a report, and the M4 command
runs ephemeral remote test containers only after revision equality succeeds.

## Five-Plugin No-Credit Acceptance

After changing a boundary shared by Toolbox, Toolkit, Core, Adapter, or Cloud
Addon, run the focused local stack acceptance:

```bash
WP_PATH="/path/to/local/wordpress" composer accept:local-five-plugin
```

The command requires an explicit `WP_PATH` containing `wp-load.php` and an
exclusive local development site: do not run it while
another browser, worker, or acceptance process is mutating the same WordPress
database. It verifies that all five plugins are active and that each mounted
plugin directory resolves to the current Toolbox or sibling repository, then
runs two deliberately separate lanes:

A single `--skip-plugins --skip-themes` WP-CLI preflight reads the active plugin
option and plugin directory without booting plugin code. Every WP-CLI process,
including that preflight, loads the same bootstrap HTTP guard. The guard enables
WordPress external-request blocking, disables process-local WP-Cron spawning,
records attempted URLs for the parent shell gate, and remains active through
shutdown. The cron isolation prevents WordPress 6.9+ from starting its normal
shutdown loopback request during acceptance; it does not change site-level cron
configuration. The second lane alone allows its exact loopback runtime URL,
which is still intercepted by the deterministic in-process mock before any
socket opens.

1. Toolbox builds a reviewed article plan, Toolkit exposes the real
   `create-draft` ability, Core creates and preflights the proposal, and Adapter
   executes exactly one draft write. A duplicate execution must return HTTP 409
   and Core must read back `executed` with exactly one approval, preflight, and
   execution audit event bound to the same input hash and correlation id. Only
   the exact returned draft post id is deleted; the Adapter record, Core
   proposal, and audit rows must also be removed afterward. Process-local
   settings disable Addon monitoring and Site Knowledge delivery, while a
   shutdown-aware HTTP guard rejects any outbound request.
2. Toolbox calls the Cloud Addon image-generation transport with temporary
   credentials held only in an authenticated in-memory envelope. The stored
   Addon option is never changed. WordPress HTTP is preempted with a deterministic
   loopback response; every other request, including a shutdown request, fails
   the gate.

This is a development-only acceptance command outside `composer test:all`.
It does not call `npcink-ai-cloud`, consume provider credit, publish content,
leave proposal history, add a queue, or merge Cloud transport into Core
governance. Override `WP_PATH`, `WP_CLI_BIN`, `WP_CLI_PHP`, `WP_DB_SOCKET`, or
`NPCINK_REPO_FAMILY_ROOT` when the local site or sibling checkout root differs
from the documented default. A process lock prevents two copies of this gate
from running concurrently.

AI agents must not run `git reset --hard`, `git checkout -- .`, or use
`git add -A` in mixed worktrees unless the user explicitly requests that exact
operation. If cleanup is needed, prefer a scoped reverse patch or
`git reset --mixed HEAD~1` only for correcting the latest bad local commit while
preserving the working tree.

## Git Remote Gate

Use command-line `git` for all ordinary Git work in this repository: status,
diff, branch, fetch, merge/rebase, staging, commit, push, pruning, and local
sync. Use `gh` only for GitHub-specific PR metadata, check inspection, or PR
operations that plain `git` cannot perform.

Before creating, pushing, or updating a PR branch, verify that local Git can
reach the configured remote without opening an interactive credential prompt:

```bash
composer git:remote-check
```

This check runs `git ls-remote origin HEAD` with `GIT_TERMINAL_PROMPT=0` and a
30 second alarm. If it fails or times out, fix the Git credential or network
path before creating commits for a PR. Do not use GitHub's Git Data API for
normal branch publishing; it is only an emergency fallback and can create commit
objects that do not match the local commit SHA.

For the detailed Git CLI publication path and timeout diagnostics, use the
[GitHub Publishing Runbook](github-publishing-runbook.md).

For completed, clean topic branches, follow the
[Pull Request Publishing Standard v1](platform/pr-publishing-standard-v1.md)
and publish with a completed copy of the checked-in PR template:

```bash
composer pr:publish -- \
  --title "fix: describe the focused change" \
  --body-file /absolute/path/to/completed-pr-body.md
```

The command validates the shared `Scope`, `Boundary`, `Verification`, and
`Risk` headings before push, requires the latest `origin/master`, and requests
protected squash auto-merge. It does not bypass required checks or delete
branches from multi-worktree repositories.

## Publication Status Gate

Local commit cleanup is not the same as publishing. Before calling a milestone
closed, run:

```bash
git status --short --branch
```

If the branch is ahead of its upstream, decide one of these outcomes:

- push the branch and open or update the PR;
- keep the commits local intentionally and record why in the final response;
- split or move the commits to a dedicated branch before publishing.

Do not report a stage as fully closed while omitting the branch ahead/behind
state or hiding remaining modified/untracked files.

## Referenced Session Closeout Gate

Before closing or archiving a development chat, read its actual turns and
reconcile them with current source. A historical final answer is not a merge
receipt. Record the following in a dated local handoff, linked from
`docs/current-state.md` and `docs/README.md`:

1. Map intended changes to PR state and merge SHA, and verify that SHA is an
   ancestor of the fetched default branch. Squash merges need the merge SHA;
   the original topic SHA need not be an ancestor. Name stopped experiments
   separately, with their reason and recoverable ref; never merge them merely
   to make the branch list empty.
2. Inventory local branches, live remote heads, worktrees, modified/untracked
   files and branch ahead/behind state. A clean primary checkout does not prove
   that auxiliary worktrees or another repository are clean. Verify known old
   paths and local-site plugin symlinks before declaring worktree cleanup done.
3. Read before deleting: preserve unique commits, uncommitted work and needed
   ignored evidence; check active owners and locks. Remove only task-owned,
   no-longer-needed branches/worktrees after merge or explicit retirement.
   Keep recoverable archive refs. Do not unlock, reset or clean another chat's
   worktree to satisfy a global cleanliness claim. Use the app's archive tool
   for managed worktrees attached to the current chat.
4. Summarize decisions, rejected approaches and reusable lessons in the existing
   contract/workflow documents. Preserve useful stopped-experiment reports in
   the documentation archive so readers need not recover a Git object to learn
   why the experiment stopped. Do not copy credentials or raw private traces.
5. Move every unfinished item to `docs/known-issues.md`, or link its maintained
   owner ledger there. Name the owner, next action, completion evidence and
   applicable pause. Archive a chat only after these handoffs are discoverable.
6. Publish the closeout documents through the normal PR gate, verify the merge,
   then clean that new topic branch and report the final state. Keep local
   tests, dated browser/M4 receipts, merged source, packages, production and
   human quality as distinct evidence levels; rerun only checks invalidated by
   the proposed change. A failed advisory review remains a coverage gap even
   when the publisher records an allowed exception.

The [2026-10-26 five-session audit](session-closeout-audit-2026-10-26.md)
applies this gate, including the retired local OCR route. This is a Git and
documentation handoff rule, not a new runtime, approval store or write lane.

### Installed WordPress asset verification

When reviewing a local plugin update, build from the exact reviewed commit
in an isolated directory, retain the prior installation for rollback, and
record the package revision independently of the development checkout.
After switching, confirm the actual PHP load path, then inspect the CSS and
JS URLs emitted by the logged-in admin page. Confirm those URLs serve the
expected package bytes, the stylesheet applies, and the target control is
usable after initialization. A successful homepage, CLI activation or direct
request to a guessed asset URL does not prove the page uses that asset.

If a link target changed and the page emits an old filesystem path, check
for stale PHP opcode or realpath state. After identifying the affected local
site, reload only its PHP workers and repeat the logged-in check. If the
link-based install is unreliable, use a real plugin directory and retain a
rollback copy. For an old admin bookmark, verify both the authorized redirect
and the absence of a separate menu; a redirect to the login screen is not
acceptance. See the [credential check installation](article-credential-check-closeout-2026-11-27.md#evidence-and-installation).

### Evidence rules for external audits

- Verify each finding against an exact revision and the actual entry point,
  permission, data flow and downstream owner. Separate defects from coverage
  gaps and suggestions; do not infer production impact from retained code or
  equate an execution pause with a read permission change.
- Record the revision and environment for each check. Fake-provider behavior,
  merged source, installed WordPress, distributed package, live provider
  acceptance and representative human use answer different questions.
- When temporary Git setup fails, check sibling fixtures before treating the
  failure as a product regression. Use the shared fixture environment helper
  for isolated Git child processes and test with an inherited empty
  `GIT_CONFIG_VALUE_*` as well as the ordinary environment. Keep operator Git
  configuration intact for real repository operations.
- If the default branch moves during review, verify against the new base,
  rerun the affected gates, and bind the review and CI to the final PR head.
  A previous head's good result does not certify the new diff.

See the [Smart Ask audit handoff](smart-ask-audit-closeout-2026-11-26.md#final-audit-handoff-2026-11-26)
for the applied decisions and the boundary between audit and acceptance.

### Evidence rules for visual audits

- Record the report snapshot, exact checked revision, installed target,
  locale, viewport and UI state. Label findings fixed, deferred or unverified;
  do not promote a screenshot of a paused or incomplete state to a failure of
  a supported runtime.
- Check DOM and keyboard order as well as screenshots and overflow. Assert
  that the requested task's primary action is in the initial viewport, old
  deep links still work and users can return to the ordinary entry. Check the
  initial and populated states, including the responsive breakpoint itself.
- Put a report-wide action at report level once; keep findings' own next
  actions at finding level. For shortened copy, verify keyboard expansion and
  collapse in the source language and the affected translation. Keep data-use
  scope and manual-write boundaries accessible before invoking the action.
- Distinguish isolated WordPress browser results from physical device,
  assistive technology, live Cloud and production evidence. Record omissions
  rather than expanding the task to make the audit appear complete.

See the [2026-11-27 visual audit maintenance record](visual-audit-maintenance-2026-11-27.md).

## WordPress Smoke Gate

When a local WordPress site and WP-CLI are available, mount or install the
plugin and activate it:

```bash
command -v wp
wp --info

WP_PATH="/path/to/wordpress"
wp --path="$WP_PATH" plugin activate npcink-workflow-toolbox
```

On this workstation the preferred global WP-CLI is `/opt/homebrew/bin/wp`.
Always confirm it with `command -v wp` and `wp --info` before plugin smoke
tests, Plugin Check, activation, or status checks. Do not assume the current
directory is a WordPress root; set `WP_PATH` explicitly or pass `--path` on
every `wp` command.

For Local.app sites, if `DB_HOST=localhost` and WP-CLI cannot connect to the
database, find the active Local MySQL socket and inject it through
`WP_CLI_MYSQL_SOCKET`:

```bash
find "$HOME/Library/Application Support/Local/run" -path '*/mysql/mysqld.sock' -print

WP_CLI_MYSQL_SOCKET="/path/to/Local/run/site-id/mysql/mysqld.sock"
php -d mysqli.default_socket="$WP_CLI_MYSQL_SOCKET" \
    -d pdo_mysql.default_socket="$WP_CLI_MYSQL_SOCKET" \
    "$(command -v wp)" --path="$WP_PATH" plugin status npcink-workflow-toolbox
```

Then verify:

- the plugin activates without fatal errors;
- `Npcink -> Workflow Toolbox` loads when a Npcink parent menu exists;
- `Tools -> Npcink Workflow Toolbox` loads when installed standalone without a
  Npcink parent menu;
- settings save;
- `/wp-json/npcink-toolbox/v1/status` returns the expected capability-gated
  status for an authenticated administrator;
- Abilities API discovery includes the Toolbox ability ids when the Abilities
  API is available.

For the post-editor metadata feedback loop, run:

```bash
composer smoke:metadata-delta
```

This dispatches `/wp-json/npcink-toolbox/v1/editor/content-support` with the
`summary_terms_optimization` intent against a local post and verifies that the
returned `content_metadata_delta` remains suggestion-only, points final writes
to Core proposals, that accepted metadata choices can build a dry-run
`/wp-json/npcink-toolbox/v1/flows/content-metadata-apply-plan` handoff without
term creation, that Core `/wp-json/npcink-governance-core/v1/proposals/from-plan`
creates one pending `plan_to_proposal_batch` review proposal, and that the
smoke does not mutate the sampled post.

For the post-editor progressive recommendation surface, run:

```bash
composer test:editor-progressive-js
composer smoke:editor-progressive-recommendations
composer smoke:editor-progressive-local-matrix
```

The source-only JavaScript contract verifies that automatic prefetch sends only
`progressive_recommendations`, does not trigger Cloud-backed writing support or
proposal handoff, keeps the 2.5 second fallback, uses the loaded-key cache, does
not let late responses overwrite newer fingerprints, and invalidates in-flight
requests on unmount.

The REST smoke dispatches `/wp-json/npcink-toolbox/v1/editor/content-support`
with the `progressive_recommendations` intent against a local post and verifies
the local-only recommendation set, 2.5 second UX budget, content fingerprint,
candidate cap, no empty matched-token copy, no stopword-only taxonomy evidence,
no direct WordPress writes, and no sampled post mutation.

The local matrix smoke adds a temporary draft fixture for the new-article path,
checks an existing post without mutating it, verifies title/body/excerpt/selected
block fingerprint changes, confirms the no-Cloud source layer, and checks that
Core handoff targets remain definition-only even when Core routes are present.

For a real editor lifecycle smoke with iframe editor and Block API behavior,
run the optional browser gate against an authorized local test installation:

```bash
export WP_PATH="/path/to/local/site/app/public"
export WP_BASE_URL="https://your-local-site.test"
composer smoke:editor-progressive-browser
```

Use the same settings for the editor contextual ALT, image recommendation,
media ALT/caption, media optimization/derivative preview, processed-image, and
Site Check Cloud-detail browser smokes. `WP_PATH` must contain `wp-load.php`
and both settings must refer to the same test installation. `WP_BASE_URL`
must be HTTP(S) without credentials, query, or fragment. The editor content
format browser script requires `WP_PATH` and reads its URL from that site's
WordPress configuration. Set `NODE_PATH` only if Playwright is supplied by a
separate runtime. CLI-backed scripts resolve `wp` and `php` on `PATH`; override
with `WP_CLI_BIN` (a PHP entry point or PHAR, not a shell wrapper), `WP_CLI_PHP`,
and `WP_DB_SOCKET` as needed. Do not target a production site: some smokes use
temporary fixtures or login helpers. The deterministic `test:browser-smoke-target`
gate checks startup failures and CLI argument forwarding without WordPress,
a browser, or Cloud; a pass is not installed-site or provider evidence.

This opens the local editor, opens the Npcink Content Support sidebar, verifies
the automatic local progressive request stays hidden on success, confirms it
does not add a default `Local suggestions` button, and confirms no Cloud,
Adapter, or Core proposal route is called. It is intentionally outside
`composer test:all` because it depends on a running local WordPress site,
WP-CLI login-cookie generation, Playwright, and a local browser.

The same browser harness covers the bounded current-article internal-link
transaction without introducing a second framework:

```bash
POST_ID=<real-post-id> \
composer smoke:editor-internal-link-batch-browser
```

On a local site without a configured Cloud runtime, add
`NPCINK_INTERNAL_LINK_ALLOW_UNCONFIGURED_CLOUD=1`. That mode accepts only the
exact `cloud_runtime_unconfigured` feedback response, proves the editor and
database remain unchanged, and reports the run as fail-closed acceptance; it
does not claim Cloud retrieval, ranking, feedback ingestion, or Apply coverage.

Set `NPCINK_INTERNAL_LINK_REQUIRE_APPLY=1` for a content-rich article that must
produce at least one exact eligible source match. The smoke records HTTP status,
retrieval status, candidate source/count, applicable/applied/rejected counts,
viewport, console/network errors, and a final screenshot. It copies one link
when available, proves selection does not mutate content, performs Apply only
when an exact match exists, verifies Apply changes visible Gutenberg state, and
then reads WordPress again through WP-CLI to prove `post_content` was not
persisted. Short or weak-candidate articles may finish in the Chinese
review-only/empty state, but must never enable Apply without an exact match.

Before UI/availability acceptance, the smoke emits
`internal_link_cloud_observation` with click-to-response time, HTTP/retrieval
and cache state, a request fingerprint, and bounded error classification. It
also records response-wait, invalid-JSON and editor setup failures separately.
Run same-site browser observations serially to avoid competing temporary logins;
a login redirect/setup failure is not an attempted Cloud retrieval. Arbitrary error codes are
hashed, not copied; error messages, URLs, request bodies and provider output
are omitted. Classification is a heuristic, not a root-cause claim. A cached
success is not a fresh Cloud execution. These are local developer diagnostics,
not product telemetry or human adoption; failed attempts must remain in the
regression denominator even when later independent observations succeed.

For independent fresh Cloud observations set
`NPCINK_INTERNAL_LINK_REQUIRE_FRESH_CLOUD=1`. This is local-only: a temporary
request-token-scoped MU guard returns a non-array cache miss solely for the
Toolbox Site Knowledge transient on the matching editor request, then is removed
in `finally`. It deletes no cache, changes no query/ranking or production
setting, and grants no write permission. Healthy acceptance requires an explicit
cache `miss`/`bypass`; normal cache hits remain valid editor smoke but cannot
prove repeated Cloud executions. Keep this flag off for ordinary product use.

Recommendation POSTs made by this harness are annotated with
`source_reason_codes=developer_smoke` in the test transport. Exclude these
events from human adoption or gold-set metrics. Configured-Cloud runs require
an accepted receipt and event identity for every recommendation event, and
record version, rank/bucket when applicable, retrieval source, rerank state,
and session correlation without article or anchor text in feedback. Undo
compares WordPress block serialization and block identities; it does not JSON
serialize RichTextData's potentially cyclic formatting caches.

To prove the final native-save boundary without modifying a published article,
reuse the same harness with a disposable draft copied from a known content-rich
source post:

```bash
NPCINK_INTERNAL_LINK_NATIVE_SAVE_SMOKE=1 \
NPCINK_INTERNAL_LINK_FIXTURE_SOURCE_POST_ID=<source-post-id> \
NPCINK_INTERNAL_LINK_REQUIRE_APPLY=1 \
composer smoke:editor-internal-link-batch-browser
```

Omit `POST_ID` in this mode. The smoke creates and deletes a temporary draft,
proves Apply leaves database `post_content` unchanged, explicitly invokes the
WordPress native save, then verifies the database change and the correlated
metadata-only `internal_link_saved_unchanged` receipt.

Set `NPCINK_RECOMMENDATION_VERSION=v2` when the tested runtime reports v2;
the harness deliberately rejects a mismatched expected ranking version.
Copied source drafts preserve title, excerpt and body so test identifiers do
not consume bounded query text. The distinct
`composer smoke:related-reading-browser` fixture also requires an explicit
`WP_PATH` and `WP_BASE_URL`, plus `NPCINK_RELATED_READING_SANDBOX=1`.
The separate `composer smoke:related-reading-real-site-browser` command accepts `.local`
sites only, creates one disposable draft from `SOURCE_POST_ID`, uses real
Cloud results and verifies list insertion, Undo, native save, reload and
developer-feedback receipts. Supply matching `WP_PATH`/`WP_BASE_URL`, PHP/WP
CLI/socket overrides as needed and a fresh `SMOKE_ARTIFACT_DIR`; run browser
smokes serially. Both commands use the shared WP-CLI runner and compare the
CLI site's `home` with the browser URL before any fixture write. The offline
`composer test:browser-smoke-target` gate covers rejection and forwarding only.
See [original-site acceptance](recommendation-original-site-acceptance-2026-10-28.md)
for the reproducible invocation, failed attempts and corpus limitation.

For the per-occurrence article image ALT prototype, run:

```bash
composer smoke:editor-contextual-alt-browser
```

The smoke creates and deletes a temporary draft that reuses one attachment in
two different article sections. It verifies two distinct editable contextual
ALT drafts, one bounded Toolbox REST request, and no Cloud, Core proposal, or
WordPress content write path, then saves a review screenshot under
`build/smoke/`.

For the editor image recommendation modal, run:

```bash
composer smoke:editor-image-recommendation-browser
```

This opens the real Gutenberg sidebar on a disposable local draft and
intercepts only image candidate reads with deterministic suggestion-only
fixtures. It verifies source and hosted-image modes, reviewed generation
settings, candidate selection, reversible large preview, and semantic
regeneration that preserves existing candidates. It calls no Cloud or real
provider, does not import media, create Core proposals, use Local Admin Consent,
execute Adapter actions, or write the draft, and removes the fixture afterward.

For the post-editor review artifact surface, run:

```bash
composer smoke:editor-review-artifacts
```

This dispatches `/wp-json/npcink-toolbox/v1/editor/content-support` with
`internal_links` and `publish_preflight` intents against a local post. It mocks
Cloud Site Knowledge, verifies `internal_link_candidates.v1`,
`pre_publish_review.v1`, duplicate-check evidence, and
`seo_meta_handoff_preview.v1`, creates one pending SEO Core review proposal
through Adapter `/proposals`, purges that fixture, and proves the sampled post
is not mutated.

For the Toolbox/Core handoff receipt UI, run:

```bash
NODE_PATH="${NODE_PATH:-/Users/muze/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules}" composer smoke:core-handoff-receipt-ui
```

This optional browser fixture loads the real admin JavaScript with mocked REST
responses, verifies success and failure receipt rendering, checks the Core
review link, and confirms failed handoffs show operator recovery feedback. It
does not create WordPress, Adapter, or Core records.


For hosted AI no-result editor diagnostics, run:

```bash
composer smoke:editor-hosted-ai-no-result
```

This dispatches the selected-paragraph check through the editor REST route while
mocking Cloud omitted, zero provider-call, and idempotent replay empty responses.
It verifies that the editor keeps the suggestion-only local paragraph-check
fallback, preserves runtime diagnostics, and does not replace selected text. It
is intentionally outside `composer test:all` because it depends on a running
local WordPress site and WP-CLI.

For scoped permission and debug payload hardening, run:

```bash
composer smoke:security-permission-debug
```

This source-only smoke proves route scopes and ability scopes reach the host
permission filters, unknown REST routes fall back to `cap.toolbox.admin`, and
`NPCINK_TOOLBOX_DISABLE_RAW_RESPONSES` suppresses redacted raw payloads even
when a local debug option would otherwise include them. It is part of the
default `composer test:all` gate.

For an authenticated REST latency baseline, run:

```bash
NPCINK_TOOLBOX_BASE_URL="https://example.local" \
NPCINK_TOOLBOX_AUTH_COOKIE="wordpress_logged_in_..." \
NPCINK_TOOLBOX_NONCE="..." \
NPCINK_TOOLBOX_PERF_OUTPUT="build/perf/toolbox-observation-1.jsonl" \
composer perf:baseline
```

The default probe is local `/status` only. It runs one warmup and ten measured
requests, then records median, P95, minimum, maximum, the individual timings,
response size median, HTTP status consistency, and JSON validity. Missing HTTP
status, mixed statuses, redirects, invalid JSON, and any non-2xx local status
are hard failures. Timing is observation-only at first; there is no absolute
latency failure threshold during baseline stabilization.

Capture three batches against the same origin, authentication state, probe
set, sample count, and warmup count. Choose one stable JSONL result as the
reference, then compare a later run without enforcing timing:

```bash
NPCINK_TOOLBOX_BASE_URL="https://example.local" \
NPCINK_TOOLBOX_AUTH_COOKIE="wordpress_logged_in_..." \
NPCINK_TOOLBOX_NONCE="..." \
NPCINK_TOOLBOX_PERF_BASELINE="build/perf/toolbox-reference.jsonl" \
NPCINK_TOOLBOX_PERF_OUTPUT="build/perf/toolbox-current.jsonl" \
composer perf:baseline
```

The comparison rejects a different schema, origin, probe signature, probe set,
sample count, warmup count, or HTTP status. A candidate regression requires
both a median increase greater than 30 percent and an increase greater than 20
milliseconds. The candidate is reported but does not fail until three stable
batches exist and the release owner explicitly adds
`NPCINK_TOOLBOX_PERF_ENFORCE_REGRESSION=1`.

Add `NPCINK_TOOLBOX_PERF_INCLUDE_CLOUD=1` only when Cloud Addon/runtime
availability is intentionally part of the proof. Site Knowledge status is a
Cloud-backed route too. Because four Cloud routes are sampled, use a small
explicit trial first:

```bash
NPCINK_TOOLBOX_PERF_INCLUDE_CLOUD=1 \
NPCINK_TOOLBOX_PERF_SAMPLES=3 \
NPCINK_TOOLBOX_PERF_WARMUPS=0 \
composer perf:baseline
```

That example still makes twelve Cloud-backed requests and may consume provider
quota. To measure a stable known Cloud 4xx/5xx path, also add
`NPCINK_TOOLBOX_PERF_ALLOW_ERROR_STATUS=1` and record the status in the trial
notes; this flag never relaxes the local `/status` probe. For local self-signed
HTTPS only, add `NPCINK_TOOLBOX_PERF_INSECURE_TLS=1`. `build/perf/` is ignored
by Git and excluded from release packages so local origins and measurements do
not enter commits or ZIP files.

For the post-editor follow-up quality trial through eval-lab, run:

```bash
composer eval:editor-followup:trial
```

This proxies to the sibling `npcink-eval-lab` task registry and runs
`editor_followup_trial` against recent local WordPress posts. The trial checks
article checkup, discoverability, publish preflight, SEO handoff preview, slug
candidate visibility, and no WordPress mutation. It is intentionally outside
`composer test:all` because it depends on a local WordPress site and the
development-only eval-lab checkout.

For a Workflow Toolbox adversarial boundary audit through eval-lab, run:

```bash
composer eval:workflow-toolbox:adversarial-boundary -- dry_run=true
```

Remove `dry_run=true` only when local provider profiles are configured in the
development-only eval-lab checkout and a model-backed review is intentional.
This proxies to task `workflow_toolbox_adversarial_boundary_audit`, reads the
Toolbox positioning, boundary, architecture, roadmap, development workflow, and
ADR-001 documents, and asks reviewer profiles to flag drift toward direct
WordPress writes, second registries/stores, provider secret exposure,
queue/runtime ownership, content indexing ownership, full-RAG claims,
image-source/AI-generation confusion, or premature Jina runtime claims. The
report is local development evidence under eval-lab `project-review/generated/`;
it is not a Core audit record, approval decision, CI-required gate, or product
runtime.

For the Internal Links batch preflight adversarial contract, run:

```bash
composer eval:internal-link-batch:verify
```

This loads the tracked `link_batch_adversarial_fixture.v1` from the sibling
development-only eval-lab checkout, executes Toolbox's product-owned pure JS
preflight, writes an ignored `link_batch_adversarial_results.v1` artifact under
`build/eval/`, and asks eval-lab to compare the observed outcomes. It makes no
Provider or Cloud request and performs no WordPress write. Passing this gate
does not expose, authorize, or execute batch Apply in the editor; it proves only
that the current fail-closed preflight contract handles the tracked risks.

Before implementing the ADR-014 current-article multi-link editor transaction,
keep the runtime contract inside these limits:

- one currently open article and at most eight explicitly selected suggestions;
- a final review of anchor, target, URL, and exact source phrase before Apply;
- an apply-time rerun of the fail-closed preflight against current editor state;
- accepted ranges applied from the highest offset to the lowest within a block;
- partial results with a per-item outcome and reason code;
- one request-scoped undo snapshot that fails closed after subsequent edits;
- `direct_wordpress_write=false` and `persisted=false` for the Apply result; and
- no REST write, backend content patch, automatic save, publish, queue, or retry.

Browser acceptance must prove that selection and review do not mutate editor
content, only an explicit Apply changes visible Gutenberg state, rejected items
remain unchanged, and no durable WordPress mutation occurs before the editor's
native Update or Publish. The browser test should reuse the existing Toolbox
Playwright smoke infrastructure and record console/network errors plus the
final editor state.

For the comment moderation review set, run:

```bash
composer smoke:comment-moderation-trial
```

This uses the `/ai/site-helpers` `comment_moderation_suggestions` intent
against a local WordPress site with the site-helper host filter mocked, so it
does not require Cloud availability. It creates temporary hold comments,
verifies the pii prompt omits comment author email, IP address, and user agent
and sends a parent post title only for public posts, checks the
`comment_moderation_review_set.v1` counts and triage-only classification
handling, proves comment statuses stay unchanged, exercises the fail-closed
`cloud_required` path, and removes every temporary object. On this workstation
the local default PHP path may not exist; when the smoke reports a missing
`lightning-services/php-8.5.3` binary, override `WP_CLI_PHP` (for example
`/opt/homebrew/bin/php`), point `WP_PATH` at the local site, and set
`WP_DB_SOCKET` to the active Local MySQL socket. It stays outside
`composer test:all`.

For boundary-sensitive work, use
[Adversarial Boundary Review](adversarial-boundary-review.md) as the triage
ledger after model-backed review. Every finding must be classified as
`accepted_fix`, `accepted_exception`, `rejected_finding`, or `follow_up`
before it becomes implementation work. Accepted exceptions must point to
[Boundary Exceptions Registry](boundary-exceptions.md) and an ADR; accepted
fixes must get a doc or test guard in the same scope.

For the Site Knowledge review handoff UI, run:

```bash
composer smoke:site-knowledge-review-ui
```

This is a source-only smoke. It verifies that the Site Knowledge admin surface
keeps review proposals operator-triggered, routes the handoff through
`/flows/site-knowledge-review-plan` and Adapter/Core from-plan intake, preserves
evidence refs, keeps Agent feedback as Cloud eval metadata, and does not call
REST, Adapter, Core proposal intake, or WordPress write paths.

For the Cloud Addon-owned Site Knowledge change bridge, run:

```bash
WP_PATH="/path/to/local/wordpress" composer smoke:site-knowledge-cloud-addon-bridge
```

This is a local WordPress smoke and rejects a missing `WP_PATH` or a root
without `wp-load.php` before WP-CLI can run. It temporarily activates Cloud Addon
before Toolbox, verifies Toolbox reports `owner=cloud_addon`, confirms the
Cloud Addon public post hook is registered, and confirms the retired Toolbox
legacy auto-sync cron hook is not registered.
It restores the original plugin activation state.
It is intentionally outside `composer test:all` because it depends on a local
WordPress site with both plugins symlinked or installed.
`composer test:local-wp-cli-target` checks both commands' target handling with
a fake WP-CLI runner in `composer test:all`; it never touches a real site.

For the bundled local automation runtime Phase 1 skeleton, run:

```bash
composer smoke:local-automation-runtime-replay
composer smoke:local-automation-runtime-negative-replay
composer smoke:local-automation-media-conversion-review-set
composer smoke:nightly-inspection-builder
composer smoke:nightly-inspection-manual-planner
composer smoke:nightly-inspection-snapshot-preview
composer smoke:nightly-inspection-basic-cron
composer smoke:nightly-inspection-cloud-batch-merge
composer smoke:nightly-inspection-cloud-ui
composer smoke:nightly-inspection-orchestration-boundary
composer smoke:site-ops-insights-builder
composer smoke:site-ops-cloud-request
composer smoke:site-ops-cloud-e2e
```

This validates the `modules/local-automation-runtime/` dry-run replay fixture
against the `npcink_local_automation_runtime.v1` contract. It does not register
hooks, create runtime tables, schedule workers, acquire leases, retry actions,
process dead letters, approve Core proposals, call Adapter execution routes, or
write WordPress data.
The negative replay smoke mutates the fixture to prove scheduler, worker,
lease, direct-write, execution-status, and blocked-count drift fail closed.
The media conversion review-set smoke validates the first non-nightly governed
batch contract and proves that local queues and direct WordPress writes fail
closed.
The Nightly Inspection builder smoke validates deterministic scoring against a
fixture snapshot and confirms the `nightly_site_inspection_result.v1` preview
stays local, review-only, no-write, no-Cloud, and no-copy-generation.
The Site Ops smoke validates deterministic `site_ops_insight_pack.v1` output,
comment privacy omissions, and no-write/no-Cloud posture without requiring
WordPress.
The Site Ops Cloud request smoke validates the contract-only
`site_ops_cloud_analysis_request.v1` packet for Cloud runtime/detail analysis.
It proves the local builder does not call Cloud, create a local runtime,
schedule work, create Core proposals, write WordPress data, or expose comment
text, author email, IP address, or user agent. The manual admin bridge may send
that prepared request only when Cloud is ready and must not create local
queues, local run tables, scheduler truth, Core proposals, or WordPress writes.
The Site Ops Cloud E2E smoke runs against a real local WordPress site with a
verified Cloud Addon connection and a running Cloud runtime. It submits the
prepared public aggregate request through `Provider_Client` and verifies the
`site_ops_cloud_analysis_result.v1` result, Cloud runtime/detail ownership,
priority and trend detail, no direct WordPress writes, no scheduler truth, no
local run tables, and no Core proposal creation. It is intentionally outside
`composer test:all`.

For the optional real admin UI browser check, run:

```bash
WP_PATH="/path/to/local/site/app/public" \
WP_BASE_URL="https://your-local-site.test" \
composer smoke:site-ops-insights-browser
```

Set `NODE_PATH` if Playwright is supplied by a separate runtime. `WP_PATH` and
`WP_BASE_URL` must identify the same local installation; the smoke does not
guess either value. After switching a snapshot, check that the actual admin
page enqueues the expected asset URL, not just that the canonical static URL
returns 200. If it still points at the previous slot, refresh that site's PHP
workers and verify the page again before treating a missing request as a UI bug.

This opens the local Site Check wp-admin panel, generates the local report,
verifies the summary-first overview and priority decision queue,
switches the content, media, comments, structure, findings, evidence,
and advanced sub-tabs, verifies that the paused Cloud tab stays absent, and
captures a screenshot under `build/smoke/`. It uses
a short-lived local login helper so WordPress sets the administrator auth
cookie in the same Web request context as the browser, then removes it before
the remaining assertions. Smart Ask answers are intercepted fixtures. It does not click Cloud
detail, create Core proposals, call execute routes, store a local run, or
write WordPress data. It is intentionally outside `composer test:all` because
it depends on a running local WordPress site, a writable local WordPress root,
Playwright, and a local browser.

For the optional real Cloud-detail UI trial, run:

```bash
WP_PATH="/path/to/local/site/app/public" \
WP_BASE_URL="https://your-local-site.test" \
composer smoke:site-ops-cloud-detail-browser
```

This opens the same local Site Check wp-admin panel, generates the local
report, explicitly clicks the Cloud detail action, waits for the Cloud-backed
server render, switches back to the Cloud tab after reload, and verifies the
rendered Cloud result card, Cloud run id, local-governed Core/WordPress
boundary copy, and absence of browser-side proposal or execute routes. It then
switches to Scheduled Review, verifies the Cloud Addon runtime-runs recovery
link, confirms local Nightly Cloud Batch controls are not exposed in Toolbox,
clicks the scheduled review preview, and captures screenshots under
`build/smoke/`. It is intentionally outside `composer test:all` because it
requires a verified Cloud Addon connection and a running Cloud runtime.
The manual planner smoke wraps the same preview in a
`npcink_local_automation_runtime.v1` dry-run replay with
`manual_dry_run_preview_only` actions and verifies it still creates no cron,
worker, scheduler, lease store, Core proposal, or WordPress write.
The snapshot preview smoke verifies the administrator-started local collector
can read bounded public post/page and image evidence, feed the manual planner,
and still avoid REST routes, cron, Cloud calls, Core proposals, persistence, and
WordPress writes.
The Basic WP-Cron dry-run smoke verifies the disabled-by-default scheduler
settings, bounded latest-preview option, no Cloud calls, no Core proposal, no Action Scheduler, no custom tables, and no WordPress content writes.
The Cloud Batch merge smoke verifies that Cloud runtime detail and
`pro_cloud_runtime` quota display remain review-only: Cloud may return scoring,
status, result, and entitlement detail, while local scheduling, Core proposals,
and WordPress writes stay outside Toolbox.
The Cloud Runtime UI smoke is a source-only contract check. It verifies Pro
Cloud Runtime quota hooks in Cloud Checks, short automatic submit/status/result follow-up,
not-ready guidance, and no local execution or write ownership. It is
safe for the default `composer test:all` gate because it does not open a browser
or require Cloud credentials.
The orchestration boundary smoke is also source-only. It verifies ADR-005,
rejects plugin-side Action Scheduler and local runtime tables in production
code, and keeps WP-Cron as local fallback preview while Cloud Batch Runtime
stays runtime/detail only.

The current phase acceptance summary is recorded in
[`Nightly Inspection Pro Cloud Runtime Acceptance`](nightly-inspection-pro-cloud-runtime-acceptance.md).
The review packaging and PR split are recorded in
[`Nightly Inspection Pro Cloud Runtime Release Prep`](nightly-inspection-pro-cloud-runtime-release-prep.md).
The production-prep operator checklist for healthy, partial-success, retry,
recent-run, and trial-record handling is recorded in
[`Nightly Inspection Production Operator Runbook`](nightly-inspection-production-operator-runbook.md).

For the real local WordPress + Cloud integration proof, first make sure the
Cloud API and runtime worker are running:

```bash
cd /Users/muze/gitee/npcink-ai-cloud
docker compose -f docker-compose.dev.yml --profile runtime up -d worker

cd /Users/muze/gitee/npcink-workflow-toolbox
composer smoke:site-ops-cloud-e2e
composer smoke:nightly-inspection-cloud-e2e
```

The Site Check command submits a manual Site Ops Cloud detail request through
the verified Cloud Addon, reads the immediate Cloud runtime detail, and
verifies the result remains suggestion-only review output. It must still prove
Cloud does not become scheduler truth, does not create local run tables or Core
proposals, and does not grant direct WordPress writes.

The Nightly Inspection command submits a metadata-only Pro Nightly Inspection
Cloud Batch through the
verified Cloud Addon, polls until the Cloud runtime worker reaches a terminal
status, reads the result, and verifies Toolbox can merge the Cloud detail into
the local Morning Brief. It is intentionally not part of `composer test:all`
because it depends on a real WordPress site, verified Cloud credentials, the
Cloud API, Redis/Postgres, and the Cloud runtime worker. It must still prove
that Cloud does not become scheduler truth and does not grant direct WordPress
writes.

For AI-generated image media SEO normalization, run:

```bash
composer smoke:ai-image-media-seo
composer smoke:ai-image-cloud-addon-transport
composer smoke:web-search-cloud-addon-transport
composer smoke:image-source-cloud-addon-transport
```

This mocks the Cloud image-generation response and verifies that prompt-like
candidate title, ALT, and description text are replaced with reviewed article
context before the candidate reaches Core adoption.
The Cloud Addon transport smoke runs against a local WordPress site with both
plugins active, intercepts the Cloud Addon `/v1/runtime/execute` HTTP request,
and verifies Toolbox sends `toolbox_image_generation` /
`npcink-cloud/generate-image` as `result_only` suggestion transport before
normalizing the response to an AI-generated `image_candidate.v1`. It is outside
`composer test:all` because it depends on a running local WordPress site and an
active Cloud Addon install, but it must still prove there is no media import,
featured-image write, Core proposal creation, queue, or local run table.
The Web Search and Image Source Cloud Addon transport smokes run against the
same local WordPress site without mocking the Cloud Addon helper. They call the
real named transports and verify `web_search_results` /
`image_source_candidates` remain suggestion-only with
`direct_wordpress_write=false`. They are also outside `composer test:all`
because they require verified Cloud Addon credentials and Cloud-managed provider
configuration. `cloud_web_search_zhihu_access_secret_missing` or
`cloud_image_source_provider_not_configured` means the Cloud provider config is
missing; do not work around that by adding provider keys or fallback provider
ownership to Toolbox.
Before running the real provider smokes, follow
[`Cloud Addon Transport Release Gate`](cloud-addon-transport-release-gate.md):
the AI image and audio transport smokes are no-credit contract checks, while
Web Search and Image Source consume real Cloud provider credits. If Cloud
entitlement is `near_limit`, quota is exhausted, or credits are insufficient,
record an intentional provider-gate skip instead of treating quota exhaustion
as a Toolbox code failure or adding local provider/quota ownership.

For the fixed ADR-015 Media Library Optimization flow, run:

```bash
composer test:media-optimization-batches
composer test:media-derivative-local-review
```

These gates verify the read-only range check, exact attachment-and-SHA-256
manifest, representative samples, one present-administrator confirmation,
foreground item execution, source-drift rejection, failure isolation,
idempotency, history, and item/batch restore. The default batch creates no Core
proposal. Cloud Addon owns signed transport, Cloud owns `auto_safe.v1` analysis
and short-lived Artifacts, and Toolkit owns every file replacement, backup,
verification, lineage record, and restore.

Before release, follow
[Media Optimization Release Checklist](media-optimization-release-checklist.md)
and inspect the first view at `https://magick-ai.local/`. A copy-only acceptance
must not click **Start optimization**. Cloud execution, when needed for a media
runtime test, belongs to M4 Docker.

The following older smokes remain useful only for their separate governed
contracts; they do not describe the default Toolbox batch:

- `composer smoke:media-derivative-core` for the legacy Core projection proof;
- `composer smoke:media-derivative-batch-core` and
  `composer smoke:media-derivative-batch-execute` for external Agent/OpenClaw
  selected-batch governance;
- `composer smoke:generic-ai-client-contract` for non-OpenClaw Adapter contract
  consumption;
- `composer smoke:media-derivative-batch-plan` and the media conversion
  review-set browser smoke for the historical read-only review-set contract.

Attachment-scoped format, quality, crop, watermark, replacement, and restore,
plus URL/settings repair, open-ended media batches, and article/media creation,
remain Core/Adapter governed. Do not route those paths through the ADR-015
exact-manifest exception.

For the media ALT/caption Toolkit extraction gate, use the explicit test site
settings above and run:

```bash
composer smoke:media-alt-caption-trial
composer smoke:media-alt-caption-browser
MEDIA_ALT_CAPTION_TRIAL_ATTACHMENT_IDS="764,761,759,758,757" \
NPCINK_TOOLBOX_MEDIA_ALT_TRIAL_MAX_ITEMS=5 \
NPCINK_TOOLBOX_MEDIA_ALT_TRIAL_OUTPUT_JSON="build/eval/media-alt-caption-second-sample-cases.json" \
NPCINK_TOOLBOX_MEDIA_ALT_TRIAL_OUTPUT_MD="build/eval/media-alt-caption-second-sample-cases.md" \
composer smoke:media-alt-caption-trial
MEDIA_ALT_CAPTION_BROWSER_ATTACHMENT_IDS="764,761,759,758,757" \
MEDIA_ALT_CAPTION_BROWSER_EXPECT_CAPTION_ONLY_MIN=0 \
MEDIA_ALT_CAPTION_BROWSER_EXPECT_CONTEXT_ROWS_MIN=4 \
MEDIA_ALT_CAPTION_BROWSER_EXPECT_READY_ROWS_MIN=1 \
MEDIA_ALT_CAPTION_BROWSER_EXPECT_REVIEW_ROWS_MIN=5 \
MEDIA_ALT_CAPTION_BROWSER_SCREENSHOT="build/smoke/media-alt-caption-browser-second-sample.png" \
composer smoke:media-alt-caption-browser
composer eval:media-alt-caption:export
composer eval:media-alt-caption:judge-cross
composer eval:media-alt-caption:export-batch
composer eval:media-alt-caption:judge-cross-batch
composer eval:media-alt-caption:open-samples
```

This uses real local image attachments and the existing `/ai/site-helpers`
route to validate `media_alt_caption_review_set.v1` as a metadata-only
review-set artifact. It uses a local host filter for the site-helper runtime
response, stays outside `composer test:all`, creates no fixture media, creates
no Core proposal, does not call a Cloud runtime, and verifies attachment
metadata snapshots remain unchanged. The export command writes the selected
`media_alt_caption_operator_trial.v1` cases under local `build/eval/` so they
can be checked by a human or passed to the development-only eval-lab checkout.
The judge-cross command calls eval-lab task `media_alt_caption_judge_cross`
with the exported file; it is AI-assisted review evidence only and never
authorizes media metadata writes.

The optional browser smoke opens the real Toolbox Image Handling admin surface
with explicit real attachment ids and uses a temporary local host filter for
the site-helper runtime response, so it does not depend on Cloud availability.
It builds the review set and verifies operator acceptance behavior:
`caption_review_only` rows are labeled as caption-only, location/proper-name
rows expose explicit context confirmation, the ALT handoff count starts at
the number of already ready rows only, selecting rows without confirmation
does not add gated rows, and confirming one context row enables one additional
ALT handoff candidate. The expectation env vars let a deliberate second sample
prove a different distribution, such as no caption-only rows, four
context-confirmation rows, and one ready-for-review row. It does not click the
handoff preview button and verifies the browser does not call Core proposal,
Adapter execution, local consent, or media write routes.

Media ALT/Caption Quality Preview Gate:

- run `composer test:all`;
- run `composer smoke:media-alt-caption-trial` when local real attachments are
  available;
- run `composer smoke:media-alt-caption-browser` after UI label or button
changes.

## Real URL Article Writing-Pack Smoke

Run the explicit network-dependent writing-pack gate after changes to exact URL
extraction, source adaptation, fact-ledger normalization, confirmation, draft
preview, hosted AI request budgets, or the no-write boundary:

```bash
composer smoke:article-writing-pack-real-urls
```

Set `NPCINK_TOOLBOX_WRITING_PACK_REVIEW_EXPORT=1` to write the three reviewed
packs and draft previews to the ignored local file
`build/eval/article-writing-pack-real-url-review.json` for human usefulness,
tone, grounding, and distinctness review. The export is development-only and
does not add Cloud result retention or WordPress state.

The script uses the three public WordPress cases in
`tests/fixtures/source-adaptation-real-url-trial.json`. For every case it
requires exact extraction, a non-empty fact ledger whose facts carry
`evidence_basis` and `verification_status`, rejection before request-scoped
operator confirmation, and a structured `article_draft_preview.v1` after
confirmation when source-body admission passes. Navigation or metadata-only
captures must instead return `source_body_evidence_insufficient` and reject a
confirmed draft request. It snapshots an existing post plus media, taxonomy, post, and
attachment counts after every stage and performs no fixture creation or
content write. Both structured writing stages use low reasoning effort so they
stay bounded under the hosted provider budget without reducing the writing-pack
or draft-preview output ceilings.

This gate is intentionally outside `composer test:all`: it depends on a
running local WordPress site, connected Cloud runtime, live public URLs, and
provider quota. Source research and confirmed draft generation each receive a
bounded 60-second hosted-runtime and HTTP budget. Failure remains fail-closed;
the smoke must not add retries, queues, durable approval state, insertion,
save, media import, or publish behavior to make a remote call pass.

The product's separate native-editor action is tested independently: it may
load reviewed sections only after a present click and a live empty-body check.
It must remain disabled for non-empty bodies and must never call Save, Update,
Publish, Core, Adapter, or a write REST route.

```bash
composer test:article-draft-native-editor-js
```

Candidate generation remains preview-only. Static and browser checks must keep
`candidate_quality.*`, `automation_recommendation`, and
`local_preview_candidate_count` as UI/eval triage hints only. They must not be
used as local write authorization or auto-approval signals,
queue/runtime inputs, or provider-key ownership signals. Deprecated
ready-for-handoff aliases must not be emitted by current responses and must be
ignored if an old runtime returns them. Product submission must call Adapter
`run-read-ability` for `build-media-alt-apply-plan`, then `/proposals/from-plan`,
and stop. Browser tests must require explicit visual confirmation and keep
`approve-and-execute`, proposal polling, local consent, and `/wp/v2/media`
calls forbidden. The legacy preview route remains diagnostic-only. The gate
must also check that admin UI and
translation strings use review/preview wording and that each preview payload
declares `submission_status=preview_only_not_submitted`,
`target_contract_status=future_or_unavailable`, `not_submittable=true`,
`proposal_created=false`, `execution_created=false`, and
`direct_wordpress_write=false`, and that candidate quality fields are excluded
from `future_contract_preview`. When this boundary is changed intentionally,
rerun an eval-lab adversarial review against
`docs/media-alt-caption-review-set.md`, `docs/boundary.md`,
`docs/architecture.md`, and this workflow document before merging.

When using `MEDIA_ALT_CAPTION_TRIAL_ATTACHMENT_IDS`, the PHP trial sends a
bounded supplied media metadata snapshot for those attachment ids through the
same site-helper route. That makes second-sample validation reproducible
without changing the product route cap or relying on Cloud runtime availability.

Use the `*-batch` commands when you need more sample volume for extraction
confidence. The batch exporter pages real media-library metadata through the
same `/ai/site-helpers` route with `MEDIA_ALT_CAPTION_PAGE_SIZE` capped at 10,
then aggregates a local `media_alt_caption_operator_trial.v1` file for
eval-lab. This is an eval-only accelerator; it does not raise the product UI
cap, create a queue/runtime, call Cloud, create Core proposals, or write media
metadata. Tune the sample size with `MEDIA_ALT_CAPTION_SAMPLE_LIMIT`, default
50. `composer eval:media-alt-caption:judge-cross-batch` reuses the existing
batch file by default so the eval-lab input fingerprint stays stable for
resume; set `MEDIA_ALT_CAPTION_FORCE_EXPORT=1` only when you intentionally want
to refresh the sampled cases. Provider-backed eval-lab review can be resumed
with `MEDIA_ALT_CAPTION_JUDGE_RESUME=1`; use
`MEDIA_ALT_CAPTION_JUDGE_OFFSET` to split long runs and
`MEDIA_ALT_CAPTION_CHECKPOINT_EVERY` to control how often the eval report is
rewritten. The default checkpoint interval is 1 completed case so interrupted
36+ case runs do not have to restart from the beginning. Use
`MEDIA_ALT_CAPTION_JUDGE_OUTPUT_JSON`, `MEDIA_ALT_CAPTION_JUDGE_OUTPUT_MD`, and
`MEDIA_ALT_CAPTION_JUDGE_OUTPUT_CSV` when a long eval needs dedicated report
paths instead of replacing the default generated report.

Use `composer eval:media-alt-caption:open-samples` when the local media library
is too small to calibrate reviewer prompts or candidate filters. The command is
an eval-lab proxy that fetches bounded public Wikimedia Commons metadata and
writes local generated JSON/Markdown/CSV under the eval-lab checkout by default.
It does not download image files, bundle WIT/LAION-scale datasets, touch
WordPress, create Core proposals, or change the Toolbox product route cap. Tune
the public query with `MEDIA_ALT_CAPTION_OPEN_QUERY` and the public page request
count with `MEDIA_ALT_CAPTION_OPEN_LIMIT` capped in eval-lab. Feed the generated
`media_alt_caption_operator_trial.v1` JSON into
`media_alt_caption_judge_cross` for three-model calibration only; real
WordPress media acceptance still requires local export and human visual
confirmation.

For weak metadata libraries, `media_alt_caption_review_set.v1` may also return
an `image_context_evidence_request.v1` packet. Treat it as a bounded request for
Cloud-owned or host-owned visual evidence only. It is not a local vision model,
not a queue/runtime, not a Core proposal, and not write authorization. A returned
`image_context_evidence.v1` packet can improve candidate basis, but selected
items still require human visual confirmation and unchanged media metadata
snapshots. When the Cloud Addon exposes `request_image_context_evidence()`,
Toolbox may call that named helper once and rebuild the local review set with
the returned evidence; helper absence or Cloud failure must fall back to the
visible request packet without blocking the metadata-only review flow.

The current-article editor ALT flow may reuse the same helper only for missing
ALT occurrences that have no useful heading, adjacent text, or caption. In that
surface the author is already present with the image in Gutenberg, and native
Save draft or Update remains the persistence action, so no additional visual
confirmation control is added. The call stays single-shot and silent; existing
ALT is never overwritten, Cloud failure falls back locally, Core records the
automatic editor-state action, and media metadata remains unchanged.

## Coding Rules

- Keep admin UI server-rendered unless a real build need appears.
- Keep JavaScript dependency-free in the current stage.
- Escape output late and sanitize input early.
- Keep machine timestamps unchanged in REST payloads, raw result details, cache
  contracts, and Cloud/Adapter correlation fields. Any timestamp shown in the
  Toolbox wp-admin UI must be formatted through the WordPress site timezone as
  `Y-m-d H:i:s`.
- Never return provider keys in REST responses.
- Never write provider keys into docs or tests.
- Treat Toolbox abilities as server-side provider wrappers; AI callers pass task
  input and receive normalized suggestions, not provider credentials.
- Keep content context separate from connector settings so Abilities exposure
  never returns provider keys or private credentials.
- Keep provider output as suggestions unless a governed handoff is implemented.
- Treat `local_admin_consent` as executable only for the existing attachment ->
  current post featured-image proof. It must record Core audit before and after
  the write and roll back if completion audit fails. All other write-like
  operations still require a governed handoff unless a separate ADR defines
  their write owner, audit owner, preview evidence, and rollback evidence.
- Treat post-editor excerpt/category/tag direct apply as a future
  `strong_local_confirmation` candidate only. Do not implement it until a
  separate UX and audit contract defines exact final metadata preview, old/new
  evidence, actor/source/correlation evidence, confirmation copy, recovery
  evidence, and fail-closed audit behavior. Current accepted metadata choices
  remain Core proposal handoffs.
- Treat article/media batch plans as the high-risk contrast: draft creation,
  media upload, metadata, and featured-image actions must stay in
  `core_proposal_required` and be verified with
  `composer smoke:article-media-batch-core`.
- Treat default Media Library Optimization as the ADR-015 governed fixed flow:
  Toolbox freezes the exact SHA-256 manifest and records one present-admin
  confirmation, Cloud Addon/Cloud handles short-lived derivative transport and
  analysis, and Toolkit owns replacement, backup, verification, lineage, and
  restore. It creates no Core proposal. External Agent, OpenClaw, open-ended
  batch, and URL/settings repair paths remain Core/Adapter governed.
- Keep Cloud-managed web search output as source candidates, not verified truth.
  Toolbox does not own web search provider configuration, local key storage, or
  local search execution.
- Preserve image-source provider attribution and source metadata. Unsplash
  responses must also preserve `download_location` metadata.
- Keep vector provider configuration, WordPress content indexing, and vector
  collection lifecycle in Cloud-managed Site Knowledge contracts, not local
  Toolbox settings.
- Keep `cap.toolbox.*` scope names stable unless Core explicitly changes the
  contract.
- Update `tests/run.php` when adding public REST routes or ability ids.

## Release Notes

Update `readme.txt` and `README.md` when:

- a route is added or removed;
- an ability id changes;
- a setting is added;
- a public workflow button changes behavior;
- the boundary changes.

## Reversible Feature Pause and Release Handoff

A specialist pause must close operator entry points, advertised capabilities
and direct/new specialist calls while preserving generic work. Verify ordinary
search, writing preparation, summary, slug and ALT paths independently; do not
remove them merely because a historical scenario mentioned SEO. Retained old
candidates must not create a new paused handoff through a generic planner.

Keep stored options and history intact. Project only effective generic settings
into runtime context, preserve hidden values on normal form saves, and version
cache eligibility when old editor output could bypass the new policy. Restoration
requires current contract/consumer checks and newly reviewed authorization.

Keep unrelated repairs independently reviewed. If master includes unpublished
work outside a release scope, retain an explicit published-baseline candidate;
do not merge its older tree into master merely to close a release PR. A
release-only repair must also reach master through a reviewed backport.

The handoff records merged PRs, master and candidate identities, installed
versions, shipping ZIP hashes, rollback packages, dated browser/integration
results and unresolved operational checks. CI success, package verification,
fixture acceptance and production acceptance are distinct. Refresh evidence
when bytes, dependencies, host versions, scan validity or the release envelope
change; do not repeatedly run a broad gate for unchanged valid evidence.

For the three-repository pause, use Cloud then Addon then Toolbox as the planned
release order, rechecking dependencies and the actual installed baseline at the
next release. Validate Cloud before plugin distribution. Keep deployment and
site/channel authorization explicit. Recheck saved hidden settings, historical
data, specialist refusal and generic positive cases on the actual release.

At closeout, report separately whether code is committed, PRs merged, worktrees
clean and branches/worktrees removed. Before deleting an exact task-owned
branch, confirm its merged PR and head, preserve squash-merged source/evidence
and check that no open PR or release handoff needs it. Retain candidate and
rollback materials outside disposable worktrees. Never clean another task's
resources based on age, name or clean status alone.

## Operator Maintenance Closeout

For external audit feedback, record the report's revision and target before
checking its claims against current source and the owning contract. Classify
each item as fixed, already resolved, deferred, or still unverified. Move
actionable follow-ups and their restart conditions to [Known Issues](known-issues.md#open);
keep dated reports as evidence, not as a second work queue. Keep Current State
short and use the [catalog](catalog.md) to preserve historical discoverability.

Feature-convergence and integration closeouts must separate implemented fixes,
intentional pauses, conditional release/quality acceptance and unresolved incidents.
A historical TODO does not authorize expansion. Keep operator introductions short,
retain essential failure facts and recovery paths, and avoid duplicate technical
controls; question-only assistance prepares existing background automatically,
without creating a new collector, runtime or write owner.

Record code/CI, actual loaded source, package/install, Local/M4/test-site/production,
fault injection and human evidence separately. HTTP 200 and temporary index absence
are not completion proof. Preserve original-data hashes and restore test content,
settings and temporary triggers before reporting acceptance.

Keep reusable lessons in active module docs, link dated receipts from Current State,
and preserve raw evidence outside disposable worktrees. Before closing a chat,
verify every task PR, final checks, exact branch identity and worktree occupancy;
clean only its merged resources. Record other chats' ownership and remaining
conditions without claiming a handoff or deleting their work. See the
[2026-11-12 case and remaining boundaries](feature-convergence-session-closeout-2026-11-12.md).

## Worktree And Branch Closeout Standard

Every completed development task must finish with an explicit closeout. A
clean main worktree is a maintenance target, not a reason to discard another
session's work.

1. **Identify ownership first.** Record the repository, worktree path, branch,
   exact HEAD, task owner, open PR (if any), and whether the directory is
   mounted by a local site. Never clean by age, name, or apparent inactivity.
2. **Freeze the evidence.** Before cleanup, record the diff, untracked files,
   ignored build/dependency paths, current status, and a recovery reference.
   For committed work use a verified Git bundle; for uncommitted work use a
   private patch/tar archive with SHA-256. Do not archive secrets, environment
   files, provider keys, or raw user/site data.
3. **Classify every change.** Mark it as merged, already absorbed, still
   useful, intentionally deferred, unrelated, or unresolved. Only merged or
   intentionally retired task-owned work may be removed. Preserve unresolved
   work in its owning worktree or a private recovery archive.
4. **Verify before removing.** Confirm the PR's base, head and merge commit;
   compare the exact tree; run the narrowest useful deterministic gate; and
   check that no open PR, release handoff, lock, mounted site, or active
   session still depends on the worktree. Remove clean auxiliary worktrees
   only after these checks.
5. **Clean branches conservatively.** Delete local topic branches with
   `git branch -d` only after their useful commits are merged. Delete remote
   Codex branches only after the merged PR and exact head are recorded. Leave
   Dependabot, maintenance, locked, active, and other-session branches alone.
6. **Restore the main worktree deliberately.** Fast-forward only a clean main
   worktree. If unrelated edits remain, preserve and report them; do not
   reset, stash, overwrite, or stage them as part of another task's cleanup.
   A site-mounted directory must not be switched without a backup, rollback
   plan, and explicit owner coordination.
7. **Close the documentation loop.** Update the active module contract or
   workflow document with reusable decisions, boundaries, failure modes,
   recovery steps, and known gaps. Link dated receipts from Current State;
   keep raw evidence outside disposable worktrees and never treat a historical
   TODO as authorization for new feature scope.
8. **Report the final state separately.** State code commit/PR/merge status,
   CI and human evidence, local and remote branch state, remaining dirty or
   locked worktrees, archived recovery paths, and what was deliberately not
   cleaned. Only then close the task or chat.

The target steady state is one current main worktree per repository, no stale
merged Codex branches, and only explicitly owned active or locked worktrees
remaining. When complete cleanliness conflicts with preserving another
session's work, preservation wins and the exception is documented.
