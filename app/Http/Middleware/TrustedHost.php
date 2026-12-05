<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse requests that claim to be for a host name we do not serve.
 *
 * Laravel builds every link from the "Host" header of the request. Without
 * this check, somebody could send a request with "Host: evil.example" and
 * the links in the notifications created by that request (for example
 * "open the booking", sent to the other person) would point to their site.
 *
 * Allowed: the host of APP_URL, localhost, and the names in TRUSTED_HOSTS
 * (for example the laptop's address in the Wi-Fi when showing the app on a phone).
 */
class TrustedHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getHost(), config('app.trusted_hosts'), true)) {
            // Plain text on purpose: an HTML page would again contain links built from the forged name.
            return response("Unknown host name. If this is your own server, add the name to TRUSTED_HOSTS in .env.\n", 400, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        return $next($request);
    }
}
