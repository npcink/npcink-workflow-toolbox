#!/usr/bin/env bash

set -euo pipefail

usage() {
	cat <<'EOF'
Usage:
  scripts/publish-pr.sh --title TITLE --body-file PATH [--base BRANCH] [--dry-run]
                        [--local-review PATH]

Publishes the current clean topic branch, creates a pull request from a
completed body contract, and requests squash auto-merge after required checks
and risk-based review (high risk requires --local-review).
EOF
}

fail() {
	echo "[pr-publish] error: $*" >&2
	exit 1
}

quote_command() {
	printf '[pr-publish] would run:'
	printf ' %q' "$@"
	printf '\n'
}

title=''
body_file=''
base_branch='master'
dry_run=0
local_review=''
invocation_dir="${PWD}"

while [ "$#" -gt 0 ]; do
	case "$1" in
		--)
			shift
			;;
		--title)
			[ "$#" -ge 2 ] || fail '--title requires a value'
			title="$2"
			shift 2
			;;
		--body-file)
			[ "$#" -ge 2 ] || fail '--body-file requires a value'
			body_file="$2"
			shift 2
			;;
		--base)
			[ "$#" -ge 2 ] || fail '--base requires a value'
			base_branch="$2"
			shift 2
			;;
		--local-review)
			[ "$#" -ge 2 ] || fail '--local-review requires a path'
			[ -f "$2" ] && [ -s "$2" ] || fail 'nonempty local review receipt required'
			local_review="$(cd "$(dirname "$2")" && pwd)/$(basename "$2")"
			shift 2
			;;
		--dry-run)
			dry_run=1
			shift
			;;
		--help|-h)
			usage
			exit 0
			;;
		*)
			fail "unknown argument: $1"
			;;
	esac
done

[ -n "${title}" ] || fail '--title is required'
[ -n "${body_file}" ] || fail '--body-file is required'
command -v git >/dev/null 2>&1 || fail 'git is required'
command -v gh >/dev/null 2>&1 || fail 'GitHub CLI (gh) is required'

repo_root="$(git rev-parse --show-toplevel 2>/dev/null)" || fail 'run inside a Git worktree'
cd "${repo_root}"

# Publishing reaches github.com over the network. When a local VPN exposes an
# HTTP proxy on a moving port, detect the working port instead of failing on
# the direct connection. Explicit git or environment proxy settings always win.
detect_local_proxy() {
	if [ -n "${http_proxy:-}${https_proxy:-}${HTTP_PROXY:-}${HTTPS_PROXY:-}" ] \
		|| [ -n "$(git config --get http.proxy 2>/dev/null)" ]; then
		echo '[pr-publish] proxy: using existing environment or git configuration'
		return 0
	fi

	command -v curl >/dev/null 2>&1 || return 0

	proxy_works() {
		[ -n "${1:-}" ] || return 1
		curl -x "http://127.0.0.1:${1}" -s --max-time 4 -o /dev/null -w '%{http_code}' https://api.github.com 2>/dev/null | grep -q '^2'
	}

	local port candidate
	if [ "$(uname -s)" = 'Darwin' ]; then
		port="$(scutil --proxy 2>/dev/null | awk -F' : ' '/^HTTPEnable/ {e=$2} /^HTTPPort/ {p=$2} /^HTTPSEnable/ {se=$2} /^HTTPSPort/ {sp=$2} END {if (e == "1" && p != "" && p != "0") print p; else if (se == "1" && sp != "" && sp != "0") print sp}')"
		if proxy_works "$port"; then
			http_proxy="http://127.0.0.1:${port}"
			export http_proxy HTTP_PROXY="$http_proxy" https_proxy="$http_proxy" HTTPS_PROXY="$http_proxy"
			echo "[pr-publish] proxy: using macOS system proxy on port ${port}"
			return 0
		fi
	fi

	for candidate in 7890 7897 1087 1080 6152 8888 8118; do
		if proxy_works "$candidate"; then
			http_proxy="http://127.0.0.1:${candidate}"
			export http_proxy HTTP_PROXY="$http_proxy" https_proxy="$http_proxy" HTTPS_PROXY="$http_proxy"
			echo "[pr-publish] proxy: detected local proxy on port ${candidate}"
			return 0
		fi
	done

	echo '[pr-publish] proxy: no local proxy detected; publishing over the direct connection'
}

# Network steps fail transiently on some paths to github.com. Retry with a
# growing pause instead of losing the run; commits stay local either way.
retry_network() {
	local attempt=1
	local delay=45
	local max_attempts=4
	until "$@"; do
		status=$?
		if [ "$attempt" -ge "$max_attempts" ]; then
			fail "network step failed after ${max_attempts} attempts: $*"
		fi
		echo "[pr-publish] network step failed (exit ${status}, attempt ${attempt}/${max_attempts}); retrying in ${delay}s" >&2
		sleep "$delay"
		delay=$((delay * 2))
		attempt=$((attempt + 1))
	done
}

detect_local_proxy

case "${body_file}" in
	/*) body_path="${body_file}" ;;
	*) body_path="${invocation_dir}/${body_file}" ;;
esac

[ -f "${body_path}" ] || fail "body file not found: ${body_path}"

validate_body() {
	local body_path="$1"
	for required_heading in Scope Boundary Verification Risk; do
		grep -Eiq "^#{1,6}[[:space:]]+(.*[^A-Za-z])?${required_heading}([^A-Za-z]|$)" "${body_path}" \
			|| fail "body file is missing the ${required_heading} heading"
	done

	if [ "${base_branch}" = 'production' ]; then
		grep -Fq 'Approved for production validation by operator.' "${body_path}" \
			|| fail 'production PR body is missing operator approval'
	fi
}
validate_body "$body_path"

branch="$(git branch --show-current)"
[ -n "${branch}" ] || fail 'detached HEAD is not publishable'
[ "${branch}" != "${base_branch}" ] || fail "refusing to publish the base branch: ${base_branch}"

[ -z "$(git status --porcelain)" ] || fail 'worktree must be clean before publishing'

retry_network git fetch origin "${base_branch}"
base_sha="$(git rev-parse --verify "origin/${base_branch}^{commit}")" \
	|| fail "origin/${base_branch} is unavailable"
git merge-base --is-ancestor "origin/${base_branch}" HEAD \
	|| fail "branch must include the latest origin/${base_branch}"

commit_count="$(git rev-list --count "origin/${base_branch}..HEAD")"
[ "${commit_count}" -gt 0 ] || fail "branch has no commits beyond origin/${base_branch}"

head_sha="$(git rev-parse HEAD)"

# Require one explicit classification in Risk, never infer low risk from a missing receipt.
review_risk() {
	awk '/^## / { risk = ($0 == "## Risk") }
	     /^Review risk:/ { if (!risk || ++n != 1 || $0 !~ /^Review risk: (ordinary|high)$/) exit 1; level=$3 }
	     END { if (!level) exit 1; print level }' "$1"
}
risk="$(review_risk "$body_path")" || fail 'set Review risk: ordinary or Review risk: high under ## Risk'
review_status=not_requested
if [ -n "$local_review" ]; then
	python3 scripts/local-qwen-review.py --verify "$local_review" --base "$base_sha" --head "$head_sha" --body-file "$body_path" \
		|| fail 'local review or triage is invalid'
	review_status=passed
elif [ "$risk" = high ] || [ "$base_branch" = production ]; then
	fail 'high risk or production requires --local-review'
fi

if [ "${dry_run}" = '1' ]; then
	quote_command git push -u origin "${branch}"
	quote_command gh pr create --base "${base_branch}" --head "${branch}" --title "${title}" --body-file "${body_path}"
	echo "[pr-publish] ai_review_gate=$review_status"
	quote_command gh pr merge '<created-pr-url>' --auto --squash --subject '<title> (#<pr-number>)' --match-head-commit "${head_sha}"
	echo '[pr-publish] dry-run passed'
	exit 0
fi

# An open pull request for this branch is reused, not an error: the AI review
# triage loop pushes fixes or updates the PR body, then re-runs the publisher
# to re-verify and finally request auto-merge. Scoped to the requested base:
# GitHub allows one head branch to feed open PRs to different bases, and a
# PR targeting another base must not satisfy (or shadow) this publish.
existing_pr="$(
	gh pr list \
		--state open \
		--head "${branch}" \
		--base "${base_branch}" \
		--json url \
		--jq '.[0].url // empty'
)"
if [ -n "${existing_pr}" ]; then
	echo "[pr-publish] reusing open pull request: ${existing_pr}"
	echo '[pr-publish] note: --body-file and --title are not re-applied to an existing pull request; edit the body/title with gh pr edit (e.g. triage lines)'
fi

# Direct git pushes can fail for a long time on some paths to github.com
# while api.github.com stays reachable, and some local proxy nodes answer
# git requests from cache, reporting success without transferring. Verify
# the remote ref after pushing; if it did not land, replay the unpushed
# commits through the Git Data API with their exact author, committer, and
# timestamps so the API-created commits reproduce the local SHAs and the
# head-matched squash merge still applies.
github_repo="$(python3 - <<'PY'
import re, subprocess
url = subprocess.check_output(["git", "remote", "get-url", "origin"], text=True).strip()
match = re.search(r"[:/]([^/:]+)/([^/]+?)(?:\.git)?$", url)
print(f"{match.group(1)}/{match.group(2)}")
PY
)"
push_and_verify() {
	retry_network git push -u origin "${branch}"
	local remote_sha
	remote_sha="$(gh api "repos/${github_repo}/git/refs/heads/${branch}" --jq '.object.sha' 2>/dev/null || true)"
	[ "$remote_sha" = "$head_sha" ] && return 0

	echo '[pr-publish] direct push did not land; falling back to the Git Data API' >&2
	fallback_result="$(python3 - "${github_repo}" "${branch}" <<'PY'
import base64, json, subprocess, sys

repo, branch = sys.argv[1], sys.argv[2]

def gh(path, payload=None, method=None):
	command = ["gh", "api"]
	if method:
		command += ["-X", method]
	command.append(path)
	if payload is not None:
		command += ["--input", "-"]
	completed = subprocess.run(
		command,
		input=None if payload is None else json.dumps(payload).encode(),
		capture_output=True,
	)
	if completed.returncode != 0:
		raise RuntimeError(completed.stderr.decode(errors="replace").strip())
	return json.loads(completed.stdout.decode())

def git(*arguments):
	return subprocess.check_output(["git", *arguments], text=True)

def git_bytes(*arguments):
	return subprocess.check_output(["git", *arguments])

head = git("rev-parse", "HEAD").strip()
remote_sha = gh(f"repos/{repo}/git/refs/heads/{branch}")["object"]["sha"]
if remote_sha == head:
	print("already-synced")
	sys.exit(0)

unpushed = git("rev-list", "--reverse", f"{remote_sha}..{head}").split()
if not unpushed:
	print("diverged")
	sys.exit(3)

parent = remote_sha
for commit in unpushed:
	entries = []
	for line in git("diff-tree", "--no-commit-id", "--name-status", "-r", commit).splitlines():
		status, _, path = line.partition("\t")
		if not path or status.startswith("D"):
			continue
		blob_local = git("rev-parse", f"{commit}:{path}").strip()
		mode = git("ls-tree", commit, "--", path).split()[0]
		if mode not in ("100644", "100755"):
			raise SystemExit(f"unsupported file mode {mode} for {path}")
		try:
			gh(f"repos/{repo}/git/blobs/{blob_local}")
			blob_sha = blob_local
		except RuntimeError:
			raw = git_bytes("cat-file", "blob", blob_local)
			created = gh(
				f"repos/{repo}/git/blobs",
				{"content": base64.b64encode(raw).decode(), "encoding": "base64"},
				method="POST",
			)
			blob_sha = created["sha"]
		entries.append({"path": path, "mode": mode, "type": "blob", "sha": blob_sha})

	tree_base = gh(f"repos/{repo}/commits/{parent}")["commit"]["tree"]["sha"]
	tree = gh(
		f"repos/{repo}/git/trees",
		{"base_tree": tree_base, "tree": entries},
		method="POST",
	)

	def fmt(placeholder):
		return git("log", "-1", f"--format={placeholder}", commit).rstrip("\n")

	created = gh(
		f"repos/{repo}/git/commits",
		{
			"message": git_bytes("cat-file", "commit", commit).split(b"\n\n", 1)[1].decode("utf-8"),
			"tree": tree["sha"],
			"parents": [parent],
			"author": {"name": fmt("%an"), "email": fmt("%ae"), "date": fmt("%aI")},
			"committer": {"name": fmt("%cn"), "email": fmt("%ce"), "date": fmt("%cI")},
		},
		method="POST",
	)
	parent = created["sha"]

gh(f"repos/{repo}/git/refs/heads/{branch}", {"sha": parent}, method="PATCH")
final = gh(f"repos/{repo}/git/refs/heads/{branch}")["object"]["sha"]
print(("replayed-identical" if final == head else "sha-mismatch") + " " + final)
PY
	)" || fail 'Git Data API fallback failed'
	case "$fallback_result" in
		replayed-identical\ *)
			echo '[pr-publish] fallback: commits replayed through the Git Data API with matching SHAs'
			;;
		already-synced)
			;;
		sha-mismatch\ *)
			fail "the API replay landed ${fallback_result#sha-mismatch } instead of ${head_sha}; the branch was updated, but reconcile locally (git pull --rebase) before publishing"
			;;
		diverged)
			fail 'local and remote histories diverged; the API fallback cannot fast-forward'
			;;
		*)
			fail "unexpected fallback result: ${fallback_result}"
			;;
	esac
	remote_sha="$(gh api "repos/${github_repo}/git/refs/heads/${branch}" --jq '.object.sha' 2>/dev/null || true)"
	[ "$remote_sha" = "$head_sha" ] || fail 'the fallback could not update the remote branch'
}

# Disarm existing auto-merge before pushing a new, not-yet-verified head.
disarm_auto_merge() {
	local armed out attempt delay
	armed=unknown
	delay=10
	for attempt in 1 2 3 4; do
		# Capture stdout separately: an assignment substitution overwrites
		# the sentinel with the (empty) stdout of a failed read, which
		# would silently take the not-armed branch. Four attempts with a
		# growing delay deliberately run shorter than retry_network (faster local
		# retries; retry_network cannot preserve the sentinel-vs-empty-stdout
		# distinction).
		if out="$(gh pr view "${pr_number}" --json autoMergeRequest --jq 'if .autoMergeRequest == null then "" else "armed" end' 2>/dev/null)"; then
			armed="$out"
			break
		fi
		[ "${attempt}" -eq 4 ] || sleep "${delay}"
		delay=$(( delay * 2 ))
	done
	[ "$armed" != unknown ] || fail 'cannot verify auto-merge state before push'
	if [ "${armed}" != 'armed' ]; then
		return 0
	fi
	if gh pr merge "${pr_number}" --disable-auto >/dev/null 2>&1; then
		echo '[pr-publish] disarmed a previously armed auto-merge on the pull request'
		return 0
	fi
	sleep 10
	if gh pr merge "${pr_number}" --disable-auto >/dev/null 2>&1; then
		echo '[pr-publish] disarmed a previously armed auto-merge on the pull request (second attempt)'
		return 0
	fi
	fail "an armed auto-merge could not be disabled; it could merge this head once required checks pass - disable it on the pull request and re-run composer pr:publish"
}

if [ -n "$existing_pr" ]; then
	pr_number="${existing_pr##*/}"
	case "$pr_number" in ''|*[!0-9]*) fail 'invalid existing PR number' ;; esac
	disarm_auto_merge
fi

push_and_verify
if [ -z "${existing_pr}" ]; then
	pr_url="$(
		retry_network gh pr create \
			--base "${base_branch}" \
			--head "${branch}" \
			--title "${title}" \
			--body-file "${body_path}"
	)"
else
	pr_url="${existing_pr}"
fi
pr_number="${pr_url##*/}"
case "${pr_number}" in
	''|*[!0-9]*) fail "could not parse pull request number from ${pr_url}" ;;
esac

# Verify the live body on new and reused PRs before arming auto-merge.
review_body="$(mktemp)"
trap 'rm -f "$review_body"' EXIT
retry_network gh pr view "${pr_number}" --json body --jq '.body // ""' > "$review_body"
validate_body "$review_body"
live_risk="$(review_risk "$review_body")" || fail 'invalid live review risk'
[ "$live_risk" = "$risk" ] || fail 'live review risk changed'
if [ -n "$local_review" ]; then
	python3 scripts/local-qwen-review.py --verify "$local_review" --base "$base_sha" --head "$head_sha" --body-file "$review_body" \
		|| fail 'local AI review or finding triage is incomplete; auto-merge NOT requested'
fi
# The squash subject is pinned to "<title> (#<number>)" so the merged commit
# message always derives from the pull request's own live title, never from
# repository squash defaults or fallback tooling state (2026-10-09: PR #238
# merged as ec6a2a4f carrying another session's commit message after a
# shared-worktree publish). The live title is read because a reused open PR
# may have been retitled by the triage loop's `gh pr edit`.
merge_title="$(retry_network gh pr view "${pr_number}" --json title --jq '.title')"
[ -n "${merge_title}" ] || fail 'could not read the live pull request title for the merge subject'
# Recheck all three refs together before each attempt, including network retries.
request_auto_merge() {
	local refs
	refs="$(gh pr view "$pr_number" --json baseRefName,baseRefOid,headRefOid \
		--jq '[.baseRefName,.baseRefOid,.headRefOid] | @tsv')" || return 1
	[ "$refs" = "$base_branch"$'\t'"$base_sha"$'\t'"$head_sha" ] \
		|| fail 'PR target branch, base SHA or head SHA changed before auto-merge'
	gh pr merge "${pr_url}" --auto --squash --subject "${merge_title} (#${pr_number})" --match-head-commit "${head_sha}"
}
retry_network request_auto_merge

echo "[pr-publish] pull_request=${pr_url}"
echo "[pr-publish] ai_review_gate=$review_status"
