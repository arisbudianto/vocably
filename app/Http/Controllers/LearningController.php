<?php

namespace App\Http\Controllers;

use App\Models\LearningProgress;
use App\Models\LearningSession;
use App\Services\AiException;
use App\Services\LearningFlow;
use App\Support\CowriteValidator;
use App\Support\StoryMarkers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LearningController extends Controller
{
    public function __construct(private LearningFlow $flow) {}

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sumber' => ['required', Rule::in([LearningSession::FROM_CART, LearningSession::FROM_TEACHER, LearningSession::FROM_DIFFICULT])],
            'kata' => ['array'],
            'kata.*' => ['integer'],
        ]);

        // Daftar kata selalu disusun server. Pilihan dari Riwayat disaring ke yang masih difficult.
        $wordIds = match ($data['sumber']) {
            LearningSession::FROM_CART => CartController::ids($request),
            LearningSession::FROM_TEACHER => StudentController::todaysWords()->pluck('id'),
            LearningSession::FROM_DIFFICULT => $request->user()->progress()->where('mastery_status', LearningProgress::DIFFICULT)
                ->whereIn('vocab_word_id', $data['kata'] ?? [])->pluck('vocab_word_id'),
        };
        if ($wordIds->isEmpty()) {
            return back()->with('error', 'Belum ada kata yang dipilih.');
        }

        return redirect()->route('belajar.show', $this->flow->start($request->user(), $wordIds, $data['sumber']));
    }

    public function show(Request $request, LearningSession $session): View
    {
        $this->authorizeSession($request, $session);

        return match ($session->current_phase) {
            LearningSession::MEMBACA => view('belajar.cerita', ['session' => $session]),
            LearningSession::CLOZE => view('belajar.cloze', ['session' => $session, 'segments' => StoryMarkers::parse($session->story_content)]),
            LearningSession::COWRITE => view('belajar.cowrite', ['session' => $session]),
            default => view('belajar.selesai', ['session' => $session, 'progress' => $request->user()->progress()
                ->whereIn('vocab_word_id', $session->words->pluck('id'))->pluck('mastery_status', 'vocab_word_id')]),
        };
    }

    public function story(Request $request, LearningSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);
        $title = $request->validate(['judul' => ['required', 'string', 'max:200']])['judul'];

        return $this->exclusively($session, function () use ($request, $session, $title) {
            if ($session->current_phase !== LearningSession::MEMBACA) {
                return $this->backToSession($session);
            }
            $isFirst = $session->story_content === null;
            try {
                $this->flow->writeStory($session, $title);
            } catch (AiException $e) {
                report($e);

                return $this->backToSession($session)->withInput()->with('error', 'Gagal membuat cerita. Coba lagi.');
            }
            // Keranjang baru dikosongkan setelah cerita pertama berhasil dibuat.
            if ($isFirst && $session->source_type === LearningSession::FROM_CART) {
                CartController::clear($request);
            }

            return $this->backToSession($session);
        });
    }

    public function lockStory(Request $request, LearningSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);

        return $this->exclusively($session, function () use ($session) {
            if ($session->current_phase === LearningSession::MEMBACA && $session->story_content !== null) {
                $this->flow->lockStory($session);
            }

            return $this->backToSession($session);
        });
    }

    public function cloze(Request $request, LearningSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);
        $data = $request->validate(['jawaban' => ['required', 'array'], 'jawaban.*' => ['required', 'string', 'max:100']],
            ['jawaban.*.required' => 'Isi semua bagian yang kosong dulu.']);

        return $this->exclusively($session, function () use ($request, $session, $data) {
            if ($session->current_phase === LearningSession::CLOZE) {
                $wasChecked = $session->cloze_result !== null;
                $answers = $data['jawaban'];
                ksort($answers);
                $this->flow->checkCloze($session, $answers);
                if ($wasChecked && $request->boolean('lanjut')) {
                    $this->flow->finishCloze($session);
                }
            }

            return $this->backToSession($session);
        });
    }

    public function turn(Request $request, LearningSession $session): JsonResponse
    {
        $this->authorizeSession($request, $session);
        $text = trim($request->validate(['teks' => ['required', 'string', 'max:500']])['teks']);

        return $this->chatAction($session, function () use ($session, $text) {
            if (CowriteValidator::shouldReject($text, $session->targetWords())) {
                return response()->json(['message' => 'Tulis kalimat lengkap dalam bahasa Inggris yang menggunakan kata target, bukan hanya kata lepas.'], 422);
            }
            try {
                $this->flow->takeTurn($session, $text);
            } catch (AiException $e) {
                report($e);

                return response()->json(['message' => 'Gagal mengirim giliran. Coba lagi.'], 502);
            }

            return null;
        });
    }

    public function suggest(Request $request, LearningSession $session): JsonResponse
    {
        $this->authorizeSession($request, $session);

        return $this->chatAction($session, function () use ($session) {
            try {
                $this->flow->suggest($session);
            } catch (AiException $e) {
                report($e);

                return response()->json(['message' => 'Gagal mengambil saran menulis. Coba lagi.'], 502);
            }

            return null;
        });
    }

    public function complete(Request $request, LearningSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);

        return $this->exclusively($session, function () use ($session) {
            if ($session->current_phase === LearningSession::COWRITE && $session->allWordsUsed()) {
                $this->flow->complete($session);
            }

            return $this->backToSession($session);
        });
    }

    private function authorizeSession(Request $request, LearningSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 404);
    }

    private function backToSession(LearningSession $session): RedirectResponse
    {
        return redirect()->route('belajar.show', $session);
    }

    /** Ketukan ganda atau dua tab tidak boleh memproses sesi yang sama bersamaan. */
    private function exclusively(LearningSession $session, callable $action): mixed
    {
        $lock = Cache::lock("belajar:{$session->id}", 300);
        if (! $lock->get()) {
            return request()->expectsJson()
                ? response()->json(['message' => 'Permintaan sebelumnya masih diproses. Tunggu sebentar.'], 409)
                : $this->backToSession($session)->with('error', 'Permintaan sebelumnya masih diproses. Tunggu sebentar.');
        }
        try {
            $session->refresh();

            return $action();
        } finally {
            $lock->release();
        }
    }

    /** @param  callable(): ?JsonResponse  $action respons error, atau null bila berhasil */
    private function chatAction(LearningSession $session, callable $action): JsonResponse
    {
        return $this->exclusively($session, function () use ($session, $action) {
            $error = $session->current_phase === LearningSession::COWRITE && ! $session->allWordsUsed() ? $action() : null;

            return $error ?? response()->json(['html' => view('belajar._chat', ['session' => $session])->render()]);
        });
    }
}
