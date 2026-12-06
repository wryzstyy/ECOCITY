<?php

namespace Database\Seeders;

use App\Support\TeamNameNormalizer;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC');
        $passwordHash = Hash::make('loadtest1');

        $directionIds = DB::table('directions')->pluck('id')->all();
        if (empty($directionIds)) {
            $this->call(DirectionSeeder::class);
            $directionIds = DB::table('directions')->pluck('id')->all();
        }

        $adminId = DB::table('users')->where('role', 'admin')->value('id');

        // 1. 2000 пользователей
        $userRows = [];
        $startPhone = 7050000000;
        for ($i = 1; $i <= 2000; $i++) {
            $userRows[] = [
                'name' => "Волонтёр Нагрузка{$i}",
                'email' => "loaduser{$i}@ecocity.test",
                'phone' => '+7'.($startPhone + $i),
                'email_verified_at' => $now,
                'password' => $passwordHash,
                'role' => 'user',
                'is_blocked' => ($i % 50 === 0) ? 1 : 0,
                'blocked_reason' => ($i % 50 === 0) ? 'Тестовая блокировка' : null,
                'blocked_at' => ($i % 50 === 0) ? $now : null,
                'must_change_password' => 0,
                'created_at' => $now->copy()->subDays($i % 90),
                'updated_at' => $now,
            ];

            if (count($userRows) === 500) {
                DB::table('users')->insert($userRows);
                $userRows = [];
            }
        }
        if (! empty($userRows)) {
            DB::table('users')->insert($userRows);
        }

        $loadUserIds = DB::table('users')
            ->where('email', 'like', 'loaduser%@ecocity.test')
            ->where('is_blocked', 0)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        // 2. 300 команд (по 5 участников = 1500 пользователей)
        $teamRows = [];
        for ($t = 1; $t <= 300; $t++) {
            $name = "Команда Нагрузка {$t}";
            $teamRows[] = [
                'name' => $name,
                'normalized_name' => TeamNameNormalizer::normalize($name),
                'disbanded_at' => null,
                'description' => "Тестовая волонтёрская команда №{$t} для проверки производительности.",
                'created_at' => $now->copy()->subDays(60),
                'updated_at' => $now,
            ];
        }
        DB::table('teams')->insert($teamRows);

        $loadTeamIds = DB::table('teams')
            ->where('name', 'like', 'Команда Нагрузка %')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $membershipRows = [];
        $teamMembersMap = [];
        $cursor = 0;
        foreach ($loadTeamIds as $teamId) {
            $teamMembersMap[$teamId] = [];
            for ($m = 0; $m < 5; $m++) {
                if (! isset($loadUserIds[$cursor])) {
                    break;
                }
                $uid = $loadUserIds[$cursor++];
                $teamMembersMap[$teamId][] = $uid;
                $membershipRows[] = [
                    'team_id' => $teamId,
                    'user_id' => $uid,
                    'is_captain' => $m === 0 ? 1 : 0,
                    'joined_at' => $now->copy()->subDays(50),
                    'left_at' => null,
                    'leave_reason' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($membershipRows) >= 500) {
                DB::table('team_memberships')->insert($membershipRows);
                $membershipRows = [];
            }
        }
        if (! empty($membershipRows)) {
            DB::table('team_memberships')->insert($membershipRows);
        }

        // 3. 200 мероприятий
        $statuses = ['registration_open', 'registration_closed', 'completed', 'cancelled', 'draft'];
        $eventRows = [];
        for ($e = 1; $e <= 200; $e++) {
            $status = $statuses[$e % count($statuses)];
            $dayOffset = $status === 'completed' ? -($e % 40 + 5) : ($e % 60 + 3);
            $startsAt = $now->copy()->addDays($dayOffset)->setTime(10, 0);
            $endsAt = $startsAt->copy()->addHours(3);
            $regStart = $startsAt->copy()->subDays(15);
            $regEnd = $startsAt->copy()->subDays(1);

            $eventRows[] = [
                'direction_id' => $directionIds[$e % count($directionIds)],
                'created_by' => $adminId,
                'title' => "Нагрузочное мероприятие №{$e}",
                'description' => "Описание нагрузочного экологического мероприятия №{$e} для тестирования скорости формирования списков и аналитических отчётов.",
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'address' => "ул. Экологическая, участок {$e}, Астана",
                'max_participants' => 40,
                'registration_starts_at' => $regStart,
                'registration_ends_at' => $regEnd,
                'status' => $status,
                'cancel_reason' => $status === 'cancelled' ? 'Тестовая отмена нагрузочного мероприятия' : null,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('events')->insert($eventRows);

        $loadEvents = DB::table('events')
            ->where('title', 'like', 'Нагрузочное мероприятие №%')
            ->orderBy('id')
            ->get(['id', 'status']);

        // 4. Регистрации и участники снимков (по 2 команды на каждое не-черновое/не-отменённое мероприятие)
        $regRows = [];
        $teamIndex = 0;
        $totalTeams = count($loadTeamIds);

        foreach ($loadEvents as $ev) {
            if (! in_array($ev->status, ['registration_open', 'registration_closed', 'completed'], true)) {
                continue;
            }

            for ($k = 0; $k < 2; $k++) {
                $teamId = $loadTeamIds[$teamIndex % $totalTeams];
                $teamIndex++;
                $members = $teamMembersMap[$teamId] ?? [];
                if (empty($members)) {
                    continue;
                }

                $regRows[] = [
                    'event_id' => $ev->id,
                    'team_id' => $teamId,
                    'registered_by' => $members[0],
                    'status' => 'confirmed',
                    'participants_count' => count($members),
                    'waitlisted_at' => null,
                    'confirmed_at' => $now->copy()->subDays(5),
                    'cancelled_at' => null,
                    'exclusion_reason' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($regRows, 300) as $chunk) {
            DB::table('event_registrations')->insert($chunk);
        }

        $loadRegs = DB::table('event_registrations')
            ->whereIn('event_id', $loadEvents->pluck('id')->all())
            ->get(['id', 'team_id', 'event_id']);

        $eventStatusMap = $loadEvents->pluck('status', 'id')->all();
        $participantRows = [];
        foreach ($loadRegs as $reg) {
            $members = $teamMembersMap[$reg->team_id] ?? [];
            $isCompleted = ($eventStatusMap[$reg->event_id] ?? '') === 'completed';
            foreach ($members as $idx => $uid) {
                $participantRows[] = [
                    'event_registration_id' => $reg->id,
                    'user_id' => $uid,
                    'attended' => $isCompleted ? ($idx < 4 ? 1 : 0) : null,
                    'attendance_marked_at' => $isCompleted ? $now : null,
                    'attendance_marked_by' => $isCompleted ? $adminId : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($participantRows) >= 500) {
                DB::table('event_registration_participants')->insert($participantRows);
                $participantRows = [];
            }
        }
        if (! empty($participantRows)) {
            DB::table('event_registration_participants')->insert($participantRows);
        }
    }
}
