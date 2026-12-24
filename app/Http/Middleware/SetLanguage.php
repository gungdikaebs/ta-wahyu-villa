<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->session()->get('language') === 'en' ? 'en' : 'id');

        return $next($request);
    }
}
