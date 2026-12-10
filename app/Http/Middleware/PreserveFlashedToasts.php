<?php

namespace App\Http\Middleware;

use App\Support\Toast;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreserveFlashedToasts
{
    /**
     * Preserve flashed toast notifications across intermediate redirects until a page renders them.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isRedirection() && $request->hasSession()) {
            $keysToKeep = array_values(array_filter(
                [Toast::SESSION_KEY, 'toast'],
                fn (string $key): bool => $request->session()->has($key),
            ));

            if ($keysToKeep !== []) {
                $request->session()->keep($keysToKeep);
            }
        }

        return $response;
    }
}
