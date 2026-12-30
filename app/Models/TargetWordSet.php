<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['cefr_level', 'start_at', 'end_at'])]
class TargetWordSet extends Model
{
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function words(): BelongsToMany
    {
        return $this->belongsToMany(VocabWord::class)->withPivot('position')->orderByPivot('position');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('start_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()));
    }

    public function status(): string
    {
        return match (true) {
            $this->start_at->isFuture() => 'Mendatang',
            $this->end_at?->isPast() ?? false => 'Selesai',
            default => 'Aktif',
        };
    }
}
