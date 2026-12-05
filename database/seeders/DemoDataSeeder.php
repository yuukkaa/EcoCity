<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use App\Enums\ParticipationFormat;
use App\Enums\RegistrationStatus;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Area;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\EventStatusHistory;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $nowAlmaty = Carbon::now(DateTimeHelper::DISPLAY_TZ);
        $nowUtc = now();

        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        $users = [];
        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $users[$i] = User::where('email', "user{$num}@ecocity.wsk")->firstOrFail();
        }

        $areas = Area::all()->keyBy('slug');

        // A.2 Команды
        $teamGreen = Team::create(['name' => 'Зелёный патруль', 'description' => 'Уборка парков, скверов и общественных пространств.']);
        for ($i = 1; $i <= 5; $i++) {
            TeamMember::create([
                'team_id' => $teamGreen->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 1,
                'joined_at' => $i === 5 ? $nowAlmaty->copy()->subDays(10)->utc() : $nowAlmaty->copy()->subDays(40)->utc(),
            ]);
        }

        $teamCleanShore = Team::create(['name' => 'Чистый берег', 'description' => 'Очистка берегов рек и озёр от пластика и бытового мусора.']);
        for ($i = 6; $i <= 12; $i++) {
            TeamMember::create([
                'team_id' => $teamCleanShore->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 6,
                'joined_at' => $nowAlmaty->copy()->subDays(35)->utc(),
            ]);
        }

        $teamEcoDesant = Team::create(['name' => 'Эко-десант', 'description' => 'Активная волонтёрская команда городских уборок.']);
        for ($i = 13; $i <= 20; $i++) {
            TeamMember::create([
                'team_id' => $teamEcoDesant->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 13,
                'joined_at' => $nowAlmaty->copy()->subDays(35)->utc(),
            ]);
        }

        $teamLeafFall = Team::create(['name' => 'Листопад', 'description' => 'Озеленение скверов и уход за саженцами.']);
        for ($i = 21; $i <= 23; $i++) {
            TeamMember::create([
                'team_id' => $teamLeafFall->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 21,
                'joined_at' => $nowAlmaty->copy()->subDays(25)->utc(),
            ]);
        }

        $teamGardeners = Team::create(['name' => 'Городские садовники', 'description' => 'Посадка деревьев, кустарников и цветников.']);
        for ($i = 24; $i <= 25; $i++) {
            TeamMember::create([
                'team_id' => $teamGardeners->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 24,
                'joined_at' => $nowAlmaty->copy()->subDays(20)->utc(),
            ]);
        }

        $teamSolo = Team::create(['name' => 'Одиночка', 'description' => 'Команда из одного участника.']);
        TeamMember::create([
            'team_id' => $teamSolo->id,
            'user_id' => $users[26]->id,
            'is_captain' => true,
            'joined_at' => $nowAlmaty->copy()->subDays(15)->utc(),
        ]);

        $teamOldGuard = Team::create([
            'name' => 'Старая гвардия',
            'description' => 'Расформированная команда.',
            'is_disbanded' => true,
            'disbanded_at' => $nowAlmaty->copy()->subDays(30)->utc(),
        ]);
        TeamMember::create([
            'team_id' => $teamOldGuard->id,
            'user_id' => $users[27]->id,
            'is_captain' => true,
            'joined_at' => $nowAlmaty->copy()->subDays(60)->utc(),
            'left_at' => $nowAlmaty->copy()->subDays(30)->utc(),
            'leave_reason' => LeaveReason::TeamDisbanded,
        ]);

        // Заявки на вступление
        TeamJoinRequest::create([
            'team_id' => $teamLeafFall->id,
            'user_id' => $users[27]->id,
            'status' => JoinRequestStatus::Pending,
        ]);
        TeamJoinRequest::create([
            'team_id' => $teamGreen->id,
            'user_id' => $users[28]->id,
            'status' => JoinRequestStatus::Pending,
        ]);
        TeamJoinRequest::create([
            'team_id' => $teamEcoDesant->id,
            'user_id' => $users[28]->id,
            'status' => JoinRequestStatus::Pending,
        ]);
        TeamJoinRequest::create([
            'team_id' => $teamCleanShore->id,
            'user_id' => $users[29]->id,
            'status' => JoinRequestStatus::Rejected,
            'comment' => 'Временно приостановлен набор новичков.',
            'reviewed_by' => $users[6]->id,
            'reviewed_at' => $nowUtc->copy()->subHours(2),
        ]);

        // Приглашения команды «Чистый берег»
        TeamInvite::create([
            'team_id' => $teamCleanShore->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000001'),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => $nowUtc->copy()->addHours(72),
        ]);
        TeamInvite::create([
            'team_id' => $teamCleanShore->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000002'),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => $nowUtc->copy()->subHour(),
        ]);

        $almaty = fn (int $daysOffset, int $hour, int $minute = 0): Carbon => $nowAlmaty->copy()
            ->addDays($daysOffset)
            ->setTime($hour, $minute, 0)
            ->utc();

        // A.3 Мероприятия (№1 - №8)
        $e1 = $this->createEvent($admin, [
            'title' => 'Субботник в Центральном парке',
            'area_id' => $areas['parks']->id,
            'description' => 'Весенний субботник на аллеях и газонах Центрального парка. Соберём мусор, листву и сухие ветки, приведём в порядок зоны отдыха.',
            'starts_at' => $almaty(7, 10, 0),
            'ends_at' => $almaty(7, 14, 0),
            'location' => 'Центральный парк, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $almaty(-5, 0, 0),
            'registration_ends_at' => $almaty(5, 23, 59),
        ], EventStatus::RegistrationOpen);

        $e2 = $this->createEvent($admin, [
            'title' => 'Очистка берега реки Есиль',
            'area_id' => $areas['rivers']->id,
            'description' => 'Очищаем береговую линию от пластика и бытовых отходов, которые попадают в воду. Собранный пластик отправим на переработку.',
            'starts_at' => $almaty(7, 13, 0),
            'ends_at' => $almaty(7, 17, 0),
            'location' => 'Набережная реки Есиль, Астана',
            'max_participants' => 15,
            'registration_starts_at' => $almaty(-5, 0, 0),
            'registration_ends_at' => $almaty(6, 23, 59),
        ], EventStatus::RegistrationOpen);

        $e3 = $this->createEvent($admin, [
            'title' => 'Чистые улицы Старого города',
            'area_id' => $areas['streets']->id,
            'description' => 'Уборка тротуаров, газонов и остановочных павильонов вдоль улиц исторической части города. Весь инвентарь выдаётся на месте.',
            'starts_at' => $almaty(12, 9, 0),
            'ends_at' => $almaty(12, 12, 0),
            'location' => 'ул. Кенесары, Старый город, Астана',
            'max_participants' => 10,
            'registration_starts_at' => $almaty(-3, 0, 0),
            'registration_ends_at' => $almaty(10, 23, 59),
        ], EventStatus::RegistrationOpen);

        $e4 = $this->createEvent($admin, [
            'title' => 'Высадка деревьев в сквере Победы',
            'area_id' => $areas['greening']->id,
            'description' => 'Высаживаем молодые саженцы деревьев и кустарников, обустраиваем приствольные лунки и поливаем новые насаждения.',
            'starts_at' => $almaty(2, 10, 0),
            'ends_at' => $almaty(2, 15, 0),
            'location' => 'Сквер Победы, Астана',
            'max_participants' => 30,
            'registration_starts_at' => $almaty(-10, 0, 0),
            'registration_ends_at' => $almaty(-1, 23, 59),
        ], EventStatus::RegistrationClosed);

        $e5 = $this->createEvent($admin, [
            'title' => 'Весенняя уборка набережной',
            'area_id' => $areas['rivers']->id,
            'description' => 'Масштабная акция по очистке набережной после таяния снега. Убраны береговая полоса и пешеходные дорожки.',
            'starts_at' => $almaty(-20, 10, 0),
            'ends_at' => $almaty(-20, 13, 0),
            'location' => 'Центральная набережная, Астана',
            'max_participants' => 25,
            'registration_starts_at' => $almaty(-35, 0, 0),
            'registration_ends_at' => $almaty(-22, 23, 59),
        ], EventStatus::Completed);

        $e6 = $this->createEvent($admin, [
            'title' => 'Эко-марафон',
            'area_id' => $areas['streets']->id,
            'description' => 'Городской эко-марафон по раздельному сбору отходов и уборке улиц с участием команд из разных районов города.',
            'starts_at' => $almaty(15, 8, 0),
            'ends_at' => $almaty(15, 12, 0),
            'location' => 'пр. Мангилик Ел, Астана',
            'max_participants' => 50,
            'registration_starts_at' => $almaty(-10, 0, 0),
            'registration_ends_at' => $almaty(10, 23, 59),
            'cancellation_reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
        ], EventStatus::Cancelled);

        $this->createEvent($admin, [
            'title' => 'Озеленение школьного двора',
            'area_id' => $areas['greening']->id,
            'description' => 'Совместная посадка декоративных кустарников и цветов на территории школьного двора вместе с преподавателями и родителями.',
            'starts_at' => $almaty(30, 10, 0),
            'ends_at' => $almaty(30, 13, 0),
            'location' => 'ул. Сейфуллина, 15, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $almaty(5, 0, 0),
            'registration_ends_at' => $almaty(25, 23, 59),
        ], EventStatus::Draft);

        $this->createEvent($admin, [
            'title' => 'Уборка лесопарка',
            'area_id' => $areas['parks']->id,
            'description' => 'Санитарная очистка лесопарковой зоны от случайного бытового мусора и сушняка на прогулочных тропах.',
            'starts_at' => $almaty(25, 10, 0),
            'ends_at' => $almaty(25, 14, 0),
            'location' => 'Зелёный пояс, южный сектор, Астана',
            'max_participants' => 40,
            'registration_starts_at' => $almaty(2, 0, 0),
            'registration_ends_at' => $almaty(20, 23, 59),
        ], EventStatus::RegistrationOpen);

        // Регистрации
        $this->seedConfirmedRegistration($e1, $teamGreen, range(1, 5));
        $this->seedConfirmedRegistration($e1, $teamCleanShore, range(6, 12));
        $this->seedConfirmedRegistration($e2, $teamEcoDesant, range(13, 20));
        $this->seedConfirmedRegistration($e3, $teamEcoDesant, range(13, 20));

        $waitReg = new EventRegistration([
            'event_id' => $e3->id,
            'team_id' => $teamGreen->id,
            'team_size' => 5,
            'waitlisted_at' => $nowUtc->copy()->subHour(),
        ]);
        $waitReg->status = RegistrationStatus::Waitlisted;
        $waitReg->save();

        $this->seedConfirmedRegistration($e4, $teamLeafFall, range(21, 23));
        $this->seedConfirmedRegistration($e4, $teamGardeners, range(24, 25));

        // №5: снимок Зелёного патруля только user01-user04 (user05 вступил позже)
        $this->seedConfirmedRegistration($e5, $teamGreen, range(1, 4), range(1, 4), $admin);
        $this->seedConfirmedRegistration($e5, $teamEcoDesant, range(13, 20), range(13, 18), $admin);

        // №6: отменённая регистрация Чистого берега
        $cancelledReg = new EventRegistration([
            'event_id' => $e6->id,
            'team_id' => $teamCleanShore->id,
            'team_size' => 7,
            'reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
            'cancelled_at' => $nowUtc->copy()->subDay(),
        ]);
        $cancelledReg->status = RegistrationStatus::CancelledByEvent;
        $cancelledReg->save();

        // История статусов для 4, 5, 6
        $this->seedHistory($e4, $admin, [
            [null, EventStatus::Draft, 'Мероприятие создано', -12],
            [EventStatus::Draft, EventStatus::RegistrationOpen, 'Регистрация открыта', -10],
            [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed, 'Регистрация закрыта', -1],
        ]);
        $this->seedHistory($e5, $admin, [
            [null, EventStatus::Draft, 'Мероприятие создано', -38],
            [EventStatus::Draft, EventStatus::RegistrationOpen, 'Регистрация открыта', -35],
            [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed, 'Регистрация закрыта', -22],
            [EventStatus::RegistrationClosed, EventStatus::Completed, 'Мероприятие завершено', -20],
        ]);
        $this->seedHistory($e6, $admin, [
            [null, EventStatus::Draft, 'Мероприятие создано', -12],
            [EventStatus::Draft, EventStatus::RegistrationOpen, 'Регистрация открыта', -10],
            [EventStatus::RegistrationOpen, EventStatus::Cancelled, 'Неблагоприятный прогноз погоды: штормовое предупреждение', -1],
        ]);

        // A.4 Заявки волонтёров
        $app1 = new VolunteerApplication([
            'full_name' => 'Амиржан Бекетов',
            'email' => 'amirzhan@example.com',
            'phone' => '+77012223344',
            'participation_format' => ParticipationFormat::Individual,
            'preferred_area_id' => $areas['parks']->id,
            'preferred_times' => ['Выходные дни'],
            'comment' => 'Готов участвовать по субботам.',
        ]);
        $app1->status = VolunteerApplicationStatus::Pending;
        $app1->save();

        $app2 = new VolunteerApplication([
            'full_name' => 'Дана Ермекова',
            'email' => 'dana.ermekova@example.com',
            'phone' => '+77012223355',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Листопад',
            'preferred_area_id' => $areas['greening']->id,
            'preferred_times' => ['Будние дни вечером', 'Выходные дни'],
        ]);
        $app2->status = VolunteerApplicationStatus::Pending;
        $app2->save();

        $app3 = new VolunteerApplication([
            'full_name' => 'Еркебулан Сатов',
            'email' => 'erkebulan@example.com',
            'phone' => '+77012223366',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Новые лица',
            'preferred_area_id' => $areas['streets']->id,
            'preferred_times' => ['Будние дни утром'],
        ]);
        $app3->status = VolunteerApplicationStatus::Pending;
        $app3->save();

        $app4 = new VolunteerApplication([
            'full_name' => $users[29]->name,
            'email' => $users[29]->email,
            'phone' => $users[29]->phone,
            'participation_format' => ParticipationFormat::Individual,
            'preferred_area_id' => $areas['rivers']->id,
            'preferred_times' => ['Выходные дни'],
            'reviewed_by' => $admin->id,
            'reviewed_at' => $nowUtc->copy()->subDays(5),
            'created_user_id' => $users[29]->id,
        ]);
        $app4->status = VolunteerApplicationStatus::Approved;
        $app4->save();

        $app5 = new VolunteerApplication([
            'full_name' => 'Болат Ибраев',
            'email' => 'bolat.rejected@example.com',
            'phone' => '+77012223377',
            'participation_format' => ParticipationFormat::Individual,
            'preferred_area_id' => $areas['parks']->id,
            'preferred_times' => ['Будние дни вечером'],
            'rejection_reason' => 'Указаны некорректные контактные данные для связи.',
            'reviewed_by' => $admin->id,
            'reviewed_at' => $nowUtc->copy()->subDays(3),
        ]);
        $app5->status = VolunteerApplicationStatus::Rejected;
        $app5->save();

        // Уведомления для user01: 2 непрочитанных и 1 прочитанное
        $users[1]->notify(new EcoCityNotification(
            'Новая заявка на вступление в команду',
            "Пользователь {$users[28]->name} подал заявку в команду «Зелёный патруль».",
            route('teams.show', $teamGreen)
        ));
        $users[1]->notify(new EcoCityNotification(
            'Регистрация команды подтверждена',
            'Команда «Зелёный патруль» зарегистрирована на мероприятие «Субботник в Центральном парке».',
            route('events.show', $e1)
        ));
        $users[1]->notify(new EcoCityNotification(
            'Добро пожаловать в EcoCity',
            'Вы назначены капитаном команды «Зелёный патруль».',
            route('teams.show', $teamGreen)
        ));
        $oldestNotification = $users[1]->notifications()->orderBy('created_at')->first();
        if ($oldestNotification !== null) {
            $oldestNotification->markAsRead();
        }
    }

    private function createEvent(User $admin, array $attributes, EventStatus $status): Event
    {
        $event = new Event(array_merge($attributes, [
            'version' => 1,
            'created_by' => $admin->id,
        ]));
        $event->status = $status;
        $event->save();

        return $event;
    }

    /**
     * @param  list<int>  $userIndices
     * @param  list<int>|null  $attendedIndices
     */
    private function seedConfirmedRegistration(
        Event $event,
        Team $team,
        array $userIndices,
        ?array $attendedIndices = null,
        ?User $marker = null
    ): void {
        $reg = new EventRegistration([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'team_size' => count($userIndices),
            'confirmed_at' => now()->subDays(5),
        ]);
        $reg->status = RegistrationStatus::Confirmed;
        $reg->save();

        $attendedMap = $attendedIndices !== null ? array_flip($attendedIndices) : [];

        foreach ($userIndices as $idx) {
            $num = str_pad((string) $idx, 2, '0', STR_PAD_LEFT);
            $userId = User::where('email', "user{$num}@ecocity.wsk")->value('id');

            EventRegistrationParticipant::create([
                'registration_id' => $reg->id,
                'user_id' => $userId,
                'attended' => $attendedIndices !== null && isset($attendedMap[$idx]),
                'marked_at' => $attendedIndices !== null ? now()->subDays(19) : null,
                'marked_by' => $attendedIndices !== null ? $marker?->id : null,
            ]);
        }
    }

    /**
     * @param  list<array{0: ?EventStatus, 1: EventStatus, 2: string, 3: int}>  $steps
     */
    private function seedHistory(Event $event, User $admin, array $steps): void
    {
        foreach ($steps as [$from, $to, $comment, $daysOffset]) {
            EventStatusHistory::create([
                'event_id' => $event->id,
                'from_status' => $from?->value,
                'to_status' => $to->value,
                'changed_by' => $admin->id,
                'is_system' => false,
                'comment' => $comment,
                'created_at' => now()->addDays($daysOffset),
            ]);
        }
    }
}
