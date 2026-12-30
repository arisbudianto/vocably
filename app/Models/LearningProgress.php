<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'vocab_word_id', 'mastery_status', 'last_session_id', 'first_learned_at'])]
class LearningProgress extends Model
{
    public const MASTERED = 'mastered';

    public const DIFFICULT = 'difficult';

    protected $table = 'learning_progress';

    protected function casts(): array
    {
        return ['first_learned_at' => 'datetime'];
    }

    public function word(): BelongsTo
    {
        return $this->belongsTo(VocabWord::class, 'vocab_word_id');
    }
}
