"""Offline Codex records: no generation, provider configuration or model receipts."""
import hashlib
import importlib.util
import json
from pathlib import Path
import subprocess
import sys
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[1]
SCRIPT = ROOT / 'scripts/local-qwen-review.py'
spec = importlib.util.spec_from_file_location('verifier', SCRIPT)
verifier = importlib.util.module_from_spec(spec)
spec.loader.exec_module(verifier)
FROZEN = dict(base_sha='a'*40, head_sha='b'*40, diff_sha256='c'*64)
FINDING = dict(id='F1', priority='P2', file='sample.py', problem='issue', fix='fix')


class CodexReviewTests(unittest.TestCase):
    def verify(self, findings, disposition='- F1 fix: resolved', **changes):
        data = dict(contract='independent_codex_review.v1', success=True, **FROZEN,
                    developer_thread='11111111-1111-1111-1111-111111111111',
                    reviewer_thread='22222222-2222-2222-2222-222222222222',
                    review=dict(summary='fixture', findings=findings))
        data.update(changes)
        digest = hashlib.sha256(json.dumps(data).encode()).hexdigest()
        body = '## AI Review Triage\nIndependent Codex review SHA256: ' + digest + '\n' + disposition
        with patch.object(verifier, 'snapshot', return_value=(FROZEN, b'diff')):
            verifier.verify(data, body, FROZEN['head_sha'], digest)

    def test_findings(self):
        self.verify([], '')
        self.verify([FINDING])
        self.verify([FINDING], '- [x] F1 accept: documented tradeoff')
        for findings in (None, {}, [FINDING, FINDING], [dict(FINDING, id='invalid')],
                         [dict(FINDING, fix='')], [dict(FINDING, priority='P9')]):
            with self.subTest(findings=findings), self.assertRaises(ValueError):
                self.verify(findings)
        for text in ('', '## Notes\n- F1 fix: elsewhere', '<!--\n- F1 fix: hidden\n-->', '- F1 fix: '):
            with self.subTest(text=text), self.assertRaises(ValueError):
                self.verify([FINDING], text)

    def test_provider_and_wrong_revision_rejected(self):
        for fields in (dict(contract='local_qwen_code_review.v1'), dict(model='qwen-test'),
                       dict(provider_unavailable='timeout'), dict(success=False),
                       dict(base_sha='d'*40), dict(head_sha='e'*40), dict(diff_sha256='f'*64)):
            with self.subTest(fields=fields), self.assertRaises(ValueError):
                self.verify([], **fields)

    def test_no_generation_command(self):
        result = subprocess.run([sys.executable, '-B', str(SCRIPT), '--help'], capture_output=True, text=True, check=True)
        self.assertIn('--verify', result.stdout)
        self.assertNotIn('--config', result.stdout)
        self.assertNotIn('--output', result.stdout)

    def test_snapshot_hashes_binary_payload(self):
        diff = b'GIT binary patch\x00\xff'
        with patch.object(verifier, 'git', side_effect=[b'a'*40, b'b'*40, diff]) as git:
            frozen, _ = verifier.snapshot('base', 'head')
            self.assertIn('--binary', git.call_args[0])
            self.assertEqual(frozen['diff_sha256'], hashlib.sha256(diff).hexdigest())


if __name__ == '__main__':
    unittest.main(verbosity=2)
