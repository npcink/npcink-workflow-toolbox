# 编辑器分类与 ALT 审阅去重｜实施前归档 2026-12-24

基线 Toolbox 7470d173、Toolkit 801bae7。范围为两仓只读 PHP 回调、编辑器消费者、ALT 服务与对应测试。非发布，不改 REST 注册、授权、模型、媒体写入、知识库、站点设置或持久数据。跨仓顺序 Toolkit 在先，Toolbox 在后；不因本地试验调整发版矩阵。

- Toolbox `Rest_Editor_Content_Support::editor_taxonomy_term_candidates` 先经 `Rest_Editor_Summary_Terms` 调 suggest-post-taxonomy-terms，再调 build-taxonomy-tag-review-set；后者在 Toolkit `Taxonomy_Read_Methods` 内重新排名。`77222810` 接入第二个入口，旧版兼容由 `Rest_Editor_Taxonomy_Shaping` 另组清单。替代：审阅回调仅由本地 PHP 调用显式请求带回同次 taxonomy_terms；普通单参数能力输出不变，Toolbox 拆出候选，不嵌套重复返回，不接受客户端提交的排行。
- Toolbox `Provider_Hosted_AI_Service` → `Provider_Media_Alt_Caption_Service` 视觉证据 → Toolkit build-media-alt-caption-review-set。注册缺失、错误与错误格式均返回 null 后走本地重建；cross-repo-boundary-matrix 原定兼容首个发布窗口，tests/run.php 仍强制存在。替代：未注册先阻止识别；错误或不合约时返回不可用，不重建。保留 d627e2d1 视觉限定、异步等待与人工确认，站点级分类样本不是编辑器候选。
- 均为同步组装，无独立队列或迁移；不重放、撤销或清理在途识别。检查真实回调、单次排名、缺能力/错误、限额、视觉证据缺失和无写入；上线前另验在途回执与站点版本。旧 Toolkit 不满足时停止而非自动改投。回退先撤 Toolbox 再撤 Toolkit；仅真实不可升级消费者或可复现回归重开，不保留双实现。

## 本地实现回执（非站点验收）

两仓 `composer test:all` 通过。本机 PHP 加载实际 Toolkit 方法和 Toolbox 消费者、模拟 WordPress 与视觉服务：分类、标签各一次 get_terms，返回 2 项候选（选中 1、阻塞 1），不重复嵌套；仅排名跳过未消费的 count，保留分页清单总数。ALT 成功、拒绝、等待、部分、匹配指纹零新增请求及变更后重新识别通过。旧 PHP 回调缺候选拒绝，不切回本地。没有 119、CI、真实模型、实际计费或发布验收。
