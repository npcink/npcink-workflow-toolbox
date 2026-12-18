# WordPress 原生搜索增强｜AI 接手说明 · 2026-12-17

**状态：隔离开发试点，默认关闭。** 本次仅批准文章、媒体两个原生场景分阶段验证。仍遵守[开发冻结](development-freeze-2026-11-09.md)和[产品边界](boundary.md)。不新建搜索后台，不替换 WordPress 原生关键词搜索，不恢复其他暂停功能。

## 当前范围

- 仅在隔离 WordPress `local` / `development` 明确设置 `NPCINK_TOOLBOX_NATIVE_ARTICLE_PILOT=true`。移除常量即可关闭入口与 AJAX。不得为了测试自动开启站点交付。
- 文章列表保留原关键词搜索。点「按描述查找」才展开独立表单；提交后仅显示本地标题、日期和编辑/查看链接。浏览器按服务端 20 秒预算另留 5 秒传输时间。修改问题或关闭表单即丢弃旧结果，不自动重试。
- 只允许 `manage_options` + `edit_posts` 且已授权交付；服务端检查 nonce；原始和清理后的描述若命中凭据规则、长串 pk-/sk- 或 Bearer 令牌，返回 422，不回显、不请求 Addon。Cloud 返回的是 ID，不是本地授权。搜索不写入、不触发索引或交付。
- Addon 负责签名，Cloud 负责索引、向量、排序与计量。固定 `site_knowledge_search.v1`、`wordpress_native_articles_v1`、`site_search`、`document`、最多五条，限定 `post_types` 和 `source_types` 为 `post`、`status` 为 `publish`。以 Cloud `docs/site-knowledge-runtime-contract-v1.md` 为准。

## 原生文章响应

入口仍默认关闭。`includes/Native_Article_Search.php` 调 `npcink_cloud_addon_dispatch_site_knowledge_runtime()`，沿用上方 v1 固定请求，`retry_max=0`、`policy.allow_fallback=false`。Addon 负责签名；不要用可能裁剪错误行或证据的通用结果投影，也不要修改 Smart Ask、站内链接、媒体或通用搜索合同。WP 不选模型、不检查 Ollama 品牌、不发第二次请求。

先校验原始 `status=ok`、`data.status=succeeded`、非空 `data.run_id`。`data.result` 必须为 `status=ready`，明确返回 `search_surface=wordpress_native_articles_v1`、`intent=site_search`、`result_granularity=document`、`write_posture=suggestion_only`、`direct_wordpress_write=false`（缺失或 null 均拒绝）、`results` 和 `rerank`。不能从请求补齐证据。Cloud 负责站点隔离、授权、就绪和证据过滤；结果每行 `source_type=post`，正整数 `post_id === source_id`，不得重复。`rerank.candidate_count` 是过滤、按文档去重后且截断前的有效文档数，本入口返回 `min(5, candidate_count)` 条。

|状态|接收条件和行为|
|---|---|
|`skipped/no_candidates`|零候选、空列表，200 未匹配。|
|`skipped/not_enough_candidates`|有候选，但仅一篇或各组无需重排，按返回顺序。|
|`disabled`|有候选但重排配置关闭（也可能仅一篇），按原顺序。|
|`applied`|至少两篇，非空 provider，实际重排成功；不绑定品牌。|
|`failed`|至少两篇，`fallback=vector_order`，`reason` 为 `timeout`、`busy`、`invalid_response` 或 `provider_error`。Cloud 恢复全部原始向量顺序；WP 不再排序，向用户提示重排不可用。|

旧响应、`abstained`、重复 ID、状态矛盾、召回失败或范围错误均在本地对象读取前返回 503，不伪装成无匹配。整个响应通过后才按序取本地文章，跳过删除、非文章、非发布、密码保护及无 `edit_post` 权限的对象。私有 AJAX 成功数据仅 `{items, degraded}`，只显示本地标题、日期和链接，不透传模型、运行标识、错误详情或远端正文。保留原关键词搜索。

## 如何验收

- `php tests/native-article-search-behavior.php` 覆盖请求、权限、空结果、失败保序、异常响应零读取及本地投影。全量回归 `composer test:all`。Toolbox 基线 `b4f64ffa` + Cloud `96f97669` + Addon `64806a52` 已用本机签名 HTTP 和合成数据验证 10 个场景（含签名篡改、权限过滤与重排失败保序），供应商响应及 WordPress 对象为模拟，不代表实际站点或模型效果。
- 日常用 Mock。获单独授权后使用独立测试索引、凭据及预算，以硅基流动 VL-8B 和 0.6B 为目标，拿十几个熟悉的问题试找文章。检查同义描述、相似文章、无结果、权限与原搜索共存。仅在效果不足时考虑 4B。M4 仅可选离线，不自动回退。不建评分平台或模型设置页。
- 媒体入口暂缓。Cloud `service.py` 的 `image_pixels.v1` 路径目前仅接本地预览模型。先证明目标模型按像素检索并返回可信附件 ID，再复核附件及父对象权限；不能将标题、ALT 或文件名匹配当成视觉搜索。
