# ADR-023 Retire internal scheduled inspection surfaces

- Status: accepted for internal development cleanup
- Date: 2026-12-23
- Scope: Toolbox first removal batch

## Baseline and original entry points

The repository still contained dormant or development-only paths for Nightly Site Inspection,
Scheduled Review, a local WP-Cron dry-run, and a weekly media fingerprint scan. Their
entry points included the `NightlyInspection` module, `Provider_Nightly_Inspection_Service`,
`Rest_Nightly_Inspection_Bridges`, the `scheduled-review` admin sub-tab, the
`npcink_local_automation_runtime_nightly_inspection_dry_run` hook, and
`npcink_toolbox_weekly_media_fingerprint_scan`.

## Removal reason

The project is in internal development with no real users. These paths represented an
obsolete product stage, duplicated operational/scheduler concepts, and exposed counters,
retention, retry, preview, or cron terminology that could cause another AI to restore a
paused feature. Keeping them hidden was not enough: their classes, routes, settings,
translations, tests, and composer smoke commands continued to increase maintenance cost.

## Retained boundaries

This removal does not delete:

- per-request media source-fingerprint validation and manifest digests used before a
  reviewed media handoff;
- Cloud Addon Site Knowledge ownership and legacy-state cleanup;
- generic request-context checks for WordPress cron/admin/REST traffic;
- historical evidence and archived decision records.

## Replacement entry points

- Manual Site Check remains the only local site-check entry point.
- Cloud Admin/CLI remains the development diagnostic entry point.
- Site Knowledge indexing/search remains under its existing Addon/Cloud contract.
- Media write safety continues to use exact-manifest and per-item fingerprint checks.

## Verification and rollback

Before each deletion, search the repository and cross-repository compatibility docs for
callers. Remove only dedicated scheduled-inspection code and its tests; do not remove
shared safety or search paths. Run `composer test:all`, uninstall cleanup, and a local
WordPress activation smoke. The recovery condition is a new approved product contract
with a real consumer, a current cross-repository compatibility entry, and fresh user
or operational evidence; re-adding a hidden setting is not sufficient.

## 给后续 AI：这是撤销，不是等待接通（2026-12-23）

基线 `e53869ea`，独立归档 `86ecd239`，周扫移除 `14a5897c`、`5417ebaa`。本决定覆盖 ADR-004 的排程例外、ADR-005、旧试用手册和 11 月的暂停说明；不覆盖通用审核、恢复或计费契约。可用 `git show e53869ea:相对路径` 追溯旧实现，不要按旧测试或翻译补回入口。

| 原入口 | 原链路和撤销范围 | 现在怎么做 |
| --- | --- | --- |
| `site_check_tab=scheduled-review`、`nightly_inspection_preview=1`、`admin_post_npcink_toolbox_download_scheduled_review_dry_run` | Admin_Page → Snapshot_Collector → Rule_Scorer / Morning_Brief_Builder → Manual_Dry_Run_Planner。曾以 nonce 保护预览和 JSON 下载；隐藏高级设置不影响已保存的开关。移除整条链、七项设置及每日 `Basic_WP_Cron_Dry_Run`。 | 在 Site & Ask 使用 `toolbox_support=site-check` 或 `site_check_tab=current-check` 手动检查。旧预览参数本身不触发扫描。 |
| `/nightly-inspection/cloud-batch`、`/{run_id}`、`/result`、`/retry`、`/nightly-inspection/cloud-runtime-entitlement` | 原提交/重试已在采样前拒绝，但按 ID 查状态、结果合并和读权益仍可经 Addon 调用。移除六个方法/路径组合、专用 scope、Provider/REST 桥、Cloud_Batch_Result_Merger、状态投影、JS 轮询及用量展示。 | 不再从 Toolbox 查历史。必要的运行排障由有权限的 Cloud 运维入口处理，不承诺旧运行可恢复。 |
| `/flows/nightly-inspection-review-plan`、`npcink-toolbox/build-nightly-inspection-review-plan` | Abilities / Rest_Flow_Plan_Bridges → Provider_Workflow_Plans_Service。原本只生成阻塞的人工审核计划，不是执行器。上游晨报消失后移除专用计划、注册和契约表条目。 | 其他工作流仍走原审核路径；不自动转换旧计划或写入内容。 |
| `Media_Fingerprint_Scan` | 原本在 init / REST 安排周扫，取近 7 天及已有证据的候选（最多 100），对比站点知识指纹，差异触发 `npcink_abilities_toolkit_media_file_version_changed`。撤销周期扫描、候选查询及逾期提醒，不撤销通用变更事件。 | 依赖正常变更通知及明确的识别流程。绕过 WordPress 直接替换磁盘文件时，不再承诺后台主动发现。仅在出现真实漏检证据后重新评估。 |

**不能连带删除**：`Rest_Media_Derivative_Previews` 复核源文件，`Smart_Ask_Media_Batch_Preview` 校验清单摘要；`Media_Recognition_Continuation` 仍用 Addon 通用 run/result 读取。站点知识归属投影、脱敏环境清单回答、手动 Site Check 和权限检查都有独立调用方。`cloud_inspection` 仍阻止独立的 Site Ops Cloud 分析，不是恢复晨报的开关。

### 跨仓边界与切换顺序

- 只读核对本机 `origin/master`：Cloud `384d3ac6` 的 `_billing_mixin.py` 与 `app/api/routes/entitlements.py` 仍投影 `pro_cloud_runtime`，包括 `max_nightly_inspection_runs_per_period`、`used_nightly_inspection_runs`、`remaining_nightly_inspection_runs`。权益响应固定不可用、不强制限额、剩余为零；这是历史兼容字段，不是搜索计费或执行证据。
- Addon `02db8be` 的 `class-cloud-entitlement-summary.php`、`class-cloud-settings-page.php` 仍消费上面的投影；`class-cloud-site-knowledge-runtime-bridge.php` 仍提供周扫候选过滤器。先在 Addon 归档并撤销专用消费，再核对其他客户端、Cloud 序列化与计费测试，最后才可收缩 Cloud 响应。不得清历史账本、删除共享传输或放宽拒绝策略。两个仓库未随本候选修改，跨仓发布前仍需精确 SHA 矩阵和独立审查。
- 119 只读 `wp119 option get home` 为 `http://127.0.0.1:18020`，`wp119 cron event list --fields=hook` 可见旧周扫，未见每日预览。源码删除不会撤销数据库中已有事件。获准切换后先备份事件参数、周期及时间，确认旧插件不再注册，再仅清理本页顶部两个精确 hook 并复查；不停止系统 cron，不动媒体续跑或索引。`uninstall.php` 保留旧 hook 和旧预览选项清理；不要为了清任务卸载插件。无需新增常驻迁移或每次搜索查 cron。旧设置读取按白名单忽略，保存时不再写回，升级不主动清库。
- 回退：若手动检查、识别续跑或权限回归，停止切换，恢复切换前同一套插件文件和资源，按备份核对事件、避免重复排程。若已保存新设置，旧键不能靠代码回退自动恢复。不得借回退重新启用付费执行。

### 本地验证记录（2026-12-23，含本节的移除提交）

- `composer test:all` 通过（静态契约 4,295 项，含旧入口缺失及手动检查保留；另有原生文章 AJAX 85 项、媒体 AJAX 45 项、权限、卸载、智能提问与媒体行为测试）。`composer validate --no-check-publish`、`msgfmt --check`、`git diff --check` 和后台脚本及两个 Site Ops 浏览器脚本的 `node --check` 通过。
- 复核 `includes/`、`assets/`、插件入口、模块、Composer 和翻译源，无旧巡检名称或周扫 hook；卸载清理、负向测试与历史记录有意保留标识。浏览器回归增加旧书签不得打开巡检、手动检查刷新仍可用的断言，未在共享站运行。
- 仅本地源码候选；未进行 119 部署、激活、事件清理、真实浏览器验收、跨仓 CI 或生产发布。此记录不证明搜索提速。

### #527 后续核对（基线 ee967145）

PHPStan 报告 `Admin_Page::render_start_status_item` 未使用。父版本 `1a2d1fde` 的四个调用均在已撤掉的巡检预览，现只剩私有定义。计划移除该专用输出，保留手动站点检查和 `render_start_status_row`。`Rest_Flow_Plan_Bridges` 已少一次 `get_params` 检查，基线仅从 6 收紧至 5，不新增忽略。以调用方搜索、PHPStan 前后差异和 Toolbox 合同验证；如发现独立消费者，回退此补丁，不恢复定时执行。

`65714be` 归档后删除私有方法及仅由它生成的六条 CSS 规则，收紧上述基线。另发现周扫方法的旧返回注释误挂在保留的 `toolkit_media_inventory` 上，已按实际返回修正为 `array|WP_Error`，不改执行逻辑。`composer test:all` 通过；修正注释后 PHPStan 全量通过（此前 14 条，含错误返回类型影响的下游推断），未增加排除项。未重新部署 119。
