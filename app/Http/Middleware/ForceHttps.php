<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cookie login hanya dikirim lewat HTTPS, jadi halaman HTTP tidak akan pernah bisa dipakai masuk. */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('session.secure') && ! $request->secure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
