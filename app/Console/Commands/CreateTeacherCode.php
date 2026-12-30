<?php

namespace App\Console\Commands;

use App\Models\TeacherAccessCode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('vocably:kode-guru {--nonaktifkan= : Kode yang mau dimatikan}')]
#[Description('Membuat kode akses untuk pendaftaran guru, atau mematikan kode lama')]
class CreateTeacherCode extends Command
{
    public function handle(): int
    {
        if ($code = $this->option('nonaktifkan')) {
            $found = TeacherAccessCode::where('code', $code)->update(['active' => false]);
            $found ? $this->info('Kode dimatikan.') : $this->error('Kode tidak ditemukan.');

            return $found ? self::SUCCESS : self::FAILURE;
        }
        $this->info('Kode guru: '.TeacherAccessCode::create(['code' => Str::password(8, symbols: false), 'active' => true])->code);

        return self::SUCCESS;
    }
}
