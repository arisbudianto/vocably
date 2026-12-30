<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Guru\TargetWordController;
use App\Http\Controllers\Guru\VocabularyController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\WordController;
use App\Models\VocabWord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('masuk', 'auth.masuk')->name('login');
    Route::post('masuk', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::view('daftar', 'auth.daftar')->name('daftar');
    Route::post('daftar', [AuthController::class, 'register'])->middleware('throttle:daftar');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn (Request $request) => redirect()->route($request->user()->isTeacher() ? 'guru.target' : 'siswa.dashboard'))->name('beranda');
    Route::post('keluar', [AuthController::class, 'logout'])->name('keluar');
    Route::view('password', 'auth.password')->name('password');
    Route::post('password', [AuthController::class, 'updatePassword'])->middleware('throttle:10,1');
    Route::get('kata/{word}', [WordController::class, 'show'])->name('kata.show');

    Route::middleware('role:siswa')->group(function () {
        Route::get('belajar', [StudentController::class, 'dashboard'])->name('siswa.dashboard');
        Route::get('target', [StudentController::class, 'targets'])->name('siswa.target');
        Route::get('level/{level}', [StudentController::class, 'browse'])->whereIn('level', VocabWord::LEVELS)->name('siswa.jelajah');
        Route::get('keranjang', [CartController::class, 'show'])->name('keranjang');
        Route::post('keranjang/{word}', [CartController::class, 'toggle'])->name('keranjang.toggle');
        Route::post('kata/{word}/makna/{meaning}/terjemahan', [WordController::class, 'translate'])->middleware('throttle:ai')->name('kata.terjemahan');

        Route::get('riwayat', [StudentController::class, 'history'])->name('riwayat');
        Route::get('riwayat/sesi/{session}', [StudentController::class, 'sessionDetail'])->name('riwayat.sesi');

        Route::post('belajar', [LearningController::class, 'start'])->name('belajar.mulai');
        Route::get('belajar/{session}', [LearningController::class, 'show'])->name('belajar.show');
        Route::post('belajar/{session}/cerita', [LearningController::class, 'story'])->middleware('throttle:ai')->name('belajar.cerita');
        Route::post('belajar/{session}/kunci', [LearningController::class, 'lockStory'])->name('belajar.kunci');
        Route::post('belajar/{session}/cloze', [LearningController::class, 'cloze'])->name('belajar.cloze');
        Route::post('belajar/{session}/giliran', [LearningController::class, 'turn'])->middleware('throttle:ai')->name('belajar.giliran');
        Route::post('belajar/{session}/saran', [LearningController::class, 'suggest'])->middleware('throttle:ai')->name('belajar.saran');
        Route::post('belajar/{session}/selesai', [LearningController::class, 'complete'])->name('belajar.selesai');
    });

    Route::middleware('role:guru')->prefix('guru')->name('guru.')->group(function () {
        Route::get('target', [TargetWordController::class, 'index'])->name('target');
        Route::get('target/baru', [TargetWordController::class, 'create'])->name('target.baru');
        Route::get('target/cari', [TargetWordController::class, 'search'])->name('target.cari');
        Route::post('target', [TargetWordController::class, 'store'])->name('target.simpan');
        Route::post('target/{set}/hentikan', [TargetWordController::class, 'stop'])->name('target.hentikan');

        Route::get('kosakata', [VocabularyController::class, 'index'])->name('kosakata');
        Route::get('kosakata/baru', [VocabularyController::class, 'create'])->name('kosakata.baru');
        Route::post('kosakata', [VocabularyController::class, 'store'])->middleware('throttle:ai')->name('kosakata.simpan');
        Route::get('kosakata/{word}', [VocabularyController::class, 'edit'])->name('kosakata.edit');
        Route::put('kosakata/{word}/topik', [VocabularyController::class, 'updateTopics'])->name('kosakata.topik');
        Route::post('kosakata/{word}/makna', [VocabularyController::class, 'addMeaning'])->middleware('throttle:ai')->name('kosakata.makna');
    });
});
