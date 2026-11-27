<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OwnerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Access::owner(), 403, 'Hanya pemilik bengkel yang dapat melakukan aksi ini.');

        return $next($request);
    }
}
