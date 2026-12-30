<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['prodi', 'kelas', 'band', 'post_open'])]
class ClassTest extends Model
{
    protected function casts(): array
    {
        return ['post_open' => 'boolean'];
    }

    public static function for(User $user): ?self
    {
        return self::where('prodi', $user->prodi)->where('kelas', $user->kelas)->first();
    }
}
