<?php

namespace App\Http\Middleware;

use App\Enums\AppRole;
use App\Support\ActiveRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lapis pertama hak akses per area (/mahasiswa, /dosen, /lab, /admin).
 * Bila pengguna punya peran itu, peran aktifnya ikut berpindah ke area yang dibuka.
 */
class EnsureAppRole
{
    public function __construct(private ActiveRole $activeRole) {}

    public function handle(Request $request, Closure $next, string $role): Response
    {
        $role = AppRole::from($role);
        $user = $request->user();

        abort_if($user === null || ! $user->hasRole($role->value), 403, 'Halaman ini khusus untuk '.$role->label().'.');

        if ($this->activeRole->for($user) !== $role) {
            $this->activeRole->switch($user, $role);
        }

        return $next($request);
    }
}
