<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Siswa belajar setelah pre-test selesai, dan mengerjakan post-test begitu guru membukanya. */
class EnsureTestsDone
{
    public function handle(Request $request, Closure $next): Response
    {
        $stage = $request->user()->pendingTest();
        if ($stage === null) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ada tes yang harus dikerjakan dulu. Muat ulang halaman ini.'], 409);
        }

        return redirect()->route('tes.show', $stage);
    }
}
