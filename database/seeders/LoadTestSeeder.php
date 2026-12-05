<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('userpass1');
        $now = now();
        $adminId = User::where('role', UserRole::Admin->value)->value('id');
        if ($adminId === null) {
            $this->call([AreaSeeder::class, UserSeeder::class]);
            $adminId = User::where('role', UserRole::Admin->value)->value('id');
        }

        $areaIds = Area::pluck('id')->all();

        // 2000 пользователей
        $userRows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $userRows[] = [
                'name' => "Волонтёр Нагрузка {$i}",
                'email' => "loaduser{$i}@ecocity.wsk",
                'phone' => '+7705'.str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'password' => $password,
                'role' => UserRole::User->value,
                'is_blocked' => false,
                'must_change_password' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($userRows) === 500) {
                DB::table('users')->insert($userRows);
                $userRows = [];
            }
        }
        if ($userRows !== []) {
            DB::table('users')->insert($userRows);
        }

        $loadUserIds = User::where('email', 'like', 'loaduser%@ecocity.wsk')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        // 300 команд (по 5-6 участников)
        $teamRows = [];
        for ($t = 1; $t <= 300; $t++) {
            $teamRows[] = [
                'name' => "Команда Нагрузка {$t}",
                'description' => "Описание тестовой команды №{$t}",
                'is_disbanded' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('teams')->insert($teamRows);

        $loadTeamIds = Team::where('name', 'like', 'Команда Нагрузка %')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $memberRows = [];
        $teamMembersMap = [];
        $userIdx = 0;
        foreach ($loadTeamIds as $teamId) {
            $teamMembersMap[$teamId] = [];
            for ($m = 0; $m < 5 && $userIdx < count($loadUserIds); $m++) {
                $uid = $loadUserIds[$userIdx++];
                $teamMembersMap[$teamId][] = $uid;
                $memberRows[] = [
                    'team_id' => $teamId,
                    'user_id' => $uid,
                    'is_captain' => $m === 0,
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($memberRows) >= 500) {
                DB::table('team_members')->insert($memberRows);
                $memberRows = [];
            }
        }
        if ($memberRows !== []) {
            DB::table('team_members')->insert($memberRows);
        }

        // 200 мероприятий
        $statuses = [
            EventStatus::RegistrationOpen->value,
            EventStatus::RegistrationClosed->value,
            EventStatus::Completed->value,
        ];
        $eventRows = [];
        for ($e = 1; $e <= 200; $e++) {
            $st = $statuses[$e % 3];
            $offset = $st === EventStatus::Completed->value ? -$e : $e;
            $starts = $now->copy()->addDays($offset)->setTime(10, 0);
            $eventRows[] = [
                'title' => "Нагрузочное мероприятие №{$e}",
                'area_id' => $areaIds[$e % count($areaIds)],
                'description' => str_repeat("Описание нагрузочного мероприятия №{$e}. ", 4),
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addHours(3),
                'location' => "Площадка №{$e}, Астана",
                'max_participants' => 50,
                'registration_starts_at' => $starts->copy()->subDays(10),
                'registration_ends_at' => $starts->copy()->subDay(),
                'status' => $st,
                'version' => 1,
                'created_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('events')->insert($eventRows);

        $loadEventIds = Event::where('title', 'like', 'Нагрузочное мероприятие №%')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        // Регистрации и участники снимка
        $regRows = [];
        $teamCount = count($loadTeamIds);
        foreach ($loadEventIds as $idx => $eventId) {
            for ($k = 0; $k < 2; $k++) {
                $teamId = $loadTeamIds[($idx * 2 + $k) % $teamCount];
                $regRows[] = [
                    'event_id' => $eventId,
                    'team_id' => $teamId,
                    'status' => RegistrationStatus::Confirmed->value,
                    'team_size' => count($teamMembersMap[$teamId]),
                    'confirmed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($regRows, 500) as $chunk) {
            DB::table('event_registrations')->insert($chunk);
        }

        $loadRegs = EventRegistration::whereIn('event_id', $loadEventIds)->get(['id', 'team_id']);
        $partRows = [];
        foreach ($loadRegs as $reg) {
            foreach ($teamMembersMap[$reg->team_id] ?? [] as $uid) {
                $partRows[] = [
                    'registration_id' => $reg->id,
                    'user_id' => $uid,
                    'attended' => true,
                    'marked_at' => $now,
                    'marked_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($partRows) >= 500) {
                DB::table('event_registration_participants')->insert($partRows);
                $partRows = [];
            }
        }
        if ($partRows !== []) {
            DB::table('event_registration_participants')->insert($partRows);
        }
    }
}
