<?php

namespace App\Services;

use App\Models\LearningProgress;
use App\Models\LearningSession;
use App\Models\User;
use App\Support\CowriteValidator as Validator;
use App\Support\StoryMarkers;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Alur belajar 3 fase: cerita, cloze test, Co-Write. Semua keputusan ada di sini, bukan di model AI. */
class LearningFlow
{
    /** Giliran beruntun tanpa kata target sebelum AI memakai satu kata sebagai contoh. */
    private const MISSES_BEFORE_FORCED_TURN = 3;

    public function __construct(private StoryGenerator $stories, private CowriteAi $cowrite) {}

    /** @param  Collection<int, int>  $wordIds */
    public function start(User $student, Collection $wordIds, string $source): LearningSession
    {
        return DB::transaction(function () use ($student, $wordIds, $source) {
            $session = $student->learningSessions()->create(['source_type' => $source]);
            $session->words()->attach($wordIds->unique()->values()
                ->mapWithKeys(fn ($id, $position) => [$id => ['position' => $position]])->all());

            return $session;
        });
    }

    /** @throws AiException */
    public function writeStory(LearningSession $session, string $title): void
    {
        $result = $this->stories->generate($session->targetWords(), $title);

        $session->update([
            'story_title' => $title,
            'story_content' => $result['story'],
            'story_translation' => $result['translation'],
        ]);
    }

    /** Mengunci cerita yang sedang tampil sebagai cerita resmi sesi ini. */
    public function lockStory(LearningSession $session): void
    {
        $session->update([
            'current_phase' => LearningSession::CLOZE,
            // Diacak sekali lalu disimpan, supaya urutan pilihan tidak membocorkan jawaban.
            'cloze_options' => Arr::shuffle($session->targetWords()),
        ]);
    }

    /** @param  array<int, string|null>  $answers jawaban per kosongan, urut kemunculan di cerita */
    public function checkCloze(LearningSession $session, array $answers): void
    {
        $result = [];
        $index = 0;
        foreach (StoryMarkers::parse($session->story_content) as $segment) {
            if ($segment['type'] === 'word' && $segment['blank']) {
                $result[$segment['word']] = ($answers[$index++] ?? null) === $segment['word'];
            }
        }
        $session->update(['cloze_answers' => array_values($answers), 'cloze_result' => $result]);
    }

    /** Kata tercatat dipelajari di sini, jadi sesi yang ditinggal sebelum Co-Write tetap masuk riwayat. */
    public function finishCloze(LearningSession $session): void
    {
        DB::transaction(function () use ($session) {
            $now = now();
            LearningProgress::insertOrIgnore($session->words->map(fn ($word) => [
                'user_id' => $session->user_id, 'vocab_word_id' => $word->id,
                'mastery_status' => LearningProgress::DIFFICULT, 'last_session_id' => $session->id,
                'first_learned_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ])->all());
            $session->update(['current_phase' => LearningSession::COWRITE]);
        });
    }

    /** @throws AiException */
    public function suggest(LearningSession $session): void
    {
        $suggestion = $this->cowrite->suggest($this->history($session), $session->remainingWords());
        // Giliran berikutnya tidak lagi dihitung mandiri, apa pun yang akhirnya ditulis siswa.
        $session->update(['pending_suggestion' => $suggestion, 'suggestion_used' => true]);
    }

    /** @throws AiException */
    public function takeTurn(LearningSession $session, string $text): void
    {
        $history = $this->history($session);
        $remaining = $session->remainingWords();
        $isIndonesian = Validator::containsIndonesian($text, $session->targetWords());

        $reply = $this->cowrite->respond($history, $text, $remaining, $isIndonesian);
        $credited = $reply['words'];
        $left = array_values(array_diff($remaining, $credited));
        $missed = $credited === [] ? $session->missed_turns + 1 : 0;
        $used = [...($session->words_used ?? []), ...$credited];

        // Kalau siswa sendiri menghabiskan kata terakhir, sesi selesai tanpa balasan AI.
        $aiTurn = $left === [] ? null : $reply['aiTurn'];
        if ($left !== [] && $missed >= self::MISSES_BEFORE_FORCED_TURN) {
            $word = Arr::random($left);
            try {
                $aiTurn = $this->cowrite->forcedTurn($history, $text, $word, $left);
                $used[] = $word;
                $missed = 0;
            } catch (AiException $e) {
                // Balasan biasa tetap dipakai. Giliran berikutnya tanpa kata target akan mencoba lagi.
                report($e);
            }
        }

        $transcript = $session->transcript ?? [];
        $transcript[] = [
            'sender' => 'siswa', 'text' => $text, 'feedback' => $reply['feedback'],
            'kind' => $reply['feedback'] === null ? null : $this->feedbackKind($text, $remaining, $credited, $reply['hasError'], $isIndonesian),
            'usedSuggestion' => $session->suggestion_used,
        ];
        if ($aiTurn !== null) {
            $transcript[] = ['sender' => 'ai', 'text' => $aiTurn];
        }

        $independent = $session->independent_words ?? [];
        if (! $session->suggestion_used && ! $isIndonesian) {
            $independent = [...$independent, ...$credited];
        }

        $session->update([
            'transcript' => $transcript, 'words_used' => $used, 'independent_words' => $independent,
            'missed_turns' => $missed, 'suggestion_used' => false, 'pending_suggestion' => null,
        ]);
    }

    /** "mastered" = benar di cloze DAN dipakai mandiri di sesi yang sama. Status itu tidak pernah turun. */
    public function complete(LearningSession $session): void
    {
        DB::transaction(function () use ($session) {
            $correct = array_keys(array_filter($session->cloze_result ?? []));
            $mastered = $session->words->whereIn('word', array_intersect($correct, $session->independent_words ?? []))->pluck('id');

            LearningProgress::where('user_id', $session->user_id)->whereIn('vocab_word_id', $mastered)
                ->where('mastery_status', LearningProgress::DIFFICULT)
                ->update(['mastery_status' => LearningProgress::MASTERED, 'last_session_id' => $session->id]);
            $session->update(['current_phase' => LearningSession::SELESAI, 'completed_at' => now()]);
        });
    }

    /** @return list<array{sender: string, text: string}> */
    private function history(LearningSession $session): array
    {
        return array_map(fn ($turn) => Arr::only($turn, ['sender', 'text']), $session->transcript ?? []);
    }

    private function feedbackKind(string $text, array $remaining, array $credited, bool $hasError, bool $isIndonesian): string
    {
        return match (true) {
            $isIndonesian => 'pengingat',
            $credited !== [] => $hasError ? 'perbaikan' : 'tepat',
            Validator::containsAnyTarget($text, $remaining) => 'perbaikan',
            default => 'pengingat',
        };
    }
}
