<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ShopInstall extends Command
{
    protected $signature = 'shop:install';

    protected $description = 'Prepares the shop: key, database tables and first products. Safe to run again.';

    public function handle(): int
    {
        if (! is_file(base_path('.env'))) {
            copy(base_path('.env.example'), base_path('.env'));
            $this->components->info('.env created.');
        }
        if (! config('app.key')) {
            $this->call('key:generate', ['--force' => true]);
        }
        if (config('database.default') === 'sqlite' && config('database.connections.sqlite.database') !== ':memory:' && ! is_file(config('database.connections.sqlite.database'))) {
            touch(config('database.connections.sqlite.database'));
        }

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $this->components->error('The database could not be opened: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->call('migrate', ['--force' => true]);
        if (Schema::hasTable('settings') && Setting::count() === 0) {
            $this->components->task('Adding products, categories, pages and settings', fn () => $this->callSilent('db:seed', ['--force' => true]) === 0);
        } else {
            $this->components->info('The shop already has data, so nothing was added.');
        }

        require_once base_path('bootstrap/first-run.php');
        @file_put_contents(storage_path('framework/installed'), \ShopFirstRun::version(base_path()));

        return self::SUCCESS;
    }
}
