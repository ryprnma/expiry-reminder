<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every form and filter in the app is flat. Array values are treated as empty,
 * so they fail validation cleanly and never reach a view through old().
 */
class DropNestedInput
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->merge(array_map(fn () => null, array_filter($request->input(), is_array(...))));

        return $next($request);
    }
}
