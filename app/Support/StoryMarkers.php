<?php

namespace App\Support;

/** Pembaca penanda [[kataTarget|bentukTerpakai]] di dalam cerita. */
class StoryMarkers
{
    private const PATTERN = '/\[\[([^|\]]+)\|([^\]]+)\]\]/u';

    /**
     * @return list<array{type: 'text'|'word', text: string, word?: string, blank?: bool}>
     *                                                                                     blank = kemunculan pertama kata itu, yang dikosongkan di Cloze Test.
     */
    public static function parse(string $story): array
    {
        $parts = preg_split(self::PATTERN, $story, flags: PREG_SPLIT_DELIM_CAPTURE);
        $segments = $seen = [];
        for ($i = 0; $i < count($parts); $i += 3) {
            if ($parts[$i] !== '') {
                $segments[] = ['type' => 'text', 'text' => $parts[$i]];
            }
            if (isset($parts[$i + 2])) {
                $word = $parts[$i + 1];
                $segments[] = ['type' => 'word', 'word' => $word, 'text' => $parts[$i + 2], 'blank' => ! isset($seen[$word])];
                $seen[$word] = true;
            }
        }

        return $segments;
    }

    /**
     * Setiap kata target harus ditandai tepat satu kali, tanpa penanda lain.
     *
     * @param  list<string>  $words
     */
    public static function matches(string $story, array $words): bool
    {
        preg_match_all(self::PATTERN, $story, $matches);
        $marked = $matches[1];
        sort($marked);
        sort($words);

        return $marked === $words;
    }
}
