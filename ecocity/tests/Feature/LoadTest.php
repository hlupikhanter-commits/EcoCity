<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\LoadTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoadTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_at_scale()
    {
        if (! getenv('ECO_LOAD')) {
            $this->assertDatabaseCount('users', 32);

            return;
        }
        $this->seed(LoadTestSeeder::class);
        $this->actingAs(User::find(31));
        foreach (['/events', '/teams', '/users', '/reports', '/audit', '/applications', '/notifications'] as $path) {
            $start = microtime(true);
            $this->get($path)->assertOk();
            $secs = microtime(true) - $start;
            fwrite(STDERR, "$path ".round($secs * 1000)." ms\n");
            $this->assertLessThan(1, $secs);
        }
    }
}
