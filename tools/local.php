<?php

use Illuminate\Contracts\Console\Kernel;

chdir(dirname(__DIR__).'/ecocity');
$rt = getenv('ECO_HOME');
if (! $rt || PHP_OS_FAMILY !== 'Windows') {
    exit(1);
}
foreach (['openssl', 'curl', 'mbstring', 'fileinfo', 'gd', 'zip', 'pdo_mysql'] as $ext) {
    if (! extension_loaded($ext)) {
        throw new RuntimeException("Missing PHP extension: $ext. Check ".php_ini_loaded_file().' and '.ini_get('extension_dir'));
    }
}
$rt = str_replace('\\', '/', $rt);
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
$rt = preg_replace('~/[.]$~', '', $rt);
$mysql = "$rt/mysql-8.0.44-winx64/bin";
if (! file_exists("$mysql/mysqld.exe")) {
    downloadLocal('https://cdn.mysql.com/archives/mysql-8.0/mysql-8.0.44-winx64.zip', "$rt/mysql.zip", '4d9316d2955b0bd2b484e08bda67c18d7979e0622b84f2e9146d97f04ed9a2fc');
    runLocal(['tar.exe', '-xf', "$rt/mysql.zip", '-C', $rt.'/']);
}
if (! file_exists("$rt/data/mysql")) {
    if (listening(33316)) {
        throw new RuntimeException('Port 33316 is busy.');
    }
    runLocal(["$mysql/mysqld.exe", '--no-defaults', '--initialize-insecure', '--innodb-use-native-aio=0', '--innodb-flush-method=normal', "--datadir=$rt/data", '--console']);
}
if (! listening(33316)) {
    echo "Starting local MySQL ...\n";
    $server = proc_open([
        "$mysql/mysqld.exe", '--no-defaults', "--datadir=$rt/data",
        '--innodb-use-native-aio=0', '--innodb-flush-method=normal',
        '--port=33316', '--bind-address=127.0.0.1', '--mysqlx=OFF',
        '--skip-log-bin', "--log-error=$rt/data/ecocity.err",
    ], [['file', 'NUL', 'r'], ['file', 'NUL', 'a'], ['file', "$rt/data/startup.log", 'a']], $pipes,
        $mysql, null, ['create_process_group' => true, 'create_new_console' => false]);
    if (!is_resource($server)) {
        throw new RuntimeException('Cannot launch mysqld.exe');
    }
    for ($i = 0; $i < 240 && ! listening(33316); $i++) {
        if (!proc_get_status($server)['running']) {
            break;
        }
        usleep(250000);
    }
    if (! listening(33316)) {
        $log = is_file("$rt/data/ecocity.err") ? "$rt/data/ecocity.err" : "$rt/data/startup.log";
        if (is_file($log)) {
            $fp = fopen($log, 'rb');
            if ($fp) {
                fseek($fp, max(0, filesize($log) - 4096));
                fpassthru($fp);
                fclose($fp);
            }
        }
        throw new RuntimeException('MySQL did not start. See '.getenv('ECO_REAL').'/data/'.basename($log));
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
// Verify the local account before starting Laravel. A native client login
// also primes MySQL's authentication cache on a cold server.
try {
    new PDO('mysql:host=127.0.0.1;port=33316;dbname=ecocity', 'ecocity', $pw);
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) !== 1045) {
        throw $error;
    }
    $client = proc_open(["$mysql/mysql.exe", '--no-defaults', '--host=127.0.0.1',
        '--port=33316', '--user=ecocity', '--database=ecocity', '--execute=SELECT 1'],
        [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], STDERR], $pipes, null,
        array_replace(getenv(), ['MYSQL_PWD' => $pw]));
    if (!is_resource($client) || proc_close($client) !== 0) {
        throw $error;
    }
    new PDO('mysql:host=127.0.0.1;port=33316;dbname=ecocity', 'ecocity', $pw);
}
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
    clearstatcache();
    if (!is_dir('public/storage')) {
        fwrite(STDERR, "Warning: public/storage link unavailable. Uploaded files may not display.\n");
    }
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
for ($i = 0; $i < 100 && ! listening(8018); $i++) {
    usleep(150000);
}
if (!listening(8018)) {
    throw new RuntimeException('Web server did not start on port 8018.');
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
