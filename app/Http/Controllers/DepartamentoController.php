<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Contracts\View\View;

/** Departamentos — read-only listing (spec §5.2). Gated on can:gestionar-departamentos. */
class DepartamentoController extends Controller
{
    public function index(): View
    {
        $departments = Department::withCount('members')->with('supervisor')->orderBy('name')->get();

        return view('departamentos.index', compact('departments'));
    }
}
