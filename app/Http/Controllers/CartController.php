<?php

namespace App\Http\Controllers;

use App\Models\VocabWord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Keranjang pelajari, disimpan di sesi login. */
class CartController extends Controller
{
    private const KEY = 'keranjang';

    /** @return Collection<int, int> */
    public static function ids(Request $request): Collection
    {
        return collect($request->session()->get(self::KEY, []));
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::KEY);
    }

    public function show(Request $request): View
    {
        $ids = self::ids($request);

        return view('siswa.keranjang', ['words' => VocabWord::with('meanings')->findMany($ids)
            ->sortBy(fn ($word) => $ids->search($word->id))->values()]);
    }

    public function toggle(Request $request, VocabWord $word): JsonResponse|RedirectResponse
    {
        $ids = self::ids($request);
        $added = ! $ids->contains($word->id);
        $ids = $added ? $ids->push($word->id) : $ids->reject(fn ($id) => $id === $word->id);
        $request->session()->put(self::KEY, $ids->values()->all());

        return $request->expectsJson() ? response()->json(['added' => $added, 'count' => $ids->count()]) : back();
    }
}
