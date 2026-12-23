<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // The database is shared with the quiz and grading projects, so
        // migrate:fresh, migrate:reset and db:wipe are blocked on it.
        DB::prohibitDestructiveCommands(config('database.default') !== 'sqlite');
    }
}
