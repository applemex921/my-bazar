<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Takes the place of Laravel's own "serve", so both ways of starting the shop do the same. */
class Serve extends Command
{
    protected $signature = 'serve {--port= : The first port to try} {--host= : Not used, the shop opens on this computer only}';

    protected $description = 'Opens the shop in the browser';

    public function handle(): int
    {
        $command = [PHP_BINARY, base_path('tools/start.php')];
        if ($port = (int) $this->option('port')) {
            $command[] = "--port={$port}";
        }
        $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, base_path());

        return $process ? proc_close($process) : self::FAILURE;
    }
}
