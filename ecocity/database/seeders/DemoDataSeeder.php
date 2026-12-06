<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\MembershipLeaveReason;
use App\Enums\ParticipationFormat;
use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\EventStatusHistory;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\TeamNameNormalizer;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $tz = (string) config('ecocity.display_timezone', 'Asia/Almaty');
        $d = Carbon::now($tz);

        $atDay = fn (int $offsetDays, int $hour, int $minute = 0): Carbon => $d->copy()
            ->addDays($offsetDays)
            ->setTime($hour, $minute, 0)
            ->utc();

        $directions = Direction::query()->get()->keyBy('slug');

        // А.1. Пользователи
        $admin = $this->createUser('Администратор EcoCity', 'admin@ecocity.wsk', '+77001000001', 'adminpass', UserRole::Admin, $atDay(-60, 9));
        $this->createUser('Второй администратор', 'admin2@ecocity.wsk', '+77001000002', 'adminpass2', UserRole::Admin, $atDay(-55, 9));

        $names = [
            1 => 'Айгерим Садыкова',
            2 => 'Дамир Нурланов',
            3 => 'Елена Морозова',
            4 => 'Тимур Алиев',
            5 => 'Мадина Касымова',
            6 => 'Арман Жумабеков',
            7 => 'Ольга Соколова',
            8 => 'Нурсултан Беков',
            9 => 'Динара Ахметова',
            10 => 'Игорь Петров',
            11 => 'Асем Тулегенова',
            12 => 'Максим Волков',
            13 => 'Серик Омаров',
            14 => 'Наталья Кузнецова',
            15 => 'Руслан Искаков',
            16 => 'Камила Ермекова',
            17 => 'Дмитрий Смирнов',
            18 => 'Алина Сеитова',
            19 => 'Бауржан Тасимов',
            20 => 'Светлана Попова',
            21 => 'Ерлан Мухамедов',
            22 => 'Татьяна Фёдорова',
            23 => 'Жандос Кенжебаев',
            24 => 'Виктория Новикова',
            25 => 'Азамат Рахимов',
            26 => 'Ксения Орлова',
            27 => 'Марат Сулейменов',
            28 => 'Гульнар Абилова',
            29 => 'Артём Васильев',
            30 => 'Кирилл Захаров',
        ];

        $userPassHash = Hash::make('userpass1');
        $users = [];

        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $user = new User([
                'name' => $names[$i],
                'email' => "user{$num}@ecocity.wsk",
                'phone' => '+770110000'.$num,
                'password' => $userPassHash,
                'must_change_password' => false,
            ]);
            $user->role = UserRole::User;
            $user->email_verified_at = $atDay(-50 + $i, 10);
            $user->created_at = $atDay(-50 + $i, 10);
            $user->updated_at = $atDay(-50 + $i, 10);

            if ($i === 30) {
                $user->is_blocked = true;
                $user->blocked_reason = 'Нарушение правил сообщества';
                $user->blocked_at = $atDay(-5, 12);
            }

            $user->save();
            $users[$i] = $user;
        }

        // А.2. Команды
        $teams = [];
        $teams['patrol'] = $this->createTeam('Зелёный патруль', 'Активная команда волонтёров, регулярно участвующая в уборке парков, скверов и городских территорий.', $atDay(-45, 10));
        $teams['shore'] = $this->createTeam('Чистый берег', 'Волонтёрская инициатива по очистке берегов рек и водоёмов от пластика и бытовых отходов.', $atDay(-45, 11));
        $teams['desant'] = $this->createTeam('Эко-десант', 'Большая дружная команда добровольцев для масштабных городских субботников и эко-акций.', $atDay(-45, 12));
        $teams['listopad'] = $this->createTeam('Листопад', 'Команда любителей природы, специализирующаяся на озеленении и уходе за зелёными насаждениями.', $atDay(-45, 13));
        $teams['gardeners'] = $this->createTeam('Городские садовники', 'Высаживаем деревья, кустарники и цветы в скверах и дворах нашего города.', $atDay(-45, 14));
        $teams['solo'] = $this->createTeam('Одиночка', 'Новая команда в поиске единомышленников для совместного участия в акциях EcoCity.', $atDay(-45, 15));
        $teams['old_guard'] = $this->createTeam('Старая гвардия', 'Архивная команда волонтёров прошлых сезонов.', $atDay(-65, 10), $atDay(-30, 18));

        // Участники «Зелёный патруль»: user01–user05 (user05 в D-10, остальные в D-40)
        for ($i = 1; $i <= 5; $i++) {
            TeamMembership::query()->create([
                'team_id' => $teams['patrol']->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 1,
                'joined_at' => $i === 5 ? $atDay(-10, 11) : $atDay(-40, 10),
            ]);
        }

        // «Чистый берег»: user06–user12
        for ($i = 6; $i <= 12; $i++) {
            TeamMembership::query()->create([
                'team_id' => $teams['shore']->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 6,
                'joined_at' => $atDay(-40, 11),
            ]);
        }

        // «Эко-десант»: user13–user20
        for ($i = 13; $i <= 20; $i++) {
            TeamMembership::query()->create([
                'team_id' => $teams['desant']->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 13,
                'joined_at' => $atDay(-40, 12),
            ]);
        }

        // «Листопад»: user21–user23
        for ($i = 21; $i <= 23; $i++) {
            TeamMembership::query()->create([
                'team_id' => $teams['listopad']->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 21,
                'joined_at' => $atDay(-40, 13),
            ]);
        }

        // «Городские садовники»: user24–user25
        for ($i = 24; $i <= 25; $i++) {
            TeamMembership::query()->create([
                'team_id' => $teams['gardeners']->id,
                'user_id' => $users[$i]->id,
                'is_captain' => $i === 24,
                'joined_at' => $atDay(-40, 14),
            ]);
        }

        // «Одиночка»: user26
        TeamMembership::query()->create([
            'team_id' => $teams['solo']->id,
            'user_id' => $users[26]->id,
            'is_captain' => true,
            'joined_at' => $atDay(-40, 15),
        ]);

        // «Старая гвардия»: расформирована в D-30, ранее состоял user27
        TeamMembership::query()->create([
            'team_id' => $teams['old_guard']->id,
            'user_id' => $users[27]->id,
            'is_captain' => true,
            'joined_at' => $atDay(-60, 10),
            'left_at' => $atDay(-30, 18),
            'leave_reason' => MembershipLeaveReason::TeamDisbanded,
        ]);

        // Заявки на вступление
        $this->createJoinRequest($teams['listopad'], $users[27], TeamJoinRequestStatus::Pending, null, null, null);
        $this->createJoinRequest($teams['patrol'], $users[28], TeamJoinRequestStatus::Pending, null, null, null);
        $this->createJoinRequest($teams['desant'], $users[28], TeamJoinRequestStatus::Pending, null, null, null);
        $this->createJoinRequest(
            $teams['shore'],
            $users[29],
            TeamJoinRequestStatus::Rejected,
            'На данный момент набор временно закрыт.',
            $users[6],
            $d->copy()->subHours(2)->utc()
        );

        // Приглашения команды «Чистый берег»
        TeamInvitation::query()->create([
            'team_id' => $teams['shore']->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000001'),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => $d->copy()->addHours((int) config('ecocity.invite_ttl_hours', 72))->utc(),
        ]);

        TeamInvitation::query()->create([
            'team_id' => $teams['shore']->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000002'),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => $d->copy()->subHours(24)->utc(),
        ]);

        // А.3. Мероприятия (строго ID 1..8)
        $event1 = $this->createEvent([
            'direction_id' => $directions['parks']->id,
            'created_by' => $admin->id,
            'title' => 'Субботник в Центральном парке',
            'description' => "Приглашаем команды волонтёров на весеннюю уборку аллей, газонов и зон отдыха Центрального парка.\n\nМы соберём бытовой мусор, сухую листву и ветки, а собранный пластик отправим на переработку. Всем участникам на месте выдаются перчатки, мешки, инвентарь и проводится инструктаж по технике безопасности.",
            'starts_at' => $atDay(7, 10, 0),
            'ends_at' => $atDay(7, 14, 0),
            'address' => 'Центральный парк культуры и отдыха, главный вход, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $atDay(-5, 9, 0),
            'registration_ends_at' => $atDay(5, 23, 59),
        ], EventStatus::RegistrationOpen);

        $event2 = $this->createEvent([
            'direction_id' => $directions['water']->id,
            'created_by' => $admin->id,
            'title' => 'Очистка берега реки Есиль',
            'description' => "Экологическая акция по очистке прибрежной линии реки Есиль от пластика и бытового мусора.\n\nЧистый берег — это чистая вода и сохранённая природа для жителей города. Весь собранный пластик и стекло сортируются на месте и передаются партнёрам на переработку.",
            'starts_at' => $atDay(7, 13, 0),
            'ends_at' => $atDay(7, 17, 0),
            'address' => 'Набережная реки Есиль, район моста Караоткель, Астана',
            'max_participants' => 15,
            'registration_starts_at' => $atDay(-5, 9, 0),
            'registration_ends_at' => $atDay(6, 23, 59),
        ], EventStatus::RegistrationOpen);

        $event3 = $this->createEvent([
            'direction_id' => $directions['streets']->id,
            'created_by' => $admin->id,
            'title' => 'Чистые улицы Старого города',
            'description' => "Командная уборка тротуаров, скверов и дворовых территорий в исторической части города.\n\nУчастники наведут порядок на общественных пространствах и проведут мини-акцию по раздельному сбору отходов для жителей района.",
            'starts_at' => $atDay(12, 9, 0),
            'ends_at' => $atDay(12, 12, 0),
            'address' => 'ул. Кенесары, площадь у сквера, Старый город, Астана',
            'max_participants' => 10,
            'registration_starts_at' => $atDay(-3, 9, 0),
            'registration_ends_at' => $atDay(10, 23, 59),
        ], EventStatus::RegistrationOpen);

        $event4 = $this->createEvent([
            'direction_id' => $directions['greening']->id,
            'created_by' => $admin->id,
            'title' => 'Высадка деревьев в сквере Победы',
            'description' => "Масштабная акция по озеленению сквера Победы: высаживаем молодые саженцы берёзы, сосны и декоративных кустарников.\n\nИнвентарь, саженцы и поливочный материал предоставляет EcoCity. После высадки команды закрепляют информационные таблички.",
            'starts_at' => $atDay(2, 10, 0),
            'ends_at' => $atDay(2, 15, 0),
            'address' => 'Сквер Победы, проспект Женис, Астана',
            'max_participants' => 30,
            'registration_starts_at' => $atDay(-10, 9, 0),
            'registration_ends_at' => $atDay(-1, 23, 59),
        ], EventStatus::RegistrationClosed);

        $event5 = $this->createEvent([
            'direction_id' => $directions['water']->id,
            'created_by' => $admin->id,
            'title' => 'Весенняя уборка набережной',
            'description' => "Традиционная весенняя акция по уборке набережной после таяния снега.\n\nВолонтёрские команды очистили более двух километров береговой линии и собрали десятки мешков пластика и бытовых отходов для дальнейшей переработки.",
            'starts_at' => $atDay(-20, 10, 0),
            'ends_at' => $atDay(-20, 13, 0),
            'address' => 'Центральная набережная реки Есиль, Астана',
            'max_participants' => 25,
            'registration_starts_at' => $atDay(-35, 9, 0),
            'registration_ends_at' => $atDay(-22, 23, 59),
        ], EventStatus::Completed);

        $event6 = $this->createEvent([
            'direction_id' => $directions['streets']->id,
            'created_by' => $admin->id,
            'title' => 'Эко-марафон',
            'description' => "Городской экологический марафон по сбору и сортировке мусора вдоль центральных проспектов.\n\nКоманды соревнуются в объёме собранного вторсырья и чистоте закреплённых участков.",
            'starts_at' => $atDay(15, 8, 0),
            'ends_at' => $atDay(15, 12, 0),
            'address' => 'Проспект Мангилик Ел, 1, Астана',
            'max_participants' => 50,
            'registration_starts_at' => $atDay(-10, 9, 0),
            'registration_ends_at' => $atDay(10, 23, 59),
            'cancel_reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
        ], EventStatus::Cancelled);

        $this->createEvent([
            'direction_id' => $directions['greening']->id,
            'created_by' => $admin->id,
            'title' => 'Озеленение школьного двора',
            'description' => "Совместная акция по благоустройству и озеленению территории школьного двора: посадка аллеи деревьев и оформление цветочных клумб.\n\nМероприятие готовится к публикации после согласования точного количества саженцев.",
            'starts_at' => $atDay(30, 10, 0),
            'ends_at' => $atDay(30, 13, 0),
            'address' => 'Школа-гимназия №17, ул. Сарыарка, 24, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $atDay(5, 9, 0),
            'registration_ends_at' => $atDay(25, 23, 59),
        ], EventStatus::Draft);

        $event8 = $this->createEvent([
            'direction_id' => $directions['parks']->id,
            'created_by' => $admin->id,
            'title' => 'Уборка лесопарка',
            'description' => "Большой субботник в пригородной зоне зелёного пояса и лесопарке.\n\nОчистим лесные тропы и поляны от бытовых отходов, оставленных после пикников, и установим информационные таблички о бережном отношении к природе.",
            'starts_at' => $atDay(25, 10, 0),
            'ends_at' => $atDay(25, 14, 0),
            'address' => 'Зелёный пояс, лесопарк «Коктал», Астана',
            'max_participants' => 40,
            'registration_starts_at' => $atDay(2, 9, 0),
            'registration_ends_at' => $atDay(20, 23, 59),
        ], EventStatus::RegistrationOpen);

        // Регистрации на мероприятия
        // №1: Зелёный патруль (5), Чистый берег (7) — подтверждены
        $this->createRegistration($event1, $teams['patrol'], $users[1], RegistrationStatus::Confirmed, array_slice($users, 0, 5), $atDay(-4, 12));
        $this->createRegistration($event1, $teams['shore'], $users[6], RegistrationStatus::Confirmed, array_slice($users, 5, 7), $atDay(-4, 14));

        // №2: Эко-десант (8) — подтверждена
        $this->createRegistration($event2, $teams['desant'], $users[13], RegistrationStatus::Confirmed, array_slice($users, 12, 8), $atDay(-4, 15));

        // №3: Эко-десант (8) — подтверждена; Зелёный патруль (5) — лист ожидания
        $this->createRegistration($event3, $teams['desant'], $users[13], RegistrationStatus::Confirmed, array_slice($users, 12, 8), $atDay(-2, 10));
        $this->createWaitlistRegistration($event3, $teams['patrol'], $users[1], 5, $atDay(-2, 12));

        // №4: Листопад (3), Городские садовники (2) — подтверждены
        $this->createRegistration($event4, $teams['listopad'], $users[21], RegistrationStatus::Confirmed, array_slice($users, 20, 3), $atDay(-8, 11));
        $this->createRegistration($event4, $teams['gardeners'], $users[24], RegistrationStatus::Confirmed, array_slice($users, 23, 2), $atDay(-7, 15));

        // №5: Зелёный патруль (снимок: user01–user04, все присутствовали), Эко-десант (8, отсутствовали user19, user20)
        $reg5Patrol = $this->createRegistration($event5, $teams['patrol'], $users[1], RegistrationStatus::Confirmed, array_slice($users, 0, 4), $atDay(-30, 10));
        foreach ($reg5Patrol->participants as $p) {
            $p->update([
                'attended' => true,
                'attendance_marked_at' => $atDay(-19, 15),
                'attendance_marked_by' => $admin->id,
            ]);
        }

        $reg5Desant = $this->createRegistration($event5, $teams['desant'], $users[13], RegistrationStatus::Confirmed, array_slice($users, 12, 8), $atDay(-29, 10));
        $absentIds = [$users[19]->id, $users[20]->id];
        foreach ($reg5Desant->participants as $p) {
            $p->update([
                'attended' => ! in_array($p->user_id, $absentIds, true),
                'attendance_marked_at' => $atDay(-19, 15),
                'attendance_marked_by' => $admin->id,
            ]);
        }

        // №6: Чистый берег — Отменена в связи с отменой мероприятия
        $reg6 = new EventRegistration([
            'event_id' => $event6->id,
            'team_id' => $teams['shore']->id,
            'registered_by' => $users[6]->id,
            'participants_count' => 7,
            'confirmed_at' => $atDay(-8, 12),
            'cancelled_at' => $atDay(-3, 16),
            'exclusion_reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
        ]);
        $reg6->status = RegistrationStatus::CancelledEvent;
        $reg6->save();

        // А.4. История статусов для мероприятий 1, 2, 3, 4, 5, 6, 8 (для 4, 5, 6 — полная цепочка с admin@ecocity.wsk)
        $this->addStatusHistory($event1, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Мероприятие опубликовано', $atDay(-6, 10));
        $this->addStatusHistory($event2, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Мероприятие опубликовано', $atDay(-6, 11));
        $this->addStatusHistory($event3, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Мероприятие опубликовано', $atDay(-4, 10));
        $this->addStatusHistory($event8, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Мероприятие опубликовано', $atDay(-2, 10));

        // Мероприятие 4: Черновик -> Регистрация открыта -> Регистрация закрыта
        $this->addStatusHistory($event4, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Публикация мероприятия', $atDay(-11, 10));
        $this->addStatusHistory($event4, $admin, EventStatus::RegistrationOpen, EventStatus::RegistrationClosed, 'Регистрация закрыта по завершении приёма заявок', $atDay(-1, 23, 59));

        // Мероприятие 5: Черновик -> Регистрация открыта -> Регистрация закрыта -> Завершено
        $this->addStatusHistory($event5, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Публикация мероприятия', $atDay(-36, 10));
        $this->addStatusHistory($event5, $admin, EventStatus::RegistrationOpen, EventStatus::RegistrationClosed, 'Закрытие регистрации перед мероприятием', $atDay(-22, 23, 59));
        $this->addStatusHistory($event5, $admin, EventStatus::RegistrationClosed, EventStatus::Completed, 'Мероприятие успешно проведено', $atDay(-20, 14, 0));

        // Мероприятие 6: Черновик -> Регистрация открыта -> Отменено
        $this->addStatusHistory($event6, $admin, EventStatus::Draft, EventStatus::RegistrationOpen, 'Публикация эко-марафона', $atDay(-11, 12));
        $this->addStatusHistory($event6, $admin, EventStatus::RegistrationOpen, EventStatus::Cancelled, 'Неблагоприятный прогноз погоды: штормовое предупреждение', $atDay(-3, 16, 0));

        // А.4. Заявки волонтёров: 3 на рассмотрении, 1 одобрена (user29), 1 отклонена
        $this->createVolunteerApplication([
            'full_name' => 'Айжан Бектурова',
            'email' => 'aizhan.bekturova@example.kz',
            'phone' => '+77021112233',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['parks']->id,
            'preferred_times' => ['weekends'],
            'comment' => 'Хочу участвовать в уборке парков по выходным.',
            'created_at' => $atDay(-3, 10),
        ], VolunteerApplicationStatus::Pending);

        $this->createVolunteerApplication([
            'full_name' => 'Данияр Оразбаев',
            'email' => 'daniyar.orazbaev@example.kz',
            'phone' => '+77021112244',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Листопад',
            'direction_id' => $directions['greening']->id,
            'preferred_times' => ['weekday_evening', 'weekends'],
            'comment' => 'Друзья порекомендовали команду «Листопад».',
            'created_at' => $atDay(-2, 14),
        ], VolunteerApplicationStatus::Pending);

        $this->createVolunteerApplication([
            'full_name' => 'Мария Соловьёва',
            'email' => 'maria.solovyeva@example.kz',
            'phone' => '+77021112255',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Новые лица',
            'direction_id' => $directions['streets']->id,
            'preferred_times' => ['weekday_morning', 'weekends'],
            'comment' => 'Планируем участвовать студенческой группой «Новые лица».',
            'created_at' => $atDay(-1, 16),
        ], VolunteerApplicationStatus::Pending);

        $this->createVolunteerApplication([
            'full_name' => $users[29]->name,
            'email' => $users[29]->email,
            'phone' => $users[29]->phone,
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['water']->id,
            'preferred_times' => ['weekends', 'weekday_evening'],
            'comment' => 'Готов помогать с очисткой берегов.',
            'reviewed_by' => $admin->id,
            'reviewed_at' => $atDay(-18, 12),
            'created_user_id' => $users[29]->id,
            'created_at' => $atDay(-20, 9),
        ], VolunteerApplicationStatus::Approved);

        $this->createVolunteerApplication([
            'full_name' => 'Олег Тарасов',
            'email' => 'oleg.tarasov@example.kz',
            'phone' => '+77021112266',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['parks']->id,
            'preferred_times' => ['weekday_morning'],
            'comment' => 'Тестовая заявка.',
            'rejection_reason' => 'Не удалось связаться по указанным контактным данным для подтверждения участия.',
            'reviewed_by' => $admin->id,
            'reviewed_at' => $atDay(-15, 11),
            'created_at' => $atDay(-17, 10),
        ], VolunteerApplicationStatus::Rejected);

        // А.4. Уведомления user01: 2 непрочитанных и 1 прочитанное
        DB::table('notifications')->insert([
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\EcoCityNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[1]->id,
                'data' => json_encode([
                    'title' => 'Новая заявка в команду',
                    'message' => 'Пользователь '.$users[28]->name.' подал заявку на вступление в команду «Зелёный патруль».',
                    'url' => '/teams/'.$teams['patrol']->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $atDay(-1, 14),
                'updated_at' => $atDay(-1, 14),
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\EcoCityNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[1]->id,
                'data' => json_encode([
                    'title' => 'Команда в листе ожидания',
                    'message' => 'Команда «Зелёный патруль» добавлена в лист ожидания мероприятия «Чистые улицы Старого города».',
                    'url' => '/events/'.$event3->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $atDay(-2, 12),
                'updated_at' => $atDay(-2, 12),
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\EcoCityNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[1]->id,
                'data' => json_encode([
                    'title' => 'Регистрация подтверждена',
                    'message' => 'Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.',
                    'url' => '/events/'.$event1->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => $atDay(-3, 18),
                'created_at' => $atDay(-4, 12),
                'updated_at' => $atDay(-3, 18),
            ],
        ]);
    }

    private function createUser(string $name, string $email, string $phone, string $plainPassword, UserRole $role, Carbon $createdAt): User
    {
        $user = new User([
            'name' => $name,
            'email' => strtolower($email),
            'phone' => $phone,
            'password' => Hash::make($plainPassword),
            'must_change_password' => false,
        ]);
        $user->role = $role;
        $user->email_verified_at = $createdAt;
        $user->created_at = $createdAt;
        $user->updated_at = $createdAt;
        $user->save();

        return $user;
    }

    private function createTeam(string $name, string $description, Carbon $createdAt, ?Carbon $disbandedAt = null): Team
    {
        $team = new Team([
            'name' => $name,
            'normalized_name' => TeamNameNormalizer::normalize($name),
            'description' => $description,
        ]);
        $team->disbanded_at = $disbandedAt;
        $team->created_at = $createdAt;
        $team->updated_at = $disbandedAt ?? $createdAt;
        $team->save();

        return $team;
    }

    private function createJoinRequest(
        Team $team,
        User $user,
        TeamJoinRequestStatus $status,
        ?string $comment,
        ?User $reviewer,
        ?Carbon $reviewedAt,
    ): TeamJoinRequest {
        $req = new TeamJoinRequest([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'comment' => $comment,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewedAt,
        ]);
        $req->status = $status;
        $req->save();

        return $req;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createEvent(array $attributes, EventStatus $status): Event
    {
        $event = new Event($attributes);
        $event->status = $status;
        $event->save();

        return $event;
    }

    /**
     * @param  list<User>  $members
     */
    private function createRegistration(
        Event $event,
        Team $team,
        User $registrar,
        RegistrationStatus $status,
        array $members,
        Carbon $confirmedAt,
    ): EventRegistration {
        $registration = new EventRegistration([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $registrar->id,
            'participants_count' => count($members),
            'confirmed_at' => $confirmedAt,
        ]);
        $registration->status = $status;
        $registration->save();

        foreach ($members as $member) {
            EventRegistrationParticipant::query()->create([
                'event_registration_id' => $registration->id,
                'user_id' => $member->id,
            ]);
        }

        return $registration->load('participants');
    }

    private function createWaitlistRegistration(
        Event $event,
        Team $team,
        User $registrar,
        int $count,
        Carbon $waitlistedAt,
    ): EventRegistration {
        $registration = new EventRegistration([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $registrar->id,
            'participants_count' => $count,
            'waitlisted_at' => $waitlistedAt,
        ]);
        $registration->status = RegistrationStatus::Waitlisted;
        $registration->save();

        return $registration;
    }

    private function addStatusHistory(
        Event $event,
        User $actor,
        EventStatus $from,
        EventStatus $to,
        string $comment,
        Carbon $createdAt,
    ): void {
        EventStatusHistory::query()->create([
            'event_id' => $event->id,
            'changed_by' => $actor->id,
            'is_system' => false,
            'from_status' => $from,
            'to_status' => $to,
            'comment' => $comment,
            'created_at' => $createdAt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createVolunteerApplication(array $attributes, VolunteerApplicationStatus $status): VolunteerApplication
    {
        $createdAt = $attributes['created_at'] ?? now();
        unset($attributes['created_at']);

        $app = new VolunteerApplication($attributes);
        $app->status = $status;
        $app->created_at = $createdAt;
        $app->updated_at = $createdAt;
        $app->save();

        return $app;
    }
}
