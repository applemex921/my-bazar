<?php

/**
 * Lets the shop prepare itself when its files arrive on a hosting through GitHub or File Manager:
 * no terminal, no .env and no database are needed. After an update it adds the new database tables.
 * Runs before Laravel, so it uses plain PHP.
 */
class ShopFirstRun
{
    /** Changes when an update brings new migrations. */
    public static function version(string $root): string
    {
        return md5(implode('|', array_diff(scandir($root.'/database/migrations') ?: [], ['.', '..'])));
    }

    public static function check(string $root): void
    {
        $stamp = $root.'/storage/framework/installed';
        if (is_file($root.'/.env') && @file_get_contents($stamp) === self::version($root)) {
            return;
        }
        if (! is_file($root.'/vendor/autoload.php')) {
            self::stop('The vendor folder is missing.', 'Upload the whole project again, with the vendor folder.');
        }
        foreach (['storage/framework', 'storage/logs', 'bootstrap/cache', 'database'] as $folder) {
            if (! is_dir($root.'/'.$folder) && ! @mkdir($root.'/'.$folder, 0775, true) || ! is_writable($root.'/'.$folder)) {
                self::stop("The shop cannot write in {$folder}.", 'In the File Manager of your hosting, give this folder the permission 755 or 775.');
            }
        }

        // Two visitors at the same moment: the second one waits here.
        $lock = fopen($root.'/storage/framework/install.lock', 'c');
        flock($lock, LOCK_EX);
        clearstatcache();
        if (! is_file($root.'/.env') || @file_get_contents($stamp) !== self::version($root)) {
            @set_time_limit(180);
            foreach (['cache/data', 'sessions', 'views'] as $folder) {
                is_dir($root.'/storage/framework/'.$folder) || @mkdir($root.'/storage/framework/'.$folder, 0775, true);
            }
            is_file($root.'/.env') || self::writeEnv($root);
            self::install($root);
        }
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    private static function writeEnv(string $root): void
    {
        $host = strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
        $env = (string) file_get_contents($root.'/.env.example');
        $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $env);
        if (! in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            // Errors are shown to nobody on a live site. The address is learned when the admin opens the panel.
            $env = preg_replace(['/^APP_ENV=.*$/m', '/^APP_DEBUG=.*$/m'], ['APP_ENV=production', 'APP_DEBUG=false'], $env);
        }
        if (@file_put_contents($root.'/.env', $env) === false) {
            self::stop('The shop could not write its .env file.', 'In the File Manager of your hosting, give the main folder of the shop the permission 755.');
        }
    }

    private static function install(string $root): void
    {
        require_once $root.'/vendor/autoload.php';
        $app = require $root.'/bootstrap/app.php';
        try {
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $code = $kernel->call('shop:install');
            $why = $code === 0 ? '' : trim($kernel->output());
        } catch (Throwable $e) {
            $code = 1;
            $why = $e->getMessage();
        }
        if ($code !== 0) {
            @file_put_contents($root.'/storage/logs/install.log', date('c').' '.$why."\n", FILE_APPEND);
            self::stop('The shop could not prepare its database.', 'The reason is in storage/logs/install.log. Check the DB lines in the .env file.');
        }
        // This Laravel was made for the installation. The visitor gets a new one.
        header('Location: /'.ltrim((string) ($_SERVER['REQUEST_URI'] ?? ''), '/'), true, 302);
        exit;
    }

    private static function stop(string $problem, string $help): never
    {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta name="viewport" content="width=device-width"><title>Almost ready</title><body style="font:17px/1.6 sans-serif;max-width:560px;margin:12vh auto;padding:0 20px"><h1 style="font-size:26px">Almost ready</h1><p><b>'.$problem.'</b></p><p>'.$help.'</p>';
        exit;
    }
}
