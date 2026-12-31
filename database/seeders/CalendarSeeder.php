<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\WorkCalendar;
use Illuminate\Database\Seeder;

/**
 * Default office calendar: Mon–Fri, 09:00–14:00 and 15:00–18:00
 * (1h lunch), America/Mexico_City. Adjust in Configuración later.
 */
class CalendarSeeder extends Seeder
{
    public function run(): void
    {
        $calendar = WorkCalendar::firstOrCreate(
            ['is_default' => true],
            ['name' => 'Horario general', 'timezone' => 'America/Mexico_City', 'active' => true],
        );

        if ($calendar->workingHours()->exists()) {
            return;
        }

        $periods = [['09:00:00', '14:00:00'], ['15:00:00', '18:00:00']];
        foreach (range(1, 5) as $weekday) { // Mon..Fri
            foreach ($periods as [$open, $close]) {
                $calendar->workingHours()->create([
                    'weekday' => $weekday,
                    'open_time' => $open,
                    'close_time' => $close,
                ]);
            }
        }
    }
}
