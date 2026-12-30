<?php

namespace App\Services;

class Translator
{
    private const PROMPT = <<<'PROMPT'
        You are a bilingual English-Indonesian lexicographer for a vocabulary-learning app aimed at Indonesian students.

        You will receive one English word and its part of speech. Produce the single most appropriate, natural Indonesian translation for that specific word used in that specific part of speech (not other senses of the word).

        Respond with ONLY a JSON object (no markdown fences, no commentary): {"translation": "..."}. The translation must be a short Indonesian word or short phrase, not a full sentence or explanation.
        PROMPT;

    public function __construct(private AiClient $ai) {}

    /** @throws AiException */
    public function translate(string $word, string $pos): string
    {
        $translation = $this->ai->json(self::PROMPT, ['word' => $word, 'pos' => $pos], 0.2)['translation'] ?? null;
        if (! is_string($translation) || trim($translation) === '') {
            throw new AiException('Model tidak mengembalikan terjemahan.');
        }

        return mb_substr(trim($translation), 0, 255);
    }
}
