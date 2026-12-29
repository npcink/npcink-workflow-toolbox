#!/usr/bin/env bash
#
# Release-time bundle minification: writes .min.js/.min.css siblings next to
# the shipped admin and editor bundles inside TARGET_DIR (the packaged plugin
# copy produced by `composer package:release`). Repository sources stay
# unminified and reviewable; the runtime enqueues prefer the .min sibling
# unless SCRIPT_DEBUG is on, and fall back to the readable source when the
# .min file is absent (development checkouts).
#
# Requires node; terser and clean-css-cli are fetched through npx at exact
# pinned versions and are not committed to the repository. Version pinning
# bounds which release can run but the artifacts still come from the npm
# registry at release time: a registry compromise would reach the packaged
# zip. That residual trust assumption is recorded here and in
# docs/wordpress-org-submission.md; run releases from a trusted network.
#
# Usage: scripts/minify-assets.sh TARGET_DIR   (explicit directory required)

set -euo pipefail

TARGET_DIR="${1:-}"

if [[ -z "$TARGET_DIR" || ! -d "$TARGET_DIR" ]]; then
	echo "[minify] an explicit TARGET_DIR (the packaged plugin copy) is required" >&2
	exit 2
fi

command -v node >/dev/null 2>&1 || {
	echo "[minify] node is required to minify release assets" >&2
	exit 127
}

js_bundles=(
	"assets/admin.js"
	"assets/article-credential-admin.js"
	"assets/native-description-search.js"
	"assets/article-credential-editor.js"
	"assets/editor-content-format.js"
	"assets/editor-content-support.js"
	"assets/editor-content-support/text-utils.js"
	"assets/editor-content-support/internal-links.js"
	"assets/editor-content-support/related-reading.js"
	"assets/editor-content-support/audio-preferences.js"
	"assets/editor-content-support/writing-pack.js"
)

css_bundles=(
	"assets/admin.css"
	"assets/editor-content-support.css"
	"assets/article-audio-playback.css"
	"assets/native-media-search.css"
)

total_before=0
total_after=0
written_outputs=()

# A failed run must not leave a partially minified target directory behind:
# every .min sibling written so far is removed unless the run completes.
minify_cleanup_on_failure() {
	if (( ${#written_outputs[@]} )); then
		rm -f -- "${written_outputs[@]}"
		echo "[minify] removed partially written .min siblings after failure" >&2
	fi
}
trap minify_cleanup_on_failure EXIT

if command -v sha256sum >/dev/null 2>&1; then
	sha256_tool=(sha256sum)
else
	sha256_tool=(shasum -a 256)
fi

for bundle in "${js_bundles[@]}"; do
	src="$TARGET_DIR/$bundle"
	out="$TARGET_DIR/${bundle%.js}.min.js"
	if [[ ! -f "$src" ]]; then
		echo "[minify] missing bundle: $src" >&2
		exit 1
	fi
	written_outputs+=("$out")
	npx --yes terser@5.39.2 --compress --mangle --ecma 2022 -o "$out" -- "$src"
	before=$(wc -c <"$src" | tr -d ' ')
	after=$(wc -c <"$out" | tr -d ' ')
	# Same near-tie tolerance as the CSS loop: tiny modules can minify to a
	# tie through banner/semicolon overhead; empty or meaningfully larger
	# output still refuses.
	if (( after == 0 || after > before + 64 )); then
		echo "[minify] $bundle: minified output is empty or not smaller; refusing" >&2
		exit 1
	fi
	total_before=$((total_before + before))
	total_after=$((total_after + after))
	echo "[minify] $bundle: ${before} -> ${after} bytes ($("${sha256_tool[@]}" "$out" | cut -d" " -f1))"
done

for bundle in "${css_bundles[@]}"; do
	src="$TARGET_DIR/$bundle"
	out="$TARGET_DIR/${bundle%.css}.min.css"
	if [[ ! -f "$src" ]]; then
		echo "[minify] missing bundle: $src" >&2
		exit 1
	fi
	written_outputs+=("$out")
	npx --yes clean-css-cli@5.6.3 -o "$out" "$src"
	before=$(wc -c <"$src" | tr -d ' ')
	after=$(wc -c <"$out" | tr -d ' ')
	# Tiny or already-optimized CSS can minify to a near-tie; tolerate a small
	# growth while still refusing empty or meaningfully larger output.
	if (( after == 0 || after > before + 64 )); then
		echo "[minify] $bundle: minified output is empty or not smaller; refusing" >&2
		exit 1
	fi
	total_before=$((total_before + before))
	total_after=$((total_after + after))
	echo "[minify] $bundle: ${before} -> ${after} bytes ($("${sha256_tool[@]}" "$out" | cut -d" " -f1))"
done

trap - EXIT
echo "[minify] total: ${total_before} -> ${total_after} bytes"
