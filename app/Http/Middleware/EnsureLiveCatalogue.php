<?php

namespace App\Http\Middleware;

use App\Support\LiveCatalogue;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLiveCatalogue
{
    public function __construct(private LiveCatalogue $catalogue) {}

    /**
     * Restore the live publisher list before public pages read it.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->runningUnitTests() && ! config('marketplace.demo')) {
            $this->catalogue->ensure();
        }

        return $next($request);
    }
}
