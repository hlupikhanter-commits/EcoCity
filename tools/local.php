<?php

use Illuminate\Contracts\Console\Kernel;

chdir(dirname(__DIR__).'/ecocity');
$rt = getenv('ECO_HOME');
if (! $rt || PHP_OS_FAMILY !== 'Windows') {
    exit(1);
}
function runLocal(array $args, string $input = '')
{
    $p = proc_open($args, [['pipe', 'r'], STDOUT, STDERR], $pipes);
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    if (proc_close($p) !== 0) {
        throw new RuntimeException('Command failed: '.basename($args[0]));
    }
}
function downloadLocal($url, $file, $sha)
{
    if (is_file($file) && hash_file('sha256', $file) === $sha) {
        return;
    }
    runLocal(['curl.exe', '-fSL', '--retry', '3', $url, '-o', $file.'.part']);
    if (hash_file('sha256', $file.'.part') !== $sha) {
        throw new RuntimeException('Checksum mismatch for '.$file);
    }
    rename($file.'.part', $file);
}
function listening($port)
{
    $s = @fsockopen('127.0.0.1', $port, $n, $msg, 0.3);
    if (! $s) {
        return false;
    }fclose($s);

    return true;
}
$mysql = "$rt/mysql-8.0.44-winx64/bin";
if (! file_exists("$mysql/mysqld.exe")) {
    downloadLocal('https://cdn.mysql.com/archives/mysql-8.0/mysql-8.0.44-winx64.zip', "$rt/mysql.zip", '4d9316d2955b0bd2b484e08bda67c18d7979e0622b84f2e9146d97f04ed9a2fc');
    runLocal(['tar.exe', '-xf', "$rt/mysql.zip", '-C', $rt]);
}
if (! file_exists("$rt/data/mysql")) {
    if (listening(33316)) {
        throw new RuntimeException('Port 33316 is busy.');
    }
    runLocal(["$mysql/mysqld.exe", '--no-defaults', '--initialize-insecure', "--datadir=$rt/data", '--console']);
}
if (! listening(33316)) {
    echo "Starting local MySQL ...\n";
    runLocal(['powershell.exe', '-NoProfile', '-Command', <<<'PS'
Start-Process -WindowStyle Hidden -FilePath "$env:ECO_HOME\mysql-8.0.44-winx64\bin\mysqld.exe" -ArgumentList ('--no-defaults --datadir="'+$env:ECO_HOME+'\data" --port=33316 --bind-address=127.0.0.1 --mysqlx=OFF --skip-log-bin')
PS]);
    for ($i = 0; $i < 80 && ! listening(33316); $i++) {
        usleep(250000);
    }
    if (! listening(33316)) {
        throw new RuntimeException('MySQL did not start. See '.$rt.'/data');
    }
}
if (! is_file("$rt/user.local")) {
    $root = bin2hex(random_bytes(24));
    $pw = bin2hex(random_bytes(24));
    runLocal(["$mysql/mysql.exe", '--no-defaults', '-uroot', '--host=127.0.0.1', '-P33316'], "CREATE DATABASE ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ecocity'@'localhost' IDENTIFIED BY '$pw';
GRANT ALL ON ecocity.* TO 'ecocity'@'localhost';
GRANT ALL ON ecocity_test.* TO 'ecocity'@'localhost';
ALTER USER 'root'@'localhost' IDENTIFIED BY '$root';");
    file_put_contents("$rt/root.local", $root);
    file_put_contents("$rt/user.local", $pw);
}
$pw = trim(file_get_contents("$rt/user.local"));
if (! file_exists('.env')) {
    file_put_contents('.env', str_replace('DB_PASSWORD=', "DB_PASSWORD=$pw", file_get_contents('.env.example')));
}
if (! file_exists('vendor/autoload.php')) {
    downloadLocal('https://getcomposer.org/download/2.11.4/composer.phar', "$rt/composer.phar", '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de');
    runLocal([PHP_BINARY, "$rt/composer.phar", 'install', '--no-interaction', '--prefer-dist']);
}
function artisanLocal(...$args)
{
    runLocal([PHP_BINARY, 'artisan', ...$args]);
}
if (preg_match('/^APP_KEY=\s*$/m', file_get_contents('.env'))) {
    artisanLocal('key:generate');
}
if (! is_dir('public/storage')) {
    artisanLocal('storage:link');
}
if (($argv[1] ?? '') === 'check') {
    artisanLocal('test');
    exit;
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'ecocity' || config('database.connections.mysql.host') !== '127.0.0.1' || (int) config('database.connections.mysql.port') !== 33316) {
    throw new RuntimeException('Use manual setup for custom databases.');
}
artisanLocal('migrate', '--force');
if (! dbt('users')->exists() && ! dbt('directions')->exists()) {
    artisanLocal('db:seed', '--force');
}
$url = 'http://127.0.0.1:8018';
if (listening(8018)) {
    if (! str_contains((string) @file_get_contents($url), 'EcoCity')) {
        throw new RuntimeException('Port 8018 is busy.');
    }
    echo "EcoCity is already running at $url\n";
    if (empty($argv[1])) {
        runLocal(['rundll32.exe', 'url.dll,FileProtocolHandler', $url]);
    }
    exit;
}
$children = [];
register_shutdown_function(function () use (&$children) {
    foreach ($children as $child) {
        if (is_resource($child)) {
            proc_terminate($child);
        }
    }
});
foreach ([['artisan', 'queue:work', '--sleep=2', '--tries=3'], ['artisan', 'schedule:work'], ['-S', '127.0.0.1:8018', '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php']] as $cmd) {
    $children[] = proc_open([PHP_BINARY, ...$cmd], [STDIN, STDOUT, STDERR], $pipes, $cmd[0] === '-S' ? getcwd().'/public' : getcwd());
}
for ($i = 0; $i < 30 && ! listening(8018); $i++) {
    usleep(150000);
}
echo "EcoCity: $url  |  Ctrl+C to stop web and workers\n";
if (empty($argv[1])) {
    runLocal(['rundll32.exe', 'url.dll,FileProtocolHandler', $url]);
}
while (true) {
    sleep(2);
    foreach ($children as $child) {
        if (! proc_get_status($child)['running']) {
            throw new RuntimeException('One of the local services stopped.');
        }
    }
}
