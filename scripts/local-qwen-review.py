#!/usr/bin/env python3
"""Offline independent Codex review verification. Legacy filename retained for Toolkit."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import subprocess


def git(*args):
    return subprocess.check_output(['git', *args])


def snapshot(base, head):
    base_sha = git('rev-parse', '--verify', base + '^{commit}').decode().strip()
    head_sha = git('rev-parse', '--verify', head + '^{commit}').decode().strip()
    diff = git('diff', '--no-ext-diff', '--no-textconv', '--binary', base_sha, head_sha, '--')
    return {'base_sha': base_sha, 'head_sha': head_sha,
            'diff_sha256': hashlib.sha256(diff).hexdigest()}, diff


class ReviewValidationError(ValueError):
    """Malformed review findings."""

    def __init__(self, code, path, message):
        super().__init__(message)
        self.code = code
        self.path = path


def validate_review(data):
    if not isinstance(data, dict) or not isinstance(data.get('summary'), str) or not data['summary'].strip():
        raise ReviewValidationError('summary_missing', 'summary', 'review summary required')
    findings = data.get('findings')
    if not isinstance(findings, list):
        raise ReviewValidationError('findings_missing', 'findings', 'complete findings array required')
    ids = set()
    for index, finding in enumerate(findings):
        path = f'findings[{index}]'
        if not isinstance(finding, dict):
            raise ReviewValidationError('finding_invalid', path, 'finding must be an object')
        finding_id = finding.get('id')
        if not isinstance(finding_id, str) or not re.fullmatch(r'F[1-9][0-9]*', finding_id):
            raise ReviewValidationError('finding_id_invalid', path + '.id', 'finding id must match F1, F2, ...')
        if finding_id in ids:
            raise ReviewValidationError('finding_id_duplicate', path + '.id', 'finding id is duplicated')
        ids.add(finding_id)
        if finding.get('priority') not in ['P0', 'P1', 'P2', 'P3']:
            raise ReviewValidationError('finding_priority_invalid', path + '.priority', 'finding priority is invalid')
        for field in ['file', 'problem', 'fix']:
            if not isinstance(finding.get(field), str) or not finding[field].strip():
                raise ReviewValidationError('finding_field_missing', path + '.' + field, 'finding field is required')
    return ids


def verify(receipt, body, expected_head, receipt_hash=None):
    if not isinstance(receipt, dict) or receipt.get('success') is not True or receipt.get('head_sha') != expected_head:
        raise ValueError('successful AI review for exact head required')
    if receipt.get('contract') != 'independent_codex_review.v1':
        raise ValueError('independent Codex review required')
    # Structural evidence only. The publisher must also check the source thread.
    threads = [receipt.get(key) for key in ('developer_thread', 'reviewer_thread')]
    if (any(not isinstance(t, str) or not re.fullmatch(
            r'[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}', t) for t in threads)
            or threads[0] == threads[1] or 'model' in receipt or 'provider_unavailable' in receipt
            or not receipt_hash or not re.fullmatch(r'[0-9a-f]{64}', receipt_hash)):
        raise ValueError('independent Codex review evidence required')
    frozen, _ = snapshot(receipt['base_sha'], expected_head)
    if any(receipt.get(k) != v for k, v in frozen.items()):
        raise ValueError('reviewed Git diff changed')
    ids = validate_review(receipt['review'])
    expected = 'Independent Codex review SHA256: ' + receipt_hash
    # Count even indented/hidden duplicates. A comment must not supply a
    # digest, heading or disposition; reject ambiguous fenced PRs here.
    if (body.count('Independent Codex review SHA256:') != 1
            or re.search(r'^[ \t]*(?:```|~~~)', body, re.M)):
        raise ValueError('missing or conflicting independent review digest')
    body = re.sub(r'<!--.*?(?:-->|\Z)', '', body, flags=re.S)
    sections = re.split(r'^## AI Review Triage\s*$', body, flags=re.M)
    triage = re.split(r'^## ', sections[1], maxsplit=1, flags=re.M)[0] if len(sections) == 2 else ''
    if expected not in triage.splitlines():
        raise ValueError('visible independent review digest required in triage')
    for finding in ids:
        if not re.search(r'^\s*[-*]\s*(?:\[[ xX]\]\s*)?' + re.escape(finding) + r'\s+(?:fix|accept):\s*\S', triage, flags=re.M):
            raise ValueError('untriaged finding: ' + finding)


def main():
    p = argparse.ArgumentParser(description=__doc__, allow_abbrev=False)
    p.add_argument('--base')  # Toolkit verifies its selected base separately.
    p.add_argument('--head', default='HEAD')
    p.add_argument('--verify', type=Path, required=True)
    p.add_argument('--body-file', type=Path, required=True)
    args = p.parse_args()
    head = git('rev-parse', '--verify', args.head + '^{commit}').decode().strip()
    raw = args.verify.read_bytes()
    receipt = json.loads(raw)
    if not isinstance(receipt, dict):
        raise ValueError('review object required')
    if args.base and receipt.get('base_sha') != git('rev-parse', '--verify', args.base + '^{commit}').decode().strip():
        raise ValueError('review base does not match target branch')
    verify(receipt, args.body_file.read_text(), head, hashlib.sha256(raw).hexdigest())
    print('Independent Codex exact-diff review and triage verified')


if __name__ == '__main__':
    try:
        main()
    except (ValueError, KeyError, OSError, subprocess.SubprocessError) as error:
        # Raw review and credentials are never included in diagnostics.
        print('Local review failed: ' + (str(error) if isinstance(error, ValueError) else type(error).__name__))
        raise SystemExit(1)
