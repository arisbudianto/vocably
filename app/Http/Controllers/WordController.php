<?php

namespace App\Http\Controllers;

use App\Models\VocabWord;
use App\Models\WordMeaning;
use App\Services\AiException;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WordController extends Controller
{
    /** Kamus detail. Dengan ?ringkas=1 hanya isi kartunya, untuk dialog. */
    public function show(Request $request, VocabWord $word): View
    {
        return view($request->boolean('ringkas') ? 'kata.kartu' : 'kata.detail', [
            'word' => $word->load('meanings', 'topics'),
            'inCart' => CartController::ids($request)->contains($word->id),
        ]);
    }

    /** Terjemahan sementara untuk makna yang masih kosong. Tidak disimpan: siswa tidak mengubah bank kosakata. */
    public function translate(VocabWord $word, WordMeaning $meaning, Translator $translator): JsonResponse
    {
        abort_unless($meaning->vocab_word_id === $word->id, 404);
        try {
            return response()->json(['translation' => $meaning->translation ?? $translator->translate($word->word, $meaning->pos)]);
        } catch (AiException $e) {
            report($e);

            return response()->json(['message' => 'Terjemahan belum tersedia.'], 502);
        }
    }
}
