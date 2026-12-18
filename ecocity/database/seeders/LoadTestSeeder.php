<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! dbt('directions')->exists()) {
            $this->call(DatabaseSeeder::class);
        }
        DB::transaction(function () {
            $hash = Hash::make(bin2hex(random_bytes(12)));
            $rows = [];
            foreach (range(1, 2000) as $i) {
                $rows[] = ['name' => 'Волонтёр '.$i, 'phone' => sprintf('+7702%07d', $i), 'email' => "load$i@example.org", 'password' => $hash, 'created_at' => now()];
            }
            foreach (array_chunk($rows, 250) as $chunk) {
                dbt('users')->insert($chunk);
            }
            $uids = dbt('users')->where('email', 'like', 'load%@example.org')->orderBy('id')->pluck('id');
            $teams = [];
            $members = [];
            foreach (range(0, 299) as $i) {
                $teams[$i] = dbt('teams')->insertGetId(['name' => 'Группа '.$i, 'captain_id' => $uids[$i * 6]]);
                for ($n = 0; $n < 6; $n++) {
                    $members[] = ['team_id' => $teams[$i], 'user_id' => $uids[$i * 6 + $n], 'joined' => now()];
                }
            }
            dbt('memberships')->insert($members);
            foreach (range(0, 199) as $i) {
                $start = now()->addDays(40 + $i);
                $e = dbt('events')->insertGetId(['name' => 'Акция '.$i, 'direction_id' => 1 + $i % 4, 'description' => 'Открытая акция по уборке города для всех волонтёров Астаны.', 'starts' => $start, 'ends' => $start->copy()->addHours(3), 'opens' => now(), 'closes' => $start->copy()->subDay(), 'status' => 'open', 'address' => 'Астана, район '.$i, 'capacity' => 60]);
                $rows = [];
                for ($n = 0; $n < 6; $n++) {
                    $t = ($i * 6 + $n) % 300;
                    $r = dbt('registrations')->insertGetId(['event_id' => $e, 'team_id' => $teams[$t], 'status' => 'confirmed']);
                    for ($k = 0; $k < 6; $k++) {
                        $rows[] = ['registration_id' => $r, 'user_id' => $uids[$t * 6 + $k]];
                    }
                }
                dbt('participants')->insert($rows);
            }
        });
    }
}
