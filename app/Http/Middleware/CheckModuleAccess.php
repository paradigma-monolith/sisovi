<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModuleAccess
{
    /**
     * Handle an incoming request and check if user has access to specified SISOVI feature(s).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Jika salah satu fitur diizinkan, lanjutkan
        foreach ($features as $feature) {
            if ($user->canAccess($feature)) {
                return $next($request);
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Akses ditolak. Anda belum memiliki izin hak akses untuk modul ini.',
            ], 403);
        }

        return redirect()->route('dashboard')->with('error', 'Akses ditolak. Akun Anda belum memiliki izin hak akses untuk membuka modul tersebut.');
    }
}
