# ADR-009: Separate Cloud Source CI From M4 Runtime Acceptance

> 旧 M4 流程已退役，仅作历史参考。当前流程见[共享验收](../platform/shared-development-acceptance.md)。

## Status

Accepted.

## Date

2026-07-24.

## Context

The shared development architecture keeps Git and source truth on the MBA/M5
and uses M4 Docker for builds, runtime tests, and preview. The central
cross-repository matrix still ran `npm run check:fast` inside the local Cloud
checkout. That command invokes Docker Compose, so an intentionally Docker-free
MBA was reported as a Cloud code failure.

Replacing the command with an unconditional remote M4 test would create a
different false claim: M4 may still be running an older revision. A passing
remote test is evidence only for the deployed revision, not automatically for
the current local or GitHub revision.

## Decision

The matrix uses two explicit Cloud evidence authorities:

1. `composer quality:matrix:run` validates the clean Cloud worktree's exact
   `HEAD` through GitHub source checks: backend, frontend, secret scan, and
   Python plus JavaScript/TypeScript CodeQL.
2. `composer quality:matrix:m4` additionally requires M4 to report that exact
   revision as accepted and clean, verifies service/HTTP status, and then runs
   the full remote contract/domain gate.

The default matrix never deploys or synchronizes M4. Revision mismatch is
reported as `needs_deploy`; unavailable GitHub, SSH, or M4 evidence is
`blocked_environment`; pending or absent exact-SHA source checks are
`needs_validation`. These states are distinct from a test failure.

M4 deployment remains an explicit Cloud repository operation. The matrix is an
evidence reader and test dispatcher, not a second deployment control plane.

## Alternatives Considered

### Keep local Docker as a requirement

Rejected because it contradicts the adopted MBA/M5 source plus M4 runtime
architecture and duplicates a heavy local environment.

### Always run the remote M4 test

Rejected as the default because a stale M4 revision could produce a false
positive and every central closeout would incur the full remote test cost.

### Automatically deploy M4 from the matrix

Rejected because a read-oriented cross-repository gate must not silently mutate
the shared preview runtime.

## Consequences

- Normal cross-repository closeout no longer requires MBA Docker.
- GitHub CLI authentication and network access are required for exact-SHA Cloud
  source evidence.
- Dirty or unpushed Cloud work cannot be declared source-validated.
- M4 runtime acceptance is explicit, revision-bound, and slower.
- Operators receive actionable states instead of environment failures being
  mislabeled as code failures.

## Verification

Run:

```bash
composer test:cloud-gate-evidence
composer quality:matrix
composer quality:matrix:run
composer quality:matrix:m4
```

The M4 command is expected to return `needs_deploy` until the exact Cloud
revision has been deployed and accepted.

## Rollback

Revert the focused matrix commit. Do not restore an implicit local Docker
requirement without revisiting the MBA/M5 and M4 architecture decision.

## 退役前归档（2026-12-23，基线 bf009ea5）

M4 已退役，旧决定仅保留「源码与实机验收分开」。拟移除 `composer quality:matrix:m4` → `--cloud-m4` → `scripts/check-cloud-m4-runtime.php`：原实现先查干净版本和 GitHub 检查，再取 Cloud `m4:preview:status` 对照版本及已接纳标记，最后调用 `m4:preview:test -- --full`。活动矩阵外未见这组可选字段的代码消费者；历史报告不改。保留 `quality:matrix:run` 精确 SHA 源码门禁，实机另按[共享验收](../platform/shared-development-acceptance.md)核对 119 版本和真实路径，不以 CI 或状态代替。验证旧参数拒绝、源码成功与失败、路径覆盖和报告。仅当再次明确启用 M4 并复核其部署及测试协议才重开；代码可按基线恢复，不自动操作机器。

本地结果：按 `cc3c137f` 归档移除可选入口及专属输出，旧参数退出 2。源码证据与路径行为测试、静态合同及只读 JSON 报告检查通过。未运行远端测试、部署或改变合并要求。
