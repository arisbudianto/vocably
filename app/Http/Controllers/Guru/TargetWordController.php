<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\TargetWordSet;
use App\Models\VocabWord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TargetWordController extends Controller
{
    public function index(Request $request): View
    {
        return view('guru.target', ['sets' => $request->user()->targetWordSets()->with('words')->latest()->orderByDesc('id')->get()]);
    }

    public function create(Request $request): View
    {
        $old = array_map(intval(...), (array) $request->old('kata', []));

        return view('guru.target-baru', ['selected' => VocabWord::with('meanings')->findMany($old)]);
    }

    /** Pencarian kata untuk form target. */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['level' => ['required', Rule::in(VocabWord::LEVELS)], 'cari' => ['nullable', 'string', 'max:100']]);

        return response()->json(VocabWord::with('meanings')->where('cefr_level', $data['level'])->search($data['cari'] ?? '')
            ->orderBy('word')->limit(40)->get()
            ->map(fn ($word) => ['id' => $word->id, 'word' => $word->word, 'translation' => $word->shortTranslation()]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(VocabWord::LEVELS)],
            'kata' => ['required', 'array', 'min:1'],
            'kata.*' => ['integer', 'distinct', 'exists:vocab_words,id'],
            'mulai' => ['required', 'date_format:Y-m-d'],
            'tanpa_akhir' => ['boolean'],
            'selesai' => ['exclude_if:tanpa_akhir,1', 'required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ], [
            'kata.required' => 'Pilih minimal satu kata.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $set = $request->user()->targetWordSets()->create([
            'cefr_level' => $data['level'],
            'start_at' => Carbon::parse($data['mulai'])->startOfDay(),
            'end_at' => isset($data['selesai']) ? Carbon::parse($data['selesai'])->endOfDay() : null,
        ]);
        $set->words()->attach(collect($data['kata'])->values()->mapWithKeys(fn ($id, $position) => [$id => ['position' => $position]])->all());

        return redirect()->route('guru.target')->with('status', 'Target kata berhasil disimpan.');
    }

    /** Menghentikan target sekarang tanpa menghapus catatannya. */
    public function stop(Request $request, TargetWordSet $set): RedirectResponse
    {
        abort_unless($set->teacher_id === $request->user()->id, 404);
        if ($set->status() !== 'Selesai') {
            $set->update(['end_at' => now()->subSecond(), 'start_at' => $set->start_at->min(now()->subSecond())]);
        }

        return back()->with('status', 'Target kata dihentikan.');
    }
}
