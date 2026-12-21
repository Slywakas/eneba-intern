<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Laravel finds migrations with glob(), which returns nothing when the project path
        // contains square brackets. Registering the files one by one works in any folder.
        foreach (File::files(database_path('migrations')) as $migration) {
            $this->loadMigrationsFrom($migration->getPathname());
        }
    }
}
