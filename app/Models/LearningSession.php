<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['source_type', 'current_phase', 'story_title', 'story_content', 'story_translation', 'cloze_options',
    'cloze_answers', 'cloze_result', 'transcript', 'words_used', 'independent_words', 'missed_turns',
    'suggestion_used', 'pending_suggestion', 'completed_at'])]
class LearningSession extends Model
{
    public const MEMBACA = 'membaca';

    public const CLOZE = 'clozeTest';

    public const COWRITE = 'coWrite';

    public const SELESAI = 'selesai';

    public const FROM_CART = 'keranjangPelajari';

    public const FROM_TEACHER = 'targetGuru';

    public const FROM_DIFFICULT = 'pelajariUlangDifficult';

    protected $attributes = ['current_phase' => self::MEMBACA, 'missed_turns' => 0, 'suggestion_used' => false];

    protected function casts(): array
    {
        return [
            'cloze_options' => 'array', 'cloze_answers' => 'array', 'cloze_result' => 'array',
            'transcript' => 'array', 'words_used' => 'array', 'independent_words' => 'array',
            'suggestion_used' => 'boolean', 'completed_at' => 'datetime',
        ];
    }

    public function words(): BelongsToMany
    {
        return $this->belongsToMany(VocabWord::class)->withPivot('position')->orderByPivot('position');
    }

    /** @return list<string> */
    public function targetWords(): array
    {
        return $this->words->pluck('word')->all();
    }

    /** @return list<string> */
    public function remainingWords(): array
    {
        return array_values(array_diff($this->targetWords(), $this->words_used ?? []));
    }

    public function allWordsUsed(): bool
    {
        return $this->remainingWords() === [];
    }
}
