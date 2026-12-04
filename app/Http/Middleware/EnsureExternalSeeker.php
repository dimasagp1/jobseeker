<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExternalSeeker
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isInternalEmployee()) {
            return redirect()->route('seeker.assessments.index')
                ->with('error', 'Menu lowongan dan lamaran hanya tersedia untuk pelamar eksternal. Silakan gunakan Pusat Psikotes.');
        }

        return $next($request);
    }
}

