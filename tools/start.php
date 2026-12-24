<?php

/*
 * Starts the shop. Used by start.bat, start.sh and "php artisan serve".
 * It checks this computer, prepares the database, finds a free port and opens the browser.
 * Written for old PHP versions too, so that they get a clear message and not a syntax error.
 */

const FIRST_PORT = 8090; // Not 8000: other Laravel projects use that one.
const MEGABYTE = 1048576;

$root = dirname(__DIR__);
$windows = PHP_OS_FAMILY === 'Windows';

function stop($title, array $lines)
{
    fwrite(STDERR, "\n  [X] {$title}\n\n");
    foreach ($lines as $line) {
        fwrite(STDERR, "      {$line}\n");
    }
    fwrite(STDERR, "\n");
    exit(1);
}

/** A path for "-d", safe with spaces and brackets in folder names. */
function quoted($path)
{
    return '"'.str_replace('\\', '/', $path).'"';
}

function isBusy($port)
{
    // Somebody answers there, or the system does not let us have it.
    $other = @fsockopen('127.0.0.1', $port, $code, $text, 0.4);
    if ($other) {
        fclose($other);

        return true;
    }
    $try = @stream_socket_server("tcp://127.0.0.1:{$port}");
    if (! $try) {
        return true;
    }
    fclose($try);

    return false;
}

if (PHP_VERSION_ID < 80200) {
    stop('This shop needs PHP 8.2 or newer. This computer has PHP '.PHP_VERSION.'.', ['Install the newest XAMPP from https://www.apachefriends.org and try again.']);
}

// A full disk or a cut-off ZIP leaves missing or empty files behind. Looked at once, before the first start.
$list = __DIR__.'/files.txt';
$stamp = $root.'/storage/framework/files-ok';
if (is_file($list) && @file_get_contents($stamp) !== md5_file($list)) {
    $bad = array_filter(file($list, FILE_IGNORE_NEW_LINES), function ($file) use ($root) {
        return ! @filesize($root.'/'.$file);
    });
    if ($bad) {
        stop('This folder is not complete: '.count($bad).' files are missing or empty.', [
            'First one: '.reset($bad),
            'Free disk space here: '.round(disk_free_space($root) / MEGABYTE).' MB.',
            'Make some space, delete this folder and extract the ZIP again (right click, Extract All).',
            'You do not need "composer install".',
        ]);
    }
}
if (! is_file($root.'/vendor/autoload.php')) {
    stop('The vendor folder is missing.', ['Extract the whole ZIP again (right click, Extract All) and start the shop from there.']);
}
if (($free = @disk_free_space($root)) !== false && $free < 30 * MEGABYTE) {
    stop('This disk is full. Only '.round($free / MEGABYTE).' MB is free where the shop is.', ['Delete some big files or empty the Recycle Bin, then start again.', 'The shop needs space to save orders and pictures.']);
}

// Our own folder for temporary files, so that a full C: drive does not break uploads.
$temporary = $root.'/storage/framework/tmp';
if (! is_dir($temporary) && ! @mkdir($temporary, 0775, true)) {
    stop('The shop cannot write in its own folder.', ['Move the folder to a place like D:\\ or your Desktop and start again.']);
}
@file_put_contents($stamp, is_file($list) ? md5_file($list) : '');

// Extensions that php.ini left off are turned on for this run only.
$options = [];
$missing = [];
$folder = $windows ? dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'ext' : (string) ini_get('extension_dir');
foreach (['mbstring', 'openssl', 'curl', 'fileinfo', 'pdo_sqlite', 'gd'] as $name) {
    if (! extension_loaded($name)) {
        if (is_file($folder.DIRECTORY_SEPARATOR.($windows ? "php_{$name}.dll" : "{$name}.so"))) {
            array_push($options, '-d', "extension={$name}");
        } elseif ($name !== 'gd') { // Pictures work without it.
            $missing[] = $name;
        }
    }
}
if ($missing) {
    stop('PHP is missing: '.implode(', ', $missing).'.', ['Turn them on in php.ini, or install the newest XAMPP.']);
}
if ($options && $windows) {
    array_unshift($options, '-d', 'extension_dir='.quoted($folder));
}
// Receipts and product pictures are often larger than PHP's normal 2 MB.
array_push($options, '-d', 'upload_max_filesize=12M', '-d', 'post_max_size=60M', '-d', 'upload_tmp_dir='.quoted($temporary), '-d', 'sys_temp_dir='.quoted($temporary));
$php = array_merge([PHP_BINARY], $options);

echo "\n  Preparing the shop...\n";
$install = proc_open(array_merge($php, ['artisan', 'shop:install']), [STDIN, STDOUT, STDERR], $pipes, $root);
if (! $install || proc_close($install) !== 0) {
    stop('The shop could not be prepared.', ['The reason is written above. Take a picture of this window if you need help.']);
}

$wanted = FIRST_PORT;
foreach ($argv as $argument) {
    if (preg_match('/^--port=(\d+)$/', $argument, $found)) {
        $wanted = (int) $found[1];
    }
}
$port = null;
for ($try = $wanted; $try < $wanted + 50 && $try < 65536; $try++) {
    if (! isBusy($try)) {
        $port = $try;
        break;
    }
}
if (! $port) {
    stop("No free port was found from {$wanted} on.", ['Restart the computer and start the shop again.']);
}
$address = "http://127.0.0.1:{$port}";

// What the server writes goes to a file, so this window stays easy to read.
$log = $root.'/storage/logs/server.log';
$server = proc_open(
    array_merge($php, ['-S', "127.0.0.1:{$port}", $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php']),
    [STDIN, ['file', $log, 'w'], ['file', $log, 'a']],
    $pipes,
    $root.'/public'
);
$ready = false;
for ($i = 0; $server && $i < 60 && ! $ready; $i++) {
    usleep(250000);
    if (! proc_get_status($server)['running']) {
        break;
    }
    if ($answer = @fsockopen('127.0.0.1', $port, $code, $text, 0.4)) {
        fclose($answer);
        $ready = true;
    }
}
if (! $ready) {
    if ($server) {
        proc_terminate($server);
    }
    stop('The shop did not start.', array_slice(array_map('trim', @file($log) ?: ['Nothing was written.']), -5));
}

echo "  ------------------------------------------------------------\n";
echo "   YOUR SHOP IS OPEN\n\n";
echo "   Shop  : {$address}\n";
echo "   Admin : {$address}/admin\n";
echo "           admin@example.com / admin12345 (until you change it)\n\n";
echo "   Keep this window open. Press Ctrl+C to close the shop.\n";
echo "  ------------------------------------------------------------\n\n";

if (! getenv('SHOP_NO_BROWSER')) {
    $open = $windows ? 'start "" "'.$address.'"' : (PHP_OS_FAMILY === 'Darwin' ? 'open' : 'xdg-open')." '{$address}' >/dev/null 2>&1 &";
    pclose(popen($open, 'r'));
}
exit(proc_close($server) > 0 ? 1 : 0);
