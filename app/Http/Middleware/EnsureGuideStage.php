<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A guide can only use the guide area (profile, tours, calendar…) once the
 * verification call is booked. Before that, every guide page leads to the
 * verification steps.
 */
class EnsureGuideStage
{
    public function handle(Request $request, Closure $next): Response
    {
        $status = $request->user()?->load('verification')->verification?->status;   // always fresh: the status decides what a guide may open

        if ($status === null || ! $status->canPrepare()) {
            return redirect()->route('guide.verification.show');
        }

        return $next($request);
    }
}
