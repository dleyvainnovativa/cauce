<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Order matters: roles/permissions and departments before users.
        $this->call([
            RoleSeeder::class,
            DepartmentSeeder::class,
            UserSeeder::class,
            CalendarSeeder::class,
            HolidaySeeder::class,
            WorkflowTemplateSeeder::class,
            NotificationRuleSeeder::class,
            EscalationRuleSeeder::class,
        ]);
    }
}
