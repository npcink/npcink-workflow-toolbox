# Local Automation Runtime Module


This module carries the future `npcink-local-automation-runtime` contract inside
the Toolbox release package without making Toolbox a runtime owner.

Release packaging rule: keep this module bundled with Toolbox until a future
ADR proves that a separate plugin is required. A separate plugin is not justified
while the module only provides contracts, validators, fixtures, dry-run replay,
and review-set projections.

Current scope:

- validate `npcink_local_automation_runtime.v1` dry-run replay fixtures;
- define the first governed local batch operation review-set contract for media
  format conversion;
- keep runtime execution disabled;
- provide a stable module path for future isolated development:
  `modules/local-automation-runtime/`.

Current non-scope:

- no WordPress hooks;
- no REST routes;
- no admin execution buttons;
- no scheduler;
- no worker;
- no job table;
- no lease store;
- no retry or dead-letter processor;
- no unattended approval;
- no final WordPress writes.

The first local batch target is
`npcink_local_automation_media_conversion_review_set.v1`. It is a bounded
operator review-set contract for image format conversion candidates. It may
reference the existing media derivative preview and Core proposal handoff, but
it does not create a queue, schedule work, create Core proposals, approve,
preflight, execute, replace media, or write metadata.

The module namespace is `Npcink\LocalAutomationRuntime`. If later phases add a
runtime console or worker, they must keep this module isolated from Toolbox
fixed-flow buttons and must continue to use Core proposal approval and commit
preflight before any WordPress write.

Extraction gates for a standalone `npcink-local-automation-runtime` plugin are:
independent release lifecycle, real local runtime state, a stable cross-plugin API,
explicit schema/migration/uninstall ownership, Toolbox degradation when the plugin
is inactive, and no ownership of Core approval truth, Adapter execution policy, or
WordPress final writes.

ADR-023 supersedes the former WP-Cron exception. Contract validation only; no scheduled preview or Cloud batch.
