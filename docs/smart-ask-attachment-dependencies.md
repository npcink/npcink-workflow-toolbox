# Smart Ask attachment readers

In WordPress, open Toolbox → Site & Ask and use the paperclip next to Ask.
The reader resources were packaged separately so asset provenance and the chat
integration could each pass exact-diff review. The browser extracts text; the
WordPress request handler owns validation and redaction before Cloud dispatch.
If you arrived from a Media Library image, remove the current image before
sending to show the paperclip without losing your draft. After an image answer,
use New conversation to switch. A single request cannot combine the two contexts.
Selected screenshots have a local-only thumbnail. The composer shows a
per-file reason when format, size, PDF text/password, or timeout prevents a read.

Smart Ask reads up to five files in the desktop browser: UTF-8 text, logs,
Markdown, CSV and JSON up to 256 KiB each; `.docx`, PDFs with a text layer, and
PNG, JPEG or WebP screenshots up to 5 MiB each. Word reading covers body text.
PDF reading covers up to 40 pages and 256 KiB of extracted text. Screenshot OCR
extracts Chinese and English text and is always marked as partial evidence. It
does not interpret visual layout. Screenshots over 24 million pixels are
rejected before decoding. OCR initialization and recognition run in a dedicated
worker that is terminated when the attachment read times out. Word document
decompression uses the same cancellable worker and passes at most 1 MiB of
document XML to the browser parser.

The existing administrator-only `POST /smart-ask` accepts optional
`attachment_context`, a list of one to five entries containing only `text` and
`coverage` (`complete`, `selected`, `partial_source`, or `local_count`). The
browser preserves page, paragraph or line positions and selects relevant excerpts
for the latest question. The combined limit is 12,000 characters; the serialized
Cloud request is bounded to 32 KiB. Further trimming downgrades completeness.
Detected credentials block sending; recognized IPs and WordPress admin paths are
redacted. Only excerpts and questions go through the existing no-store text
runtime; file names, originals and extraction data stay in the browser. The
normal local history may include quoted text in an answer; it does not store
the extraction data. Reopening a conversation requires reattaching the files
before another attachment question. The attachment path cannot run live site
reads or writes. Original-image analysis is a separate Cloud pilot.

## MVP acceptance and handoff

Browser history and follow-ups landed in Toolbox #448. Time zone and
single-image actions landed in #449 and keep their existing authorization paths.
Reader assets and their package checks landed in #450. Verify the attachment
integration independently: include five file types, a late log match, CJK OCR,
the serialized outbound request, credential rejection with zero Cloud calls,
history restoration without files, and the desktop UI. Record intermittent
Cloud failures with the `run_id` when available and distinguish them from
local extraction and outbound checks. Local acceptance and source merge do not
constitute a WordPress.org or production release.

Runtime files in `assets/smart-ask-attachments/lib/` are unmodified copies from
the following pinned npm tarballs, except for the indicated local filenames:

| Package | Files copied |
| --- | --- |
| `fflate@0.8.3` | `esm/browser.js` as `fflate.mjs`, license |
| `pdfjs-dist@6.5.438` | `build/pdf.min.mjs`, `build/pdf.worker.min.mjs`, `cmaps/`, `standard_fonts/`, license |
| `tesseract.js@7.0.0` | `dist/tesseract.esm.min.js` as `tesseract.mjs`, `dist/worker.min.js`, bundled notices and license |
| `tesseract.js-core@7.0.0` | `tesseract-core-lstm.wasm.js`, license |
| `@tesseract.js-data/chi_sim@1.0.0`, `@tesseract.js-data/eng@1.0.0` | `4.0.0_best_int/*.traineddata.gz` |

The 198 copied files were byte-compared to these six npm archives on December 1,
2026. The extra `tesseract-NOTICES.txt` preserves the regenerator-runtime notice
from the ESM bundle. Compiled builds, fonts, CMaps and language data are treated
as binary in Git review; the review receipt still binds their full blob content.
The first-party readers and selector remain normal text in the review.
The release check pins the exact CMap and standard-font filename inventories.
It also pins the SHA-256 of the newline-joined, sorted `path sha256` inventory
for every vendored file (no trailing newline), and compares packaged first-party
modules with their source bytes. Update the digest only after upstream comparison.

For source, use the upstream `mozilla/pdf.js`, `101arrowz/fflate`,
`naptha/tesseract.js`, `naptha/tesseract.js-core` and `naptha/tessdata`
repositories at the corresponding versions. To update, inspect the release and
license, install the exact versions in a temporary directory with `--ignore-scripts`,
copy the same distribution files, run the release package checks and exercise a
Chinese/English screenshot, a text PDF and a `.docx` in a real browser. Keep model
and worker paths same origin. Include the upstream notices in the release ZIP.
