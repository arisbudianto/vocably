<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['word', 'cefr_level', 'source', 'added_by'])]
class VocabWord extends Model
{
    public const LEVELS = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    public static function normalize(string $raw): string
    {
        return Str::lower(trim($raw));
    }

    public function meanings(): HasMany
    {
        return $this->hasMany(WordMeaning::class)->orderBy('position');
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class)->orderBy('name');
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = self::normalize($term ?? '');
        if ($term !== '') {
            $query->where('word', 'like', '%'.addcslashes($term, '%_\\').'%');
        }
    }

    /** Terjemahan makna utama. */
    public function shortTranslation(): ?string
    {
        return $this->meanings->first()?->translation;
    }
}
