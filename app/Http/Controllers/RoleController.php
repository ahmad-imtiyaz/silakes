<?php

namespace App\Http\Controllers;

use App\Enums\AppRole;
use App\Support\ActiveRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleController
{
    public function __construct(private ActiveRole $activeRole) {}

    /**
     * /dashboard → beranda sesuai peran aktif.
     */
    public function home(Request $request): RedirectResponse
    {
        $role = $this->activeRole->for($request->user());

        abort_if($role === null, 403, 'Akun Anda belum diberi peran. Hubungi Kepala Lab.');

        return redirect()->route($role->homeRoute());
    }

    /**
     * Pemilih "Masuk sebagai".
     */
    public function switch(Request $request, string $role): RedirectResponse
    {
        $appRole = AppRole::tryFrom($role) ?? abort(404);
        $this->activeRole->switch($request->user(), $appRole);

        return redirect()->route($appRole->homeRoute());
    }
}
