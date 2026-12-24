<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command("inspire", function () {
    $this->comment(Inspiring::quote());
})->purpose("Display an inspiring quote");

Artisan::command("key:clear {envPath=.env}", function ($envPath) {
    $envPath = base_path($envPath);

    if (file_exists($envPath)) {
        $envContent = file_get_contents($envPath);
        $envContent = preg_replace('/^APP_KEY=.*$/m', "APP_KEY=", $envContent);
        file_put_contents($envPath, $envContent);
        $this->comment("APP_KEY cleared from {$envPath}");
    } else {
        $this->error("File not found: {$envPath}");
    }
})->purpose("Clear the APP_KEY from a given env file");

// Keep scheduled LDAP checks from piling up if a directory is slow or unavailable.
Schedule::command("tomapp:check-connection")->everyFiveMinutes()->withoutOverlapping()->runInBackground();

// Room imports are less time-sensitive than health checks, so reconcile them hourly.
Schedule::command("tomapp:import-ldap-rooms")->hourly()->withoutOverlapping()->runInBackground();
