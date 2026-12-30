<?php

namespace App\Http\Controllers;

use App\Models\LearningProgress;
use App\Models\LearningSession;
use App\Models\TargetWordSet;
use App\Models\VocabWord;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StudentController extends Controller
{
    /** Gabungan kata dari semua target guru yang sedang berlaku, tanpa duplikat. */
    public static function todaysWords(): Collection
    {
        return TargetWordSet::active()->with('words.meanings')->orderBy('start_at')->orderBy('id')->get()
            ->flatMap->words->unique('id')->values();
    }

    public function dashboard(): View
    {
        return view('siswa.dashboard', [
            'targets' => self::todaysWords(),
            'counts' => VocabWord::selectRaw('cefr_level, count(*) as total')->groupBy('cefr_level')->pluck('total', 'cefr_level'),
        ]);
    }

    public function targets(Request $request): View
    {
        $words = self::todaysWords();

        return view('siswa.target', ['words' => $words, 'statuses' => $this->statuses($request, $words)]);
    }

    public function browse(Request $request, string $level): View
    {
        $mode = in_array($request->query('mode'), ['tema', 'pos'], true) ? $request->query('mode') : 'abjad';
        $words = VocabWord::where('cefr_level', $level);

        // Kelompok yang memang berisi kata di level ini, beserta jumlahnya.
        $groups = match ($mode) {
            'abjad' => (clone $words)->selectRaw('upper(left(word, 1)) as label, count(*) as total')->groupBy('label')->orderBy('label')->pluck('total', 'label'),
            'tema' => (clone $words)->join('topic_vocab_word', 'vocab_words.id', '=', 'topic_vocab_word.vocab_word_id')
                ->join('topics', 'topics.id', '=', 'topic_vocab_word.topic_id')
                ->selectRaw('topics.name as label, count(*) as total')->groupBy('label')->orderBy('label')->pluck('total', 'label'),
            'pos' => (clone $words)->join('word_meanings', 'vocab_words.id', '=', 'word_meanings.vocab_word_id')
                ->selectRaw('word_meanings.pos as label, count(distinct vocab_words.id) as total')->groupBy('label')->orderByDesc('total')->pluck('total', 'label'),
        };
        $search = trim((string) $request->string('cari'));
        $group = (string) $request->string('kelompok');
        if ($groups->isNotEmpty() && ! $groups->has($group)) {
            $group = (string) $groups->keys()->first();
        }

        // Pencarian berlaku untuk seluruh level, bukan hanya kelompok yang sedang dibuka.
        $results = $words->with('meanings')->search($search)
            ->when($search === '' && $group !== '', fn ($query) => match ($mode) {
                'abjad' => $query->where('word', 'like', mb_strtolower($group).'%'),
                'tema' => $query->whereHas('topics', fn ($q) => $q->where('name', $group)),
                'pos' => $query->whereHas('meanings', fn ($q) => $q->where('pos', $group)),
            })
            ->orderBy('word')->paginate(60)->withQueryString();

        return view('siswa.jelajah', compact('level', 'mode', 'groups', 'group', 'search', 'results') + [
            'cart' => CartController::ids($request),
            'statuses' => $this->statuses($request, $results->getCollection()),
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        if ($request->query('tab') === 'sesi') {
            return view('riwayat.sesi', ['sessions' => $user->learningSessions()->whereNotNull('story_content')
                ->with('words')->latest()->orderByDesc('id')->paginate(20)->withQueryString()]);
        }

        $filter = in_array($request->query('status'), [LearningProgress::MASTERED, LearningProgress::DIFFICULT], true) ? $request->query('status') : null;

        return view('riwayat.kata', [
            'filter' => $filter,
            'progress' => $user->progress()->with('word.meanings')
                ->when($filter, fn ($query) => $query->where('mastery_status', $filter))
                ->get()->sortBy('word.word')->values(),
        ]);
    }

    public function sessionDetail(Request $request, LearningSession $session): View
    {
        abort_unless($session->user_id === $request->user()->id && $session->story_content !== null, 404);

        return view('riwayat.detail', ['session' => $session->load('words')]);
    }

    /** @return Collection<int, string> status mastery per id kata */
    private function statuses(Request $request, Collection $words): Collection
    {
        return $request->user()->progress()->whereIn('vocab_word_id', $words->pluck('id'))->pluck('mastery_status', 'vocab_word_id');
    }
}
