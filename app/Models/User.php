<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

// role sengaja tidak fillable: hanya diisi saat pendaftaran.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const SISWA = 'siswa';

    public const GURU = 'guru';

    protected $attributes = ['role' => self::SISWA];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isTeacher(): bool
    {
        return $this->role === self::GURU;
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
