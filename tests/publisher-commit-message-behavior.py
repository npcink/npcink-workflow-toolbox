#!/usr/bin/env python3
"""Replay the real publisher fallback against an offline Git Data API simulator."""

import contextlib
import datetime
import io
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
from unittest.mock import patch


PUBLISHER = Path(__file__).resolve().parents[1] / "scripts/publish-pr.sh"
MARKER = '<<\'PY\'\nimport base64, json, subprocess, sys\n'
# Extract only the fallback: running the shell publisher itself would use the network.
SOURCE = "import base64, json, subprocess, sys\n" + PUBLISHER.read_text().split(
    MARKER, 1
)[1].split("\nPY\n", 1)[0]
MESSAGES = [
    b"Normal subject\n",
    "Subject\n\nFirst paragraph.\n\nSecond paragraph: 保真.\n\n\n".encode(),
    b"",
    b"Subject without final LF",
    b"\n\n",
    b"\nLeading blank line\n\nInner paragraph\n\n\n",
    b"CRLF subject\r\n\r\nBody with bare CR\r and LF\n\n",
    b'Header-looking body\n\ntree literal\nparent literal\n\nJSON: "quotes" and \\ slash\ttab\n',
]


def git(*args, **kwargs):
    return subprocess.check_output(["git", *args], **kwargs).decode().strip()


def identity(person):
    date = datetime.datetime.fromisoformat(person["date"])
    return f'{person["name"]} <{person["email"]}> {int(date.timestamp())} {date:%z}'


class PublisherMessageTest(unittest.TestCase):
    def replay(self, messages, corrupt=False):
        original_run = subprocess.run
        original_cwd = Path.cwd()
        # Do not inherit a caller's index, object directory, or Git configuration.
        env = {key: value for key, value in os.environ.items() if not key.startswith("GIT_")}
        env.update(GIT_CONFIG_NOSYSTEM="1", GIT_CONFIG_GLOBAL=os.devnull)
        with tempfile.TemporaryDirectory(prefix="publisher-message-") as directory, patch.dict(
            os.environ, env, clear=True
        ):
            os.chdir(directory)
            try:
                git("init", "-q", "--object-format=sha1")
                tree = git("mktree", input=b"")
                author = "作者 <author@example.invalid> 1700000000 +0800"
                committer = "Committer <committer@example.invalid> 1700000060 -0330"

                def commit(message, parent=None):
                    headers = f"tree {tree}\n"
                    if parent:
                        headers += f"parent {parent}\n"
                    raw = (headers + f"author {author}\ncommitter {committer}\n\n").encode()
                    return git("hash-object", "-t", "commit", "-w", "--stdin", input=raw + message)

                base = commit(b"Base\n")
                expected = []
                head = base
                for message in messages:
                    head = commit(message, head)
                    expected.append(head)
                git("update-ref", "HEAD", head)
                remote = base
                payloads = []
                patches = []
                prefix = "repos/offline/fixture"

                def api(command, **kwargs):
                    nonlocal remote
                    if command[0] == "git":
                        return original_run(command, **kwargs)
                    self.assertEqual(command[:2], ["gh", "api"])
                    method = command[3] if command[2] == "-X" else "GET"
                    path = command[4] if command[2] == "-X" else command[2]
                    payload = json.loads(kwargs["input"]) if kwargs.get("input") else None
                    if path == f"{prefix}/git/refs/heads/topic":
                        if method == "PATCH":
                            remote = payload["sha"]
                            patches.append(remote)
                        else:
                            self.assertEqual(method, "GET")
                        result = {"object": {"sha": remote}}
                    elif path.startswith(f"{prefix}/commits/") and method == "GET":
                        parent = path.rsplit("/", 1)[1]
                        result = {"commit": {"tree": {"sha": git("show", "-s", "--format=%T", parent)}}}
                    elif path == f"{prefix}/git/trees" and method == "POST":
                        # Empty commits isolate message fidelity from file/tree replay.
                        self.assertEqual(payload, {"base_tree": tree, "tree": []})
                        result = {"sha": tree}
                    elif path == f"{prefix}/git/commits" and method == "POST":
                        payloads.append(payload)
                        raw = f'tree {payload["tree"]}\n'
                        raw += "".join(f"parent {parent}\n" for parent in payload["parents"])
                        raw += f'author {identity(payload["author"])}\n'
                        raw += f'committer {identity(payload["committer"])}\n\n'
                        message = payload["message"].encode()
                        if corrupt:
                            message += b"corruption"
                        sha = git("hash-object", "-t", "commit", "-w", "--stdin", input=raw.encode() + message)
                        result = {"sha": sha}
                    else:
                        self.fail(f"Unexpected offline API call: {method} {path}")
                    return subprocess.CompletedProcess(command, 0, json.dumps(result).encode(), b"")

                output = io.StringIO()
                with patch.object(subprocess, "run", side_effect=api), patch.object(
                    sys, "argv", ["publisher-fallback", "offline/fixture", "topic"]
                ), contextlib.redirect_stdout(output):
                    exec(compile(SOURCE, str(PUBLISHER), "exec"), {"__name__": "__main__"})
                self.assertEqual([item["message"].encode() for item in payloads], messages)
                self.assertEqual(len(patches), 1)
                if corrupt:
                    self.assertNotEqual(remote, head)
                    self.assertEqual(output.getvalue().strip(), f"sha-mismatch {remote}")
                else:
                    self.assertEqual(remote, head)
                    self.assertEqual(patches, [expected[-1]])
                    self.assertEqual(output.getvalue().strip(), f"replayed-identical {head}")
            finally:
                os.chdir(original_cwd)

    def test_message_boundaries(self):
        for message in MESSAGES:
            with self.subTest(message=message):
                self.replay([message])

    def test_multiple_commits_keep_parent_chain(self):
        self.replay(MESSAGES)

    def test_sha_mismatch_is_still_reported(self):
        self.replay([b"No final LF"], corrupt=True)


class PublisherReviewTest(unittest.TestCase):
    def test_risk_and_live_contract(self):
        # Only a temporary filesystem remote and a stub gh; no user configuration.
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            repo = root / 'topic'
            repo.mkdir()
            env = dict(PATH=tmp + os.pathsep + os.environ['PATH'], HOME=tmp,
                       GIT_CONFIG_NOSYSTEM='1', GIT_CONFIG_GLOBAL=os.devnull,
                       GIT_ALLOW_PROTOCOL='file', HTTP_PROXY='http://127.0.0.1:1')

            def local(*args):
                return git(*args, cwd=repo, env=env)

            local('init', '-q', '-b', 'master')
            local('config', 'user.name', 'Test')
            local('config', 'user.email', 'test@example.invalid')
            local('commit', '-qm', 'base', '--allow-empty')
            local('init', '-q', '--bare', str(root / 'remote.git'))
            local('remote', 'add', 'origin', str(root / 'remote.git'))
            local('push', '-q', 'origin', 'master', 'master:production')
            local('checkout', '-qb', 'codex/topic')
            (repo / 'scripts').mkdir()
            verifier = PUBLISHER.with_name('local-qwen-review.py')
            (repo / 'scripts' / verifier.name).write_bytes(verifier.read_bytes())
            local('add', 'scripts/' + verifier.name)
            local('commit', '-qm', 'topic')
            head = local('rev-parse', 'HEAD')
            gh = root / 'gh'
            gh.write_text('''#!/bin/sh
case "$*" in
  'pr list '*) echo "$EXISTING";;
  'api '*) git rev-parse HEAD;;
  'pr create '*) echo https://example.invalid/pull/1;;
  *'--json autoMergeRequest '*) echo armed;;
  *'--disable-auto') echo disarm >> "$HOME/log";;
  *'--json body '*) cat "$HOME/live";;
  *'--json baseRefName,baseRefOid,headRefOid '*) printf '%s\\t%s\\t%s\\n' "$TARGET" "$BASE_OID" "$LIVE_HEAD";;
  *'--json title '*) echo test;;
  'pr merge '*) echo "$*" >> "$HOME/log";;
  *) exit 2;;
esac
''')
            gh.chmod(0o700)
            body = '## Scope\n## Boundary\n## Verification\n## Risk\nReview risk: ordinary\n'
            high = body.replace('ordinary', 'high')
            log = root / 'log'

            def publish(text, *args, live=None, existing='', remote=head, ok=False,
                        target='master', base_oid=local('rev-parse', 'master')):
                (root / 'body').write_text(text)
                (root / 'live').write_text(text if live is None else live)
                log.write_text('')
                result = subprocess.run(['bash', str(PUBLISHER), '--title', 'test', '--body-file',
                                         str(root / 'body'), *args], cwd=repo, text=True,
                                        env=dict(env, LIVE_HEAD=remote, EXISTING=existing,
                                                 TARGET=target, BASE_OID=base_oid),
                                        capture_output=True, timeout=15)
                self.assertEqual(result.returncode == 0, ok, result.stdout + result.stderr)
                self.assertEqual('--match-head-commit ' + head in log.read_text(), ok)
                return result.stdout + result.stderr

            self.assertIn('not_requested', publish(body, ok=True))
            publish(high)
            publish(body.split('Review risk:')[0])
            publish(body + 'Review risk: high\n')
            publish(body, '--no-review-because', 'timeout')
            publish(body + 'Approved for production validation by operator.\n', '--base', 'production')
            publish(body, live=high, existing='https://example.invalid/pull/1')
            self.assertEqual(log.read_text(), 'disarm\n')
            publish(body, remote='stale')
            self.assertIn('PR target branch', publish(body, target='production'))
            receipt = root / 'test.json'
            receipt.write_text('{}')
            args = ('--local-review', str(receipt))
            publish(body, *args)
            import hashlib
            diff = subprocess.check_output(['git', 'diff', '--binary', 'master', 'HEAD'], cwd=repo, env=env)
            data = dict(contract='local_qwen_code_review.v1', model='qwen-test', success=True,
                        base_sha=local('rev-parse', 'master'), head_sha=head,
                        diff_sha256=hashlib.sha256(diff).hexdigest(),
                        review=dict(summary='fixture', findings=[dict(id='F1', priority='P2',
                                    file='fixture', problem='fixture', fix='fixture')]))
            receipt.write_text(json.dumps(data))
            triaged = high + '## AI Review Triage\n- F1 accept: fixture\n'
            publish(triaged, *args, live=high)
            self.assertIn('ai_review_gate=passed', publish(triaged, *args, ok=True))
            self.assertIn('PR target branch', publish(triaged, *args, base_oid='a' * 40))
            # Independent review uses a separate record, not a fictional provider model.
            independent = dict(data, contract='independent_codex_review.v1',
                               developer_thread='11111111-1111-1111-1111-111111111111',
                               reviewer_thread='22222222-2222-2222-2222-222222222222',
                               provider_unavailable='fixture timeout')
            del independent['model']

            def record(value):
                receipt.write_text(json.dumps(value))
                return 'Independent Codex review SHA256: ' + hashlib.sha256(receipt.read_bytes()).hexdigest() + '\n'

            digest = record(independent)
            publish(triaged + digest, *args, ok=True)
            publish(triaged + digest, *args, live=triaged)
            publish(triaged + digest + digest, *args)
            publish(triaged + digest + '  Independent Codex review SHA256: ' + '0' * 64, *args)
            publish(triaged + '<!--\n' + digest + '-->\n', *args)
            publish(triaged + '```\n' + digest + '```\n', *args)
            publish('<!-- template -->\n' + triaged + digest, *args, ok=True)
            publish(high + '## AI Review Triage\n' + digest, *args)
            publish(triaged + digest, *args, remote='stale')
            for change in (dict(reviewer_thread=independent['developer_thread']), dict(reviewer_thread=''),
                           dict(model='qwen-test'), dict(provider_unavailable=' '), dict(success=False),
                           dict(diff_sha256='0' * 64), dict(head_sha='a' * 40), dict(base_sha=head)):
                with self.subTest(change=change):
                    publish(triaged + record(dict(independent, **change)), *args)
            receipt.write_text(json.dumps(dict(data, base_sha=head, diff_sha256=hashlib.sha256(b'').hexdigest())))
            publish(triaged, *args)


if __name__ == "__main__":
    unittest.main(verbosity=2)
