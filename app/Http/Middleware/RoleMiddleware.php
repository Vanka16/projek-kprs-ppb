<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Membatasi rute berdasarkan peran. Pemakaian: RoleMiddleware::class.':mahasiswa,dosen_wali' */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, $roles, true), 403, 'Peran Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
