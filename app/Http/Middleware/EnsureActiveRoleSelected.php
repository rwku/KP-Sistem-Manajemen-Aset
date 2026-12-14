<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveRoleSelected
{
    /**
     * Memastikan pengguna rangkap jabatan telah memilih peran & satker aktif
     * sebelum mengakses dashboard maupun resource/laporan terlindungi.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($request->routeIs('filament.admin.auth.select-role', 'filament.admin.auth.logout')) {
            return $next($request);
        }

        $assignments = $user->availableRoleAssignments();

        if (session()->has(User::ACTIVE_ROLE_SESSION_KEY)) {
            $selectedId = (int) session(User::ACTIVE_ROLE_SESSION_KEY);
            if (! $assignments->contains('id', $selectedId)) {
                session()->forget(User::ACTIVE_ROLE_SESSION_KEY);

                if ($assignments->count() > 1) {
                    session([User::ROLE_SELECTION_PENDING_SESSION_KEY => true]);
                } elseif ($assignments->count() === 1) {
                    $user->setActiveRoleAssignment($assignments->first());
                }
            }
        }

        if (session(User::ROLE_SELECTION_PENDING_SESSION_KEY) === true && $assignments->count() > 1) {
            return redirect()->route('filament.admin.auth.select-role');
        }

        return $next($request);
    }
}
