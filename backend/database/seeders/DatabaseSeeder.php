<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Safe to run again: existing rows are kept. Demo data is a separate seeder. */
    public function run(): void
    {
        $this->call([SchoolSetupSeeder::class, StaffSeeder::class]);
    }
}
