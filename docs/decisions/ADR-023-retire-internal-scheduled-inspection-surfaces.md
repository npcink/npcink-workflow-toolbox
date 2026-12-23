# ADR-023 Retire internal scheduled inspection surfaces

- Status: accepted for internal development cleanup
- Date: 2026-12-23
- Scope: Toolbox first removal batch

## Baseline and original entry points

The repository still contained dormant or development-only paths for Nightly Site Inspection,
Scheduled Review, a local WP-Cron dry-run, and a weekly media fingerprint scan. Their
entry points included the `NightlyInspection` module, `Provider_Nightly_Inspection_Service`,
`Rest_Nightly_Inspection_Bridges`, the `scheduled-review` admin sub-tab, the
`npcink_local_automation_runtime_nightly_inspection_dry_run` hook, and
`npcink_toolbox_weekly_media_fingerprint_scan`.

## Removal reason

The project is in internal development with no real users. These paths represented an
obsolete product stage, duplicated operational/scheduler concepts, and exposed counters,
retention, retry, preview, or cron terminology that could cause another AI to restore a
paused feature. Keeping them hidden was not enough: their classes, routes, settings,
translations, tests, and composer smoke commands continued to increase maintenance cost.

## Retained boundaries

This removal does not delete:

- per-request media source-fingerprint validation and manifest digests used before a
  reviewed media handoff;
- Cloud Addon Site Knowledge ownership and legacy-state cleanup;
- generic request-context checks for WordPress cron/admin/REST traffic;
- historical evidence and archived decision records.

## Replacement entry points

- Manual Site Check remains the only local site-check entry point.
- Cloud Admin/CLI remains the development diagnostic entry point.
- Site Knowledge indexing/search remains under its existing Addon/Cloud contract.
- Media write safety continues to use exact-manifest and per-item fingerprint checks.

## Verification and rollback

Before each deletion, search the repository and cross-repository compatibility docs for
callers. Remove only dedicated scheduled-inspection code and its tests; do not remove
shared safety or search paths. Run `composer test:all`, uninstall cleanup, and a local
WordPress activation smoke. The recovery condition is a new approved product contract
with a real consumer, a current cross-repository compatibility entry, and fresh user
or operational evidence; re-adding a hidden setting is not sufficient.
