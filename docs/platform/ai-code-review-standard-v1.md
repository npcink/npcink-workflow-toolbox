# AI Code Review Standard v1 — independent Codex only

## Toolbox risk-based review — 2026-12-17

Under `## Risk` write exactly one line `Review risk: ordinary` or `Review risk: high`.
Classify the full diff, not filenames. Billing, permissions, secrets, migrations,
irreversible writes, major architecture and review-gate changes are high risk;
when unsure, choose high. High risk and production require independent Codex review
with `--local-review <receipt.json>`. Ordinary changes may omit review.
Any supplied receipt must pass exact-diff and finding checks. Required CI,
branch protection and operator approvals are unchanged.

## 代码审查决策与交接

**决定日期：2026-12-18。范围：代码审查，不改变 WordPress 业务模型、截图文字识别、用户数据授权或生产审批。**

## 当前规则

不再向第三方审查服务提交代码，不再配置审查模型、密钥或网关；不先调用第三方试错，也不要求提供服务不可用的理由。普通变更仍可按需审查，选择审查时也只用独立 Codex。涉及计费、权限、凭据、迁移、不可逆写入、重大架构、发布规则以及生产发布必须独立审查；有疑问按高风险处理。独立指未参与该变更开发的另一个会话，不是换模型或让开发者另写一份自评。校验器在本地运行，不代表 Codex 本身离线推理。

## 为什么停止旧流程

1. 早期 OpenCodeReview 由 GitHub 工作流触发，后来改为本机脚本请求外部服务。两者都依赖外部端点；本机启动不等于代码不出站。旧审查配置曾发生凭据暴露，归档不包含密钥、请求正文或原始响应。由凭据所有者单独处理撤销和轮换，不复用业务密钥。
2. 2026-12-17 的 Smart Ask 审查收到 HTTP 524，命令约 125.5 秒，脚本上限 180 秒，输入 167705 字符低于 220000 的限制。现有证据不能定位具体网关，也不能证明模型本身故障。旧提交即使内容相同也不能换绑回执。不要通过换模型、重试或伪造成功绕过审查。
3. #483 建立风险分级，普通修改不再强制调用模型。独立复核发现应在自动合并前同时核对目标分支、基线与提交。后续试行独立审查又发现隐藏或冲突的摘要以及模板示例误报，均已补反例。保留这些验证，不保留双轨审查。此前试行版本的审查结论不能直接覆盖本次新改动。

## 发布前操作

1. 开发者冻结基线和最终提交，提供范围、风险和测试证据。审查者用独立会话查看完整差异、相关调用路径、边界及测试，另验二进制文件。未经批准不得提交真实站点资料或凭据。发现缺陷应先处理，提交或基线变化后重新审查。
2. 审查者在仓库外新建私有 JSON，合同为 `independent_codex_review.v1`。字段：`success: true` 表示完成；`developer_thread`、`reviewer_thread` 为不同的小写 UUID；`base_sha`、`head_sha` 为完整提交；`diff_sha256` 为下述完整补丁字节的 SHA256；`review.summary` 非空，写明范围、证据和局限；`review.findings` 为完整数组，无发现填空数组。每项含唯一 `id`（F1、F2…）、`priority`（P0–P3）、`file`、`problem`、`fix`。不要填 `model` 或 `provider_unavailable`。
3. 发布者回读原会话，确认作者独立、提交和发现一致。哈希只能检查一致性，不能证明身份。无法核实原始记录时停止。PR 的 `## Risk` 下仅写一行 `Review risk: ordinary` 或 `Review risk: high`。在 `## AI Review Triage` 下写唯一可见的 `Independent Codex review SHA256: <原始 JSON 文件的小写摘要>`，逐项写 `- F1 fix: 处理方式` 或 `- F1 accept: 接受理由`。不要在正文重复摘要、隐藏内容或使用围栏代码块。原始记录和会话 ID 不发到公开 PR。
4. 使用 `composer pr:publish` 加 `--local-review <记录路径>`。保留 GitHub 必要 CI、生产授权、分支保护和精确 head 检查。首次规则切换不能自我批准，不沿用 #483 的一次性许可。

```bash
# 在已核对的仓库内，BASE 和 HEAD_SHA 均为完整 SHA。使用管道失败即停的 shell。
set -o pipefail
git diff --no-ext-diff --no-textconv --binary "$BASE" "$HEAD_SHA" -- | shasum -a 256
shasum -a 256 "$RECORD"
python3 scripts/local-qwen-review.py --verify "$RECORD" --base "$BASE" --head "$HEAD_SHA" --body-file "$PR_BODY"
```

脚本旧文件名仅用于兼容 Toolkit 的验证调用，不再生成第三方回执。历史实现可从 Toolbox `fca90bd6` 的审查标准、发布脚本及旧工作流追溯，不能作为现行操作手册。其他仓库采用同一原则，但需分别核对其发布脚本；未完成迁移时停止旧调用，不宣称已跨仓生效。

[旧版审查标准与经验归档（仅供查阅）](../archive/2026-12/retired-external-code-review.md)
