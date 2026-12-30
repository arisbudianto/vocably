<?php

namespace Database\Seeders;

use App\Models\VocabWord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengimpor bank kosakata dari database/data/vocab_*.json.
 * Aman dijalankan ulang: kata yang sudah ada dilewati, jadi suntingan guru tidak tertimpa.
 */
class VocabularySeeder extends Seeder
{
    public function run(): void
    {
        foreach (glob(database_path('data/vocab_*.json')) as $file) {
            $entries = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            DB::transaction(fn () => $this->import($entries));
        }
    }

    private function import(array $entries): void
    {
        $now = now();
        $entries = collect($entries)->keyBy(fn ($entry) => VocabWord::normalize($entry['word']));
        $existing = VocabWord::whereIn('word', $entries->keys())->pluck('word');
        $new = $entries->except($existing);

        DB::table('topics')->insertOrIgnore($new->pluck('topics')->flatten()->unique()
            ->map(fn ($name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now])->values()->all());
        $topicIds = DB::table('topics')->pluck('id', 'name');

        foreach ($new->chunk(500) as $chunk) {
            DB::table('vocab_words')->insert($chunk->map(fn ($entry, $word) => [
                'word' => $word, 'cefr_level' => $entry['cefrLevel'], 'source' => 'oxford',
                'created_at' => $now, 'updated_at' => $now,
            ])->values()->all());
            $ids = VocabWord::whereIn('word', $chunk->keys())->pluck('id', 'word');

            $meanings = $topics = [];
            foreach ($chunk as $word => $entry) {
                foreach (array_values($entry['meanings']) as $position => $meaning) {
                    $meanings[] = ['vocab_word_id' => $ids[$word], 'position' => $position, 'pos' => $meaning['pos'],
                        'translation' => $meaning['translation'], 'created_at' => $now, 'updated_at' => $now];
                }
                foreach (array_unique($entry['topics']) as $topic) {
                    $topics[] = ['vocab_word_id' => $ids[$word], 'topic_id' => $topicIds[$topic]];
                }
            }
            DB::table('word_meanings')->insert($meanings);
            DB::table('topic_vocab_word')->insert($topics);
        }
    }
}
