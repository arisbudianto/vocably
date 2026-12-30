<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestAttempt extends Model
{
    public const PRE = 'pre';

    public const POST = 'post';

    public const TITLES = [self::PRE => 'Pre-Test', self::POST => 'Post-Test'];

    protected function casts(): array
    {
        return ['items' => 'array', 'answers' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nomor soal pertama yang belum dijawab, atau null kalau semua sudah dijawab. */
    public function firstUnanswered(): ?int
    {
        foreach ($this->items as $index => $item) {
            if (! isset($this->answers[$item['id']])) {
                return $index + 1;
            }
        }

        return null;
    }
}
