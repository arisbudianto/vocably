<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'created_by'])]
class Topic extends Model
{
    public function words(): BelongsToMany
    {
        return $this->belongsToMany(VocabWord::class);
    }
}
