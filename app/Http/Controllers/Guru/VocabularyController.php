<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use App\Models\VocabWord;
use App\Models\WordMeaning;
use App\Services\AiException;
use App\Services\Translator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VocabularyController extends Controller
{
    public function __construct(private Translator $translator) {}

    public function index(Request $request): View
    {
        $level = in_array($request->query('level'), VocabWord::LEVELS, true) ? $request->query('level') : 'A1';
        $search = trim((string) $request->string('cari'));

        return view('guru.kosakata', compact('level', 'search') + [
            'words' => VocabWord::with('meanings', 'topics')->where('cefr_level', $level)->search($search)
                ->orderBy('word')->paginate(40)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('guru.kata-baru', ['topics' => Topic::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['word' => VocabWord::normalize((string) $request->input('word'))]);
        $data = $request->validate([
            // Huruf Latin, spasi, apostrof, dan tanda hubung. Karakter penanda cerita ([ ] |) tertolak di sini.
            'word' => ['required', 'string', 'max:100', "regex:/^[a-z]+(?:[ '’-][a-z]+)*$/u"],
            'level' => ['required', Rule::in(VocabWord::LEVELS)],
            'makna' => ['required', 'array', 'min:1', 'max:8'],
            ...$this->meaningRules('makna.*.'),
            ...$this->topicRules(),
        ], ['word.regex' => 'Kata hanya boleh berisi huruf, spasi, apostrof, dan tanda hubung.']);

        if ($existing = VocabWord::where('word', $data['word'])->first()) {
            return redirect()->route('guru.kosakata.edit', $existing)
                ->with('error', "Kata \"{$existing->word}\" sudah ada di bank kosakata. Kamu bisa menambah makna baru di sini.");
        }

        $meanings = array_map(fn ($meaning) => $this->withTranslation($data['word'], $meaning), array_values($data['makna']));
        $word = DB::transaction(function () use ($request, $data, $meanings) {
            $word = VocabWord::create(['word' => $data['word'], 'cefr_level' => $data['level'], 'source' => 'guru', 'added_by' => $request->user()->id]);
            $word->meanings()->createMany(array_map(fn ($meaning, $position) => $meaning + ['position' => $position], $meanings, array_keys($meanings)));
            $word->topics()->sync($this->topicIds($request, $data));

            return $word;
        });

        return redirect()->route('guru.kosakata.edit', $word)->with('status', $this->savedMessage('Kata baru berhasil ditambahkan.', $meanings));
    }

    public function edit(VocabWord $word): View
    {
        return view('guru.kata-edit', ['word' => $word->load('meanings', 'topics'), 'topics' => Topic::orderBy('name')->get()]);
    }

    public function updateTopics(Request $request, VocabWord $word): RedirectResponse
    {
        $data = $request->validate($this->topicRules());
        DB::transaction(fn () => $word->topics()->sync($this->topicIds($request, $data)));

        return back()->with('status', "Topik untuk \"{$word->word}\" berhasil diperbarui.");
    }

    public function addMeaning(Request $request, VocabWord $word): RedirectResponse
    {
        $meaning = $this->withTranslation($word->word, $request->validate($this->meaningRules('')));
        DB::transaction(function () use ($word, $meaning) {
            VocabWord::whereKey($word->id)->lockForUpdate()->first();
            $word->meanings()->create($meaning + ['position' => ($word->meanings()->max('position') ?? -1) + 1]);
        });

        return back()->with('status', $this->savedMessage('Makna baru berhasil ditambahkan.', [$meaning]));
    }

    private function meaningRules(string $prefix): array
    {
        return [
            $prefix.'pos' => ['required', Rule::in(WordMeaning::POS)],
            $prefix.'translation' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function topicRules(): array
    {
        return [
            'topik' => ['required_without:topik_baru', 'array'],
            'topik.*' => ['integer', 'exists:topics,id'],
            'topik_baru' => ['nullable', 'string', 'max:80'],
        ];
    }

    /** Terjemahan yang dikosongkan guru dibuat AI. Kalau AI gagal, kata tetap tersimpan. */
    private function withTranslation(string $word, array $meaning): array
    {
        $translation = trim($meaning['translation'] ?? '');
        if ($translation === '') {
            try {
                $translation = $this->translator->translate($word, $meaning['pos']);
            } catch (AiException $e) {
                report($e);
            }
        }

        return ['pos' => $meaning['pos'], 'translation' => $translation ?: null];
    }

    private function savedMessage(string $message, array $meanings): string
    {
        return in_array(null, array_column($meanings, 'translation'), true)
            ? $message.' Terjemahan otomatis gagal dibuat, jadi masih kosong.' : $message;
    }

    /** @return list<int> */
    private function topicIds(Request $request, array $data): array
    {
        $ids = $data['topik'] ?? [];
        if (filled($data['topik_baru'] ?? null)) {
            $ids[] = Topic::firstOrCreate(['name' => trim($data['topik_baru'])], ['created_by' => $request->user()->id])->id;
        }

        return array_values(array_unique(array_map(intval(...), $ids)));
    }
}
