import unittest

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'python'))

from tajweed_analyzer import TajweedAnalyzer


class TajweedNotVerifiedTests(unittest.TestCase):
    def make_analyzer(self, madd=False, bila=False, bi=False):
        analyzer = TajweedAnalyzer.__new__(TajweedAnalyzer)
        analyzer.has_madd = madd
        analyzer.has_idgham_bila = bila
        analyzer.has_idgham_bi = bi
        analyzer.expected_text = ''
        analyzer.tajweed_html = ''
        analyzer._last_transcription = ''
        return analyzer

    def test_applicable_madd_is_not_verified_not_correct(self):
        analyzer = self.make_analyzer(madd=True)
        result = analyzer.analyze_madd()
        self.assertEqual(result['detector_status'], 'not_verified')
        self.assertNotEqual(result['percentage'], 100)
        self.assertGreaterEqual(result['not_verified'], 1)

    def test_absent_madd_is_not_applicable_not_100_percent(self):
        analyzer = self.make_analyzer(madd=False)
        result = analyzer.analyze_madd()
        self.assertFalse(result['rule_applicable'])
        self.assertNotEqual(result['percentage'], 100)
        self.assertEqual(result['details'][0]['status'], 'not_applicable')

    def test_both_idgham_results_are_not_verified(self):
        analyzer = self.make_analyzer(bila=True, bi=True)
        bila = analyzer.analyze_idgham_bila_ghunnah()
        bi = analyzer.analyze_idgham_bi_ghunnah()
        self.assertEqual(bila['detector_status'], 'not_verified')
        self.assertEqual(bi['detector_status'], 'not_verified')
        self.assertEqual(bila['percentage'], 0)
        self.assertEqual(bi['percentage'], 0)


if __name__ == '__main__':
    unittest.main()
