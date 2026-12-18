# Single code block formatting — local Toolbox pilot

## Current behavior

Toolbox carries forward the useful part of Cloud #1458: deterministic formatting
of **one selected, top-level, editable WordPress Code block**. No model, Cloud
connection, Cloud Addon, WordPress REST request, or Node process is needed. A
same-origin browser worker loads the bundled parser only on an explicit preview
request. The source stays in the browser; it is not logged or sent to either
server. The retired `format_code_block` REST intent rejects old clients without
reading their code or forwarding it, even when the local pilot is enabled.

The pilot is **off by default**. On a disposable site, use
`define( 'NPCINK_TOOLBOX_CODE_FORMAT_PILOT', true );` in `wp-config.php`. Select a
Code block, open Toolbox's **Body formatting** section, choose **Format this code
block…**, then explicitly pick JavaScript, CSS, or JSON and preview. Verify the
before/after text and choose **Apply to this code block** to change the current
editor only. Native Undo restores the original; only native Save/Update/Publish
persists changes. Removing the constant hides the action. Whole-body formatting
keeps its existing code protection.

- No language guessing, PHP/shell, inline/nested code, batch work, or automatic
  fallback. The pilot takes at most 16 KiB of plain code and proposes at most
  64 KiB. Mixed line endings, formatting ignore directives, and parse failures
  leave the source unchanged. Review is still required: matching normalized
  parser trees and formatting twice are conservative guards, not a proof of
  equivalent behavior.
- Changes to the selected block, post, or selection invalidate the preview.
  The existing native block serialization check must pass before Apply. An
  unavailable or slow worker fails closed without changing the block. The test
  host must serve `.mjs` as JavaScript and allow same-origin workers and modules;
  there is no remote fallback for CDN or CSP configurations that block them.

## Provenance and maintenance

The formatter rules and language cases come from
[Cloud #1458](https://github.com/npcink/npcink-ai-cloud/pull/1458), commit
`255b599114418b33c2fe1175de620d51a9121cb3`. The selected-block UI and apply guard
come from [Toolbox #439](https://github.com/npcink/npcink-workflow-toolbox/pull/439).
The earlier signed pilot ([Addon #387](https://github.com/npcink/npcink-cloud-addon/pull/387))
was development-tested on 2026-11-25 but superseded here, not released by this
change. Do not reopen or re-enable the Cloud pilot; Addon is unchanged.

The worker uses exact files from the Prettier `3.9.6` npm distribution:
`standalone.mjs`, `plugins/babel.mjs`, `plugins/estree.mjs`, `plugins/postcss.mjs`,
`LICENSE`, and `THIRD-PARTY-NOTICES.md`. The upstream tarball integrity recorded
in #1458's lockfile is:

```text
sha512-OpN0zzVdiaiAhxpuuj5efpIS4sY9j7bY6uR5mnj5yPzGkdkjNKSJeUThPb60Jw29QuAZgA4o+/iB49kFiaBX6g==
```

To update, fetch the exact npm tarball, verify its integrity against the npm
metadata, copy the same files unmodified into a versioned directory with the
license notices, update the worker imports and hashes in
`scripts/check-release-package.py`, and rerun the gates below. In
particular, `__debug.parse` is not a stable upstream API; rerun the parser-tree
checks before changing versions. No package install is needed at runtime.

## Verification

- `composer test:editor-code-format`: real bundled formatter cases, retired REST
  rejection, and editor state tests for preview/apply, stale selection, timeout
  and cancellation.
- `WP_PATH=/path/to/wordpress node tests/smoke-editor-code-format-browser.mjs`
  with Playwright available: real worker with native Gutenberg scripts, no
  unexpected network requests, preview leaves both blocks unchanged, and Apply
  changes only the selected block.
- `node tests/smoke-editor-code-format-installed.mjs`: on a disposable,
  English-language loopback site with only Toolbox and the flag enabled, use a
  draft with a Code block containing `const z=(x)=>x<3&&x>0;` followed by a
  Paragraph containing `Untouched adjacent paragraph`. Provide
  `CODE_FORMAT_TEST_URL`, `CODE_FORMAT_TEST_POST_ID`, `CODE_FORMAT_TEST_USER`, and
  `CODE_FORMAT_TEST_PASSWORD` in the environment. The smoke checks same-origin
  worker loading, no code REST call, preview without dirtying the draft, explicit
  single-block apply, native Undo, and no database mutation. For a different
  fixture expected to change, supply `CODE_FORMAT_TEST_SOURCE_FILE` and
  `CODE_FORMAT_TEST_LANGUAGE`.

On 2026-12-02 the local browser fixture used the real packaged parser modules,
and the installed smoke passed on disposable WordPress 7.0 / MySQL 8.4 with
Toolbox only. This is local development evidence, not release or production
acceptance. WordPress may leave a noncanonical draft marked dirty after Undo;
verify the restored block serialization and saved content independently.
