<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasRole(...$roles)) {
            if ($user instanceof User) {
                DB::table('audit_logs')->insert([
                    'user_id' => $user->getKey(),
                    'action' => 'access_denied',
                    'entity' => $request->route()?->getName() ?? 'web',
                    'created_at' => now(),
                ]);
            }

            abort(403, 'Peran akun ini tidak memiliki akses ke halaman tersebut.');
        }

        return $next($request);
    }
}
