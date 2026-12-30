<?php

namespace App\Support;

/**
 * Validasi Co-Write yang deterministik: model AI menilai makna, kode ini yang memutuskan
 * apakah kata target benar-benar terhitung. Port dari legacy-worker/src/cowriteValidator.ts;
 * hasilnya harus tetap sama dengan versi itu.
 *
 * Satu tambahan: entri berkoma seperti "a, an" dianggap beberapa pilihan kata, karena
 * kalau dibaca sebagai frasa entri itu tidak akan pernah bisa terpakai.
 */
class CowriteValidator
{
    private const DETERMINERS = [
        'a', 'an', 'the', 'my', 'your', 'his', 'her', 'its', 'our', 'their', 'this', 'that', 'these', 'those',
        'some', 'any', 'no', 'every', 'each',
    ];

    private const PREPOSITIONS = [
        'in', 'on', 'at', 'to', 'for', 'with', 'from', 'by', 'of', 'about', 'into', 'over', 'after', 'before',
        'under', 'between', 'through',
    ];

    private const LIST_FILLERS = [
        'a', 'an', 'the', 'and', 'or',
    ];

    private const COMPARATIVE_LEAD_INS = [
        'is', 'am', 'are', 'was', 'were', 'be', 'been', 'being', 'become', 'becomes', 'became', 'becoming',
        'get', 'gets', 'got', 'getting', 'grow', 'grows', 'grew', 'growing', 'look', 'looks', 'looked', 'feel',
        'feels', 'felt', 'seem', 'seems', 'seemed', 'much', 'even', 'far', 'slightly', 'lot', 'bit', 'little',
    ];

    private const SUPERLATIVE_LEAD_INS = [
        'the', 'my', 'your', 'his', 'her', 'its', 'our', 'their',
    ];

    private const INDONESIAN_STRONG = [
        'aku', 'saya', 'kamu', 'kau', 'ia', 'kami', 'kita', 'mereka', 'beliau', 'yang', 'dengan', 'untuk',
        'dari', 'ke', 'di', 'pada', 'dalam', 'oleh', 'kepada', 'bagi', 'tentang', 'seperti', 'atau', 'lalu',
        'kemudian', 'karena', 'tetapi', 'tapi', 'jadi', 'kalau', 'jika', 'supaya', 'sehingga', 'ini', 'itu',
        'sini', 'sana', 'tidak', 'bukan', 'belum', 'sudah', 'sedang', 'akan', 'telah', 'pernah', 'masih',
        'lagi', 'juga', 'saja', 'aja', 'hanya', 'sangat', 'sekali', 'banget', 'gak', 'nggak', 'enggak',
        'adalah', 'bisa', 'ingin', 'harus', 'boleh', 'bantu', 'tolong', 'buat', 'membuat', 'bikin', 'siapa',
        'bagaimana', 'kenapa', 'mengapa', 'kapan', 'dimana', 'berapa', 'deh', 'sih', 'nih',
    ];

    /** Mirip nama atau singkatan bahasa Inggris, jadi baru dihitung bila ada dua. */
    private const INDONESIAN_WEAK = [
        'dan', 'ada', 'anda', 'dia', 'mau', 'apa',
    ];

    private const ECHO_STOPWORDS = [
        'a', 'an', 'the', 'and', 'or', 'but', 'so', 'to', 'of', 'in', 'on', 'at', 'for', 'with', 'from', 'by',
        'is', 'am', 'are', 'was', 'were', 'be', 'it', 'he', 'she', 'they', 'we', 'i', 'you', 'his', 'her',
        'their', 'my', 'your', 'our', 'its', 'then', 'that', 'this', 'very', 'too', 'also',
    ];

    /** "lay" sengaja tidak didaftarkan sebagai bentuk "lie". */
    private const IRREGULAR = [
        'be' => ['am', 'is', 'are', 'was', 'were', 'been', 'being'],
        'have' => ['has', 'had', 'having'],
        'do' => ['does', 'did', 'done', 'doing'],
        'go' => ['goes', 'went', 'gone', 'going'],
        'say' => ['said', 'says', 'saying'],
        'run' => ['ran', 'running', 'runs'],
        'eat' => ['ate', 'eaten', 'eating', 'eats'],
        'drink' => ['drank', 'drunk', 'drinking', 'drinks'],
        'see' => ['saw', 'seen', 'seeing', 'sees'],
        'take' => ['took', 'taken', 'taking', 'takes'],
        'give' => ['gave', 'given', 'giving', 'gives'],
        'make' => ['made', 'making', 'makes'],
        'come' => ['came', 'coming', 'comes'],
        'know' => ['knew', 'known', 'knowing', 'knows'],
        'get' => ['got', 'gotten', 'getting', 'gets'],
        'find' => ['found', 'finding', 'finds'],
        'think' => ['thought', 'thinking', 'thinks'],
        'tell' => ['told', 'telling', 'tells'],
        'become' => ['became', 'becoming', 'becomes'],
        'show' => ['showed', 'shown', 'showing', 'shows'],
        'leave' => ['left', 'leaving', 'leaves'],
        'feel' => ['felt', 'feeling', 'feels'],
        'put' => ['putting', 'puts'],
        'bring' => ['brought', 'bringing', 'brings'],
        'begin' => ['began', 'begun', 'beginning', 'begins'],
        'keep' => ['kept', 'keeping', 'keeps'],
        'hold' => ['held', 'holding', 'holds'],
        'write' => ['wrote', 'written', 'writing', 'writes'],
        'stand' => ['stood', 'standing', 'stands'],
        'hear' => ['heard', 'hearing', 'hears'],
        'let' => ['letting', 'lets'],
        'mean' => ['meant', 'meaning', 'means'],
        'set' => ['setting', 'sets'],
        'meet' => ['met', 'meeting', 'meets'],
        'pay' => ['paid', 'paying', 'pays'],
        'sit' => ['sat', 'sitting', 'sits'],
        'speak' => ['spoke', 'spoken', 'speaking', 'speaks'],
        'lie' => ['lain', 'lying', 'lies', 'lied'],
        'lead' => ['led', 'leading', 'leads'],
        'read' => ['reading', 'reads'],
        'grow' => ['grew', 'grown', 'growing', 'grows'],
        'lose' => ['lost', 'losing', 'loses'],
        'fall' => ['fell', 'fallen', 'falling', 'falls'],
        'send' => ['sent', 'sending', 'sends'],
        'build' => ['built', 'building', 'builds'],
        'understand' => ['understood', 'understanding', 'understands'],
        'draw' => ['drew', 'drawn', 'drawing', 'draws'],
        'break' => ['broke', 'broken', 'breaking', 'breaks'],
        'spend' => ['spent', 'spending', 'spends'],
        'cut' => ['cutting', 'cuts'],
        'rise' => ['rose', 'risen', 'rising', 'rises'],
        'drive' => ['drove', 'driven', 'driving', 'drives'],
        'buy' => ['bought', 'buying', 'buys'],
        'wear' => ['wore', 'worn', 'wearing', 'wears'],
        'choose' => ['chose', 'chosen', 'choosing', 'chooses'],
        'seek' => ['sought', 'seeking', 'seeks'],
        'throw' => ['threw', 'thrown', 'throwing', 'throws'],
        'catch' => ['caught', 'catching', 'catches'],
        'deal' => ['dealt', 'dealing', 'deals'],
        'win' => ['won', 'winning', 'wins'],
        'forget' => ['forgot', 'forgotten', 'forgetting', 'forgets'],
        'forgive' => ['forgave', 'forgiven', 'forgiving', 'forgives'],
        'lay' => ['laid', 'laying', 'lays'],
        'sell' => ['sold', 'selling', 'sells'],
        'fight' => ['fought', 'fighting', 'fights'],
        'teach' => ['taught', 'teaching', 'teaches'],
        'sing' => ['sang', 'sung', 'singing', 'sings'],
        'strike' => ['struck', 'striking', 'strikes'],
        'hang' => ['hung', 'hanged', 'hanging', 'hangs'],
        'shake' => ['shook', 'shaken', 'shaking', 'shakes'],
        'ride' => ['rode', 'ridden', 'riding', 'rides'],
        'feed' => ['fed', 'feeding', 'feeds'],
        'shoot' => ['shot', 'shooting', 'shoots'],
        'fly' => ['flew', 'flown', 'flying', 'flies'],
        'wake' => ['woke', 'woken', 'waking', 'wakes', 'waked'],
        'sleep' => ['slept', 'sleeping', 'sleeps'],
        'sweep' => ['swept', 'sweeping', 'sweeps'],
        'swim' => ['swam', 'swum', 'swimming', 'swims'],
        'steal' => ['stole', 'stolen', 'stealing', 'steals'],
        'dig' => ['dug', 'digging', 'digs'],
        'hide' => ['hid', 'hidden', 'hiding', 'hides'],
        'shine' => ['shone', 'shined', 'shining', 'shines'],
        'tear' => ['tore', 'torn', 'tearing', 'tears'],
        'blow' => ['blew', 'blown', 'blowing', 'blows'],
        'ring' => ['rang', 'rung', 'ringing', 'rings'],
        'freeze' => ['froze', 'frozen', 'freezing', 'freezes'],
        'bite' => ['bit', 'bitten', 'biting', 'bites'],
        'hit' => ['hitting', 'hits'],
        'hurt' => ['hurting', 'hurts'],
        'cost' => ['costing', 'costs'],
        'shut' => ['shutting', 'shuts'],
        'lend' => ['lent', 'lending', 'lends'],
        'bend' => ['bent', 'bending', 'bends'],
        'light' => ['lit', 'lighted', 'lighting', 'lights'],
        'bleed' => ['bled', 'bleeding', 'bleeds'],
        'flee' => ['fled', 'fleeing', 'flees'],
        'stick' => ['stuck', 'sticking', 'sticks'],
        'swing' => ['swung', 'swinging', 'swings'],
        'sink' => ['sank', 'sunk', 'sinking', 'sinks'],
        'spin' => ['spun', 'spinning', 'spins'],
        'slide' => ['slid', 'sliding', 'slides'],
        'beat' => ['beaten', 'beating', 'beats'],
        'wind' => ['wound', 'winding', 'winds'],
        'weep' => ['wept', 'weeping', 'weeps'],
        'creep' => ['crept', 'creeping', 'creeps'],
        'swear' => ['swore', 'sworn', 'swearing', 'swears'],
        'arise' => ['arose', 'arisen', 'arising', 'arises'],
        'good' => ['better', 'best'],
        'bad' => ['worse', 'worst'],
        'child' => ['children'],
        'person' => ['people', 'persons'],
        'man' => ['men'],
        'woman' => ['women'],
        'foot' => ['feet'],
        'tooth' => ['teeth'],
        'mouse' => ['mice'],
    ];

    /** @return list<string> */
    public static function tokens(string $text): array
    {
        preg_match_all("/[a-zA-Z]+(?:'[a-zA-Z]+)?/", self::straightQuotes($text), $matches);

        return array_map('strtolower', $matches[0]);
    }

    public static function containsTarget(string $text, string $target): bool
    {
        foreach (self::alternatives($target) as $alternative) {
            if (self::containsPhrase(self::tokens($text), self::tokens($alternative))) {
                return true;
            }
        }

        return false;
    }

    /** @param  list<string>  $targets */
    public static function containsAnyTarget(string $text, array $targets): bool
    {
        foreach ($targets as $target) {
            if (self::containsTarget($text, $target)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kata lepas, daftar kata, atau potongan tanpa ide.
     *
     * @param  list<string>  $targets
     */
    public static function isFragment(string $text, array $targets): bool
    {
        $tokens = self::tokens($text);
        $count = count($tokens);
        if ($count < 2 || count(array_unique($tokens)) === 1) {
            return true;
        }

        [$first, $second] = $tokens;
        if ($count === 2 && in_array($first, self::DETERMINERS, true) && ! self::isDemonstrativeClause($first, $second)) {
            return true;
        }
        if (in_array($first, self::PREPOSITIONS, true)
            && ($count === 2 || ($count === 3 && in_array($second, self::DETERMINERS, true)))) {
            return true;
        }

        $targets = self::normalizeAll($targets);
        $content = array_filter($tokens, fn ($token) => ! in_array($token, self::LIST_FILLERS, true));
        if ($targets === [] || $content === []) {
            return false;
        }
        foreach ($content as $token) {
            if (! self::containsAnyTarget($token, $targets)) {
                return false;
            }
        }

        return preg_match('~[,;/]~', $text) === 1
            || array_diff(array_map(self::stripPossessive(...), $content), $targets) === [];
    }

    /** @param  list<string>  $targets */
    public static function shouldReject(string $text, array $targets): bool
    {
        return self::containsAnyTarget($text, $targets) && self::isFragment($text, $targets);
    }

    /**
     * Kata target yang sah dipakai siswa: diklaim model, masih tersisa, dan benar-benar ada di kalimat.
     *
     * @param  list<string>  $claimed
     * @param  list<string>  $eligible
     * @return list<string>
     */
    public static function validateStudentWords(array $claimed, string $text, array $eligible): array
    {
        $eligible = self::normalizeAll($eligible);
        if ($eligible === [] || self::isFragment($text, $eligible)) {
            return [];
        }

        $result = [];
        foreach ($claimed as $raw) {
            foreach (self::targetsForClaim($raw, $eligible) as $target) {
                if (! in_array($target, $result, true) && self::containsTarget($text, $target)) {
                    $result[] = $target;
                }
            }
        }

        return $result;
    }

    /**
     * Apakah teks memuat bahasa Indonesia. Heuristik berbasis daftar kata, bukan deteksi bahasa penuh.
     *
     * @param  list<string>  $targets
     */
    public static function containsIndonesian(string $text, array $targets): bool
    {
        $text = self::straightQuotes($text);
        $targets = self::normalizeAll($targets);
        $hasYin = in_array('yin', self::tokens($text), true);
        preg_match_all("/[A-Za-z]+(?:'[A-Za-z]+)?/", $text, $matches, PREG_OFFSET_CAPTURE);

        $strong = $weak = 0;
        foreach ($matches[0] as [$raw, $offset]) {
            $token = strtolower($raw);
            $isStrong = in_array($token, self::INDONESIAN_STRONG, true);
            if (! $isStrong && ! in_array($token, self::INDONESIAN_WEAK, true)) {
                continue;
            }
            if (self::containsAnyTarget($token, $targets) || ($token === 'yang' && $hasYin)
                || self::isCapitalizedMidSentence($raw, $text, $offset)) {
                continue;
            }
            $isStrong ? $strong++ : $weak++;
        }

        return $strong >= 1 || $weak >= 2;
    }

    /** Kalimat AI hanya mengulang kalimat siswa (>= 75% kata isinya sama). */
    public static function isEcho(string $aiTurn, string $studentTurn): bool
    {
        $content = fn (string $text) => array_unique(array_filter(
            array_map(self::stripPossessive(...), self::tokens($text)),
            fn ($token) => $token !== '' && ! in_array($token, self::ECHO_STOPWORDS, true),
        ));
        $ai = $content($aiTurn);
        $student = $content($studentTurn);
        if (count($ai) < 2 || $student === []) {
            return false;
        }

        return count(array_intersect($ai, $student)) / count($ai) >= 0.75;
    }

    /** Buang kata pengantar ("Try to write:") dan tanda kutip dari saran model. */
    public static function bareSuggestion(string $raw): string
    {
        $text = trim(preg_replace(
            '/^\s*(?:(?:you\s+(?:could|can|might)\s+(?:write|say|try)|try\s+(?:to\s+)?(?:write|saying|writing)|try|suggestion|example|coba\s+tulis(?:kan)?|contoh)\s*[:\-\x{2013}]?\s*)/iu',
            '', trim($raw)));

        return preg_match('/^["\x{201C}\'\x{2018}](.*)["\x{201D}\'\x{2019}]$/su', $text, $match) ? trim($match[1]) : $text;
    }

    /** @return array<string, true> */
    private static function forms(string $base): array
    {
        $word = strtolower(trim($base));
        if ($word === '') {
            return [];
        }

        $irregular = self::IRREGULAR[$word] ?? null;
        // Kata tak beraturan tidak diberi bentuk lampau buatan: "be" tidak menghasilkan "bed".
        $regularPast = $irregular === null;
        $forms = [$word, ...($irregular ?? [])];
        $length = strlen($word);
        $last = $word[$length - 1];
        $prev = $length >= 2 ? $word[$length - 2] : '';

        if ($last === 'e' && $length > 2) {
            $forms[] = $word.'s';
            $forms[] = match (true) {
                $prev === 'i' => substr($word, 0, -2).'ying',
                in_array($prev, ['e', 'o', 'y'], true) => $word.'ing',
                default => substr($word, 0, -1).'ing',
            };
            if ($regularPast) {
                $forms[] = $word.'d';
            }
            if ($length > 3 && $prev === 'f') {
                $forms[] = substr($word, 0, -2).'ves';
            }
        } elseif ($last === 'y' && $length > 2 && ! self::isVowel($prev)) {
            $stem = substr($word, 0, -1);
            array_push($forms, $stem.'ies', $word.'ing');
            if ($regularPast) {
                $forms[] = $stem.'ied';
            }
        } else {
            array_push($forms, $word.'s', $word.'ing');
            if ($regularPast) {
                $forms[] = $word.'ed';
            }
            if (preg_match('/(?:[sxzo]|ch|sh)$/', $word)) {
                $forms[] = $word.'es';
            }
            if ($last === 'f' && $length > 2) {
                $forms[] = substr($word, 0, -1).'ves';
            }
            if ($last === 'c' && $length > 2) {
                $forms[] = $word.'king';
                if ($regularPast) {
                    $forms[] = $word.'ked';
                }
            }
            if (self::doublesFinalConsonant($word)) {
                $forms[] = $word.$last.'ing';
                if ($regularPast) {
                    $forms[] = $word.$last.'ed';
                }
            }
        }

        return array_fill_keys($forms, true);
    }

    /** @return array<string, true> */
    private static function gradedForms(string $base, string $suffix): array
    {
        $word = strtolower(trim($base));
        $length = strlen($word);
        if ($length < 2) {
            return [];
        }
        $last = $word[$length - 1];
        $prev = $word[$length - 2];
        if ($last === 'e') {
            return [substr($word, 0, -1).$suffix => true];
        }
        if ($last === 'y' && ! self::isVowel($prev)) {
            return [substr($word, 0, -1).'i'.$suffix => true];
        }
        $forms = [$word.$suffix => true];
        if ($length >= 3 && ! self::isVowel($last) && ! in_array($last, ['w', 'x', 'y'], true)
            && self::isVowel($prev) && ! self::isVowel($word[$length - 3])) {
            $forms[$word.$last.$suffix] = true;
        }

        return $forms;
    }

    private static function doublesFinalConsonant(string $word): bool
    {
        $length = strlen($word);
        if ($length < 3) {
            return false;
        }
        [$before, $prev, $last] = str_split(substr($word, -3));
        if (self::isVowel($last) || in_array($last, ['w', 'x', 'y'], true) || ! self::isVowel($prev)) {
            return false;
        }

        return ! self::isVowel($before) || ($before === 'u' && $length >= 4 && $word[$length - 4] === 'q');
    }

    private static function containsPhrase(array $text, array $target): bool
    {
        $window = count($target);
        if ($window === 0 || count($text) < $window) {
            return false;
        }
        $forms = array_map(self::forms(...), $target);
        for ($i = 0; $i <= count($text) - $window; $i++) {
            for ($j = 0; $j < $window; $j++) {
                if (! isset($forms[$j][self::stripPossessive($text[$i + $j])])) {
                    if ($window === 1 && self::matchesGraded($text, $i, $target[0])) {
                        return true;
                    }

                    continue 2;
                }
            }

            return true;
        }

        return false;
    }

    /** "taller"/"tallest" hanya dihitung dalam konteks pembanding. */
    private static function matchesGraded(array $tokens, int $i, string $target): bool
    {
        $token = self::stripPossessive($tokens[$i]);
        $previous = $tokens[$i - 1] ?? null;
        if (isset(self::gradedForms($target, 'er')[$token])
            && (($tokens[$i + 1] ?? null) === 'than'
                || ($previous !== null && (in_array($previous, self::COMPARATIVE_LEAD_INS, true)
                    || preg_match("/'(?:s|re|m)$/", $previous))))) {
            return true;
        }

        return isset(self::gradedForms($target, 'est')[$token])
            && $previous !== null && in_array($previous, self::SUPERLATIVE_LEAD_INS, true);
    }

    /**
     * Petakan kata yang dilaporkan model ("Attacked.", "'attack'") ke kata target dasarnya.
     *
     * @return list<string>
     */
    private static function targetsForClaim(string $raw, array $eligible): array
    {
        $claim = self::tokens($raw);
        if ($claim === []) {
            return [];
        }
        if (in_array(implode(' ', $claim), $eligible, true)) {
            return [implode(' ', $claim)];
        }

        return array_values(array_filter($eligible, function ($target) use ($claim) {
            foreach ([$target, ...self::alternatives($target)] as $alternative) {
                $base = self::tokens($alternative);
                if (count($base) !== count($claim)) {
                    continue;
                }
                foreach ($claim as $i => $token) {
                    $token = self::stripPossessive($token);
                    if (! isset(self::forms($base[$i])[$token]) && ! isset(self::gradedForms($base[$i], 'er')[$token])
                        && ! isset(self::gradedForms($base[$i], 'est')[$token])) {
                        continue 2;
                    }
                }

                return true;
            }

            return false;
        }));
    }

    private static function isDemonstrativeClause(string $first, string $second): bool
    {
        $past = str_ends_with($second, 'ed');
        if (in_array($first, ['these', 'those'], true)) {
            return $past;
        }

        return in_array($first, ['this', 'that'], true)
            && ($past || (strlen($second) > 2 && preg_match('/(?<![sui])s$/', $second) === 1));
    }

    private static function isCapitalizedMidSentence(string $raw, string $text, int $start): bool
    {
        if (! ctype_upper($raw[0])) {
            return false;
        }
        $before = rtrim(substr($text, 0, $start), " \t\n\"'(");

        return $before !== '' && ! in_array($before[-1], ['.', '!', '?', ':'], true);
    }

    /** @return list<string> */
    private static function alternatives(string $target): array
    {
        return str_contains($target, ',') ? array_map(trim(...), explode(',', $target)) : [$target];
    }

    private static function stripPossessive(string $token): string
    {
        return preg_replace("/'s?$/", '', strtolower(trim($token)));
    }

    private static function straightQuotes(string $text): string
    {
        return str_replace(['’', '‘'], "'", $text);
    }

    private static function isVowel(string $char): bool
    {
        return $char !== '' && str_contains('aeiou', $char);
    }

    /** @return list<string> */
    private static function normalizeAll(array $words): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($word) => mb_strtolower(trim($word)), $words), fn ($word) => $word !== '')));
    }
}
