<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\ClassTest;
use App\Models\TestAttempt;
use App\Models\User;
use App\Support\TestInstrument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassTestController extends Controller
{
    public function index(): View
    {
        $key = fn ($row) => $row->prodi.'|'.$row->kelas;

        return view('guru.tes', [
            'settings' => ClassTest::all()->keyBy($key),
            'students' => User::where('role', User::SISWA)->whereNotNull('kelas')
                ->selectRaw('prodi, kelas, count(*) as total')->groupBy('prodi', 'kelas')->get()->keyBy($key),
            'done' => TestAttempt::join('users', 'users.id', '=', 'test_attempts.user_id')->whereNotNull('completed_at')
                ->selectRaw("prodi, kelas, sum(stage = 'pre') as pre, sum(stage = 'post') as post")
                ->groupBy('prodi', 'kelas')->get()->keyBy($key),
        ]);
    }

    public function update(Request $request, string $prodi, string $kelas): RedirectResponse
    {
        abort_unless(isset(User::PRODI[$prodi]) && in_array($kelas, User::KELAS, true), 404);
        $data = $request->validate([
            'band' => ['nullable', Rule::in(TestInstrument::BANDS)],
            'post_open' => ['boolean'],
        ]);
        ClassTest::updateOrCreate(['prodi' => $prodi, 'kelas' => $kelas], [
            'band' => $data['band'] ?? null, 'post_open' => $request->boolean('post_open'),
        ]);

        return back()->with('status', "Pengaturan tes kelas {$kelas} {$prodi} disimpan.");
    }

    /** Satu baris per jawaban. Tidak ada skor, karena kunci jawaban hanya dipegang peneliti. */
    public function download(): StreamedResponse
    {
        // Nama diisi siswa sendiri. Tanpa ini, nama seperti "=1+1" dijalankan Excel sebagai rumus.
        $safe = fn (?string $value) => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'".$value : (string) $value;

        return response()->streamDownload(function () use ($safe) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['id_siswa', 'nama', 'email', 'prodi', 'kelas', 'tes', 'level', 'versi_soal', 'mulai', 'selesai',
                'urutan', 'kode_butir', 'kata', 'kode_jawaban', 'jawaban'], escape: '');
            foreach (TestAttempt::with('user')->orderBy('id')->lazyById() as $attempt) {
                $student = $attempt->user;
                foreach ($attempt->items as $index => $row) {
                    $answer = $attempt->answers[$row['id']] ?? null;
                    fputcsv($file, [$student->id, $safe($student->name), $safe($student->email), $student->prodi, $student->kelas,
                        $attempt->stage, $attempt->band, $attempt->instrument_version, $attempt->started_at, $attempt->completed_at,
                        $index + 1, $row['id'], TestInstrument::items()[$row['id']]['word'],
                        $answer, $answer ? TestInstrument::optionText($row['id'], $answer) : ''], escape: '');
                }
            }
            fclose($file);
        }, 'jawaban-tes-vocably-'.now()->format('Ymd-Hi').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }
}
