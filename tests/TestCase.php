<?php

namespace Tests;

use App\Models\TestAttempt;
use App\Models\User;
use App\Models\VocabWord;
use App\Support\TestInstrument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ai.key' => 'kunci-uji', 'services.ai.base_url' => 'https://ai.test/v1']);
        Http::preventStrayRequests();
    }

    protected function student(): User
    {
        return $this->finishTest(User::factory()->create());
    }

    protected function finishTest(User $user, string $stage = 'pre'): User
    {
        (new TestAttempt)->forceFill(['user_id' => $user->id, 'stage' => $stage, 'instrument_version' => 'v2', 'band' => 'A2',
            'items' => TestInstrument::shuffled('A2'), 'answers' => [], 'started_at' => now(), 'completed_at' => now()])->save();

        return $user;
    }

    protected function teacher(): User
    {
        return User::factory()->guru()->create();
    }

    protected function word(string $word, string $translation = 'arti', string $level = 'A1', string $pos = 'verb'): VocabWord
    {
        $model = VocabWord::create(['word' => $word, 'cefr_level' => $level, 'source' => 'oxford']);
        $model->meanings()->create(['position' => 0, 'pos' => $pos, 'translation' => $translation]);

        return $model;
    }

    /** Jawaban model secara berurutan. Array dijadikan JSON, integer dijadikan status HTTP gagal. */
    protected function fakeAi(array|int ...$replies): void
    {
        $sequence = Http::sequence();
        foreach ($replies as $reply) {
            is_int($reply) ? $sequence->push('gagal', $reply)
                : $sequence->push(['choices' => [['message' => ['content' => json_encode($reply)]]]]);
        }
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['ai.test/*' => $sequence]);
    }

    /** @return array<string, mixed> data yang dikirim ke model pada panggilan ke-n */
    protected function aiInput(int $call = 0): array
    {
        /** @var Request $request */
        $request = Http::recorded()[$call][0];

        return json_decode($request['messages'][1]['content'], true);
    }
}
