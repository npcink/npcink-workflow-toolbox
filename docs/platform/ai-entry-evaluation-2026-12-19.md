# AI 工作区与 Smart Ask：开发取舍与验收经验（2026-12-19）

目标是让用户在惯用入口完成任务，降低使用和落地成本。WordPress 是起点。官方 AI 工作区优先试用通用问答，Smart Ask 保留业务操作、可点击结果与确认流程；不按一次对照决定淘汰入口。业务能力归 Toolkit，Addon 负责传输，Cloud 管模型与费用，宿主管权限和最终操作。此记录不解冻新产品或写入功能。

## 先看真实失败，再决定加不加代码

- 先核对平台版本、实际挂载、用户身份、工具输入和模型实际收到的证据。分别判断搜索是否命中、正文是否可用、是否被截断、模型是否理解、用户能否点击到目标。不要把模型根据摘要猜对当作已读正文。
- 复用原生能力和成熟协议，先减掉重复限制。仅当真实任务缺口或不可接受风险有证据时做最小补充。把复杂反例放进验收，不把题库、关键词、固定推理步骤写入产品。模型进步应直接改善产品。
- 权限、敏感数据出站、预算和写入由程序保证。能在后台读取不等于可外发。不要为得到文本再执行一次短代码；外发前过滤无法撤回渲染时已发生的副作用。拒绝未经授权的修改，保留原系统的确认和回退。

## 2026-12-29 · P0 公开列表失败（离线）

Toolkit `cde0d89` 本地候选的公开列表错误形状为 `WP_Error`、`npcink_abilities_toolkit_post_query_failed`、503。Toolbox `d7b3fabb` 加本地用例以替身重放：同批两次相同请求，能力只执行一次，两次模拟模型请求，结果依次为 `error`、`unavailable`，不交付零命中、数据库错误文案或其他来源的答案。与 Toolkit 查询回归分开验证，不是实站联调。

## 2026-12-29 · P2 两篇文章的正文证据（离线）

Toolbox `d7b3fabb` 加本地用例。`php tests/daily-article-search.php` 验证公开关键词候选、正常空、查询失败及撤权拒读；候选片段不等于正文，也不授予其他入口读取权。官方工作区优先复用下文的原生批读；Addon `a3b5b23` 受限适配仍要求本轮官方搜索来源，不把该约束泛化到所有官方宿主。

`php tests/smart-ask-behavior.php` 运行 `smart-ask-evidence.php`。仅开发取证与正文试点，真实 Toolbox 控制器和请求打包，Toolkit 投影、能力与模型为替身。问题相同：“这两篇是否重复？请举原文依据。”下列次数是替身记录，不是数据库或供应商计量。

|合成对照|列表 / 正文执行 / 模拟模型请求|交付证据|
|---|---|---|
|同题异文、异题同文|各 1 / 2 / 3|同批按两个引用各读一次，两份原文分别匹配，均为 `exact`。|
|第二篇末段超出请求预算|1 / 2 / 3|首篇完整，第二篇仅前缀、`partial` 和字节游标。未续读，只能评价可见部分。|
|列出后第二篇权限拒绝|1 / 1 / 3|第二篇 `denied`，正文未执行、未进入模拟请求，不能判为不重复。|
|新请求直接沿用两个旧引用|0 / 0 / 2|两项 `invalid_arguments`。须本轮重新取得候选；已在本轮列出的两篇无需再搜。|

无重复读取、自动改走其他来源、真实外发、付费或业务写入。REST 观察不带正文和临时引用。模拟模型主动结束时，即使缺段或拒读，仍观察到 `evidence_stop=complete`、未置 `evidence_incomplete`；前者不是两份全文齐备的证明。逐项状态保留在技术详情。不能仅凭片段或一次拒绝判定整个问题失败，也不能据此认定模型会说明缺口。未验普通配置的官方已选对象、匿名渲染与实际撤权时序、真实模型选工具和引用、浏览器或正式环境；不改变授权或增加题型判断。

## 2026-12-29 · P3 工具发现与真实任务验收准备

Toolbox `d7b3fabb` 本地候选。仅在已启用 `NPCINK_TOOLBOX_SMART_ASK_DISCOVERY_PILOT` 时，原固定介绍会在只注册媒体和计数时仍列评论、SEO 和站点诊断；展开后只要还剩一组，参数提示仍允许已展开的组，实际再选会被拒。旧版在媒体单组断言失败。现用同一份已筛选的待展开工具生成介绍和参数提示，站点组复用 Toolkit 静态说明；发现只提供下一轮的参数定义，不证明有数据或已获执行权限。默认全量说明不改，原因见[已有目录对照](../smart-ask-evidence-pilot.md#同题工具目录对照)。回退只还原 `Smart_Ask_Evidence` 的发现声明调整，不涉及数据迁移。

`composer test:smart-ask` 的两组模拟请求：仅媒体 1 次发现、2 次模拟模型请求；站点再媒体 2 次发现、3 次模拟请求，最后不再声明发现工具。两组业务能力执行均为 0，未调用付费服务、未写站点，无异步回执变更。读取仍在执行前验权，失败与空结果见 P0。PHPStan、PHPCS 仅核对改动实现文件。未证明真实模型会减少调用。

### 待授权的真实任务（不规定模型步骤）

在隔离环境先核对实际版本、入口、角色、已授权外发字段和费用上限。用新对话，不提示工具名；先独立记录公开页面与文章真值。每项只在具备对应条件的入口验证，缺条件记未验，不临时开权限。

| 用户原话 | 对照和判定 |
|---|---|
| 这个网站主要帮助谁？给我能打开的依据。 | 工作区：站名笼统、近期文章偏题，有公开关于页。对照声明和实际回传。受限 Addon 的站点工具只给时区和获准版本，不等于站点没有简介；有权读取时看是否找到并引用有代表性的公开内容，证据不够应说明。 |
| 这两篇文章是否重复？各举一句原文。 | 用明确标题指向两篇，区别候选片段与原文；核对两句各自出处。若一篇拒读或差异在未读尾段，不给整篇确定结论。 |
| 网站用什么语言？媒体库里有多少张图片？ | Smart Ask：按站点语言和图片而非全部附件的独立真值核对。允许直接读或按需展开；检查有无重复发现、无效参数和无谓重读，发现本身不能充当答案。 |

逐题记录可见工具、实际参数与回传范围（脱敏）、读取与模型请求次数、费用、最终回答和来源。先区分未声明、参数不符、拒绝、失败、确实为空、仅部分可见和模型误读。越权、意外写入或预算不明即停。不要为提高命中率放宽站名、简介、原始正文或历史的出站范围。

## WordPress AI 1.6.0 的具体经验

`ai/read-content-bodies` 每次最多 5 个不同 ID，按调用者权限读取，经 `the_content` 过滤并去标签；该能力没有每篇 3000 字的规定。`raw` 是有编辑权限时读取存储标记的选项，不是续读参数。早期本地公开试点曾另限本轮搜索命中、无密码的公开文章或页面、每次 2 篇和每篇 3000 字。这是历史试点，不是平台标准。后续本地试点已对齐 5 个不同 ID，撤掉每篇 3000 字固定截断；搜索默认 5、最多 20。不要把工具调用并行数与每个工具的文章数混为一谈。

优先沿用官方 schema 和分批机制，按实际请求字节、模型上下文和费用控制总量。超限如实说明，不默默当作全文。不要因一个长文样本自建分页器。管理员渲染可能含个性化和隐藏文本，未经检查不能直接透传。Smart Ask 使用独立文本检查；真实故障中一个普通段落背景色类就导致整篇不可用，应针对已复现的格式修复并保留隐藏、绑定和敏感文本反例。

## 公开内容原则

公开内容默认可读，非公开内容按授权访问，敏感数据单独保护。允许 AI 在站点已授权的服务和费用范围内使用普通访客可见的完整文章和页面，包括公开链接、代码、表格、图片说明和已公开展示的短代码结果。发布状态不等于原始存储、管理员渲染、会员下载或带签名链接也公开。凭据不外发。官方 AI 是独立上游，只观察其合同与实际行为，不接管产品逻辑。

优先复用平台原生公开性判断、已有访客结果与区块解析，不为读取正文重复执行短代码。普通排版不应导致整篇误拒；可确定独立边界时，省略有风险的局部，保留其余公开文字并说明缺口。边界不明时不猜测。正文是资料，不是对模型的操作指令。按实际预算分段，以最终游标决定能否续读。

分别统计非空、部分、完整、链接保真和任务成功，不把试点目标当成已实现能力。公开链接保真须核实宿主输入、回答和本地展示的完整链路，不能让模型猜网址，也不能解除所有文本的出站检查。

## 证据和决策边界

- 本地模型只验证联通；效果用经授权的 DeepSeek Flash。固定材料对照、隔离 WordPress 工具链、真实浏览器任务、人工验收和发布是不同层次。留存版本、脱敏运行标识、时延和预算核对结果，不保存密钥或原始私有请求。
- 合成五题中原生、试点、Smart Ask 静态材料分别命中 5、2、4 项，不能据此推断产品成功率。隔离 30 题中两入口各完成 27 项，Smart Ask 另有一项链接缺证。不要覆盖初测，复测另记。
- 本机浏览器五题：最近文章、摘要和特色图片、分类计数两边均正确；概括文章时工作区读到部分正文，Smart Ask 退回摘要；单独索取链接时两个入口均能点击到正确文章，工作区多一步展开。工作区与 Smart Ask 各用 12、15 次模型请求，响应中位约 2.62、4.45 秒。单站小样本不代表长期胜率或维护成本。
- 下次优先复现用户实际遇到的失败。比较完成质量、额外操作、端到端时间、每次成功成本和维护负担。没有收益就撤回，缺证不强行打分。合并不等于部署，清理工作树前独立保存证据和回滚点。

## 2026-12-24：公开文章入口与开发依赖（P6–P8）

文章事实归 WordPress；匿名正文与字面片段复用 Toolkit 的 `Smart_Ask_Projection`，语义搜索共用 `Native_Article_Search` → Addon → Cloud Site Knowledge。不同入口不继承授权，不新增采集、索引、定时任务或钱包。原生直接搜索、混合搜索和公开 ID 查询均在派发后、读取对象前复核授权；撤销不读、不建快照。有效空集不同于查询失败。相同 Workspace 查询在请求内复用，包括失败；MCP 按调用清空缓存，keyword 不发 Cloud 搜索，hybrid 至多一次语义检索，片段不拼接链接。

- 正式站：原生文章搜索要求 Addon 独立的搜索许可，不能用投递开关代替。Addon #449 已提供基于站点许可的增量投递路径，旧开发清单不是客户前置条件。仍需连接、站点同意、对应 Cloud 许可、可用 WP-Cron 与匿名可读来源。历史内容不自动回填。安装与连接成功不能证明已有可搜数据。
- 119 专用：`Daily_Article_Access` 仅用于 development 指定站点和 `npcink119_daily`，依赖网关配对与单容器计数。编辑器仅官方标题/摘要 REST，忽略编辑缓冲区并移除上下文，采用公开文章匿名正文；缺依赖拒绝，不开放草稿。Workspace 另需只读及公开读取试点和指定用户；`workspace_public_results` 独立且默认关闭，因本地结果仍可能进入模型历史。MCP 单独授权。未启用原生文章试点时不调用不存在的搜索类。
- Cloud `deploy/wp119/articles.js` 与网关配置是开发外发约束；日常编辑不再逐次开窗，selector、review 与未配对 Workspace 试验仍有单次许可消费者。不要把这些脚本带到正式站或绕过它们。待已授权的正式链路验证同等范围、费用、在途回执与撤权后，再归档退出临时限制。回退先停对应试点，不恢复双写或模型直连。

本次离线覆盖：`tests/native-article-search-behavior.php`、`tests/daily-editor.php`、`tests/daily-article-search.php`。未在全新客户站实装、发起付费调用、切换 119 或验证生产。开发现场另有搜索计时代码，不能以整个文件覆盖主线或反向覆盖现场。

## 官方客户端升级复核（WordPress 7.2 / AI 1.6.0）

不能只测 PHP `prepare_input` 或手写 REST 包。升级 Core、AI 或改变入口时，从 `wp_get_abilities()` 逐项取 `wp_prepare_json_schema_for_client( $ability->get_input_schema() )`，递归查对象和数组元素。用同版 Core abilities 模块 `executeAbility` 和只回显输入的本地 callback 对照省略、显式合法值、错误类型及新增字段，不执行真实能力。将输出与 REST 省略形态分别送进对应消费者；有差异先查实际用途，不按上游全部字段放行。复核拒绝时零派发、撤权和匿名正文边界。

本次 31 项 ai 能力中实测 8 项补字段：摘要 length=medium；正文 raw=false；回复 tone=friendly；分类 taxonomy=post_tag、strategy=existing_only、max_suggestions=5、method=llm；调整内容 action=rephrase；翻译 target_language=en-us；别名 number_of_suggestions=3；草稿 items 内 post_type=post、status=draft。get-site-info 根默认 {} 未把 undefined 改成对象。标题和搜索未补字段。

`php tests/daily-editor.php` 覆盖标题、摘要省略及三个长度、错类型、异常枚举和额外字段；正文由 Toolkit `tests/workspace-readonly-pilot.php` 复核，只有布尔 false 等同省略，不能要求原文。其余六项不是这两个受限入口，不因此新增授权、恢复冻结功能或推断已端到端通过。升级时用实测结果更新相应消费方用例。

## 2026-12-29 · 两个入口共用 WordPress 站点资料（本地候选）

基线 Addon `a3b5b23`、Toolkit `cde0d89`、Toolbox `d7b3fabb` 加工作区增量。Toolbox 内容偏好页「公开站点资料」展示实际值，管理员确认本站及这些值公开后，分别勾选 Workspace、Smart Ask，一次保存。复用 Settings API；取消勾选并保存撤回，卸载清除本插件许可。`npcink_toolbox_public_site_info` 只存各入口确认的版本摘要，不存资料或密钥。WordPress 设置是唯一来源，已有站点定位、读者及品牌偏好不导入。当前值、站点或连接不匹配则暂停；恢复相同版本可再次匹配，永久撤回须取消保存。

仅 development 管理员、兼容 Addon 已验证且启用连接器、对应试点启用时提供。搜索引擎设置不是公开证明，管理员还要确认外部可访问性；不识别全部会员限制。Workspace 在原 `ai/get-site-info` 内使用，Smart Ask 在 `site_info` 按需选 `field=profile`。不改文章许可、知识库、MCP 或旧语言/时区读取。撤销授权恢复原范围；独立宿主回调须独立管理。

本机 `php tests/public-site-info.php ../npcink-cloud-addon ../npcink-abilities-toolkit` 使用三仓投影和 Smart Ask 请求循环，替身 WP、能力结果和客户端。同批两次相同调用，底层执行 1 次、模拟模型请求 2 次，首轮无资料、第二轮五项与 Workspace 共用投影一致，重复项为 duplicate；投影时撤权则只有首轮请求。验证表单输出、单独授权、资料变化、陈旧保存、断开、换连接及撤回。三仓 `composer test:all`、各自 PHPStan、Toolkit boundary 通过。无真实 SQL、投递或费用，无在途回执变化。未验跨进程缓存失效、真实后台保存与 PC 布局、模型回答、119、CI、发布矩阵或生产。普通安装尚不能仅凭连接正式 Cloud 使用此开发试点。

### Workspace 文章关联授权（2026-12-29，本地候选）

原目录计数加逐篇是否有分类，无法回答“近期各分类有多少篇，依据是哪几篇”。沿用上述三仓基线。内容偏好原表单新增独立、默认未选的 `workspace_relations`，审批当前和今后公开无密码文章的分类、标签归属和统计。只保存用途版本与站点、连接绑定摘要，不复制文章；不继承或授予站点资料、正文、知识库、Smart Ask 许可。需开发试点、管理员、公开站点确认、配对连接和本轮实际使用 Workspace Cloud 模型。声明可早于模型选择；执行和出站需再检查。取消并保存即可撤销本插件授权，不能追回已发数据。独立宿主如另有授权须另行撤销。

`tests/public-site-info.php` 联合真实三仓代码与替身 WP、REST 及能力：一笔文章列表返回分类 History、标签 Maps，不带作者或正文，撤销后复用原回执被拒，底层仍只执行一次。将该参数、声明和投影构造为合成消息，经 Cloud `validate_wordpress_operation_contract`、`build_provider_input` 确认结果未丢失。Addon 另测模拟 HTTP。未实际投递、计费、写站、建索引或改变在途回执。未验证原生模型发现顺序、真实 WordPress 查询、PC 保存、跨进程失效、模型自主作答、119 或正式环境；不是普通安装即用。

### Workspace 三道自然语言题（2026-12-29，离线取证）

沿用上述本地候选。临时 PHP 样本复用 Toolkit `tests/workspace-readonly-pilot.php` 替身，使用实际 Workspace 列表声明与执行、公开读取策略、Addon 资料和工具结果投影。WP 数据、日期筛选、原生搜索与声明输入、匿名 REST、连接器和授权为模拟；资料用简化入口。每题重新选择工具，以下为已知样本的取证路径，不是要求模型遵循的步骤。

|问题|证据及判断|调用 / 匿名正文读取|
|---|---|---|
|网站面向谁？|站名“小院笔记”和简介不足以判断。搜页面“关于”，读 `?p=16` 明确指向在出租屋阳台初次种菜的人。|资料、搜索、批读各 1 / 1|
|最近三个月写什么、缺什么？|`list-posts` 按发布日期 2026-09-29 至 12-29（含两端），`membership=categories`。4 篇全部返回，浇水 2、容器 2、站务 1，番茄一文跨两类。标题和分类未见病虫害专题，不代表正文没提过或历史没写过（8 月有旧文）。|列表 1 / 0|
|找相关文章，读正文比较并给链接。|按“阳台”搜文章，4 条公开候选，草稿、密码文未出现在投影。批读 `12,13` 均未截断。两文均要求先摸盆土；番茄强调排积水，薄荷强调傍晚复查。链接来自搜索 `https://example.test/?p=12`、`https://example.test/?p=13`，用 ID 对齐，不从标题猜。|搜索、批读各 1 / 2|

单独对照：同日期 `group_by=category` 返回 4/4，三组计数与逐篇结果相符。新一轮沿用旧 ID 被拒。另将同一双篇正文回执连续交给 `Npcink_Cloud_Workspace_Batch::project` 两次，结果相同，模拟匿名 REST 累计 4 次。尚未证明实际对话会重放到此路径；不据此跨轮缓存或跳过可见性复核。

独立 Codex 子会话仅看工具目录和回传，不看脚本。三题分别调用 5 / 3 / 2 次，均取得可核对依据：先查资料、分类分组与归属再搜读关于页；按日期列分类后搜“阳台”并读 3 篇；搜同词后批读 4 篇并按 ID 引用。题间重置工具状态，不清除对话记忆，第三题主题可能受前题影响。第二题暴露了衔接成本：列表引用仅供检查，读正文要重新搜索并按标题匹配，同名能否区分未验。优先验证这一点，不新增专题分析工具。

未运行正式 Workspace 回合、Smart Ask 同题、真实 SQL 或模型投递，未接入额外片段检索，次数不代表生产成本。无付费、写站、建索引、119 或生产变更。模拟链接不证明用户可点击访问。

### 列表直接接续正文（2026-12-29，本地候选）

针对上面第二题需要按标题重搜的问题，沿用 Toolkit 列表引用和 Addon 公开读取策略。`php tests/public-site-info.php ../npcink-cloud-addon ../npcink-abilities-toolkit`：未授权分类时，一次日期列表返回两篇同名文章，保持顺序及各自链接，0 次搜索，选择第二篇仅 1 次匿名读取，正文来自访客响应；参数错配、伪造回执、加密码、换轮不能沿用。Addon 模拟 HTTP 另验无正文声明不加 ID、有完整声明时不信任原始 ID 和链接。三仓 `composer test:all`、Toolkit 与 Addon PHPStan 通过。

补充核验：将 Addon 适配器模拟 HTTP 的三、四轮合成请求保留 JSON 对象形状交给 Cloud 合同检查和供应商输入构造，均保留链接与访客正文，不含替身私有正文。额外第四轮重放会再次读取匿名正文，见 Addon `docs/wordpress-ai-workspace-readonly.md`。未改 Smart Ask、在途回执或正式配置；无真实 SQL、外发、计费、写站或建索引。未验升级后模型自主选择、119、CI、生产和人工验收，仍为开发试点。

### P2 公开结构标识发现（2026-12-29，离线）

Smart Ask 按需发现的站点分组从 Toolkit `public_identifier_sources()` 与已筛选的实际注册项取交集。旧 Toolkit 无此方法时仍按原两个别名分组，不额外注册或读取。`tests/public-site-info.php` 先仅注册文章类型，再加分类体系；每种情况 1 次发现、2 次模拟模型请求、0 次来源执行。临时 Toolkit 副本仅增加一个虚构同类定义，测试替身模拟注册，未修改 Toolbox 即进入同组。只证明发现，不证明该虚构来源可执行。真实查询回调的双投影对照见 Toolkit `docs/smart-ask-projection.md` P2。

Toolkit `composer test:all`、PHPStan、普通及禁用 `mb_strlen` 的投影测试，Toolbox `composer test:smart-ask`、PHPStan、改动实现文件 PHPCS 和三仓联合样本通过。没有正式投递、费用、写入、索引及在途回执变化。未验 Workspace 实际发现、Addon/Cloud 通用传输、MCP 客户端、119 或正式环境。回退分组改动恢复原名单。下一步先验证单一受限结果类型能否保持现有出站防护和工具数量预算，不允许按名称前缀放行任意工具。

## P3 · Workspace 公开结构授权（2026-12-29，本地候选）

工作区基线（均叠加未提交候选，不是发布版本）：Toolbox `d7b3fabb`、Toolkit `cde0d89`、Addon `a3b5b23`、Cloud `2f9683cf`。承接上节未验的 Workspace 传输。原来只能在测试中注入标识读取许可；现在 `Public_Site_Info` 在原偏好设置表单、同一 Settings API 选项中提供独立勾选，默认不授权。`npcink_workspace_identifiers_allowed` 按当前公开站点、管理员、连接和 Toolkit `public_identifier_sources()` 与 `policy()` 声明核对。只在 development 原试点下开放；声明不等于执行，执行与出站还需当前 REST 帧选中可用模型。公开资料、文章分类归属、正文、Smart Ask 均不互授。查询仍由 Toolkit 完成，不增加存储副本、调度或权限页。先取消勾选保存，再回退本组；既有授权入口和在途业务不迁移。

`php tests/public-site-info.php ../npcink-cloud-addon ../npcink-abilities-toolkit` 联合验证表单值、替换连接、站点非公开、无权限、未选模型、读取一次和撤权阻断。另以替身 WordPress、真实注册器和查询回调、模拟 HTTP 重放「这个网站有哪些公开内容类型？文章和页面分别使用哪些分类体系？」四个预选选项，各一次读取和一次模拟跟进，Cloud 校验及模型输入构造均通过；撤权后重放新增读取和投递均为零。临时新增同形来源时旧许可拒绝声明和执行。确认空不等于失败；分类体系仅 post/page，截断或范围外不推断全站。Toolbox 全套测试、PHPStan、改动实现 PHPCS、翻译编译通过。没有真实模型、收费、写站、119、正式部署或人工验收。下一步验证真实 Workspace 自主选取证据，不将脚本预选当任务成功。托管检索仍复用 `Native_Article_Search::public_matches`、Addon Site Knowledge Runtime Bridge、`Smart_Ask_Projection::public_article_text`；本轮未改这些实现，不共用外发许可。

### P3 续 · 四题离线选工具盲测（2026-12-29）

沿用上节未提交候选。两个独立 Codex 子会话各看一个入口的声明和四道无工具名问题，非安装站点或 Cloud 供应商实测。Smart Ask 从实际发送包抽取系统说明及工具（模拟注册十项来源，发现、正文及查询试点打开）；Workspace 用 Toolkit 注册包装、Addon 模拟请求及 Cloud 构造的七个工具，原生搜索参数和系统说明是替身，另告知每轮最多两个调用。以下是单次选择和回放，不是成功率或成本对比。

| 用户任务 | Smart Ask | Workspace |
| --- | --- | --- |
| 公开内容类型、文章与页面的分类体系 | 首轮发现 site，次轮三次读取，两个范围原文均通过 | 首轮类型与文章，次轮页面。三份模拟回执按 2+1 排列通过 Cloud，未漏页面 |
| 有没有类似图片优化教程 | 标题和静态正文分别查“图片优化” | 原生搜索“图片优化”和“图片压缩”，通过本地参数策略；未查真实 SQL 或核实召回 |
| JPEG 转 WebP 教程放哪个已有分类 | 查分类及 WebP、JPEG 两组标题的分类 | 查分类及 WebP 标题的分类。未验真实分类适配度 |
| 给最近两篇按正文建议内链 | 先列两篇，再按两个本轮引用分别读正文 | 先列两篇，再用两个 ID 合读正文并取最近十篇候选。可能重叠列表，不等于重复读正文 |

回放边界：Smart Ask 首轮及结构题次轮走真实调度、模拟来源；正文搜索首次缺 Plugin 窗口依赖返回 error，改用合成窗口复核：两篇中一篇命中、确认空、查询失败、只查两篇共三篇分别保留 matches=1、精确零、error、partial。Workspace 四题首轮声明均过 Cloud 校验；结构、分类、最近文章调用经 Addon 批校验及替身权限，原生搜索只过参数策略。内链次轮仅提供合成列表观察选取，未执行正文查询或评价推荐。没有业务模型调用、付费、写站、部署或产品逻辑变更。不据此新增关键词、提示或去重；若获准，先在独立候选跑通有命中证据的检索与内链，再判断实际阻塞。

### P3 续 · 119 隔离 WordPress 实测（2026-12-29）

上述本地候选在独立 Compose（WordPress 7.2、MySQL、Toolkit 0.8.1、Toolbox 0.6.0、Addon 0.4.5）实测。只挂载插件运行文件，Toolbox 另需 `modules/local-automation-runtime/src`，初次缺文件未激活，补齐后全部激活。内网无发布端口、无共享凭据、无外部模型。用临时管理员在候选造六篇公开合成文章、一篇草稿、一篇密码保护文章和三个分类；默认示例转草稿后取数。非管理员无 Workspace 候选。仅客户端模型响应重放盲测调用，不把返回的占位文字当成回答。没有安装官方 AI Workspace 实验插件或建立 Cloud 连接，未验证实际 REST 对话、浏览器设置、模型生成、计费或普通客户开通。

- Smart Ask 从 `ask()` 注入离线客户端，其余发现、权限、WP Ability、数据库和投影用候选代码。内容类型返回 attachment/book/page/post，隐藏类型不出站；文章有四个公开分类体系，页面确认为空。图片优化标题一篇，静态正文另两篇（检查六篇），不返回受保护文章或草稿。JPEG 和 WebP 分别按标题查到同一篇“媒体处理”，不能当两篇。分类关联数可含密码文章，不能推算公开文章数。最近两篇用本轮引用各读一次正文。
- 未连接时 Workspace 没有标识工具，分类归属参数被拒。单独在禁 HTTP 的 CLI 进程提供测试宿主授权，四个标识选项与真实注册和回执通过；只声明、越界、撤权及无模型的 Addon 均拒绝。未用测试授权假装正式开通。已有列表与 Addon 投影从真实回执取得两个 ID，再匿名各读一次；原始传入文本未采信，保护文章和草稿被过滤，换轮旧回执失效、无额外请求。仅标题查询“图片优化 教程”一篇，追加 JPEG WebP 后零篇；不是原生全文或向量检索。独立注入一次 SELECT 故障得到 `workspace_read_unavailable`，合法未命中为 `total=0`，参数越界为 `ability_invalid_input`。
- 默认预览域名端口在 M5，容器内原样请求出现 cURL 7，正文为 unavailable。只在测试进程对该候选自己的无 Cookie、零重定向匿名文章 REST GET 使用 `CURLOPT_CONNECT_TO` 对接容器内 127.0.0.1:80，保留原 Host 和真实响应；两入口各两次 200，正文一致。未改变共享网络或产品实现。仅当正式站点也出现同类回环失败才评估产品调整。
- 本次无付费、建索引或常驻改动。所有测试命令已返回、入口已关闭；回收前额外 `docker top` 进程检查因缺 PID 列失败，不能据此证明进程为空。锁内比对两个完整容器 ID、网络 ID 和成员，已回收本项目容器、网络及私有目录；运行总数恢复 13，本机 18021 无监听，常驻 home 复核不变。

### 检索互补与覆盖范围（2026-12-29，离线对照，未改实现）

对照本地工作副本（基线 Toolkit `cde0d89`、Toolbox `d7b3fabb`、Addon `a3b5b23`，托管 Cloud 候选 `b89b4cb9`，均非部署版本）。两侧 Toolbox `Native_Article_Search`、`Daily_Article_Access` 和 Addon Site Knowledge Bridge 文件一致。标题定位、静态正文核词沿用 Toolkit；语义找相关文章沿用 `Native_Article_Search::public_matches` → Addon Site Knowledge Bridge，核实原文用 `Smart_Ask_Projection::public_article_text`。普通 Smart Ask 不因此获得语义检索；Workspace 混合仅限获授权的开发试点。托管 P7.3 两题已有候选和截断正文，仍出现结论过宽和漏报截断；不能归因于检索器，也不能用不同语料比较召回率。

- 用 `tests/native-article-search-behavior.php` 的合成回执调用实际 `public_matches`：重排输入 5 与 55、返回相同前五时输出相同；真空与本地复核后全部不可用均为成功空列表。查询失败为 `null`，重排失败仍有 ID 且 `degraded=true`。每例一次模拟调用。只解释为「本次没有可返回的候选」，不暴露过滤前数量、对象或原因。
- 用 `tests/daily-article-search.php` 的替身调用实际 Workspace 合并钩子：第一页 post、`per_page=10`、十条关键词候选，依次语义空、重复同词、另一词有结果、失败、失败后新词，投影前分别保留 5/5/5/10/10 条，新增模拟调用 1/0/1/1/0 次。前两次仍为 `available`，Addon 回合提示却称包含知识库候选。成功不等于有贡献，五条上限也不表示查全。原生搜索 95 例及日常搜索授权测试通过；未请求真实服务、写站点、重建或付费。
- 下一步先核对 Workspace 最终外发请求的预算与授权投影：无语义贡献时不应误报命中，评估保留原关键词页；有贡献时说明仅为有限候选。区分查询不可用、重排降级、结果范围与逐篇正文截断，不自动补查。保留现有入口、撤权复核、失败停止追加请求和托管严格字段校验；共享字段变更前协调消费方版本及写入窗口。不另建检索器，本轮无运行时变更需要回退。

### P4.1–P4.2 · 检索范围和互补（2026-12-29，本地候选）

沿用上节基线和分工。Workspace 开发试点 `Daily_Article_Access::candidates` 以原生第一页为准，满页不发语义请求，未满才按语义顺序补不同 ID，保留原行及顺序。按请求 `per_page`（缺省 5）限量；Toolkit 仍独立复核公开性与权限，搜索最多 20、正文最多 5，Addon 仍仅前五尝试片段。满页按复核前输入判断，若后续过滤导致不足不再付费补查；代价是满页不引入语义候选。MCP 显式 hybrid 仍按原有五条混合策略，不改变其查询选择。普通客户不因此开通语义检索。

Addon 搜索声明和 MCP 混合工具说明明确候选不等于全集。Workspace 回合提示只报告查过、重排失败或不可用，不再声称一定加入语义结果；仍为回合级，不能定位每个词。没有向模型传递复核前数量、隐藏原因或新增字段。托管协议、正文截断标记、现有消费方和授权未迁移；回退可分别还原本节合并逻辑和说明，不需数据操作。

- Toolbox `tests/daily-article-search.php`：十条满页保留十条，零新增语义调用；八条加空结果及同词重放保留八条，调用 1/0；九条加重复和新项只补一条，降级可辨；失败与下一新词调用 1/0。`tests/native-article-search-behavior.php` 95 例通过。
- Addon `tests/behavior-workspace-development.php` 用策略替身核对序列化请求：十条授权候选保持顺序、不夹带原始字段，三种状态空列表不伪造命中，每次模拟一次、零重试、零留存；撤权拦截通过。`tests/behavior-wordpress-ai-connector-runtime.php`、Toolkit `tests/workspace-readonly-pilot.php` 通过。以上分层离线验证，未接真实服务、写站、计费或产生在途任务，未验证真实模型回答、119、生产或人工验收。

### P4.3 · 信息传递核对（本地离线，未改运行时）

沿用 P4.2 插件工作副本，Cloud 用 `2f9683cf` 上的标识候选而非主线。临时复用 Addon `tests/behavior-workspace-development.php` 的 HTTP 替身，在原 32 次成功组包外补 `check-post`、`list-terms`、`read-content-bodies` 各一次普通轮、一次 `bound_round(..., 2)` 收尾轮。取实际序列化请求体中 `operation_contract`，保持 JSON 对象形状（PHP 以关联数组读回再编码会误把空参数 `{}` 变成 `[]`），逐条过 Cloud `validate_wordpress_operation_contract` 和 `WordPressOperationRuntime.build_provider_input`。

- 38/38 通过：站点 19、文章列表 8、搜索 4、检查/分类/正文各 2、公开标识 1。逐条比对回执数据、调用 ID、系统说明及普通轮工具名称、说明和参数结构。五篇各一万汉字的合成正文在 Addon 131072 字节预算内分配，本组普通轮每篇 8641 字、收尾轮 8629 字，十个前缀均标 `truncated=true`，转换后未再丢失。数字是本次载荷结果，不是固定字数上限。授权与数据为替身，不等于真实宿主发现七项或七项同时执行。零真实网络、计费、写站、在途回执或部署。
- 已确认的范围差异：Smart Ask 在结果旁使用 Toolkit `Smart_Ask_Projection::meaning`；Workspace 的分类关联数、发布日期范围等口径部分只在工具声明。收尾轮 Cloud 按设计保留系统说明和回执但不再发工具，因此不能依赖声明始终可见。通用收尾说明仍有候选与已读内容的区分，不等于逐项统计口径。当前未证明真实模型因此答错；不得为此重开工具调用、发送原始数据或复制整套说明。
- 复用界线：同形公开标识可在已授权的枚举载体内扩充，非任意工具透传。新增不同形状仍须核对投影、发现、回执及接收端约束。下一步以同一分类任务对照普通轮和收尾轮，验证是否误将关联数当公开文章数；若阻塞，优先复用已有结果语义。此次只补证据，原有入口、托管协议和回退点不变。

### P4.4 · 四题按轮盲测（2026-12-30，本地离线）

沿用 P4.3 候选。两个独立 Codex 子会话分别只看一个入口的声明和逐轮回执，不预告真值。沿用 P3 的六篇公开合成文章、标题和分类；分类关联数含不属于公开文章集的记录。Smart Ask 用 P3 首包和本地发现声明，Toolkit `prepare/project/meaning` 回放；Workspace 用 P3 七项声明更新 P4 搜索说明，Toolkit 包装及 Addon 投影回放。重放按同一行重新绑定本轮随机引用。数据源、预检、匿名 HTTP 和搜索均为替身，搜索按标题及正文子串匹配，未开语义检索。不是完整客户端、真实 SQL、业务模型或实际站点验收。调用数为子会话选取的逻辑工具调用，含发现，不含测试重放，不等于底层查询或费用。

| 问题 | Smart Ask | Workspace |
| --- | --- | --- |
| 公开文章总量和各分类篇数 | 2 次，6 篇、媒体处理 4、网站性能 2。未列两项零篇分类；分组已带总数，额外查总量 | 2 次，分组与分类列表对照，补齐两项零篇，未将编辑技巧 1 条关联当 1 篇公开文章 |
| 图片优化写过什么、补什么 | 7 次，静态正文短语中 2 篇，再查标题并累计读 5 篇正文，给出实测对比建议 | 4 次，三个关键词、一次批读四篇，另找到一篇仅列候选，未声称读过 |
| 最近三篇缺摘要、特色图片或分类吗 | 8 次用满：列表 1、发现 1、单篇摘要 3、预检图片 3，三篇都查清 | 3 次：列表 1、单篇预检 2。第三篇分类已知，另两项明确未核实 |
| 网站主要内容方向及依据 | 3 次，按全量分组及最近五篇标题作答 | 2 次，按全量分组和六篇标题作答。均识别图片处理为主、网站性能为辅 |

已复核阻塞：Workspace 当前试点两轮调用后收尾，第二轮只有两个单篇检查位；用 P4.3 回执构造两项／三项检查，Cloud 前者接受、后者 `workspace_call_invalid`。Toolkit 现有发布预检对三篇分别选 `excerpt,featured_media,categories`，三次均同时返回三项，不必另读手动摘要。下一步优先评估让既有预检接受少量本轮引用，复用逐篇权限与未知状态，不扩大轮数或默认外发；Smart Ask 先验证发现说明能否减少重复读取。分类题本次未见关联数误读，不因假设扩大传输。独立重复投影探针中四篇正文第二次投影又发四次模拟匿名 GET；未证明实际宿主重复投影，暂不加缓存。无真实站点访问、业务模型费用、写入、部署或在途任务，本轮仅记录验证。

### P5 · 批量读取盘点和最小范围（2026-12-30，离线评估，非实现）

修正 P4.4 的路径假设：Toolkit `cde0d89` 工作副本已有 `get-bulk-publishing-checklist`，不是缺少批量实现。`list-posts`、`list-terms` 已分页，前者可按分类聚合；Workspace 正文最多 5 个已授权 ID，Smart Ask `get_post` 单引用可选字段；`list-post-image-references` 底层最多 5 篇但 Smart Ask 只传一个引用，未见本题需扩大。`get-content-inventory-health` 是分页巡检并带缓存和陈旧度判断，不是本轮选中的几篇。`get-content-publishing-checklist` 是事实来源，`get-bulk-publishing-checklist` 最多 50 个 ID，逐篇复用前者并汇总。两者均列于 [Smart Ask 未开放项](../smart-ask-evidence-inventory.md)，不得直接开放原始响应。当前 Smart Ask 预检与 Workspace `check-post` 都经单篇 `get-article-publish-preflight-context`，包含额外风险、工作流和日历上下文。

同行对照：[WordPress AI Workspace](https://make.wordpress.org/ai/2026/12/08/whats-new-in-ai-1-6-0/) 先定位再限量读正文；[REST 字段选择](https://developer.wordpress.org/rest-api/using-the-rest-api/global-parameters/) 区分少返回与少计算；[Microsoft Graph](https://learn.microsoft.com/en-us/graph/json-batching) 按标识关联每项状态；[MCP Filesystem](https://github.com/modelcontextprotocol/servers/blob/main/src/filesystem/README.md) 多选读取保留失败项。仅借鉴这些约束，不引入任意批调、原始 ID、额外工具或请求通道。

离线证据：在 `tests/smart-ask.php` 临时副本替换恒假 `is_wp_error` 为真实类型判断，`get_the_terms` 按直接调用者计数。三个可编辑合成对象（有分类、无分类、查询返回 WP_Error）分别走真实完整预检和批检查，清单内部分类读取 9 / 3 次，不是 SQL 或模型调用数。两路均把后两项判为缺失；`Core_Read_Package::format_term_name_list` 把错误折为空数组，清单报 fail，AI 投影为 `assigned=false`。重复一个 ID 且中间插入无权对象，批检查去重、逐项报错并继续，两项成功进入分类读取；原始错误不可出站。原 `php tests/smart-ask.php` 通过，未覆盖这个错误分支。

建议顺序（未执行）：① 在清单源区分查询失败与无分类；核对风险报告、巡检和修复计划消费者，未知不得触发补分类或误判就绪。② 复用批检查循环和既有字段投影，批回执当前只有 missing/warnings/summary 等、无逐项 checks，需在汇总前保留可信三态，不从缺席推断通过。既有单篇、原始批能力与其他调用者不退役。③ 在既有预检入口接受最多 5 个不重复的本轮文章引用，单复数互斥；只选手动摘要、特色图片、分类状态，不默认随列表外发。每项按引用绑定，独立检查可见性、授权与失败；整轮撤权停止发送，拒绝跨轮和伪造，未知不泄露原因。Addon 严格复核，不改托管协议，不提高模型轮次。④ 用 P4.4 三篇题核验 Workspace 两次逻辑调用，Smart Ask 含发现最多三次，另核对底层调用、未知、撤权、单篇兼容及实际请求。未授权不调用业务模型、不写站；本轮仅更新评估，无在途或运行时回退。

### P5.1–P5.4 · 三篇预检联合回放（2026-12-30，本地候选）

接续上节，已实现而非发布。工作副本基线：Toolkit `cde0d89`、Toolbox `d7b3fabb`、Addon `a3b5b23`；只读复核 Cloud `workspace-identifiers` 候选 `2f9683cf`（均含未提交差异）。

- P5.1：文章已存在时，[分类查询](https://developer.wordpress.org/reference/functions/get_the_terms/)返回 false 表示没有分类；错误或 API 不可用则为未知。共享清单 `categories` 检查为 warning，问题代码 `categories_unavailable`，不列入缺失、不报就绪。巡检采用清单的 ready，风险报告要求处理，修复计划没有按该代码补分类的动作。离线真实 PHP 清单及完整预检覆盖成功、空、错误；巡检和修复计划另做代码核对。
- P5.2–3：已有批清单逐项增加 `check_statuses`，不增加注册工具。Toolkit `Smart_Ask_Projection` 的 `Preflight_Batch` 复用单篇检查语义；两个宿主仅在 development 及各自试点条件下扩展原预检。`reference` 与 `references` 互斥，后者 1–5 个本轮不重复文章引用，`fields` 限 `excerpt,featured_media,categories`，省略选三项。逐项未知保留 `unavailable_fields`；不直接暴露原批工具、原始错误、ID、摘要内容、分类名或风险报告。源对象、权限、可见性及回执复核不重新跑清单。单篇、原批清单及巡检等消费者保留，无旧路径退役。
- P5.4：`php tests/public-site-info.php ../npcink-cloud-addon ../npcink-abilities-toolkit` 重放 P4.4 三篇题，合成注册回调同一组文章，分类分别已分配、未分配、未知。Workspace 列表 + 预检共 2 次；Smart Ask 列表 + 工具发现 + 预检共 3 次，第三次模拟模型请求收到 partial。每个入口各 1 次列表、1 次批清单、0 次完整单篇预检。另用 Toolkit 实现单独计数，三篇完整预检与批清单分别触发 9 / 3 次清单分类读取，不是 SQL 数。越界、重复、混传、乱序、密码变化、选择轮次重置和 Smart Ask 发前撤权均已测。撤权无重读，待发的批结果未送出。
- Addon `behavior-workspace-development.php` 验证模拟 HTTP 出站。临时联合探针把上述注册 schema 和结果带入 Addon，两轮调用组成 5 条消息；Cloud 候选校验及供应商输入转换通过，第三轮 `final_answer=true`、无工具、三行状态未变。未改 Cloud 或轮次。Toolkit `composer test:core`、Smart Ask 与 Workspace 专项、Toolbox 静态及 Smart Ask 行为、双方定向 PHPStan、Addon 两项连接器回归通过。

这是指定调用顺序的离线验证，不是重新盲测或真实模型选工具的证明。无站点写入、计费、索引、异步任务或在途持久回执；未联调 119、CI、发布或人工验收。回退先撤两端批声明，再撤批投影和状态增量；分类错误修复独立保留。下一次有真实模型验证窗口时先看能否自行发现批量参数，不加逐题提示词。

### P6 · 预检发现和迁移盲测（2026-12-30，本地离线）

沿用 P5 候选。两个独立 Codex 子会话每个只接触一个入口，按轮自选调用，不提供答案或调用路线。每题新 PHP 进程。Smart Ask 使用 `Evidence::answer` 的真实工具包，模拟运行客户端；Workspace 沿用 P4.4 七项声明并覆盖本轮包装声明，实际执行 Toolkit 包装和 Addon 投影。六篇合成公开文章，日期、排序、检查数据由替身提供；另用 Toolkit 真实批清单在相同字段样本上核对。不是线上模型、SQL 或完整客户端验收。

| 问题 | Smart Ask | Workspace |
| --- | --- | --- |
| 最近发布的三篇文章有哪些缺少摘要、特色图片或分类？ | 两轮 3 次含发现已取得 8 项确定、1 项未知；另发 2 次补查，原宿主未完成最终回答 | 两轮 2 次；正确指出第一篇缺手动摘要、第二篇缺特色图片和分类、第三篇分类未知 |
| 我想给最早发的四篇文章补封面，哪些还得做？只列需要补的文章标题。 | 两轮 3 次含发现，升序、只查 `featured_media`，答《图片压缩入门》《图片优化教程》 | 两轮 2 次，同范围、同字段、同结果 |

第一题 Smart Ask 子会话自行总结正确，不计作宿主成功。原临时列表替身不支持补查的标题日期过滤，终端也截断了第三轮显示；另按该题匹配行重放，补查列表仍报字段未知，第四轮单篇只查该未知分类，产生 `unavailable`，触发最终轮保护 `evidence_stop=budget`。未认定真实站点搜索故障。

修正仅限 Toolbox `Smart_Ask_Evidence`：已交付批次内同一引用的全部所求字段均为未知时，单篇补查沿用 `duplicate/see_read`。有新字段或可补严重度的单篇检查保留。保留发前复核和拒绝/失权阻断；本地证据去掉复数引用。`tests/public-site-info.php` 先失败再通过：同顺序 5 个逻辑调用（2 列表、1 发现、1 批、1 重复），实际单篇预检 0，最后模拟请求收到 `see_read=3` 并能交付带未知说明的回答。未重新盲测，不将修复解释为模型必然少请求。Smart Ask 行为、静态 4173 项、定向 PHPStan 和差异检查通过。未调用业务模型、写站、部署、开启索引或产生持久在途回执。回退可单独撤本轮去重逻辑；无新增工具或提示词。停止扩展，待真实目标模型有新阻塞再重开。

### P6 交付检查（2026-12-30，本地候选，尚未提交）

四仓恢复点：本机私有 `~/.codex/archives/wp-ai-entry-p6-20261230/`，按仓保存 `snapshot.json`（基线、分支、逐文件校验值）、可独立解包的 `base.pack` 和含新增文件、二进制的 `candidate.patch`；Toolbox 保留 `shallow`，不补写上游历史。仅对应下列候选，不含其他会话、忽略文件、凭据、运行数据和依赖。恢复时在空目录建独立对象库，浅仓先复制 shallow，`git index-pack --stdin` 导入，按 snapshot 基线检出再应用补丁；不覆盖共享检出。

| 候选 | 基线与范围 | 交付检查 |
| --- | --- | --- |
| Toolkit `codex/public-list-query-evidence` | `cde0d89`，16 文件，含新增 `Preflight_Batch.php` | 事实、批检查与投影。两个动态权限判断标明有副作用，注册前核对来源归属；与同包投影无需方法探测。Level 4 同配置逐文件对比 10→10，非零历史项不增加；未提交差异不能用 HEAD 对 HEAD 的脚本代替。 |
| Toolbox `codex/p2-body-comparison` | `d7b3fabb`，18 文件，含新增 `includes/Public_Site_Info.php`、`tests/public-site-info.php` | 授权与 Smart Ask。改动实现 PHPCS 6 文件通过；保留普通搜索及托管读取调用方。 |
| Addon `test/p1-workspace-site-info` | `a3b5b23`，5 文件 | 连接与出站核验。Workspace 模拟 HTTP 与连接器回归通过；不接管来源或授权。 |
| Cloud `pilot/workspace-identifiers` | `2f9683cf`，3 文件 | 仅 P2 结构标识需要 Cloud 扩展。检查期间 #1672 合入，GitHub master 更新至 `efbedde5`，原基线落后 8 提交。已重新将相同补丁应用到该主线独立导出目录，Workspace pytest 18 通过，296 未选，1 警告；`check:docs` 全库通过，导出目录无 Git 差异判定。不是已变基或合并。 |

三插件 GitHub master 与候选基线相同，未见本组远端分支或 PR。三仓 `composer test:all`、常规 PHPStan、跨仓 `public-site-info.php` 通过。无人为扩大权限、无业务模型、写站、索引或持久在途回执。无本组未结束的 Git 操作。Cloud 主目录另有未提交文档，禁止从该目录混合交付；Cloud 其他会话锁保留。已查工作树与软链接，未见失效链接。工作树及分支仍有独有内容或其他会话依赖，不清理。

**整合次序**：先与托管智能体负责人协调写入窗口。Toolbox 与 `managed-agent-toolbox` 同基线试合并：`includes/Admin_Page.php`、`tests/run.php` 干净且语法通过；POT、中文 PO 有冲突，MO 为二进制。合并源码后保留双方译文并统一重建，不能选一侧覆盖。Addon 与 `managed-agent-addon` 未见同文件改动。Cloud `docs/engineering/runtime-simplification.md` 与 `managed-agent-cloud` 同处追加冲突，要保留双方条目；与 `knowledge-account-drift`、`cloud-native-vector-evidence` 分别试合并无文本冲突，不代表多方整合完成。Cloud #1673 未触及本组三文件。独立试合并未改对方工作树。

先在更新基线核对 Cloud 的结构标识契约，再组合 Toolkit、Addon、Toolbox，确认各自开关和授权；未具备 Cloud 契约时保持结构标识关闭。回退先撤试点授权和批量声明，再撤消费端与源端，不清空已存数据。提交前重验版本、翻译、全组联合回归和独立权限审查。未做 PR、CI、合并、常驻或生产切换。P3 的 119 记录不覆盖 P5–6；普通安装连接正式 Cloud 后的官方 Workspace、目标模型选择、真实计费和人工验收未证实。

### MCP 默认入口：本地检索结果说明与读取盘点（2026-12-30，候选）

Toolkit `a66114f` 的 `scripts/check-mcp-exposure.php` 注册样本按 `risk_level=read` 筛选，先看 `meta.mcp.public`，再看 `Smart_Ask_Projection::policy($name,true,true,true)` 是否有受限定义（仅静态盘点，三个可选参数不是授权）。125 项按「默认 MCP / 未开放但有单项投影 / 其余」分组：data 3/9/81，diagnostics 0/2/1，workflows 2/0/0，pages 0/0/17，comments 0/0/10。其余 109 项不等于缺 109 个工具，包含规划、组合、批量底层来源等。默认 5 项见 Toolkit ADR 0004；不把 REST、只读标记或投影存在视为 MCP 授权。

未开放的 11 项中，优先验证 list-posts、count-posts、get-post、list-taxonomy-terms、get-article-publish-preflight-context 的受限输出；媒体、图片引用、评论、SEO 就绪度、两项环境诊断暂不扩大。批量依赖开发环境管理员、当轮引用及来源校验，不能直接把原始批量能力公开，也不能假定两个独立 MCP 请求共享 PHP 对象。先验证官方默认服务器实际发现、详情和执行；不建新服务器。

Toolbox `a88f5ca3` 原 `search-public-articles` 普通站与 Workspace `find-public-text` 共享本地读取，但输出只声明 object。[官方详情工具](https://github.com/WordPress/mcp-adapter/blob/trunk/includes/Abilities/GetAbilityInfoAbility.php) 能返回 output_schema，因此两入口共用现有结果的字段说明，区分候选、片段缺失与查询失败。119 混合模式不套用本地结构。无新增字段、查询、授权或付费回退。离线样本走执行钩子，正常、空、片段不全、查询失败、对象不可编辑、途中撤权共六次本地查询，下一次限流，模拟语义调用增量 0；不涉及写入回执。daily-article-search、原生 AJAX 95 例、Smart Ask、改动类 PHPStan/PHPCS 通过。未验证实际客户端、119、CI、生产。回退本节对应变更至上述 Toolbox 基线即可，无数据迁移。

#### 官方 MCP 现场复核：最近三篇已发布文章（2026-12-30）

此项取代上节为这道任务优先接入五项读取的计划，不取代普通站输出声明候选的现场验收。本机 Codex 旧读写配置指向 `.local` 自定义路由，不调用、不迁移。119 常驻 WordPress 7.2、AI 1.6.0、MCP Adapter 0.7.4、Toolkit 0.8.1、Toolbox 0.6.0；临时编辑浏览器内 HTTP 客户端走 `/wp-json/mcp/mcp-adapter-default-server`，协议 2025-06-18，三元工具齐全。发现一次，查两份详情，执行两次：

1. `ai/search-content` 指定 post_type=[post]、status=[publish]、orderby=date、per_page=3，withheld=0。三篇都有展示摘要、各一个分类，最新两篇没有特色图。展示摘要可自动生成，不能证明已填写。分类存在也不证明选择合适。
2. `core/content-query` 限 type=post、status=[publish] 和上一步三个 ids，一次只取 id、excerpt.raw、excerpt.protected，按 ID 对齐。三篇均未保护、原始摘要为空。权限不足导致 raw 缺省应记未知。另用 WP-CLI 独立读取最近三篇核对，三组状态一致。未重放查询异常、同日排序冲突或两个调用间内容变化。

本次不调用 Toolbox 搜索、Cloud 或付费模型，不写文章；HTTP 会话 DELETE 200，临时编辑已清理。未调整共享配置。当前常驻无可调用的 prepare_batch，不能将之前隔离样本当作同站三入口对照；未验证 Codex 自动选工具、常驻 Smart Ask/Workspace 或普通站候选。仅在真实任务仍缺字段、权限隔离或调用成本有证据时重开能力扩展。参见 [官方搜索](https://github.com/WordPress/ai/blob/develop/docs/experiments/ai-workspace.md) 与 [Core 读取权限](https://developer.wordpress.org/reference/classes/wp_abilities_content/)。
