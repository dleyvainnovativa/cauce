<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Mexican statutory holidays (Ley Federal del Trabajo art. 74), computed
 * for the current year and the next two. Office-wide (null calendar).
 * Dates are derived — not hard-coded — so they stay correct every year.
 * Add office-specific closures (e.g. 12 dic.) in Configuración.
 */
class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $start = now()->year;

        foreach (range($start, $start + 2) as $year) {
            foreach ($this->statutory($year) as [$date, $name]) {
                Holiday::firstOrCreate(
                    ['work_calendar_id' => null, 'date' => $date],
                    ['name' => $name],
                );
            }
        }
    }

    /** @return array<int, array{0:string,1:string}> */
    private function statutory(int $year): array
    {
        return [
            [Carbon::create($year, 1, 1)->toDateString(), 'Año Nuevo'],
            [Carbon::create($year, 2, 1)->nthOfMonth(1, Carbon::MONDAY)->toDateString(), 'Día de la Constitución'],
            [Carbon::create($year, 3, 1)->nthOfMonth(3, Carbon::MONDAY)->toDateString(), 'Natalicio de Benito Juárez'],
            [Carbon::create($year, 5, 1)->toDateString(), 'Día del Trabajo'],
            [Carbon::create($year, 9, 16)->toDateString(), 'Día de la Independencia'],
            [Carbon::create($year, 11, 1)->nthOfMonth(3, Carbon::MONDAY)->toDateString(), 'Día de la Revolución'],
            [Carbon::create($year, 12, 25)->toDateString(), 'Navidad'],
        ];
    }
}
