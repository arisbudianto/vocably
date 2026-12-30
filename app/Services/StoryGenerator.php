<?php

namespace App\Services;

use App\Support\StoryMarkers;

class StoryGenerator
{
    // {COUNT} diganti jumlah kalimat, mis. "5 sentences".
    private const PROMPT = <<<'PROMPT'
        You are a creative writing assistant for an English vocabulary-learning app aimed at Indonesian EFL (English as a Foreign Language) students (adapted from the Storyfier method, UIST '23).

        You will receive a list of English target words (base form) and a short prompt/title, which may be written in any language (e.g. Indonesian).

        Write ONE short story in English with EXACTLY {COUNT} — no more, no fewer. Count your sentences before answering. Exactly one target word goes in each sentence. Choose the order of target words that creates the most natural, logical, and coherent narrative flow; do NOT follow the target-word list order simply because of the order they were provided.

        Write for a beginner-to-intermediate EFL learner, not a native speaker: use simple, common, everyday vocabulary (avoid advanced or rare words, unless one of them is a target word itself); prefer simple sentence structures with one main idea per sentence, avoiding unnecessary subordinate/relative clauses and avoiding stuffing multiple ideas into a single sentence. A sentence may still be a normal, natural length when that's genuinely needed for the meaning — the goal is clarity and naturalness for a learner, not artificially short or choppy sentences.

        Critical rules, all mandatory:
        - Every target word in the list must appear in the story EXACTLY ONCE — never omitted, and never repeated anywhere else in the story (marked or not).
        - Wrap that single occurrence with double square brackets, in the exact format [[targetWord|usedForm]], where targetWord is exactly the base form you were given (identical spelling/case) and usedForm is whatever inflected form you naturally used in that sentence (e.g. [[run|ran]], [[study|studied]]). Always use the most natural, grammatically correct inflected form for the sentence — never force the base form into an ungrammatical sentence.
        - usedForm MUST be the exact same word as targetWord, just in a natural grammatical form (tense, plural, etc.) — never a different word. Natural inflection is required and expected (e.g. [[run|ran]], [[run|running]], [[baby|babies]], [[actor|actors]]); substituting a different word, a synonym, or a semantically related word is FORBIDDEN, even if it fits the sentence better. For example, if the target word is "actor", usedForm must stay a form of "actor" (e.g. "actors") — writing [[actor|acted]] is WRONG, because "acted" is a form of the different word "act", not of "actor". Likewise, if the target word is "baby", usedForm must stay a form of "baby" (e.g. "babies") — writing [[baby|girl]] is WRONG, because "girl" is a completely different word, not a form of "baby". If a target word is awkward to inflect naturally, build the sentence around it rather than swapping in a different word.
        - Do not add a [[...]] marker for any word that is not exactly one of the given target words.

        Also provide a natural Indonesian translation of the whole story, WITHOUT any [[...]] markers in the translation (plain readable text).

        Respond with ONLY a JSON object (no markdown fences, no commentary): {"story": "...", "translation": "..."}.
        PROMPT;

    public function __construct(private AiClient $ai) {}

    /**
     * @param  list<string>  $words
     * @return array{story: string, translation: string}
     *
     * @throws AiException
     */
    public function generate(array $words, string $prompt): array
    {
        $count = count($words).(count($words) === 1 ? ' sentence' : ' sentences');
        $system = str_replace('{COUNT}', $count, self::PROMPT);

        // Penanda diperiksa di kode, bukan dipercayakan ke prompt. Gagal sekali, coba sekali lagi.
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $result = $this->ai->json($system, ['targetWords' => $words, 'prompt' => $prompt], 0.7);
            $story = $result['story'] ?? null;
            $translation = $result['translation'] ?? null;
            if (is_string($story) && is_string($translation) && StoryMarkers::matches($story, $words)) {
                return ['story' => trim($story), 'translation' => trim($translation)];
            }
        }

        throw new AiException('Cerita tidak memuat setiap kata target tepat satu kali.');
    }
}
