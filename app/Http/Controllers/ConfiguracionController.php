<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\Setting;
use App\Models\WorkCalendar;
use Illuminate\Contracts\View\View;

/** Configuración — read-only view of calendar + key settings (spec §5.6). Gated on can:gestionar-configuracion. */
class ConfiguracionController extends Controller
{
    public function index(): View
    {
        $calendar = WorkCalendar::default()?->load('workingHours');
        $holidays = Holiday::orderBy('date')->whereDate('date', '>=', now()->startOfYear())->get();

        $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

        return view('configuracion.index', [
            'calendar' => $calendar,
            'holidays' => $holidays,
            'dias' => $dias,
            'warningPct' => Setting::get('warning_threshold_pct', 75),
            'monitorTheme' => Setting::get('monitor_theme', 'light'),
        ]);
    }
}
