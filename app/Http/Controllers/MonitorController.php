<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Api\MonitorDataController;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/**
 * Television monitor dashboard (spec §5.11).
 *
 * Renders the full-screen board for first paint; thereafter the page
 * refreshes itself from /monitor/datos. Theme defaults to "light" to
 * match the approved mockup; pass ?tema=oscuro for the spec's dark
 * variant.
 *
 * Authorization: this route must sit behind the restricted, read-only
 * "monitor" ability (see routes/web.php) so a Monitor-role display
 * account can reach it without exposing confidential data.
 */
class MonitorController extends Controller
{
    public function __construct(private readonly MonitorDataController $data)
    {
    }

    public function index(): View
    {
        $meses = ['ene.','feb.','mar.','abr.','may.','jun.','jul.','ago.','sep.','oct.','nov.','dic.'];
        $dias  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
        $now   = now();

        return view('monitor.index', array_merge($this->data->build(), [
            // Office default; ?tema=oscuro overrides, and the per-screen
            // toggle persists in that display's localStorage.
            'tema'          => Setting::get('monitor_theme', 'light'),
            'pollInterval'  => (int) Setting::get('monitor_poll_seconds', 45),
            'pageSize'      => (int) Setting::get('monitor_page_size', 4),
            'rotateSeconds' => (int) Setting::get('monitor_rotate_seconds', 10),
            'fechaCorta'    => sprintf('%s, %d %s %d', $dias[$now->dayOfWeek], $now->day, $meses[$now->month - 1], $now->year),
        ]));
    }
}
