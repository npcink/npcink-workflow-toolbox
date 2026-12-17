# 智能提问联调复盘：先验实际链路，再评价模型

日期：2026-12-16。给后续开发与验收会话的工作指引，不是新架构决议、发布凭证或放宽试点的授权。默认关闭的本地／开发管理员只读边界不变。实现入口见[本地取证主线](smart-ask-data-mainline.md)和 [Evidence 试点合同](smart-ask-evidence-pilot.md)。

## 这次为什么未启用

**同模型名，不等于同一条链路。** 已封存的方案 C 在隔离合成 WordPress 后台，经签名 Addon、隔离 Cloud 和 Chat Completions 对 DeepSeek Flash 实发：三题共 8 次物理请求（3／3／2），独立真值吻合，终稿均为 `stop`。它证明的是该签名链路和该批样本；没有覆盖 Responses、真实站、供应商留存、未触发的纠错或部分交付。

准备更新本机真实站 时，核对其 Addon 实际连到的 M4 Cloud，**遗留静态绑定与运行时解析不同**。用同请求合同在当前容器只读运行 resolver 后，`text.ai` 唯一可用候选实际是 DeepSeek Flash 的 `responses` 实例。Smart Ask 不是 WordPress AI Connector；当前未找到可复用、只覆盖本站及该任务的现成切路能力。不能靠换一个 profile 名、看到模型可用或对照设置页面证明目标链路已支持多轮取证。

- **已证实的缺口在 Cloud 协议适配。** M4 运行容器的 adapter 用合成 MockTransport 构造两轮：工具结果回给 WordPress 时优先用了响应条目 `id` 而非 `call_id`；WordPress 按现有 Chat 消息合同回传，adapter 把 `assistant.tool_calls` 与 `role: tool` 直接交给了 Responses，未还原成配对的 `function_call` / `function_call_output` items。`8f49b4b8` 的 `app/adapters/providers/openai.py` 已有同样的取 ID 和透传消息逻辑，这是既有适配缺口，不是近期 Toolbox 提示、取数或展示简化引入。
- **存储纠偏。** Cloud 请求的 `no_store`／TTL 0 是 Cloud 层约束。[DeepSeek 官方 Responses 兼容说明](https://api-docs.deepseek.com/zh-cn/guides/responses_api/)的官方直连是无状态的，不支持 `previous_response_id`、`store`，响应恒为 `store: false`；未发送 `store` 本身不是存储缺陷，`false` 也不等于整条供应商或代理链零留存。真实链路的保留政策仍须单独查证。该直连忽略 `parallel_tool_calls`、`max_tool_calls`；宿主必须自己执行读取和物理请求上限，不能指望这些字段。
- **配对规则随协议走。** [DeepSeek 对话补全工具调用](https://api-docs.deepseek.com/zh-cn/guides/tool_calls/)用 assistant `tool_calls[].id` 与 tool 消息的 `tool_call_id` 配对；[OpenAI Responses 迁移指南](https://developers.openai.com/api/docs/guides/migrate-to-responses#follow-function-calling-best-practices)明确调用和结果是不同 items，用同一 `call_id` 配对。含多调用的组逐项验明身份、结果和顺序；不以输出条目 ID 替代调用 ID，不靠条目位置配对，不跨轮猜 ID，不把两种格式直接混用。
- **仍未知。** 当时没有在真实站发题，未观察当前兼容网关或供应商对该载荷的反应、留存和实际答案；不能当成 Flash 模型失败，也不能当成体验通过。插件仅备份并验证回退，没有安装或开启试点。已封存旧回执保持原样；上面的存储纠偏不改旧记录。Cloud 是否统一 Responses、如何处理各供应商兼容差异，待平台维护方决策，不是 Toolbox 任务。

## 最小验收顺序（优先验证拟交付的真实链路）

1. **先固定目标。** 记站点/环境、权限与试点开关、实际安装的 Toolbox／Toolkit／Addon／Core 指纹、签名目的地及 Cloud 运行版本/源码指纹、实际任务合同和 profile、有效路由 revision、模型/实例/HTTP 协议。对照 resolver 的实际结果，不以源码 HEAD、静态绑定、目录健康或同名模型代替；远端先核准主机指纹，不换链路求通过。
2. **先合成，零模型预检。** 在隔离 WordPress 用真实后台、签名 Addon 和拟交付的路由路径，到 provider 出口前锁住；用当前 adapter 的离线替身核实报文，不把 Mock 标成实测。确认管理员准入、匿名/低权限拒绝、私密/无权对象不出站、WordPress 可见性/原始数据快照、出站最小字段及各跳存储策略。没有授权不送真实内容，不保存秘密、推理或供应商未交付文本。
3. **验动作闭环，不验第一条 200。** 最小合成题要能看到“查 → 真实工具结果 → 基于本轮证据追查 → 可见终答”；至少验单调用和一组双调用用真实调用标识一一配对，复核事实、范围及同源本地来源。另用离线负例验证错配、缺失结果、截断/不完整、有预算终稿和无依据停止；不凭 HTTP 200、回答非空或首轮正常宣布完成。
4. **上限与停止要能复验。** 记录分别限制工具读数、轮数和真实物理派发的规则；计数在每次外发前，禁重试/回退，不续额。失败分清权限/出站闸、Addon/传输、Cloud 适配、供应商终态、WordPress 验证或呈现。遇身份/版本/协议、权限/隐私、存储、预算、传输或配对无法确认即停，不放宽规则、不换模型、不补发；仅有合规已知证据时才走既有部分交付。用 Cloud `run_id` 对齐各跳，不把本地 trace 前缀当 Cloud ID。
5. **分别写三个结论。** “离线通过”是代码/装置证据；“实测通过”必须有明确授权和对应真实路由、物理次数、终态与界面；“可供用户体验”还需实际安装、权限/入口、快照与可回退性均已核验。更换 WP 插件、Addon、Cloud、路由、网关、模型版本/协议或启用策略后，先核影响再在同拟交付链路重验，不自动继承旧实测。

职责：Toolbox 拥有入口、开放面、本地调用与结果交付；Toolkit 拥有参数、对象读取/可见性和数据投影；Addon/Core 负责既有签名/治理边界；Cloud 维护运行时路由、协议适配、派发和 Cloud 侧保留；平台维护方核验网关和供应商合同；Eval Lab 只验收。保持脱敏证据及前后版本指纹，不在 Toolbox 新造协议兼容、路由或中继，也不由验收装置掩盖协议失败。

## 2026-12-17 离线复验（不替代真实链路验收）

以上缺口描述的是当时的 M4 运行版本。Cloud 并行分支在 `0be15d9e` 修正调用配对。在 `9f95c12b` 上，66 项 Responses 适配测试与 4 项 SQLite 签名测试通过。另用 Toolbox `9747525` 的实际 PHP 控制器、模拟 WordPress 和 Toolkit、Cloud 测试签名与 TestClient、模拟供应商测试单调用及同批双调用；两组均完成两轮，工具结果按 `call_id` 配对。双类型读取未提供各自的 `scope_quote` 时被拒绝，补充不重叠的原话片段后通过。此记录不证明目标环境已装入该修复，不证明实际 Addon、网关、供应商留存或模型质量。

普通问答中的 `previous_answer` 只是不可信指代信息，不能代替签名 `evidence_context`。试点路径不把该引文传给取证模型。正文续读由宿主校验已签发的对象与偏移，复用同一请求缓存的原始读数；Toolkit 重新对照当前可见正文，变化后不得拼接两个版本。
