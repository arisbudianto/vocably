<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['position', 'pos', 'translation'])]
class WordMeaning extends Model
{
    public const POS = ['noun', 'verb', 'adjective', 'adverb', 'pronoun', 'preposition', 'determiner',
        'number', 'conjunction', 'exclamation', 'modal', 'auxiliary', 'article'];
}
