# 能力与权限收尾（2026-12-03）

本页记录已合并的源码和隔离验收，不是新的权限合同，不解除[开发冻结](development-freeze-2026-11-09.md)，也不证明生产部署。

## 已合并的交付

| 事项 | PR 与 squash SHA 前缀 |
| --- | --- |
| Toolbox 不把运营入口等同于 AI 能力；暂停内容指导检查和文章写作资料包 | Toolbox [#444](https://github.com/npcink/npcink-workflow-toolbox/pull/444) `f27e50f007`、[#445](https://github.com/npcink/npcink-workflow-toolbox/pull/445) `f5eaa247ba`；Adapter [#136](https://github.com/npcink/npcink-ai-client-adapter/pull/136) `447cf26418` |
| 归并 Toolkit 重叠读能力，迁移消费者，补齐只读内容发现 | Toolkit [#302](https://github.com/npcink/npcink-abilities-toolkit/pull/302) `0ca4d121e2`、[#303](https://github.com/npcink/npcink-abilities-toolkit/pull/303) `d6fd8fa076`、[#306](https://github.com/npcink/npcink-abilities-toolkit/pull/306) `9d35852ed3`；Adapter [#137](https://github.com/npcink/npcink-ai-client-adapter/pull/137) `366e3fbe6a` |
| 文章仅允许单篇审核后移入回收站 | Toolkit [#307](https://github.com/npcink/npcink-abilities-toolkit/pull/307) `bb1f2b6869`；Core [#199](https://github.com/npcink/npcink-governance-core/pull/199) `5d094c01ef`；Adapter [#140](https://github.com/npcink/npcink-ai-client-adapter/pull/140) `be6b706d17` |
| 受控设置、同一会话独立预览、精确 diff 审查模型 | Toolkit [#305](https://github.com/npcink/npcink-abilities-toolkit/pull/305) `dac6203ee5`；Adapter [#139](https://github.com/npcink/npcink-ai-client-adapter/pull/139) `9c032e5328`；Toolbox [#447](https://github.com/npcink/npcink-workflow-toolbox/pull/447) `53cdd7ae79`、[#456](https://github.com/npcink/npcink-workflow-toolbox/pull/456) `21bd209252`、[#457](https://github.com/npcink/npcink-workflow-toolbox/pull/457) `1a29f15ac1` |

## 复用约定

- Toolbox 串联用户界面和本地或 AI 能力；Toolkit 定义能力、校验并执行 WordPress 操作；Adapter 交接明确的执行请求；Core 负责审批与审计。UI 可见、能发现 ID、获准执行是三个不同层次。借鉴外部插件时先找可复用的基础能力，再看是合并、改进现有能力还是确需新增；不以能力总数作为目标。见[能力曝光合同](connector-ability-exposure.md)。
- **有限可读：** 诊断只返回有界、非敏感的信息。对允许修改的设置，预览可显示当前值；这不是通用 option 读取接口。密钥不向 AI 开放。
- **单次批准：** 该版本 Toolkit 的 `Site_Settings::catalog()` 有 42 项，另有独立时区能力。设置预览只读，确认绑定站点、设置键和旧值、新值；保留权限检查、Core 审批、过期值拒绝和保存后读回。当前对话的确认不是长期授权，历史记录不恢复执行凭据。见 [Smart Ask 操作合同](admin-operator-focus-2026-11-10.md)和 [Toolkit 设置合同](https://github.com/npcink/npcink-abilities-toolkit/blob/bb1f2b68693a017c50c3bda9bdbc880c1dfd4de2/docs/public-api.md)。
- **保留人工操作：** 站点 URL、管理员邮箱、账户注册、默认角色、插件启停、固定链接结构和搜索可见性不进入上述写入白名单。文章回收是另一条单对象能力：不走计划批量执行；恢复、彻底删除和清空文章回收站只走 WordPress 原生后台。媒体尺寸等设置不等于媒体文件管理权限。

## 验收证据

- 隔离 WordPress 7.1.5、真实 Chrome：文章流程只回收批准的文章；缺少确认、对象不同、无效 nonce 或审批前标题过期均被拒绝；定时清理保留回收站文章，原生管理员操作不受影响。
- 同一对话验证每周起始日 `周一 → 周二 → 周一`：预览不写入、不建提案，编辑者无设置入口；两次确认各有独立的 Core `executed` 记录，保存后读回正确；过期预览返回 `409` 且不写入。旧版第二条指令误入补充路径，隔离站本地返回 `503`；修复后按独立问题提交，没有改变三轮上限。原值恢复，临时用户清理。以上不证明其余设置逐项通过现场验收。
- Toolbox #457 的 `composer test:all`、WordPress.org 检查、GitHub CI 和绑定提交的 `gpt-6.2-sol` 审查通过。源码合并、隔离浏览器证据和生产验收分别记录；不在仓库归档登录信息、供应商凭据或原始日志。

## 保留与后续

- Toolbox 的旧能力曝光工作区，以及 Toolkit、Core、Adapter 的早期权限工作区仍有未提交改动，交原工作所有者核对。隔离验收 WordPress 插件链接仍指向已验证的 Toolkit、Core、Adapter 和 Toolbox 候选；保持这些工作区，直到验收负责人迁移或停用该环境。独立的编辑器格式化 PR #455 不属于本会话。
- Smart Ask 代表性生产 API 验收由 Toolbox / Cloud 按[现有问题台账](known-issues.md#smart-ask-third-party-api-acceptance-checklist)跟踪。媒体权限和未验收的高影响设置不纳入本轮；如有明确使用场景，先由对应所有者定义对象、权限、回滚和验收条件。
- 清理前先验证合并 SHA、当前 topic tip、工作区和依赖，保留可恢复引用；仅回收本任务拥有、不再使用的副本。不得通过提交未知改动或强删受保护工作区来满足清理目标。见[会话收尾流程](development-workflow.md)。
