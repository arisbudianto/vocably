<?php

namespace App\Http\Controllers;

use App\Models\ClassTest;
use App\Models\TestAttempt;
use App\Models\User;
use App\Support\TestInstrument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TestController extends Controller
{
    public function show(Request $request, string $stage): View|RedirectResponse
    {
        $user = $request->user();
        $attempt = $user->testAttempt($stage);
        if ($attempt?->completed_at) {
            return redirect()->route('siswa.dashboard');
        }

        return view('tes.mulai', [
            'stage' => $stage,
            'attempt' => $attempt,
            'needsClass' => $user->prodi === null || $user->kelas === null,
            'open' => $attempt !== null || $this->band($user, $stage) !== null,
        ]);
    }

    /** Untuk akun lama dari Firebase, yang belum punya prodi dan kelas. */
    public function saveClass(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->prodi === null || $user->kelas === null, 403);
        $user->update($request->validate([
            'prodi' => ['required', Rule::in(array_keys(User::PRODI))],
            'kelas' => ['required', Rule::in(User::KELAS)],
        ]));

        return redirect()->route('beranda');
    }

    public function start(Request $request, string $stage): RedirectResponse
    {
        $user = $request->user();
        if (! $user->testAttempt($stage)) {
            $band = $this->band($user, $stage);
            if ($band === null) {
                return redirect()->route('tes.show', $stage);
            }
            // insertOrIgnore: klik ganda tidak boleh membuat atau mengacak ulang percobaan.
            TestAttempt::insertOrIgnore([
                'user_id' => $user->id, 'stage' => $stage, 'instrument_version' => TestInstrument::VERSION, 'band' => $band,
                'items' => json_encode(TestInstrument::shuffled($band)), 'answers' => '{}',
                'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return redirect()->route('tes.soal', [$stage, $user->testAttempt($stage)->firstUnanswered() ?? 1]);
    }

    public function question(Request $request, string $stage, int $number): View|RedirectResponse
    {
        $attempt = $request->user()->testAttempt($stage);
        if (! $attempt || $attempt->completed_at) {
            return redirect()->route('tes.show', $stage);
        }
        abort_unless(isset($attempt->items[$number - 1]), 404);
        $row = $attempt->items[$number - 1];

        return view('tes.soal', [
            'stage' => $stage, 'attempt' => $attempt, 'number' => $number, 'total' => count($attempt->items),
            'item' => TestInstrument::items()[$row['id']],
            'options' => collect([...$row['options'], TestInstrument::DONT_KNOW])
                ->mapWithKeys(fn ($id) => [$id => TestInstrument::optionText($row['id'], $id)]),
            'answer' => $attempt->answers[$row['id']] ?? null,
        ]);
    }

    public function answer(Request $request, string $stage, int $number): RedirectResponse
    {
        $next = DB::transaction(function () use ($request, $stage, $number) {
            $attempt = $request->user()->testAttempts()->where('stage', $stage)->lockForUpdate()->first();
            if (! $attempt || $attempt->completed_at) {
                return null;
            }
            abort_unless(isset($attempt->items[$number - 1]), 404);
            $row = $attempt->items[$number - 1];
            $data = $request->validate(
                ['jawaban' => ['required', Rule::in([...$row['options'], TestInstrument::DONT_KNOW])]],
                ['jawaban.required' => 'Pilih satu jawaban.'],
            );
            $attempt->answers = [...$attempt->answers, $row['id'] => $data['jawaban']];
            $attempt->save();

            return $number < count($attempt->items) ? route('tes.soal', [$stage, $number + 1]) : route('tes.periksa', $stage);
        });

        return redirect($next ?? route('tes.show', $stage));
    }

    public function review(Request $request, string $stage): View|RedirectResponse
    {
        $attempt = $request->user()->testAttempt($stage);
        if (! $attempt || $attempt->completed_at) {
            return redirect()->route('tes.show', $stage);
        }

        return view('tes.periksa', ['stage' => $stage, 'attempt' => $attempt]);
    }

    public function complete(Request $request, string $stage): RedirectResponse
    {
        $done = DB::transaction(function () use ($request, $stage) {
            $attempt = $request->user()->testAttempts()->where('stage', $stage)->lockForUpdate()->first();
            if (! $attempt || $attempt->firstUnanswered() !== null) {
                return false;
            }
            $attempt->completed_at ??= now();

            return $attempt->save();
        });
        if (! $done) {
            return redirect()->route('tes.periksa', $stage)->with('error', 'Masih ada soal yang belum dijawab.');
        }

        return redirect()->route('siswa.dashboard')->with('status', TestAttempt::TITLES[$stage].' selesai. Semua jawabanmu sudah tersimpan.');
    }

    /** Level soal untuk percobaan baru, atau null kalau tes belum dibuka untuk siswa ini. */
    private function band(User $user, string $stage): ?string
    {
        if ($stage === TestAttempt::PRE) {
            return $user->kelas === null ? null : ClassTest::for($user)?->band;
        }

        // Post-test selalu memakai butir yang sama dengan pre-test, walau level kelas diganti sesudahnya.
        return $user->pendingTest() === TestAttempt::POST ? $user->testAttempt(TestAttempt::PRE)->band : null;
    }
}
