<?php

namespace App\Services;

use App\Enums\Platform;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Product search that copes with typos, partial words and abbreviations.
 *
 * Every word of the query must match the product. A word matches, from best to worst:
 * a whole word, the start of a word, the initials ("gta"), a part of the title, or a
 * word with a typo. Typos are considered only when nothing matches the word as written,
 * so a correctly spelled search never returns look-alikes.
 */
class SearchService
{
    private const WHOLE_WORD = 1.0;

    private const WORD_START = 0.9;

    private const INITIALS = 0.8;

    private const INSIDE_TITLE = 0.6;

    private const TYPO = 0.4;

    /** Platform and region words count, but less than words of the title. */
    private const DETAIL_FACTOR = 0.5;

    private const NUMERALS = ['ii' => '2', 'iii' => '3', 'iv' => '4', 'v' => '5', 'vi' => '6', 'vii' => '7', 'viii' => '8'];

    /** @var array<string, list<int>> results already computed in this request */
    private array $results = [];

    /** @return list<int> product ids, best match first */
    public function productIds(string $query): array
    {
        return $this->results[$query] ??= $this->search($this->words($query));
    }

    /**
     * @param  list<string>  $words
     * @return list<int>
     */
    private function search(array $words): array
    {
        if ($words === []) {
            return [];
        }

        $entries = $this->index();
        $scores = array_fill_keys(array_keys($entries), 0.0);

        foreach ($words as $word) {
            $matches = $this->scoreWord($word, $entries, typos: false) ?: $this->scoreWord($word, $entries, typos: true);
            $scores = array_intersect_key($scores, $matches);
            foreach ($scores as $id => $score) {
                $scores[$id] = $score + $matches[$id];
            }
        }

        // "elden ring" should put the game before its longer-named expansion.
        foreach ($scores as $id => $score) {
            $scores[$id] = $score + count($words) / max(count($words), count($entries[$id]['title']));
        }

        $ids = array_keys($scores);
        usort($ids, fn (int $a, int $b) => [round($scores[$b], 3), $entries[$b]['popularity'], $a]
            <=> [round($scores[$a], 3), $entries[$a]['popularity'], $b]);

        return $ids;
    }

    /** @return array<int, float> score by product id, only for products that match */
    private function scoreWord(string $word, array $entries, bool $typos): array
    {
        $scores = [];
        foreach ($entries as $id => $entry) {
            $score = max(
                $this->compare($word, $entry['title'], $typos),
                $this->compare($word, $entry['details'], $typos) * self::DETAIL_FACTOR,
                $typos ? 0 : $this->compareWithWholeTitle($word, $entry),
            );
            if ($score > 0) {
                $scores[$id] = $score;
            }
        }

        return $scores;
    }

    /** @param list<string> $candidates */
    private function compare(string $word, array $candidates, bool $typos): float
    {
        $best = 0.0;
        foreach ($candidates as $candidate) {
            $best = max($best, match (true) {
                $typos => $this->isTypoOf($word, $candidate) ? self::TYPO : 0.0,
                $word === $candidate => self::WHOLE_WORD,
                str_starts_with($candidate, $word) => self::WORD_START,
                default => 0.0,
            });
        }

        return $best;
    }

    private function compareWithWholeTitle(string $word, array $entry): float
    {
        $length = strlen($word);

        return match (true) {
            $length >= 2 && str_starts_with($entry['initials'], $word) => self::INITIALS,
            // Finds "spiderman" in "Spider-Man" and "craft" in "Minecraft".
            $length >= 4 && str_contains(implode('', $entry['title']), $word) => self::INSIDE_TITLE,
            default => 0.0,
        };
    }

    /** Longer words may contain more mistakes; short ones hardly any, or everything would match. */
    private function isTypoOf(string $word, string $candidate): bool
    {
        $length = strlen($word);
        if ($length < 4) {
            // Three letters: only two swapped ones ("wra" for "war").
            return $length === 3
                && strlen($candidate) === 3
                && count_chars($word, 3) === count_chars($candidate, 3)
                && $this->distance($word, $candidate) === 1;
        }
        $allowed = $length < 8 ? 1 : 2;

        // The second check covers a misspelled word that is not typed to the end yet.
        return $this->distance($word, $candidate) <= $allowed
            || (strlen($candidate) > $length && $this->distance($word, substr($candidate, 0, $length)) <= $allowed);
    }

    /**
     * Edits needed to turn one word into the other. Unlike PHP's levenshtein(), swapping two
     * neighbouring letters ("eldne") counts as one edit, because it is one typing mistake.
     */
    private function distance(string $a, string $b): int
    {
        $rows = strlen($a);
        $columns = strlen($b);
        $d = [range(0, $columns)];

        for ($i = 1; $i <= $rows; $i++) {
            $d[$i][0] = $i;
            for ($j = 1; $j <= $columns; $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
                }
            }
        }

        return $d[$rows][$columns];
    }

    /**
     * The whole catalogue is compared in PHP: SQLite has no typo-tolerant search, and at a
     * few hundred products this takes milliseconds. A far larger one needs a search engine.
     *
     * @return array<int, array{title: list<string>, initials: string, details: list<string>, popularity: int}>
     */
    private function index(): array
    {
        $entries = [];
        foreach (Product::query()->toBase()->get(['id', 'name', 'title', 'platform', 'popularity']) as $product) {
            $title = $this->words($product->title);
            $entries[$product->id] = [
                'title' => $title,
                'initials' => implode('', array_map(fn (string $word) => $word[0], $title)),
                'details' => [
                    ...array_diff($this->words($product->name), $title),
                    ...$this->platformWords(Platform::from($product->platform)),
                ],
                'popularity' => (int) $product->popularity,
            ];
        }

        return $entries;
    }

    /** @return list<string> */
    private function platformWords(Platform $platform): array
    {
        return match ($platform) {
            Platform::PlayStation => ['playstation', 'ps4', 'ps5', 'psn'],
            Platform::Nintendo => ['nintendo', 'switch'],
            Platform::Xbox => ['xbox'],
            Platform::Microsoft => ['microsoft', 'windows', 'pc'],
            Platform::Roblox => ['roblox'],
            default => ['pc'],
        };
    }

    /**
     * Lower case, without accents and apostrophes, Roman numerals as digits.
     *
     * @return list<string>
     */
    private function words(string $text): array
    {
        $text = str_replace(["'", '’'], '', Str::lower(Str::ascii($text)));

        return array_map(
            fn (string $word) => self::NUMERALS[$word] ?? $word,
            preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY),
        );
    }
}
