<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Dibatasi per akun, bukan per IP: satu sekolah biasanya berbagi satu IP.
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(config('services.ai.per_minute'))
            ->by($request->user()->id)
            ->response(fn () => $request->expectsJson()
                ? response()->json(['message' => 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.'], 429)
                : back()->withInput()->with('error', 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.')));

        $tooMany = fn () => back()->withInput($this->app['request']->except('password'))
            ->with('error', 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.');
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip())->response($tooMany),
            Limit::perMinute(100)->by($request->ip())->response($tooMany),
        ]);
        // Kode guru tidak boleh bisa ditebak berulang kali; pendaftaran siswa sekelas tetap lewat.
        RateLimiter::for('daftar', fn (Request $request) => $request->boolean('sebagai_guru')
            ? Limit::perHour(10)->by('guru|'.$request->ip())->response($tooMany)
            : Limit::perMinute(60)->by('siswa|'.$request->ip())->response($tooMany));
    }
}
