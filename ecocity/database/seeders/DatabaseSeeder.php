<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $d = now('Asia/Almaty');
        $at = fn ($days, $h = 0) => $d->copy()->addDays($days)->setTime($h, 0)->utc();
        $add = fn ($table, $row) => DB::table($table)->insertGetId($row);
        foreach (['park' => 'Уборка парков и скверов', 'river' => 'Очистка берегов водоёмов', 'street' => 'Уборка городских улиц', 'greening' => 'Озеленение территорий'] as $photo => $name) {
            $add('directions', compact('photo', 'name'));
        }
        $names = explode(' ', 'Алия Арман Дана Марат Диана Нурлан Алина Руслан Айша Алан Мария Антон София Бекзат Айжан Самат Камилла Егор Алия Кирилл Елена Алихан Жанна Роман Аделя Дамир Карина Арсен Дарья Тимур');
        $hash = Hash::make('userpass1');
        foreach ($names as $i => $name) {
            $n = $i + 1;
            $add('users', ['name' => $name.' '.['Ким', 'Садыков', 'Орлова', 'Ли', 'Ахметова', 'Петров'][$i % 6], 'email' => sprintf('user%02d@ecocity.wsk', $n), 'phone' => sprintf('+7701000%04d', $n), 'password' => $hash, 'created_at' => $at(-60), 'is_blocked' => $n === 30, 'reason' => $n === 30 ? 'Нарушение правил сообщества' : null]);
        }
        foreach (['', '2'] as $s) {
            $add('users', ['name' => $s ? 'Второй администратор' : 'Администратор EcoCity', 'email' => "admin$s@ecocity.wsk", 'password' => Hash::make("adminpass$s"), 'role' => 'admin', 'phone' => '+7701000111'.($s ?: 1), 'created_at' => $at(-90)]);
        }
        foreach (['Зелёный патруль' => [1, 5], 'Чистый берег' => [6, 12], 'Эко-десант' => [13, 20], 'Листопад' => [21, 23], 'Городские садовники' => [24, 25], 'Одиночка' => [26, 26], 'Старая гвардия' => [27, 27]] as $name => [$a,$b]) {
            $ended = $a === 27 ? $at(-30) : null;
            $t = $add('teams', ['name' => $name, 'captain_id' => $a, 'description' => "Команда «{$name}» объединяет соседей и друзей для заботы о зелёных уголках Астаны.", 'ended' => $ended, 'created_at' => $at(-40)]);
            foreach (range($a, $b) as $u) {
                $add('memberships', ['team_id' => $t, 'user_id' => $u, 'joined' => $at($u === 5 ? -10 : -40), 'ended' => $ended, 'reason' => $ended ? 'Команда расформирована' : null]);
            }
        }
        foreach ([[27, 4], [28, 1], [28, 3], [29, 2]] as [$u,$t]) {
            $add('requests', ['user_id' => $u, 'team_id' => $t, 'status' => $u === 29 ? 'rejected' : 'pending', 'created_at' => now()->subHours(3), 'updated_at' => $u === 29 ? now()->subHours(2) : now()->subHours(3)]);
        }
        foreach ([1, 2] as $i) {
            $add('invites', ['team_id' => 2, 'digest' => hash('sha256', 'TESTINVITE000000000000000000000000000000'.$i), 'expires' => $at($i === 1 ? 3 : -1), 'max_uses' => 5]);
        }
        foreach ([
            ['Субботник в Центральном парке', 1, 7, 10, 14, -5, 5, 20, 'open', 'Центральный парк', [1, 2]],
            ['Очистка берега реки Есиль', 2, 7, 13, 17, -5, 6, 15, 'open', 'Набережная Есиля', [3]],
            ['Чистые улицы Старого города', 3, 12, 9, 12, -3, 10, 10, 'open', 'Улица Кенесары, 40', [3, 1]],
            ['Высадка деревьев в сквере Победы', 4, 2, 10, 15, -10, -1, 30, 'closed', 'Сквер Победы', [4, 5]],
            ['Весенняя уборка набережной', 2, -20, 10, 13, -35, -22, 25, 'done', 'Набережная, мост Атырау', [1, 3]],
            ['Эко-марафон', 3, 15, 8, 12, -10, 10, 50, 'cancelled', 'Проспект Мангилик Ел', [2]],
            ['Озеленение школьного двора', 4, 30, 10, 12, -5, 25, 20, 'draft', 'Школа № 7', []],
            ['Уборка лесопарка', 1, 25, 9, 13, 2, 20, 40, 'open', 'Лесопарк, северный вход', []],
        ] as [$name,$dir,$day,$start,$end,$open,$close,$capacity,$status,$place,$teams]) {
            $reason = $status === 'cancelled' ? 'Неблагоприятный прогноз погоды: штормовое предупреждение' : null;
            $e = $add('events', compact('name', 'capacity', 'status', 'reason') + ['description' => ['', 'Уберём мусор и сухие ветки с дорожек и газонов.', 'Соберём пластик и стекло у воды и отправим на переработку.', 'Приведём в порядок тротуары и дворы вместе с соседями.', 'Посадим молодые деревья и научимся ухаживать за саженцами.'][$dir].' Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.', 'direction_id' => $dir, 'address' => 'Астана, '.$place, 'starts' => $at($day, $start), 'ends' => $at($day, $end), 'opens' => $at($open), 'closes' => $at($close), 'closed_deadline' => ($status === 'closed' ? $at($close) : null), 'created_at' => $at(-39)]);
            $prev = 'draft';
            foreach (match ($status) {
                'draft' => [],'done' => ['open', 'closed', 'done'],'closed' => ['open', 'closed'],'cancelled' => ['open', 'cancelled'],default => ['open']
            } as $to) {
                $add('transitions', ['actor_id' => 31, 'event_id' => $e, 'previous' => $prev, 'current_status' => $to, 'comment' => $to === 'cancelled' ? $reason : null, 'created_at' => $at(match ($to) {
                    'open' => min(-5, $open),'closed' => $close,'done' => $day + 1,default => -1
                })]);
                $prev = $to;
            }
            foreach ($teams as $t) {
                $r = $add('registrations', ['team_id' => $t, 'event_id' => $e, 'status' => $e === 6 ? 'cancelled' : ($e === 3 && $t === 1 ? 'waiting' : 'confirmed'), 'created_at' => $at($open + 1)]);
                foreach (DB::table('memberships')->where('team_id', $t)->pluck('user_id') as $u) {
                    if ($e === 5 && $u === 5) {
                        continue;
                    }
                    $add('participants', ['registration_id' => $r, 'user_id' => $u, 'present' => $e === 5 && $u < 19]);
                }
            }
        }
        foreach ([null, 'Листопад', 'Новые лица', null, null] as $i => $team) {
            $add('applications', ['name' => $i === 3 ? 'Дарья Ахметова' : ['Анна Ким', 'Али Омаров', 'Ирина Ли', 'Дарья Ахметова', 'Иван Иванов'][$i], 'phone' => $i === 3 ? '+77010000029' : '+7701000222'.$i, 'email' => $i === 3 ? 'user29@ecocity.wsk' : "guest$i@example.org", 'status' => match ($i) {
                3 => 'approved',4 => 'rejected',default => 'pending'
            }, 'user_id' => $i === 3 ? 29 : null, 'reason' => $i === 4 ? 'Недостаточно данных' : null, 'format' => $team ? 'team' : 'solo', 'team' => $team, 'times' => '["weekend"]', 'direction_id' => 1]);
        }
        foreach (['Добро пожаловать в EcoCity', 'Команда в листе ожидания', 'Новая заявка от Арсена'] as $i => $message) {
            $add('notices', ['user_id' => 1, 'message' => $message, 'read_at' => $i ? null : now()]);
        }
    }
}
