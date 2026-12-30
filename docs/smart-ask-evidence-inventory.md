# 只读能力与出站字段清单 · 2026-12-15

来源：隔离安装 `wp_get_abilities()` 180 项，含 41 项 Toolkit 写入/破坏性能力（直接排除）。只读候选 139 项 = WordPress Core 3 + Toolkit 125（`known_pack_map` 115 + 独立评论能力 10）+ Toolbox 11。**原试点开放 15，未开放 124**。这是注册快照和安全筛选，不代表 139 项均已实跑。仅对允许项执行真实 WP 读取与字段投影测试。没有第三方工具或基于 `readonly` 自动授权；新增注册一律不开放。具体流程见[试点合同与验收](smart-ask-evidence-pilot.md)。

## 另行授权的公开文本候选（下方仍为原试点基线）

在同一 139 项快照上，仅 `NPCINK_TOOLBOX_SMART_ASK_EVIDENCE_PILOT` 时最多开放下表 15 项，余 124 项。另开 `NPCINK_TOOLBOX_SMART_ASK_PUBLIC_TEXT_PILOT` 且 Toolkit 支持、能力已注册且符合只读要求时，增加 `npcink-abilities-toolkit/get-post`（模型别名 `get_post`），最多 16 项，余 123 项。`NPCINK_TOOLBOX_SMART_ASK_QUERY_PILOT` 只改变已有工具的查询方式，不再增加 ID。正文、静态字符数、手填摘要、评论开关、标签和本地来源链接可单选；不给原始 HTML、作者资料、后台链接或任意元数据。`list-posts` 另有有界静态正文匹配，`list-comments` 可单独统计待审，空 ALT 缺省限定图片。附件说明与 ALT 独立；两种筛选的 false 均代表不筛选。未经审计的注册仍不开放。

仍无证据：修改历史与修改人、访客/阅读量、评论原话、页面实际渲染和图片所表达的内容、插件明细与执行历史。文章日期、评论数、附件计数、计划队列和检查阈值不能替代这些事实。未知、拒绝、范围不完整均不能写成不存在。

## 允许项：来源 / AI 能请求什么 / 能看到什么

以下无前缀项属于 `npcink-abilities-toolkit/`。工具别名由能力名生成，结果保留规范来源。共同元数据为 `source/scope/observed_at/status/coverage/meaning`。只提供当前请求内的引用而非对象 ID。

| 能力 | 可请求 | 允许返回 |
|---|---|---|
| `core/get-site-info` | language | 站点语言 |
| `core/get-environment-info` | environment、php_version、wp_version 单选 | 对应单值，无数据库标识 |
| `site-info` | language / timezone | 对应单值，无名称、地址或描述 |
| `count-posts` | post / page，强制 publish | total，含有密码的已发布对象，但无对象信息 |
| `list-posts` | 类型、标题搜索、发布时间/修改时间区间、分类/标签引用、排序、分页、字段或统计维度和指标 | 无密码公开内容默认标题，可选日期、分类及评论数；或只给过滤总量、分组统计和覆盖范围 |
| `list-post-types` | 是否含内建类型 | 公开类型标识，最多 20 |
| `list-taxonomies` | post / page | 公开分类法标识，最多 20 |
| `list-taxonomy-terms` | category / post_tag、搜索、空项、分页和字段 | 名称、关联数、引用、总数、页号和截断标记，关联数不可简单相加 |
| `list-comments` | 全站或本轮文章引用，强制 approve | total，无评论、邮箱、昵称或 IP |
| `list-media` | 媒体类型、空替代文本/说明筛选 | total，无文件名、地址或二进制 |
| `list-post-image-references` | 文章引用、最小大小、是否排除特色图 | 匹配数、大小未知数、未解析数、扫描是否截断 |
| `get-article-publish-preflight-context` | 单篇 `reference`；development 查询试点也可传本轮 `references`（1–5 个不同文章引用，CSV） | 单篇仍返回所选检查与严重度。批量只返回引用、手动摘要/特色图片/分类的所选布尔值和未知字段，无正文；下表原始批能力仍不开放 |
| `get-post-seo-geo-readiness` | 文章引用、检查项 | 六项检查中所选的元数据、分配状态或启发式条件布尔值，不含关键词值或建议文本 |
| `get-environment-snapshot` | runtime / plugins / volume / cache_and_debug / load 单选，区内选字段 | 版本、限额及布尔状态；插件数；内容规模；缓存调试开关；可见主机负载。无路径、插件行或日志 |
| `wp-ops-diagnostics-detail` | plugins / database / cron_events / opcache 单选，区内选字段 | `Smart_Ask_Read_Metadata::operations_diagnostics()` 的 summary_fields，排除明细、任务参数和日志 |

## Cloud / Toolbox 路径判断

Cloud 的模型与签名传输已复用，不是另一个站点读取器。四个现有 pack 的 QA 接口会再次生成回答，不能当作无副作用的原始证据提供者。公开内容答案和站内知识搜索可能包含正文片段、链接或另一次推理；知识状态 `site_knowledge_status.v1` 是跨服务读取，尚未验证本轮最小出站与结果投影，暂不开放。外部网络搜索和图片源不属于本站数据；计划、工作流、夜间巡检不作为读取工具。保留原调用方，不恢复暂停项。

## 方案 C：当前 16 项的来源与转换复核

上表 15 项加 `npcink-abilities-toolkit/get-post` 为本轮完整开放面。REST 的真实交集使用能力已注册、可信只读注解和 Toolkit `policy()`；Toolbox `tools()` 将既有 ID 转别名（两个 Core 前缀保留），把枚举说明扁平化给 Cloud、验证混合 `scope_quote`，不创建第二能力；Toolkit 按真实 schema 作类型、字段、日期、当前引用与访问检查。下表聚焦参数是否重复及不可混用的含义（完整字段仍见上表和 `Smart_Ask_Projection.php`）。

| Alias | 本地实装与转换／和邻近工具的边界 |
|---|---|
| `core_get_site_info` | Core `get-site-info`，`field` → `fields[]`；仅语言；语言标记可与 Toolkit 值格式不同。 |
| `core_get_environment_info` | Core `get-environment-info`，单独取实际环境或版本；配置快照不等于环境类型。 |
| `site_info` | Toolkit `site-info`，注册回调后仅投影指定语言或时区；不发站名、地址等。 |
| `get_environment_snapshot` | Toolkit，`section` / 可选 CSV 选择当前配置／规模字段，值域非诊断明细。 |
| `wp_ops_diagnostics_detail` | Toolkit，同样节／字段但只投影允许摘要；队列不是执行历史，插件数不是明细。 |
| `list_post_types` | Toolkit，仅公开类型，`include_builtin` 为原开关，限制暴露数量。 |
| `list_taxonomies` | Toolkit，`object_type` 限当前文章/页面，公开 taxonomy 名称是发现证据，不是术语总计。 |
| `list_media` | Toolkit，旧无 mode 总计保留；显式 mode→受限本地查询；日期含首末日，只有 list 可页/排序，detail 绑定当前图片。 |
| `list_post_image_references` | Toolkit，当前文章引用→本地 `post_ids`，汇总图像引用，不替代媒体库存。 |
| `list_taxonomy_terms` | Toolkit，taxonomy、名称、分页，WP 关联数和术语筛选总量不是公开无密码文章数，不能与日期子集互减。 |
| `list_comments` | Toolkit，省略 mode 保留历史口径；显式 `count/group` 支持 `post_type=post/page`，只 group 分页；count 可按 `list_posts` 或评论组本轮引用精确取数，不返回父对象类型猜测、评论原话或私密字段。 |
| `count_posts` | Toolkit，按类型取发布总数（含密码），不能代替 `list_posts group_by=all` 的公开无密码总数。 |
| `list_posts` | Toolkit，`title` 为轻列表，分类/标签引用只对 article。发布时间与修改时间各有独立含边界筛选。窗口统计／正文匹配是本地例外，非完整关联数。 |
| `get_post` | `npcink-abilities-toolkit/get-post`，当前 `list_posts` 签发引用→本机对象、可选字段及正文 offset；不能读取评论组／媒体句柄；本地链接不出站。 |
| `get_article_publish_preflight_context` | Toolkit，文章引用转对象，投影存在/阈值，不替代完整详情或可发布结论。 |
| `get_post_seo_geo_readiness` | Toolkit，同样文章引用，只保留请求检查布尔值；不是 SEO 效果或实时外部排名。 |

## 未开放项（逐个列名，按组给出拒绝依据）

**article_workflow_context（23）**：文章编辑、草稿、分析及计划可能含原文与编辑上下文。

`build-article-audio-adoption-plan`、`build-article-block-plan`、`build-article-optimization-apply-plan`、`build-article-optimization-report`、`build-article-production-fingerprint`、`build-article-single-optimization-suggest`、`build-article-style-profile`、`build-article-workflow-context`、`build-content-metadata-apply-plan`、`check-article-production-duplicate`、`compose-article-draft-result`、`compose-article-optimization-apply-result`、`compose-article-production-result`、`extract-reference-post-style`、`get-bulk-publishing-checklist`、`get-content-publishing-checklist`、`get-old-article-refresh-context`、`get-post-publish-risk-report`、`get-publishing-calendar-context`、`get-site-style-baseline`、`read-post-optimization-context`、`resolve-article-publication-decision`、`review-article-output-light`。

**comment_extensions（10）**：评论正文、审核、提及与队列上下文不开放。

`build-comment-mention-reply-suggest`、`build-comment-moderation-batch-suggest`、`build-comment-moderation-suggest`、`compose-comment-mention-reply-result`、`compose-comment-moderation-batch-result`、`compose-comment-moderation-result`、`get-comment-action-priority-queue`、`get-comment-compliance-handoff`、`get-comment-queue-health`、`read-comment-trigger-queue`。

**content_operations（8）**：跨对象报告、未发布内容及修复建议尚未分离统计和明细。

`build-content-inventory-fix-plan`、`build-nonproduction-content-cleanup-plan`、`get-content-inventory-health`、`get-content-refresh-opportunities`、`get-nonproduction-content-inventory`、`get-revision-change-risk-report`、`get-site-operations-dashboard`、`get-site-topic-coverage-report`。

**core（1）**：账户资料与身份信息不出站。

`get-user-info`。

**core_wordpress_read（基础 14，公开正文试点 13）**：这是 Toolkit 分组名，不是 WordPress Core 命名空间。其中 `npcink-abilities-toolkit/get-post` 仅在上文公开正文试点条件下移出本组，且仅开放投影，不开放原始正文。其余 13 项始终排除。用户、对象、原文、元信息及重复检索等缺少独立最小投影。

`get-menu`、`npcink-abilities-toolkit/get-post`（仅基础清单排除）、`get-post-blocks`、`get-post-context`、`get-post-meta`、`get-post-stats`、`list-menus`、`list-post-revisions`、`list-users`、`propose-post-excerpt`、`resolve-post-metadata-plan`、`resolve-post-target`、`search-post-meta`、`search-posts`。

**media_governance（24）**：资产、候选、路径、审核及变更计划超出纯统计范围。

`build-flagged-media-removal-plan`、`build-image-candidate-adoption-plan`、`build-image-candidate-review-artifact`、`build-inline-image-blocks`、`build-media-adoption-enhancement-plan`、`build-media-adoption-preflight-summary`、`build-media-alt-apply-plan`、`build-media-alt-caption-review-set`、`build-media-derivative-batch-plan`、`build-media-derivative-cloud-request`、`build-media-inventory-fix-plan`、`build-media-optimization-plan`、`build-media-reference-repair-plan`、`build-media-rename-plan`、`build-media-replacement-plan`、`build-media-seo-assets`、`build-media-settings-reference-repair-plan`、`get-media-cleanup-opportunities`、`get-media-inventory-health`、`inspect-media-asset`、`list-media-backups`、`optimize-media-metadata`、`position-inline-image-blocks`、`resolve-media-attachment-by-url`。

**npcink-toolbox（11）**：见上文 Cloud、外部服务及计划边界。

`answer-site-content`、`build-article-batch-write-plan`、`build-article-media-batch-write-plan`、`build-article-write-plan`、`build-nightly-inspection-review-plan`、`build-site-knowledge-review-plan`、`cloud-web-search`、`get-content-discoverability-context`、`get-site-knowledge-status`、`search-image-source`、`search-site-knowledge`。

**page_governance（18）**：页面结构、模板、区块及编排不在只读摘要内。

`build-block-theme-site-plan`、`build-pattern-page-plan`、`compose-gutenberg-block-plan`、`evaluate-gutenberg-recipe-suite`、`get-block-theme-context`、`get-gutenberg-block-capability-catalog`、`get-page`、`get-page-structure-health`、`get-template-blocks`、`get-template-part-blocks`、`inspect-block-theme-surface`、`inspect-gutenberg-composition-contract`、`inspect-page-structure`、`list-pages`、`list-pages-tree`、`review-block-editor-surface`、`review-pattern-page`、`route-content-intent`。

**seo_geo_support（6）**：链接、SEO 报告及文本建议尚无独立摘要投影。

`geo-analyze`、`get-internal-link-graph-health`、`get-internal-link-opportunity-report`、`get-seo-geo-gap-report`、`resolve-internal-link-targets`、`seo-report-context`。

**taxonomy_governance（6）**：单项详情、建议和合并计划未批准出站。

`build-taxonomy-tag-review-set`、`get-taxonomy-consolidation-suggestions`、`get-taxonomy-inventory-health`、`get-term`、`propose-post-taxonomy-terms`、`suggest-post-taxonomy-terms`。

**wordpress_diagnostics（1）**：较宽的诊断摘要，使用已限定分区替代。

`wp-diagnostics-summary`。

**workflow_definitions（2）**：工作流定义不是本站事实。

`get-workflow-recipe`、`list-workflow-recipes`。
