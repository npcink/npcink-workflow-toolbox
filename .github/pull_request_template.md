## Scope

- [ ] This change is limited to the stated Toolbox module.
- [ ] Public REST, ability ids, workflow shape, lifecycle, or product boundary docs were updated if changed.
- [ ] No unrelated generated files, local environment files, or cross-repo worktree changes are included.

## Toolbox Boundary

- [ ] Toolbox remains the operator-facing AI tool surface.
- [ ] Provider outputs remain suggestions, planning artifacts, or Core handoff packets.
- [ ] This does not add final WordPress writes from fixed-flow buttons.
- [ ] This does not add a second ability registry, workflow registry, approval store, queue/runtime, scheduler, indexing lifecycle, or provider billing/logging owner.
- [ ] Unsplash/Pixabay/Pexels remain image-source connectors, not AI image generation.

## Verification

- [ ] `composer validate --no-check-publish`
- [ ] `composer test:all`
- [ ] `composer check:wporg`
- [ ] Relevant smoke test if the change touches editor UI, Cloud handoff, Core handoff, activation, or REST routing.

## Risk

<!-- Replace the line below with exactly one classification. High: billing, permissions,
secrets, migrations, irreversible writes, architecture, review gates or uncertainty. -->
Review risk: ordinary|high
- Residual risk:
- Rollback plan:

## AI Review Triage

Ordinary without review: record not requested. High risk or production: supply
`--local-review`, record the model and receipt hash, and triage every finding.
For independent Codex fallback, verify the source thread and replace these
instructions with the single digest line specified in the AI Code Review Standard.
One line per finding id from the local review:

- [ ] <finding-id> fix: <what changed>
- [ ] <finding-id> accept: <one-line reason>

## Release Impact

- [ ] No release impact.
- [ ] Requires package/release verification.

## Notes

Summarize the behavior change, boundary decision, and known follow-up.
