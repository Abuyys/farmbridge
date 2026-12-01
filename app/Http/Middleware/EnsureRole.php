<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Batasi akses route hanya untuk role yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        if (!in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk role Anda.'], 403);
            }

            return redirect()->route('farmbridge.index')
                ->with('error', 'Akses ditolak: fitur tersebut tidak tersedia untuk role ' . ucfirst($user->role) . '.');
        }

        return $next($request);
    }
}
