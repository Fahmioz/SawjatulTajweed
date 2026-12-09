<?php

namespace App\Services;

/**
 * Builds a word-by-word comparison between the expected Quranic passage and
 * the text returned by the speech recognizer. This is display-oriented: it
 * never changes the score, it only explains what the recognizer heard.
 */
class ArabicTextAligner
{
    private const NEAR_THRESHOLD = 0.55;

    /**
     * @return array{
     *     items: array<int, array{expected: ?string, heard: ?string, status: string, similarity: ?float}>,
     *     summary: array{expected_words: int, heard_words: int, match: int, near: int, substitution: int, missing: int, extra: int}
     * }
     */
    public static function compare(?string $expected, ?string $heard): array
    {
        $expectedWords = self::words($expected);
        $heardWords = self::words($heard);

        $items = self::align($expectedWords, $heardWords);

        $summary = [
            'expected_words' => count($expectedWords),
            'heard_words' => count($heardWords),
            'match' => 0,
            'near' => 0,
            'substitution' => 0,
            'missing' => 0,
            'extra' => 0,
        ];

        foreach ($items as $item) {
            if (isset($summary[$item['status']])) {
                $summary[$item['status']]++;
            }
        }

        return ['items' => $items, 'summary' => $summary];
    }

    /**
     * @return array<int, array{display: string, norm: string}>
     */
    private static function words(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }

        // Tajweed markup wraps letters inside words; strip it without adding
        // spaces so words stay intact.
        $text = preg_replace('/<[^>]+>/u', '', $text) ?? '';
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace('۝', ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        $words = [];
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $token) {
            if ($token === '') {
                continue;
            }

            $norm = self::normalizeToken($token);
            if ($norm === '') {
                continue;
            }

            $words[] = ['display' => $token, 'norm' => $norm];
        }

        return $words;
    }

    private static function normalizeToken(string $token): string
    {
        // Quranic Uthmani forms that differ from ASR orthography.
        $token = str_replace("\u{0639}\u{064E}\u{0640}\u{0670}", "\u{0639}\u{064E}\u{0627}", $token);
        $token = str_replace(["\u{0649}\u{0670}", "\u{064A}\u{0670}"], "\u{0627}", $token);
        $token = str_replace(["\u{0649}\u{0653}", "\u{064A}\u{0653}"], "\u{0622}", $token);
        $token = str_replace(["\u{0649}\u{0654}", "\u{064A}\u{0654}"], "\u{0627}", $token);

        $token = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $token) ?? '';
        $token = str_replace("\u{0640}", '', $token);
        $token = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $token);
        $token = str_replace('ى', 'ا', $token);
        $token = str_replace('ی', 'ي', $token);
        $token = str_replace('ة', 'ه', $token);
        $token = str_replace(["\u{06E5}"], 'و', $token);
        $token = str_replace(["\u{06E6}"], 'ي', $token);

        // Remove ayah numbers and anything that is not an Arabic letter.
        $token = preg_replace('/[\x{0660}-\x{0669}\x{06F0}-\x{06F9}]/u', '', $token) ?? '';
        $token = preg_replace('/[^\x{0600}-\x{06FF}]/u', '', $token) ?? '';

        return $token;
    }

    /**
     * @param array<int, array{display: string, norm: string}> $expected
     * @param array<int, array{display: string, norm: string}> $heard
     * @return array<int, array{expected: ?string, heard: ?string, status: string, similarity: ?float}>
     */
    private static function align(array $expected, array $heard): array
    {
        $n = count($expected);
        $m = count($heard);
        $items = [];

        if ($n === 0 && $m === 0) {
            return $items;
        }

        // Longest-common-subsequence table over normalized word tokens.
        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $dp[$i][$j] = $expected[$i]['norm'] === $heard[$j]['norm']
                    ? $dp[$i + 1][$j + 1] + 1
                    : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
            }
        }

        $i = 0;
        $j = 0;

        while ($i < $n && $j < $m) {
            if ($expected[$i]['norm'] === $heard[$j]['norm']) {
                $items[] = self::item($expected[$i], $heard[$j], 'match');
                $i++;
                $j++;
                continue;
            }

            $expectedGap = [];
            $heardGap = [];

            while ($i < $n && $j < $m && $expected[$i]['norm'] !== $heard[$j]['norm']) {
                if ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                    $expectedGap[] = $expected[$i];
                    $i++;
                } else {
                    $heardGap[] = $heard[$j];
                    $j++;
                }
            }

            // Only flush when a side is exhausted. If the gap loop stopped on
            // a matching pair, leave it for the outer loop so it stays a match.
            while ($i < $n && $j >= $m) {
                $expectedGap[] = $expected[$i];
                $i++;
            }
            while ($j < $m && $i >= $n) {
                $heardGap[] = $heard[$j];
                $j++;
            }

            $items = array_merge($items, self::pairGap($expectedGap, $heardGap));
        }

        while ($i < $n) {
            $items[] = self::item($expected[$i], null, 'missing');
            $i++;
        }
        while ($j < $m) {
            $items[] = self::item(null, $heard[$j], 'extra');
            $j++;
        }

        return $items;
    }

    /**
     * Pair the words inside a gap between matches. A close spelling becomes
     * "near" (probably a recognizer mistake), otherwise "substitution".
     *
     * @param array<int, array{display: string, norm: string}> $expectedGap
     * @param array<int, array{display: string, norm: string}> $heardGap
     * @return array<int, array{expected: ?string, heard: ?string, status: string, similarity: ?float}>
     */
    private static function pairGap(array $expectedGap, array $heardGap): array
    {
        $items = [];
        $count = max(count($expectedGap), count($heardGap));

        for ($k = 0; $k < $count; $k++) {
            $expected = $expectedGap[$k] ?? null;
            $heard = $heardGap[$k] ?? null;

            if ($expected !== null && $heard !== null) {
                $similarity = self::similarity($expected['norm'], $heard['norm']);
                $status = $expected['norm'] === $heard['norm']
                    ? 'match'
                    : ($similarity >= self::NEAR_THRESHOLD ? 'near' : 'substitution');
                $items[] = self::item($expected, $heard, $status);
            } elseif ($expected !== null) {
                $items[] = self::item($expected, null, 'missing');
            } else {
                $items[] = self::item(null, $heard, 'extra');
            }
        }

        return $items;
    }

    /**
     * @param array{display: string, norm: string}|null $expected
     * @param array{display: string, norm: string}|null $heard
     * @return array{expected: ?string, heard: ?string, status: string, similarity: ?float}
     */
    private static function item(?array $expected, ?array $heard, string $status): array
    {
        return [
            'expected' => $expected['display'] ?? null,
            'heard' => $heard['display'] ?? null,
            'status' => $status,
            'similarity' => ($expected !== null && $heard !== null)
                ? round(self::similarity($expected['norm'], $heard['norm']), 2)
                : null,
        ];
    }

    private static function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        $left = mb_str_split($a);
        $right = mb_str_split($b);
        $lcs = self::lcsLength($left, $right);
        $total = count($left) + count($right);

        return $total > 0 ? (2 * $lcs) / $total : 0.0;
    }

    /**
     * @param array<int, string> $a
     * @param array<int, string> $b
     */
    private static function lcsLength(array $a, array $b): int
    {
        $n = count($a);
        $m = count($b);
        $previous = array_fill(0, $m + 1, 0);

        for ($i = 1; $i <= $n; $i++) {
            $current = array_fill(0, $m + 1, 0);
            for ($j = 1; $j <= $m; $j++) {
                $current[$j] = $a[$i - 1] === $b[$j - 1]
                    ? $previous[$j - 1] + 1
                    : max($previous[$j], $current[$j - 1]);
            }
            $previous = $current;
        }

        return $previous[$m];
    }
}
