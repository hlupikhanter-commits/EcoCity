<?php

// Standalone integration check. Use a dedicated, seeded test database.
use App\Models\User;
use App\Services\Booking;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

chdir(__DIR__.'/..');
foreach (['DB_DATABASE' => 'ecocity_test', 'APP_ENV' => 'testing', 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array'] as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->instance('request', Request::create('/'));
$kernel->bootstrap();
if (DB::selectOne('SELECT DATABASE() AS db')->db !== 'ecocity_test' || ! app()->environment('testing')) {
    throw new RuntimeException('Expected isolated MySQL test database');
}
if (isset($argv[1])) {
    [$file,$id,$actor,$time] = $argv;
    auth()->setUser(User::findOrFail($actor));
    while (microtime(true) < $time) {
        usleep(1000);
    }
    $request = Request::create("/events/$id/register", 'POST');
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    if (! $response->isRedirect()) {
        throw new RuntimeException('Unexpected HTTP '.$response->getStatusCode());
    }
    exit(0);
}
$seed = bin2hex(random_bytes(4));
$actors = [];
$teams = [];
$users = [];
$workers = [];
$event = dbt('events')->insertGetId(['direction_id' => 1, 'name' => "Concurrency $seed", 'address' => 'Test', 'description' => str_repeat('A', 60), 'capacity' => 10, 'status' => 'open', 'opens' => now()->subDay(), 'closes' => now()->addDay(), 'starts' => now()->addDays(2), 'ends' => now()->addDays(2)->addHours(1)]);
try {
    foreach (range(1, 10) as $i) {
        foreach ([1, 2] as $n) {
            $users[] = $uid = dbt('users')->insertGetId(['name' => "Runner $i $n", 'phone' => '+7'.random_int(1000000000, 9999999999), 'email' => "$seed-$i-$n@example.org", 'password' => password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT, ['cost' => 4])]);
            if ($n === 1) {
                $actors[] = $uid;
                $teams[] = $team = dbt('teams')->insertGetId(['name' => "Team $seed $i", 'captain_id' => $uid]);
            }
            dbt('memberships')->insert(['team_id' => $team, 'user_id' => $uid, 'joined' => now()]);
        }
    }
    $time = microtime(true) + 2.5;
    foreach ($actors as $actor) {
        $workers[] = proc_open([PHP_BINARY, __FILE__, $event, $actor, $time], [STDIN, STDOUT, STDERR], $pipes);
    }
    $errors = 0;
    foreach ($workers as $w) {
        $errors += (int) (proc_close($w) !== 0);
    }
    $count = Booking::used($event);
    echo "10 parallel POST requests / $count of 10 seats / $errors worker errors\n";
    if ($errors || $count !== 10) {
        throw new RuntimeException('Capacity check failed');
    }
} finally {
    DB::transaction(function () use ($event, $users, $teams) {
        dbt('notices')->whereIn('user_id', $users)->delete();
        dbt('audits')->whereIn('actor_id', $users)->delete();
        dbt('registrations')->where('event_id', $event)->delete();
        dbt('events')->where('id', $event)->delete();
        dbt('memberships')->whereIn('team_id', $teams)->delete();
        dbt('teams')->whereIn('id', $teams)->delete();
        dbt('users')->whereIn('id', $users)->delete();
    });
}
