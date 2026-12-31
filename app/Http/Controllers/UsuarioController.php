<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;

/** Usuarios y permisos — read-only listing (spec §4). Gated on can:gestionar-usuarios. */
class UsuarioController extends Controller
{
    public function index(): View
    {
        $users = User::with(['roles', 'primaryDepartment'])->orderBy('name')->get();

        return view('usuarios.index', compact('users'));
    }
}
