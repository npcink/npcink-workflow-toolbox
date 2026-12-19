# WordPress 正文：原生能力与移除记录

2026-12-19 · Smart Ask 与官方 AI 工作区。目标是读文章，不是维护另一个 WordPress 正文解析器。本文记录决策，不开启新功能。改动前先查[开发规范](../development-workflow.md#ai-behavior-and-conversation-quality)和对应仓库的调用者。

## 先查现有能力

| 任务 | 优先核对的已有入口 | 边界 |
| --- | --- | --- |
| 官方工作区检索和阅读 | 官方 AI 1.6.0 `ai/search-content`、`ai/read-content-bodies` | 沿用上游权限、选工具与分批。正文能力按当前调用者渲染并去标签；不能保证匿名身份或链接目标。`raw` 不是公开正文或续读参数。 |
| 获取普通访客正文 | Core `GET /wp/v2/posts/{id}` 或 `pages/{id}`，`context=view`，按需取 `id,content.rendered,content.protected` | 同站点已授权对象，独立请求不带身份凭据；`context=view` 不会清除现有用户。不能把后台 `rest_do_request()` 当匿名。不要在同一次读取中再执行一次 `the_content`。 |
| HTML 转 Markdown | 官方 AI 1.6.0 `Experiments/Markdown_Feeds/Markdown_Converter::convert()` | 已验证的实验候选，不是稳定 API、权限判断或可见性过滤器。先检查版本和可用性，不复制其 vendor 实现。 |
| Smart Ask 正文详情 | Toolkit `Smart_Ask_Projection::detail()`；合同见 Toolkit `docs/smart-ask-projection.md` | 详情只取匿名 REST 正文，不再解释主题或短代码。`plain()` 还服务于手填摘要和本地正文检索，不可把单篇 HTTP 读取直接套入批量扫描。 |

## 决策台账

| 状态 | 旧做法与依据 | 替代方式、保留边界和回退 |
| --- | --- | --- |
| 已移除 | Workspace 试点每次 2 篇、每篇固定 3000 字；不是官方 AI 1.6.0 规定 | 沿用最多 5 个不同 ID，仍核验本轮来源、权限与整包预算。见 Toolkit #318 与同期 Addon 合同；按配套版本回退，不能因单次超限重建固定截断。 |
| 已移除 | 因 `aria-label` 拒绝整个字段、按固定媒体类型名单决定局部省略；单独忽略该属性在基线多读到 348 篇 | Toolkit #321 忽略属性值，复用 Core 区块和 HTML 边界，仅隔离可独立省略的子树。`aria-hidden` 不是 `aria-label`。回退点 Toolkit `4bc7eac`；不要为新主题逐个增加例外。 |
| 已替换 | Toolkit `6b48b25` 及以前按原始 HTML、区块和短代码推断单篇正文 | Smart Ask 详情只用同站匿名 REST 的 `content.rendered`。删除独立区块回退、闭合短代码判断及其结构验证。不再请求原始正文，不并读或回退。需要回滚时整体恢复 Toolkit `6b48b25`。 |

## 公开的定义与职责 · 2026-12-19

站长决定 WordPress 向匿名访问者公开什么。Smart Ask 读取匿名 REST 提供的文章或页面正文，不模拟主题、CSS 或 JS，不修复历史数据，不为遗留短代码增加例外。公开 REST 与浏览器排版不一定一致；此前隔离样本中的未注册短代码仍为文字，这不是增加主题解析器的理由。站点若有访问限制，应当在匿名 REST 同样生效。

保留本人权限、已发布且无密码、同站固定对象、无凭据和重定向、受保护响应拒绝、出站检查、预算和续读一致性。请求失败就报告不可用，不退回管理员渲染。只在详情请求正文或字数时发起读取；批量搜索、手填摘要和官方工作区不走此单篇请求。仅当有可复现的身份越权、内容错配或任务失败时复查相应边界，不以站长是否清理历史内容作为上线前置条件。
