# Local Automation Runtime Boundary

Status: Phase 1 contract-only boundary.

The local automation runtime is independently owned as
`npcink-local-automation-runtime` and may be bundled in Toolbox for release as
`modules/local-automation-runtime/`.

The current packaging rule is separate boundary, bundled release. Do not publish
this module as a separate WordPress plugin until a new ADR proves that the
runtime needs an independent lifecycle, real local runtime state, a stable
cross-plugin API, explicit schema/migration/uninstall ownership, and Toolbox
degradation when the runtime plugin is inactive.

Toolbox may host the module and later expose an operator console, but Toolbox
fixed-flow buttons must not become the runtime state machine, scheduler, lease
manager, retry processor, dead-letter processor, approval path, or final write
executor.

## Phase 1 Allowed

- dry-run replay fixture validation;
- contract docs;
- no-write smoke tests;
- static contract checks.

Phase 1 may also define governed batch review-set contracts, including
`npcink_local_automation_media_conversion_review_set.v1`, when the contract is
review-only and proves that media conversion candidates are scoped, eligible or
blocked, and routed toward Core-governed proposal handoff without local
execution.

## Phase 1 Blocked

- registering a cron schedule or Action Scheduler job;
- creating runtime custom tables;
- acquiring leases;
- retrying action execution;
- dead-letter processing;
- approving Core proposals;
- calling Adapter approve-and-execute;
- calling WordPress write abilities;
- publishing, importing media, mutating SEO, or changing settings.
- creating media conversion queues, retry loops, approval shortcuts, or direct
  media replacement paths.

## Handoff Rule

Future execution phases must use this sequence:

```text
runtime job
-> Core proposal
-> Core approval
-> Core commit preflight
-> Adapter allowlisted execution profile
-> WordPress Abilities API callback
-> Core execution-result record
```

ADR-023 supersedes the former WP-Cron exception. Contract validation only; no scheduled preview or Cloud batch.
