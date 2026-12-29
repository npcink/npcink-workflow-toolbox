# Npcink Platform Governance Index

Status: active coordination index.

This index is the cross-project entry point for Npcink platform norms. It
centralizes navigation, owner mapping, and boundary checks for the five local
WordPress projects, but it is not a replacement for each repository's own
runtime, governance, ability, or transport contracts.

开工前先读[AI 产品核心开发原则（12 条）](../development-workflow.md#ai-产品核心开发原则)，再按任务查下方专项规范。

涉及 AI 能力组合时，先查[产品入口与复用决策](ai-product-strategy-and-boundary-v1.md)及[图片试验收尾](ai-composable-capability-layer-v1.md)。

跨仓联调、试用、部署与回退按[共享开发与试用验收规范](shared-development-acceptance.md)执行。

## AI 入口优先原则（2026-12-18）

**用户习惯在哪里使用 AI，我们的能力就尽可能在哪里发挥作用。**

- 先看用户在原有工具中能否用自然语言完成任务。优先复用宿主的界面、会话、工具调用与确认机制，不要求用户先进入 Npcink 聊天窗口。WordPress 是起点，不是边界。
- 新增独立入口前，指出宿主解决不了的具体任务。以完成质量、手工步骤、等待与调用成本、维护成本对照，不以工具数量衡量。保留有独立价值的 Smart Ask 能力，不预设替代结论。
- 换入口不扩大权限、数据外发、费用或写入授权。按当前用户和本次任务最小化暴露，操作由原系统验证和执行。先解决实际需求，不提前建设跨平台框架。

正文读取、搜索或格式转换改动前，先查[原生能力与移除记录](native-content-decisions.md)，避免重建已撤销的限制或重复执行渲染。

详见[开发与验收原则](../development-workflow.md#ai-behavior-and-conversation-quality)及[工作区与 Smart Ask 对照结论](ai-entry-evaluation-2026-12-19.md)。

P1 历史经验摘要见[工作区、MCP 与公开文章检索复核](workspace-knowledge-p1.md)，仅用于边界和证据分层，不代表当前开通。

## Decision

Use `npcink-workflow-toolbox` as the platform coordination index because
Toolbox is the operator-facing product surface where repeatable workflows,
fixed buttons, handoff artifacts, and cross-repository quality gates converge.

Keep `npcink-governance-core` as the governance truth source only. Core remains
the owner for proposal records, approval policy, commit preflight, operation
classification, app-key governance, and audit evidence. Putting all platform
norms inside Core would make future sessions more likely to treat Core as the
suite control plane, product owner, workflow runtime, or implementation
registry. That conflicts with Core's governance-only boundary.

## Authority Rule

Each rule must have one authoritative owner. This index may summarize a rule
and link to the source, but it must not fork or restate low-level contracts in
a way that can drift from the owner repository.

| Norm type | Authoritative owner | This index may contain |
| --- | --- | --- |
| Proposal lifecycle, approval policy, commit preflight, audit, app keys, operation classification | `npcink-governance-core` | A summary and link to Core contracts. |
| WordPress ability ids, schemas, dry-run previews, host-approved callbacks, reusable static workflow definitions | `npcink-abilities-toolkit` | Reuse guidance and migration criteria. |
| Generic external AI-client entry, OpenClaw-first projections of Toolkit-owned workflow definitions, signed client handoff, execution profiles | `npcink-ai-client-adapter` | Channel placement and handoff guidance. |
| Operator UI, fixed buttons, suggestion artifacts, Core-ready plans, cross-repo quality gates | `npcink-workflow-toolbox` | Full local product-surface guidance. |
| Cloud Base URL/API key settings, signed transport, entitlement and runtime detail reads | `npcink-cloud-addon` | Shallow transport ownership and handoff guidance. |

## Host Approval Contract Pointer

The host-side commit gate for Toolkit-owned write and destructive abilities is
documented authoritatively in the `npcink-abilities-toolkit` repository at
`docs/host-approval-contract.md`
(<https://github.com/npcink/npcink-abilities-toolkit/blob/master/docs/host-approval-contract.md>).
Toolkit owns the gate contract; `npcink-ai-client-adapter` is the first
implementer of its runtime channel, and any third-party host may implement the
toolkit-prefixed `npcink_abilities_toolkit_write_commit_allowed` filter
instead. This index links to the contract without forking or restating its
rules.

## WordPress Admin Navigation Ownership

`npcink-workflow-toolbox` is the sole owner of the optional top-level
`Npcink AI` menu (`npcink-ai`) and its installed-surface Overview. This is
navigation composition only, not a platform authority transfer.

Core, Adapter, Abilities Toolkit, and Cloud Addon remain independently
installable. While Toolbox is active they attach their own pages beneath the
Toolbox-owned parent. Without Toolbox they expose their own native WordPress
Tools or Settings entry and must not create a replacement suite Overview.

## Platform Boundaries

- Core governs; it does not plan, execute, route models, run workflows, or own
  product UX.
- Toolkit defines reusable WordPress ability contracts and is the canonical
  owner of reusable static workflow definitions; it does not execute workflow
  runtime or decide whether a write is authorized.
- Adapter projects channels into existing governance contracts; it does not
  store private approval truth or create a second governance path.
- Toolbox presents repeatable operator workflows; it returns suggestions,
  candidates, review sets, and Core-ready plans rather than final WordPress
  writes.
- Cloud Addon transports bounded Cloud runtime requests; it does not own
  proposal truth, approval truth, WordPress writes, billing truth, provider
  routing truth, prompt truth, or workflow runtime truth.

## Current Source Map

Start here before multi-repository design or implementation:

- [ADR-007: Let Toolbox Own Optional Suite Navigation](../decisions/ADR-007-toolbox-owned-admin-navigation.md)
- [Cross-Repo Platform Governance History - 2026-07-08](cross-repo-platform-governance-history-2026-07-08.md)
- [Feature Ownership And Plugin Boundary](../feature-ownership-and-plugin-boundary.md)
- [Cross-Repo Boundary Matrix](../cross-repo-boundary-matrix.md)
- [Cross-Repo Database Boundary Closeout - 2026-07-08](../archive/2026-07/cross-repo-database-boundary-closeout-2026-07-08.md)
- [Cross-Repo Contract Reuse Acceptance](../cross-repo-contract-reuse-acceptance.md)
- [Five-Plugin Hardening And Cloud-Offline Closeout - 2026-07-15](../archive/2026-07/five-plugin-hardening-and-cloud-offline-closeout-2026-07-15.md)
- [AI Development Quality Workflow](../ai-development-quality-workflow.md)
- [AI Change Envelope Template](../ai-change-envelope-template.md)
- [Pull Request Publishing Standard v1](pr-publishing-standard-v1.md)
- [Independent Codex review — current policy](ai-code-review-standard-v1.md)
- [Retired ADR-020: Local OCR Configuration Source](../decisions/ADR-020-local-ocr-configuration-source.md)
- [Historical external review metrics](ai-code-review-metrics.md) — retired, not operating instructions.
- [Git Transport Fallback Playbook v1](git-transport-fallback-playbook-v1.md) — how to keep publishing branches, pull requests, and merges when github.com git transports fail while api.github.com stays reachable: diagnosis matrix, Git Data API replay, server-side merges, and the local worktree protocol.
- [Cloud Intent Scheduling Brief - 2026-10-10](cloud-intent-scheduling-brief-2026-10-10.md) — the confirmed scheduling input for the two Cloud-hosted intents (comment moderation classification first, flagged media safety status as a rider), with response shapes, hard rules, pre-launch calibration thresholds, and acceptance definitions; authoritative contracts stay in the Toolbox review-set docs it links.
- [Static Analysis Standard v1](static-analysis-standard-v1.md) — shared PHPStan + PHPCS setup for Npcink WordPress plugins: reference config, advisory-to-required promotion rule, and stub/impurity lessons.
- [Provider Split Refactor Standard v1](provider-split-refactor-standard-v1.md) — method, needle-sensitivity inventory, and verification discipline for splitting contract-pinned god classes into facade plus cluster services with zero behavior change.
- [Admin UI Design Standard v1](../admin-ui-design-standard-v1.md) — cross-project admin visual, component, and status-vocabulary standard; authoritative owner is this repository (Toolbox), covering the five wp-admin plugins and the `npcink-ai-cloud` portal.
- [Development Workflow](../development-workflow.md)

Use Core docs only for governance-specific truth:

- `npcink-governance-core/docs/governance-contract.md`
- `npcink-governance-core/docs/operation-classification-contract.md`
- `npcink-governance-core/docs/approval-commit-contract.md`
- `npcink-governance-core/docs/plan-to-proposal-governance.md`
- `npcink-governance-core/docs/decisions/ADR-001-rebuild-core-as-governance-layer.md`
- `npcink-governance-core/docs/decisions/ADR-005-keep-core-independent-and-standardize-channel-adapters.md`

## Feature Intake Rule

Before adding or moving a platform capability, classify it with these fields:

- `entry_surface`: Toolbox, Adapter/OpenClaw, Cloud Addon, or another channel.
- `artifact_type`: suggestion, candidate, review set, handoff plan, proposal
  plan, or governed callback.
- `write_posture`: `suggestion_only`, `local_admin_consent`,
  `strong_local_confirmation`, or `core_proposal_required`.
- `runtime_owner`: local read-only Toolbox, Cloud runtime/detail, Toolkit
  callback, Adapter channel, or none.
- `truth_owner`: the one repository that owns the durable contract.
- `handoff_owner`: the repository that receives the artifact next.
- `verification_gate`: the static, smoke, or cross-repo gate that proves the
  boundary.

Default to `suggestion_only`. Escalate to `core_proposal_required` whenever a
durable WordPress write, batch action, external channel, insufficient preview,
or high-impact operation appears.

## Migration Rule

Do not migrate a scattered norm into this repository just because it is useful
to more than one project. Migrate only the coordination index and owner link.
The detailed rule stays with the repository that owns the underlying authority.

Safe to centralize here:

- cross-repo role maps;
- feature placement rules;
- multi-repo AI session protocol;
- release and quality matrix guidance;
- stop rules that prevent second registries, second approval stores, workflow
  runtimes, provider secret stores, or direct WordPress writes.

Keep in the owner repository:

- Core governance data and lifecycle contracts;
- Toolkit ability schemas, callback contracts, and reusable static workflow
  definitions;
- Adapter channel projections and execution-profile details;
- Cloud Addon credential and signed transport details;
- Cloud hosted runtime, entitlement, provider, Site Knowledge, queue, and
  billing contracts.

## Entry Parity And Write-Lane Rule

Toolkit owns each reusable, versioned static workflow definition. Toolbox may
project it as a fixed button and Adapter may project it into OpenClaw or another
external AI client, but neither projection owns a workflow registry.

For writes, apply ADR-006 before the four Core operation classifications. A
reviewed value in the current article that is persisted only by native
WordPress Publish or Update is `native_editor_commit` and never enters Core.
Plugin-admin batches, external clients, background work, cross-object writes,
media mutation, and hidden post-save execution remain Core-proposal paths.

`wp-magick-toolbox` is independent of `npcink-workflow-toolbox` and is not part
of this platform authority map or its release matrix.

## Pending Platform Decisions

- [`mcp-governance-surface-decision.md`](mcp-governance-surface-decision.md)
  (2026-09, accepted 2026-09-30): the governed MCP surface ships as an
  `mcp` subcommand of the existing `@npcink/openclaw-adapter-cli` package
  (`npcink-ai-client-adapter` `packages/adapter-cli`), stdio first, v0
  read/propose tools only. No new repository is chartered; no WordPress
  runtime changes are authorized for MCP projection.

## Cleanup Rule For Existing Core Docs

Existing Core documents that are governance-specific should remain in Core.
Existing Core documents that describe broader product placement or platform
coordination should not keep expanding there. Convert them gradually into
summaries that point back to this platform index or to the specific product
owner. Do not delete historical Core records; downgrade them to history or
consumer notes when their authority has moved.

## Stop Rules

Stop and write or update a boundary note before implementing if a proposed
change would make any project look like one of these owners:

- second ability registry;
- second workflow registry;
- second approval store;
- second WordPress write executor;
- provider secret store outside its owner;
- workflow runtime, queue, scheduler truth, lease store, or retry owner outside
  its accepted runtime owner;
- Cloud, Cloud Addon, Adapter, or Toolbox as a replacement for Core governance
  truth.

[公开文章检索：站长指南与独立授权验证](public-article-search-guide.md)（区分普通站点与配对开发站）。
