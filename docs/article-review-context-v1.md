# Article review logic and context-risk delivery v1

> v1 为历史实现。当前开发契约为 v2，三仓配套，见[职责调整归档](article-review-context-v1.md)（文末）。

Status: merged in Toolbox #359, Addon #339 and Cloud #1335, 2026-11-01.
The [development acceptance](article-review-context-acceptance-2026-11-01.md)
separates model, installed browser, clean-master M4 and source evidence. The
24-case initial screen retains one unavailable news control. Production and
broad accuracy remain unverified. Language-only requests/results stay compatible.

## Contract and compatibility

No new endpoint, ability, profile, registry, database, retry or model binding.
Keep `npcink-toolbox/review-article`, `wp-ai.editorial`,
`article_review_cloud_request.v1` / `article_review_cloud_result.v1`.
`checks` is a nonempty, unique ordered subset of `language,logic,content_risk`.
Canonical JSON SHA-256 includes this exact selection. Unsorted/unknown/duplicate
checks fail before signing/provider execution. Existing language-only clients
retain their old finding shape and `not_checked/not_supported` for other checks.
New clients need all three updated source components; an older server/Addon
fails closed with the advisory section unavailable, without automatic fallback
or silently claiming a completed language/logic/risk check.

The original bounded exact-text/UTF-16/hash, pii/no_store, inline 30-second,
retry-zero, fallback-disabled policies and output limits remain unchanged.
No external search, fact checking, WordPress write, saving, publishing, policy
approval, publication blocking or automatic correction is added.

## Extended analysis and strict output

Language kinds remain sentence/punctuation/reference/redundancy. The prompt
suppresses subjective unnaturalness, modifier/coordination preferences and
style-only improvements without a concrete language defect. Preserve the
observed normal-sentence false alarm as a regression, plus fresh controls.

Logic kinds: contradiction, numeric_consistency, inference_gap,
needs_verification. Every logic finding requires `scope=within_block` or
`across_blocks`. Contradiction/numeric/inference findings require at least two
different exact quotes. Across-block scope requires two distinct body blocks;
within-block scope must reference one block. Numeric explanations must consider
period, unit, base and population/sample. Needs-verification asks the author to
check a concrete unsupported claim; it does not certify outside facts.
Evidence constraints verify structure, not the model's semantic judgment.

Risk kind: sexual_context_review only, with required context in
medical/educational/news/literary/commercial/unknown. Sensitive words alone do
not justify a finding. Normal medicine, health education, news and literary
analysis need negative controls. There is no safe/unsafe publication verdict.

For requests other than exactly `["language"]`, provider JSON has exactly
`checks` and `findings`. Checks contains exactly the requested categories;
each status/reason pair is completed/none, partial/analysis_incomplete, or
refused/provider_refused. Language-only provider JSON stays findings-only.
Findings retain kind/evidence/reason/review_direction, adding only `scope` for
logic or `context` for risk. Cloud computes check/id/UTF-16 locations and the
fixed warning/context_needed/operator_review_only_no_insert fields.
No finding may belong to an unrequested or refused category. Unknown/action
fields reject the whole result. Missing quotes, inadequate distinct evidence
or wrong scope hide the entire finding and mark its category partial/invalid_output.
Other categories preserve their status. Model completion is bounded self-report,
not exhaustive coverage or calibrated certainty.

Toolbox independently validates category, schema, exact quote, scope and context.
Each unique body quote has a read-only Locate action. Existing monotonic edit
invalidation also disables every cross-paragraph location after any edit/Undo.
Partial, refused, timeout and unavailable are disclosed; local preflight stays
usable. No empty response can become a statement that the article is correct,
safe, externally verified or approved for publication.

## Acceptance plan and evidence limits

Freeze synthetic cases before model calls, including useful logic/risk positives,
normal differing periods/units/samples, medical/educational/news/literary controls,
prompt injection, old language-only input and normal modifier/coordination prose.
Record every invocation and initial outcome. Do not selectively retry quality
failures or relabel correct controls. Use exact run_id and source identities.
Source tests cover privacy persistence and old/new signed API behavior; model
and browser acceptance use separate receipts. Customer articles, OSS real writes
and production deployment remain outside this task.

## Toolbox implementation and focused gates

The `publish_preflight` snapshot adds explicit checks. Snapshots that omit checks
keep the old language-only path. Existing section/artifact identifiers and REST
permissions remain stable. The result renderer shows per-category status and
all evidence quotes with read-only location; context labels do not exempt risk
or approve publication. Existing report generation/freshness guards apply.

[24 frozen synthetic cases](article-review-context-cases-v1.json) are a bounded
development screen, not broad accuracy or an independent reference standard.
Use the manual `tests/smoke-article-language-quality.php` runner with this fixture;
case-level checks preserve the old language compatibility probe. CI never calls
a model. Gate: test:all, PHPCS/PHPStan, metadata/wporg; focused cross-repo bridge
and editor browser evidence separately.

## Source and offline browser checkpoint

Cloud focused domain/signed API/normalization: 73 passed, including pii/no_store
persistence and independent refusal. Addon test:all, strict guard behavior and
PHPStan passed. Toolbox full test:all, PHPCS, PHPStan and metadata/wporg passed;
bridge uses real Toolbox/Addon/Cloud validators with synthetic provider output.
The browser checkpoint used intercepted candidate assets and offline reports,
not installed-new-source or live-model evidence. Exact collection, both logic
locations, post-edit/Undo invalidation, late results, partial/limit/refusal/error
feedback passed with zero post writes and unchanged saved synthetic source.
Disposable drafts 283024 (failed fixture) and 283025 (passing run) and temporary
sessions were removed. The first partial-display test exposed an inconsistent
fixture status after switching to fully covered logic blocks; fixing the fixture
to partial resolved the test. No failure is omitted as a successful first run.

Cloud doc reachability was additionally attempted after the local month rollover;
it reports seven unrelated October root-doc retention entries. They were not
moved or relabeled in this module; focused Python/type/API gates passed.
This paragraph is the historical source/offline checkpoint. Subsequent real-model,
installed-browser, no-store audit and merged-master evidence are recorded in the
[2026-11-01 acceptance](article-review-context-acceptance-2026-11-01.md).
Addon #340 adds ten seconds of HTTP receipt headroom without extending the
30-second model budget or retrying a failed quality case.

## 2026-12-23 文章审阅 v2：职责调整归档（实施前）

基线 Cloud 6aa041fd、Addon dc9911a、Toolbox 2e068de5。原发布前检查由
Rest_Editor_Content_Support 经 Addon normalize_toolbox_article_review_request
签名到 `/v1/runtime/execute`，Cloud `article_review/contract.py` v1 持有两份提示词，
按 kind 分类、审核跨度、生成严重度与操作策略，Toolbox 又按原文、类别和跨度复核。
无外部用户，决定删除重复实现而非停用审阅。通用文本调用不能替代现有的快照定位和隔离策略。

计划：Toolbox PHP 固定生成指令（非 REST 入参），Addon 校验、签名，不解释业务。
`article_review_cloud_request.v2` 哈希绑定 [版本,语言,checks,instruction,块三元组列表]，
指令最多 4096 UTF-8 字节。扩展模型输出每条声明 check，纯语言保持原模型格式。
Cloud 保留严格 JSON、所选类别覆盖、UTF-16 引文定位和资源限制；
`article_review_cloud_result.v2` 不再赋予 id、严重度、不确定性或操作权限。
Toolbox 判定类别、语境和证据充分性并生成原只读报告；不搜索、改稿、保存或发布。
保持 wp-ai.editorial、pii/no_store、30 秒、零重试、禁回退和既有预算计费。

验证计划：离线三仓往返、单项和组合、错版/伪造/拒绝、无写入与脱敏测试。
经另行授权后同窗按 Cloud → Addon → Toolbox 切换，错版仅审阅不可用，本地检查继续；
不做双读。若错判、外发或计费异常，停用调用并反序整组还原上述基线对应变更，
仅凭真实任务失败或上游协议变化重开，不从历史 v1 文档复原第二份提示词。

### v2 本地实施回填（归档 612da183 后）

现由 PHP 按检查项构造固定指令，忽略客户端同名值；扩展请求每条模型发现须标明 check。
Cloud 不生成操作策略，Toolbox 复核 kind、scope、context、引文和跨度，异常项隐藏并计入
partial，不影响其他已完成类别。离线桥和质量脚本已按现行函数签名传入经验证的块。
本机 `article-review-cross-repo-contract.py --extended` 六例、编辑器行为、PHPCS、PHPStan
通过。未调用真实模型、未在共享站部署；旧质量回执不能代替 v2 的模型与人工验收。
