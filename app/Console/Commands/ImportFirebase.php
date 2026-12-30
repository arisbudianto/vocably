<?php

namespace App\Console\Commands;

use App\Models\LearningProgress;
use App\Models\LearningSession;
use App\Models\TargetWordSet;
use App\Models\Topic;
use App\Models\User;
use App\Models\VocabWord;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('vocably:impor-firebase {file : File hasil tools/firebase-export/export_vocably.js} {--uji : Hitung saja, tidak menyimpan apa pun}')]
#[Description('Memindahkan akun, riwayat belajar, target kata, dan kosakata dari ekspor Firebase')]
class ImportFirebase extends Command
{
    /** @var array<string, int> id Firebase => id MariaDB */
    private array $users = [];

    /** @var array<string, int> */
    private array $sessions = [];

    /** @var array<string, int> kata => id */
    private array $words = [];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<array{string, string, string}> */
    private array $passwords = [];

    public function handle(): int
    {
        $path = $this->argument('file');
        $data = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        if (($data['format'] ?? null) !== 'vocably-firebase-export-1') {
            $this->error('File tidak ditemukan atau bukan hasil export_vocably.js.');

            return self::FAILURE;
        }

        DB::beginTransaction();
        try {
            $this->importUsers($data['users']);
            $this->importWords($data['vocabWords']);
            $this->importTargets($data['targetWordSets']);
            $this->importSessions($data['learningSessions']);
            $this->importProgress($data['learningProgress']);
            $passwordFile = $this->option('uji') || $this->passwords === [] ? null : $this->writePasswords();
            $this->option('uji') ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        foreach ($this->counts as $label => $count) {
            $this->line("{$label}: {$count}");
        }
        if ($this->option('uji')) {
            $this->info('Hanya uji. Tidak ada yang disimpan.');
        } elseif ($passwordFile) {
            $this->info("Password sementara ada di {$passwordFile}. Bagikan ke tiap pemilik akun, lalu hapus filenya.");
        }

        return self::SUCCESS;
    }

    private function importUsers(array $rows): void
    {
        foreach ($rows as $row) {
            $email = Str::lower(trim($row['email']));
            $user = User::where('firebase_id', $row['id'])->first();
            if (! $user && $user = User::where('email', $email)->first()) {
                // Akun baru dengan email yang sama sudah ada: riwayat digabung, password dan role-nya tetap.
                $user->forceFill(['firebase_id' => $row['id']])->save();
                $this->count('Akun digabung dengan akun yang sudah ada');
            }
            if (! $user) {
                $password = Str::password(10, symbols: false);
                $user = new User(['name' => $row['name'], 'email' => $email, 'password' => $password]);
                $user->forceFill([
                    'role' => $row['role'] === 'guru' ? User::GURU : User::SISWA,
                    'firebase_id' => $row['id'],
                    'created_at' => $this->date($row['createdAt'] ?? null) ?? now(),
                ])->save();
                $this->passwords[] = [$row['name'], $email, $password];
                $this->count('Akun baru');
            }
            $this->users[$row['id']] = $user->id;
        }
    }

    private function importWords(array $rows): void
    {
        $existing = VocabWord::with('meanings', 'topics')->get()->keyBy('word');
        $topics = Topic::pluck('id', 'name')->all();

        foreach ($rows as $row) {
            $name = VocabWord::normalize($row['word']);
            $word = $existing[$name] ?? null;
            if (! $word) {
                $word = VocabWord::create(['word' => $name, 'cefr_level' => $row['cefrLevel'],
                    'source' => $row['source'] ?? 'guru', 'added_by' => $this->users[$row['addedByTeacherId'] ?? ''] ?? null]);
                $this->count('Kata baru');
            }

            $known = $word->meanings->map(fn ($meaning) => $meaning->pos.'|'.$meaning->translation);
            $position = $word->meanings->count();
            foreach ($row['meanings'] as $meaning) {
                if (! $known->contains($meaning['pos'].'|'.($meaning['translation'] ?? ''))) {
                    $word->meanings()->create(['pos' => $meaning['pos'], 'translation' => $meaning['translation'] ?? null, 'position' => $position++]);
                    $this->count('Makna baru');
                }
            }

            // Topik mengikuti Firebase, karena guru bisa mengganti topik di sana.
            $names = array_unique(array_map(trim(...), $row['topics'] ?? []));
            if (collect($names)->sort()->values()->all() !== $word->topics->pluck('name')->sort()->values()->all()) {
                $word->topics()->sync(array_map(fn ($topic) => $topics[$topic] ??= Topic::firstOrCreate(['name' => $topic])->id, $names));
                $this->count('Kata yang topiknya disesuaikan');
            }
        }
        $this->words = VocabWord::pluck('id', 'word')->all();
    }

    private function importTargets(array $rows): void
    {
        foreach ($rows as $row) {
            $teacher = $this->users[$row['teacherId']] ?? null;
            $words = $this->positions($row['wordIds']);
            // Sasaran per siswa belum ada di aplikasi ini, jadi tidak boleh berubah menjadi "semua siswa".
            if (! $teacher || $words === [] || ($row['targetStudentIds'] ?? []) !== ['__all__']) {
                $this->count('Target kata dilewati');

                continue;
            }
            if (TargetWordSet::where('firebase_id', $row['id'])->exists()) {
                continue;
            }
            $end = $this->date($row['endAt']);
            $set = (new TargetWordSet)->forceFill([
                'teacher_id' => $teacher, 'cefr_level' => $row['cefrLevel'], 'firebase_id' => $row['id'],
                'start_at' => $this->date($row['startAt']), 'end_at' => $end->year >= 2099 ? null : $end,
                'created_at' => $this->date($row['createdAt'] ?? null) ?? now(),
            ]);
            $set->save();
            $set->words()->attach($words);
            $this->count('Target kata');
        }
    }

    private function importSessions(array $rows): void
    {
        foreach ($rows as $row) {
            $student = $this->users[$row['studentId']] ?? null;
            $words = $this->positions($row['wordIds']);
            if (! $student || $words === []) {
                $this->count('Sesi belajar dilewati');

                continue;
            }
            $session = LearningSession::where('firebase_id', $row['id'])->first();
            if (! $session) {
                $started = $this->date($row['startedAt'] ?? null) ?? now();
                $finished = $row['currentPhase'] === LearningSession::SELESAI;
                $session = (new LearningSession)->forceFill([
                    'user_id' => $student, 'firebase_id' => $row['id'],
                    'source_type' => $row['sourceType'], 'current_phase' => $row['currentPhase'],
                    'story_title' => Str::limit($row['storyTitle'] ?? '', 250), 'story_content' => $row['storyContent'] ?? null,
                    'story_translation' => $row['storyTranslation'] ?? null,
                    'cloze_options' => $row['wordIds'], 'cloze_result' => ($row['clozeTestResult'] ?? []) ?: null,
                    'transcript' => $row['cowriteTranscript'] ?? [],
                    'words_used' => $finished ? $row['wordIds'] : ($row['cowriteWordsUsedCorrectly'] ?? []),
                    'independent_words' => $row['cowriteWordsUsedCorrectly'] ?? [],
                    'completed_at' => $this->date($row['completedAt'] ?? null),
                    'created_at' => $started, 'updated_at' => $this->date($row['completedAt'] ?? null) ?? $started,
                ]);
                $session->save();
                $session->words()->attach($words);
                $this->count('Sesi belajar');
            }
            $this->sessions[$row['id']] = $session->id;
        }
    }

    private function importProgress(array $rows): void
    {
        foreach ($rows as $row) {
            if (($row['learnedStatus'] ?? null) !== 'sudahDipelajari') {
                continue;
            }
            $student = $this->users[$row['studentId']] ?? null;
            $word = $this->words[VocabWord::normalize($row['wordId'])] ?? null;
            if (! $student || ! $word) {
                $this->count('Status kata dilewati');

                continue;
            }
            $progress = LearningProgress::firstOrNew(['user_id' => $student, 'vocab_word_id' => $word]);
            if ($progress->exists && $progress->mastery_status === LearningProgress::MASTERED) {
                continue;
            }
            $isNew = ! $progress->exists;
            $learned = $this->date($row['firstLearnedAt'] ?? null) ?? now();
            $progress->forceFill([
                'mastery_status' => $row['masteryStatus'] === LearningProgress::MASTERED ? LearningProgress::MASTERED : LearningProgress::DIFFICULT,
                'last_session_id' => $this->sessions[$row['lastSessionId'] ?? ''] ?? null,
                'first_learned_at' => $learned, 'created_at' => $learned,
            ])->save();
            if ($isNew) {
                $this->count('Status kata');
            }
        }
    }

    /** @return array<int, array{position: int}> */
    private function positions(array $words): array
    {
        $ids = [];
        foreach ($words as $word) {
            $id = $this->words[VocabWord::normalize($word)] ?? null;
            $id === null ? $this->count('Kata tidak dikenal') : $ids[$id] ??= ['position' => count($ids)];
        }

        return $ids;
    }

    private function writePasswords(): string
    {
        $path = storage_path('app/private/password-sementara-'.now()->format('Ymd-His').'.csv');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        touch($path);
        chmod($path, 0600);
        $file = fopen($path, 'w');
        foreach ([['nama', 'email', 'password_sementara'], ...$this->passwords] as $line) {
            fputcsv($file, $line, escape: '');
        }
        fclose($file);

        return $path;
    }

    private function date(?string $value): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->setTimezone(config('app.timezone'));
    }

    private function count(string $label): void
    {
        $this->counts[$label] = ($this->counts[$label] ?? 0) + 1;
    }
}
