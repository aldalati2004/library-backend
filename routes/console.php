<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('library:initialize', function (): int {
    if (app()->isProduction() || app()->configurationIsCached()) {
        $this->error('Use an uncached, non-production environment for library setup.');

        return 1;
    }

    if (blank(config('app.key'))) {
        $this->call('key:generate');
    }

    // Fail before migration if the configured key is still missing or invalid.
    app('encrypter');

    $sqlite = database_path('database.sqlite');
    if (config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === $sqlite
        && ! config('database.connections.sqlite.url') && ! file_exists($sqlite)) {
        touch($sqlite);
    }

    return $this->call('migrate', ['--seed' => true, '--seeder' => RolePermissionSeeder::class]);
})->purpose('Initialize a local library database and its roles');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
