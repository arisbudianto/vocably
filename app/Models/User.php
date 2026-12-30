<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

// role sengaja tidak fillable: hanya diisi saat pendaftaran.
#[Fillable(['name', 'email', 'password', 'prodi', 'kelas'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const SISWA = 'siswa';

    public const GURU = 'guru';

    /** Prodi di SMK N 1 Sukoharjo. Kuncinya disimpan di database, jadi jangan diganti. */
    public const PRODI = [
        'AKL' => 'AKL: Akuntansi dan Keuangan Lembaga',
        'MPLB' => 'MPLB: Manajemen Perkantoran dan Layanan Bisnis',
        'PM' => 'PM: Pemasaran',
        'TJKT' => 'TJKT: Teknik Jaringan Komputer dan Telekomunikasi',
    ];

    public const KELAS = ['X', 'XI', 'XII'];

    protected $attributes = ['role' => self::SISWA, 'prodi' => null, 'kelas' => null];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isTeacher(): bool
    {
        return $this->role === self::GURU;
    }

    public function testAttempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function testAttempt(string $stage): ?TestAttempt
    {
        return $this->testAttempts()->where('stage', $stage)->first();
    }

    /** Tes yang harus dikerjakan siswa sebelum boleh membuka halaman lain. */
    public function pendingTest(): ?string
    {
        if ($this->isTeacher()) {
            return null;
        }
        $attempts = $this->testAttempts()->get(['id', 'stage', 'completed_at'])->keyBy('stage');
        if (! $attempts->get(TestAttempt::PRE)?->completed_at) {
            return TestAttempt::PRE;
        }
        $post = $attempts->get(TestAttempt::POST);
        if ($post) {
            return $post->completed_at ? null : TestAttempt::POST;
        }

        return ClassTest::for($this)?->post_open ? TestAttempt::POST : null;
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LearningProgress::class);
    }

    public function learningSessions(): HasMany
    {
        return $this->hasMany(LearningSession::class);
    }

    public function targetWordSets(): HasMany
    {
        return $this->hasMany(TargetWordSet::class, 'teacher_id');
    }
}
