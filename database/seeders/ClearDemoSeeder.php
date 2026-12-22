<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Removes what the DemoSeeder added. Run: php artisan db:seed --class=ClearDemoSeeder */
class ClearDemoSeeder extends Seeder
{
    public function run(): void
    {
        DemoSeeder::clear();

        $this->command->info('The demo customers, their orders and reviews were removed.');
    }
}
