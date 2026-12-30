<?php

namespace App\Services;

use App\Support\CowriteValidator as Validator;

/** Tiga tugas AI di Co-Write. Keluaran model selalu diperiksa kode sebelum dipakai. */
class CowriteAi
{
    public const UNCREDITED_FEEDBACK = 'Belum ada kata target yang terhitung di kalimat ini. Coba pakai salah satu kata target yang belum terpakai dalam kalimat lengkap yang bermakna, ya.';

    private const ATTEMPTS = 2;

    public function __construct(private AiClient $ai) {}

    /**
     * Nilai kalimat siswa dan buat satu kalimat lanjutan.
     *
     * @param  list<array{sender: string, text: string}>  $history
     * @param  list<string>  $remaining
     * @return array{words: list<string>, hasError: bool, feedback: ?string, aiTurn: string}
     *
     * @throws AiException
     */
    public function respond(array $history, string $studentTurn, array $remaining, bool $isIndonesian): array
    {
        $assessment = null;
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $output = $this->ai->json(CowritePrompts::ordinary(), [
                'storySoFar' => $history,
                'currentStudentTurn' => $studentTurn,
                'remainingTargetWords' => $remaining,
                'studentTurnContainsIndonesian' => $isIndonesian,
            ], 0.7);
            if (! $this->isValidAssessment($output)) {
                continue;
            }

            // Penilaian siswa diambil dari percobaan pertama yang sah. Percobaan ulang hanya
            // memperbaiki kalimat AI, jadi tidak bisa menghapus kredit siswa.
            $assessment ??= $this->assess($output, $studentTurn, $remaining, $isIndonesian);
            $aiTurn = trim($output['aiTurn']);
            $stillRemaining = array_values(array_diff($remaining, $assessment['words']));
            if ($this->isAcceptable($aiTurn, $studentTurn, $stillRemaining, $remaining)) {
                return [...$assessment, 'aiTurn' => $aiTurn];
            }
        }

        throw new AiException('Model tidak menghasilkan lanjutan cerita yang sah.');
    }

    /**
     * Kalimat lanjutan yang wajib memuat satu kata pilihan aplikasi.
     *
     * @throws AiException
     */
    public function forcedTurn(array $history, string $studentTurn, string $word, array $remaining): string
    {
        $avoid = array_values(array_diff($remaining, [$word]));
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $output = $this->ai->json(CowritePrompts::forced($word, $avoid),
                ['storySoFar' => $history, 'currentStudentTurn' => $studentTurn], 0.7);
            $aiTurn = is_string($output['aiTurn'] ?? null) ? trim($output['aiTurn']) : '';
            if ($this->isAcceptable($aiTurn, $studentTurn, $avoid, $remaining) && Validator::containsTarget($aiTurn, $word)) {
                return $aiTurn;
            }
        }

        throw new AiException("Model tidak menghasilkan kalimat yang memakai \"{$word}\".");
    }

    /** @throws AiException */
    public function suggest(array $history, array $remaining): string
    {
        $suggestion = '';
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $output = $this->ai->json(CowritePrompts::suggestion(),
                ['storySoFar' => $history, 'remainingTargetWords' => $remaining], 0.7);
            $sentence = is_string($output['suggestion'] ?? null) ? Validator::bareSuggestion($output['suggestion']) : '';
            if ($sentence === '') {
                continue;
            }
            $suggestion = $sentence;
            if (Validator::containsAnyTarget($sentence, $remaining) && ! Validator::isFragment($sentence, $remaining)) {
                break;
            }
        }

        return $suggestion !== '' ? $suggestion : throw new AiException('Model tidak mengembalikan saran.');
    }

    private function isAcceptable(string $aiTurn, string $studentTurn, array $forbidden, array $targets): bool
    {
        return $aiTurn !== ''
            && ! Validator::isEcho($aiTurn, $studentTurn)
            && ! Validator::containsAnyTarget($aiTurn, $forbidden)
            && ! Validator::containsIndonesian($aiTurn, $targets);
    }

    private function isValidAssessment(?array $output): bool
    {
        return $output !== null
            && is_string($output['aiTurn'] ?? null)
            && is_bool($output['hasError'] ?? null)
            && (! isset($output['feedback']) || is_string($output['feedback']))
            && is_array($output['wordsUsedCorrectly'] ?? null)
            && array_filter($output['wordsUsedCorrectly'], fn ($word) => ! is_string($word)) === [];
    }

    private function assess(array $output, string $studentTurn, array $remaining, bool $isIndonesian): array
    {
        $claimed = array_values(array_filter($output['wordsUsedCorrectly'], fn ($word) => trim($word) !== ''));
        $words = Validator::validateStudentWords($claimed, $studentTurn, $remaining);
        $feedback = trim($output['feedback'] ?? '') ?: null;
        if ($claimed !== [] && $words === [] && ! $isIndonesian) {
            $feedback = self::UNCREDITED_FEEDBACK;
        }

        return ['words' => $words, 'hasError' => $output['hasError'], 'feedback' => $feedback];
    }
}
