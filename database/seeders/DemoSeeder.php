<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\MembershipLeaveReason;
use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Enums\VolunteerParticipationFormat;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\JoinRequestCreated;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Демонстрационные данные Приложения А.
 *
 * D — момент запуска сидера. Все даты вычисляются относительно D, задаются
 * по Asia/Almaty и сохраняются в UTC (п. 2.1). Значения А.1–А.4 воспроизводятся
 * точно — проверка выполняется на свежих данных (migrate:fresh --seed).
 */
class DemoSeeder extends Seeder
{
    /** Алматинское «сейчас» — база всех относительных дат. */
    private Carbon $d;

    /** @var array<string, int> направления по имени */
    private array $directions = [];

    /** @var array<int, User> пользователи по номеру (1–30, админы отдельно) */
    private array $users = [];

    /** @var array<string, Team> команды по названию */
    private array $teams = [];

    public function run(): void
    {
        $this->d = Carbon::now('Asia/Almaty');

        $this->seedUsers();
        $this->seedTeams();
        $this->seedJoinRequests();
        $this->seedInvites();
        $this->seedEvents();
        $this->seedVolunteerApplications();
        $this->seedNotifications();
    }

    // --- Время ---------------------------------------------------------------

    /** Дата, смещённая на N дней от D, с заданным временем (Asia/Almaty) → UTC. */
    private function at(int $dayOffset, int $hour, int $minute = 0): Carbon
    {
        return $this->d->copy()
            ->addDays($dayOffset)
            ->setTime($hour, $minute)
            ->utc();
    }

    private function nowUtc(): Carbon
    {
        return $this->d->copy()->utc();
    }

    // --- А.1. Пользователи ----------------------------------------------------

    private function seedUsers(): void
    {
        $adminHash = Hash::make('adminpass');
        $admin2Hash = Hash::make('adminpass2');
        // Один и тот же пароль userpass1 у всех user01–user30 — считаем хеш один раз.
        $userHash = Hash::make('userpass1');

        $names = [
            1 => 'Алексей Смирнов', 2 => 'Ольга Иванова', 3 => 'Дмитрий Жумабаев', 4 => 'Елена Кузнецова',
            5 => 'Артём Волков', 6 => 'Асем Каирова', 7 => 'Игорь Петренко', 8 => 'Мария Орлова',
            9 => 'Нурлан Абдиев', 10 => 'Светлана Морозова', 11 => 'Кирилл Захаров', 12 => 'Дана Ержановна',
            13 => 'Максим Тарасов', 14 => 'Жанна Сулейменова', 15 => 'Павел Кузьмин', 16 => 'Инна Белова',
            17 => 'Ерлан Тохтаров', 18 => 'Ксения Лебедева', 19 => 'Роман Гаврилов', 20 => 'Алия Мухамедиева',
            21 => 'Сергей Плотников', 22 => 'Вера Никитина', 23 => 'Тимур Бекмуханов', 24 => 'Анна Соколова',
            25 => 'Владимир Егоров', 26 => 'Лариса Фомина', 27 => 'Глеб Степанов', 28 => 'Дина Айдарова',
            29 => 'Никита Румянцев', 30 => 'Тамара Юсупова',
        ];

        foreach ($names as $i => $name) {
            $this->users[$i] = User::create([
                'name' => $name,
                'email' => sprintf('user%02d@ecocity.wsk', $i),
                'phone' => '+7'.(7000000000 + $i),
                'password' => $userHash,
            ]);
        }

        // Два администратора-сидера (А.1). Админы не состоят в командах.
        User::create([
            'name' => 'Администратор EcoCity',
            'email' => 'admin@ecocity.wsk',
            'phone' => '+77017770001',
            'password' => $adminHash,
            'role' => UserRole::Admin,
        ]);

        User::create([
            'name' => 'Второй администратор',
            'email' => 'admin2@ecocity.wsk',
            'phone' => '+77017770002',
            'password' => $admin2Hash,
            'role' => UserRole::Admin,
        ]);

        // user30 заблокирован (А.1): вход отклоняется сообщением о блокировке.
        $this->users[30]->forceFill([
            'is_blocked' => true,
            'block_reason' => 'Нарушение правил сообщества',
        ])->save();
    }

    // --- А.2. Команды ---------------------------------------------------------

    private function seedTeams(): void
    {
        $joined = fn (int $days) => $this->at(-$days, 12, 0);

        // [название, капитан, участники, joined_at по умолчанию, описание]
        $teams = [
            ['Зелёный патруль', 1, [1, 2, 3, 4, 5], 40, 'Убираем парки и скверы города каждую неделю.'],
            ['Чистый берег', 6, [6, 7, 8, 9, 10, 11, 12], 30, 'Заботимся о берегах городских водоёмов.'],
            ['Эко-десант', 13, [13, 14, 15, 16, 17, 18, 19, 20], 50, 'Оперативно выезжаем на самые загрязнённые участки.'],
            ['Листопад', 21, [21, 22, 23], 20, 'Команда любителей озеленения и ухода за деревьями.'],
            ['Городские садовники', 24, [24, 25], 15, 'Разбиваем и оберегаем зелёные уголки города.'],
            ['Одиночка', 26, [26], 45, 'Индивидуалист, но надёжный как часы.'],
        ];

        foreach ($teams as [$name, $captain, $members, $days, $description]) {
            $team = Team::create([
                'name' => $name,
                'description' => $description,
                'captain_id' => $this->users[$captain]->id,
            ]);
            $this->teams[$name] = $team;

            foreach ($members as $member) {
                $joinedAt = $member === 5 ? $joined(10) : $joined($days);
                TeamMembership::create([
                    'user_id' => $this->users[$member]->id,
                    'team_id' => $team->id,
                    'joined_at' => $joinedAt,
                    // user05 вступил в D−10, остальные — в D−40 (А.2).
                ]);
            }
        }

        // «Старая гвардия» — расформирована в D−30; ранее состоял user27 (А.2).
        // У расформированной команды в таблице капитан исторический — user27,
        // единственный известный участник из Приложения А.
        $old = Team::create([
            'name' => 'Старая гвардия',
            'description' => 'Команда расформирована в D−30.',
            'captain_id' => $this->users[27]->id,
            'is_dissolved' => true,
        ]);
        TeamMembership::create([
            'user_id' => $this->users[27]->id,
            'team_id' => $old->id,
            'joined_at' => $this->at(-120, 12, 0),
            'left_at' => $this->at(-30, 12, 0),
            'leave_reason' => MembershipLeaveReason::TeamDissolved,
        ]);
    }

    private function seedJoinRequests(): void
    {
        // Заявки на рассмотрении (А.2).
        foreach ([
            [27, 'Листопад'],
            [28, 'Зелёный патруль'],
            [28, 'Эко-десант'],
        ] as [$user, $team]) {
            $this->joinRequest($user, $team, TeamJoinRequestStatus::Pending);
        }

        // Отклонённая в D−2 ч (А.2): повторная подача ещё недоступна (cooldown 24 ч).
        $this->joinRequest(29, 'Чистый берег', TeamJoinRequestStatus::Rejected, $this->nowUtc()->subHours(2));
    }

    private function joinRequest(int $user, string $team, TeamJoinRequestStatus $status, ?Carbon $decidedAt = null): void
    {
        TeamJoinRequest::create([
            'user_id' => $this->users[$user]->id,
            'team_id' => $this->teams[$team]->id,
            'status' => $status,
            'decided_at' => $decidedAt,
        ]);
    }

    private function seedInvites(): void
    {
        $captain = $this->users[6];

        // Активное: открытый токен TESTINVITE…001, в БД только SHA-256, 0 из 5 (А.2).
        $this->invite('TESTINVITE0000000000000000000000000000001', $captain, $this->nowUtc()->addHours(72));

        // Просроченное: TESTINVITE…002.
        $this->invite('TESTINVITE0000000000000000000000000000002', $captain, $this->nowUtc()->subHours(48));
    }

    private function invite(string $token, User $captain, Carbon $expiresAt): void
    {
        TeamInvite::create([
            'team_id' => $this->teams['Чистый берег']->id,
            'token_hash' => hash('sha256', $token),
            'created_by' => $captain->id,
            'expires_at' => $expiresAt,
            'max_uses' => 5,
            'used_count' => 0,
        ]);
    }

    // --- А.3. Мероприятия -----------------------------------------------------

    private function seedEvents(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $directions = ActivityDirection::orderBy('id')->pluck('id', 'name');

        // [название, направление, адрес, статус, начало, окончание, окно рег.,
        //  лимит, описание, история статусов, причина отмены]
        $rows = [
            [
                'Субботник в Центральном парке', 'Уборка парков и скверов',
                'Алматы, Центральный парк, вход с ул. Гоголя',
                EventStatus::RegistrationOpen, $this->at(7, 10), $this->at(7, 14),
                [$this->at(-5, 0), $this->at(5, 23, 59)], 20,
                'Классический субботник в самом сердце города: собираем листву и мусор, '
                .'приводим в порядок дорожки и газоны центральной аллеи. Инструменты и перчатки '
                .'выдаём на месте, после работы — горячий чай и угощения для всех команд.',
                [[EventStatus::Draft, $this->at(-7, 12)], [EventStatus::RegistrationOpen, $this->at(-5, 0)]],
            ],
            [
                'Очистка берега реки Есиль', 'Очистка берегов водоёмов',
                'Астана, набережная реки Есиль, у моста через ул. Турана',
                EventStatus::RegistrationOpen, $this->at(7, 13), $this->at(7, 17),
                [$this->at(-5, 0), $this->at(6, 23, 59)], 15,
                'Большая уборка береговой линии: выносим накопившийся за сезон мусор, '
                .'собираем пластик на переработку и обследуем прибрежную зону. Резиновые сапоги '
                .'и перчатки предоставляются организаторами, приходите в удобной одежде.',
                [[EventStatus::Draft, $this->at(-7, 12)], [EventStatus::RegistrationOpen, $this->at(-5, 0)]],
            ],
            [
                'Чистые улицы Старого города', 'Уборка городских улиц',
                'Алматы, Старый город, сбор у Дворца Республики',
                EventStatus::RegistrationOpen, $this->at(12, 9), $this->at(12, 12),
                [$this->at(-3, 0), $this->at(10, 23, 59)], 10,
                'Утренняя уборка исторических кварталов: приводим в порядок тротуары, '
                .'скверики и дворы Старого города. Маршрут небольшой, но насыщенный, поэтому '
                .'участвует ограниченное число команд.',
                [[EventStatus::Draft, $this->at(-5, 12)], [EventStatus::RegistrationOpen, $this->at(-3, 0)]],
            ],
            [
                'Высадка деревьев в сквере Победы', 'Озеленение территорий',
                'Караганда, сквер Победы, со стороны ул. Муткенова',
                EventStatus::RegistrationClosed, $this->at(2, 10), $this->at(2, 15),
                [$this->at(-10, 0), $this->at(-1, 23, 59)], 30,
                'Совместная посадка саженцев клёна и берёзы в сквере Победы. Готовим ямы, '
                .'высаживаем и поливаем деревья, устанавливаем защиту стволов на зиму. '
                .'Лопаты и тачки выдаём на месте, с собой — рабочая одежда и хорошее настроение.',
                [[EventStatus::Draft, $this->at(-12, 12)], [EventStatus::RegistrationOpen, $this->at(-10, 0)], [EventStatus::RegistrationClosed, $this->at(-1, 23, 59)]],
            ],
            [
                'Весенняя уборка набережной', 'Очистка берегов водоёмов',
                'Алматы, набережная озера Саяран, западный вход',
                EventStatus::Completed, $this->at(-20, 10), $this->at(-20, 13),
                [$this->at(-35, 0), $this->at(-22, 23, 59)], 25,
                'Итоговая весенняя уборка берегов озера Саяран: за три часа команды очистили '
                .'прибрежную зону, вывезли более сорока мешков мусора и передали пластик на '
                .'переработку. Благодарим всех участников — берег стал заметно чище.',
                [[EventStatus::Draft, $this->at(-37, 12)], [EventStatus::RegistrationOpen, $this->at(-35, 0)], [EventStatus::RegistrationClosed, $this->at(-22, 23, 59)], [EventStatus::Completed, $this->at(-20, 13, 10)]],
            ],
            [
                'Эко-марафон', 'Уборка городских улиц',
                'Шымкент, центральный стадион, ул. Тауке хана',
                EventStatus::Cancelled, $this->at(15, 8), $this->at(15, 12),
                [$this->at(-10, 0), $this->at(10, 23, 59)], 50,
                'Масштабный экологический марафон: командные эстафеты по раздельному сбору '
                .'мусора и уборке прилегающих улиц. К сожалению, мероприятие отменено из-за '
                .'погодных условий — следите за анонсами, мы вернёмся к этой идее.',
                [[EventStatus::Draft, $this->at(-12, 12)], [EventStatus::RegistrationOpen, $this->at(-10, 0)], [EventStatus::Cancelled, $this->at(-1, 15)]],
                'Неблагоприятный прогноз погоды: штормовое предупреждение',
            ],
            [
                'Озеленение школьного двора', 'Озеленение территорий',
                'Алматы, школа-гимназия № 12, ул. Курмангазы, 51',
                EventStatus::Draft, $this->at(30, 10), $this->at(30, 13),
                [$this->at(5, 0), $this->at(25, 23, 59)], 20,
                'Проект в подготовке: превращаем школьный двор в зелёный сад. Планируем '
                .'посадить декоративные кустарники, разбить цветники и обустроить зону отдыха '
                .'для учеников. Черновик опубликован не будет до утверждения плана со школой.',
                [[EventStatus::Draft, $this->at(1, 12)]],
            ],
            [
                'Уборка лесопарка', 'Уборка парков и скверов',
                'Алматы, лесопарк санатория «Алматы»',
                EventStatus::RegistrationOpen, $this->at(25, 10), $this->at(25, 14),
                [$this->at(2, 0), $this->at(20, 23, 59)], 40,
                'Большая уборка лесопарка на склоне города: убираем бытовой мусор вдоль '
                .'протоптанных троп, выносим то, что накопилось за зиму. Период регистрации '
                .'откроется позже — следите за расписанием. Лимит большой, места найдутся всем.',
                [[EventStatus::Draft, $this->at(1, 12)], [EventStatus::RegistrationOpen, $this->at(1, 12, 5)]],
            ],
        ];

        $events = [];
        foreach ($rows as $index => $row) {
            [$title, $directionName, $address, $status, $startsAt, $endsAt, $regWindow, $limit, $description, $history] = $row;
            $cancelReason = $row[10] ?? null;

            $event = Event::create([
                'activity_direction_id' => $directions[$directionName],
                'title' => $title,
                'description' => $description,
                'address' => $address,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'registration_starts_at' => $regWindow[0],
                'registration_ends_at' => $regWindow[1],
                'max_participants' => $limit,
                'status' => $status,
                'cancel_reason' => $cancelReason,
            ]);
            $events[$index + 1] = $event;

            // Полная цепочка статусов Приложения А.4: от admin@ecocity.wsk.
            // Каждая запись — [целевой статус, время перехода].
            $from = null;
            foreach ($history as [$to, $at]) {
                $this->statusTransition($event, $from, $to, $at, $admin);
                $from = $to;
            }
            $event->update(['created_at' => $history[0][1], 'updated_at' => end($history)[1]]);
        }

        // --- Регистрации ---------------------------------------------------------

        // №1: «Зелёный патруль» (5) и «Чистый берег» (7) подтверждены (А.3).
        $this->registration($events[1], 'Зелёный патруль', RegistrationStatus::Confirmed, $this->at(-4, 9));
        $this->registration($events[1], 'Чистый берег', RegistrationStatus::Confirmed, $this->at(-3, 10));

        // №2: «Эко-десант» (8) подтверждена.
        $this->registration($events[2], 'Эко-десант', RegistrationStatus::Confirmed, $this->at(-2, 9));

        // №3: «Эко-десант» подтверждена (8 из 10), «Зелёный патруль» (5) — лист ожидания.
        $this->registration($events[3], 'Эко-десант', RegistrationStatus::Confirmed, $this->at(-2, 9));
        $this->registration($events[3], 'Зелёный патруль', RegistrationStatus::Waitlist, $this->at(-1, 9));

        // №4: «Листопад» (3) и «Городские садовники» (2) подтверждены.
        $this->registration($events[4], 'Листопад', RegistrationStatus::Confirmed, $this->at(-9, 10));
        $this->registration($events[4], 'Городские садовники', RegistrationStatus::Confirmed, $this->at(-8, 10));

        // №5: «Зелёный патруль» и «Эко-десант» подтверждены; снимок user01–user04 (А.3).
        $this->registration($events[5], 'Зелёный патруль', RegistrationStatus::Confirmed, $this->at(-34, 10), [1, 2, 3, 4]);
        $this->registration($events[5], 'Эко-десант', RegistrationStatus::Confirmed, $this->at(-33, 10), [13, 14, 15, 16, 17, 18, 19, 20]);

        // Отметки присутствия для завершённого №5: присутствовали все из «Зелёного
        // патруля» и 6 из 8 «Эко-десанта»; отсутствовали user19, user20 (А.3).
        $markedAt = $this->at(-20, 13, 30);
        $this->attendance($events[5], 'Зелёный патруль', [1, 2, 3, 4], [], $admin, $markedAt);
        $this->attendance($events[5], 'Эко-десант', [13, 14, 15, 16, 17, 18], [19, 20], $admin, $markedAt);

        // №6: «Чистый берег» — «Отменена в связи с отменой мероприятия» (А.3).
        $this->registration($events[6], 'Чистый берег', RegistrationStatus::CancelledByEvent, $this->at(-5, 10));
    }

    /** Переход статуса с записью в историю (А.4: исполнитель admin). */
    private function statusTransition(Event $event, ?EventStatus $from, EventStatus $to, Carbon $at, User $actor): void
    {
        DB::table('event_status_history')->insert([
            'event_id' => $event->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by' => $actor->id,
            'is_system' => false,
            'comment' => $to === EventStatus::Cancelled ? $event->cancel_reason : null,
            'created_at' => $at,
        ]);
    }

    /** Регистрация команды на мероприятие со снимком состава. */
    private function registration(Event $event, string $teamName, RegistrationStatus $status, Carbon $createdAt, ?array $snapshotUsers = null): EventRegistration
    {
        $team = $this->teams[$teamName];
        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => $status,
            'team_size' => TeamMembership::where('team_id', $team->id)->whereNull('left_at')->count(),
            'waitlisted_at' => $status === RegistrationStatus::Waitlist ? $createdAt : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // Снимок состава подтверждённой регистрации (п. 8.5).
        if ($status === RegistrationStatus::Confirmed && $snapshotUsers !== null) {
            $joinedAtByUser = TeamMembership::where('team_id', $team->id)
                ->pluck('joined_at', 'user_id');

            foreach ($snapshotUsers as $userNumber) {
                $userId = $this->users[$userNumber]->id;
                DB::table('registration_participants')->insert([
                    'registration_id' => $registration->id,
                    'user_id' => $userId,
                    'joined_team_at' => $joinedAtByUser[$userId],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }

        return $registration;
    }

    /** Отметки присутствия участников подтверждённой регистрации команды. */
    private function attendance(Event $event, string $teamName, array $present, array $absent, User $admin, Carbon $markedAt): void
    {
        $registration = $event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->where('team_id', $this->teams[$teamName]->id)
            ->firstOrFail();

        foreach ($present as $userNumber) {
            $this->attendanceMark($registration, $userNumber, true, $admin, $markedAt);
        }
        foreach ($absent as $userNumber) {
            $this->attendanceMark($registration, $userNumber, false, $admin, $markedAt);
        }
    }

    private function attendanceMark(EventRegistration $registration, int $userNumber, bool $present, User $admin, Carbon $markedAt): void
    {
        $participant = DB::table('registration_participants')
            ->where('registration_id', $registration->id)
            ->where('user_id', $this->users[$userNumber]->id)
            ->firstOrFail();

        DB::table('attendance_marks')->insert([
            'registration_participant_id' => $participant->id,
            'present' => $present,
            'marked_by' => $admin->id,
            'marked_at' => $markedAt,
            'created_at' => $markedAt,
            'updated_at' => $markedAt,
        ]);
    }

    // --- А.4. Прочие данные ----------------------------------------------------

    private function seedVolunteerApplications(): void
    {
        $directions = ActivityDirection::orderBy('id')->pluck('id', 'name');
        $now = $this->nowUtc();

        $applications = [
            // 1. Индивидуальная, на рассмотрении.
            [
                'name' => 'Айгуль Сериккызы', 'email' => 'aigul.serik@example.com', 'phone' => '+77015550001',
                'format' => VolunteerParticipationFormat::Individual, 'team' => null,
                'direction' => $directions['Уборка городских улиц'],
                'time' => ['Выходные дни'], 'comment' => 'Хочу помогать городу в свободное время.',
                'status' => VolunteerApplicationStatus::Pending, 'created' => $now->copy()->subDays(2),
            ],
            // 2. В составе команды «Листопад», на рассмотрении.
            [
                'name' => 'Дмитрий Соколов', 'email' => 'dmitry.sokolov@example.com', 'phone' => '+77015550002',
                'format' => VolunteerParticipationFormat::Team, 'team' => 'Листопад',
                'direction' => $directions['Озеленение территорий'],
                'time' => ['Будние дни вечером'], 'comment' => 'Команда друзей, хотим присоединиться к озеленению.',
                'status' => VolunteerApplicationStatus::Pending, 'created' => $now->copy()->subDays(1),
            ],
            // 3. В составе несуществующей команды «Новые лица», на рассмотрении.
            [
                'name' => 'Марина Ким', 'email' => 'marina.kim@example.com', 'phone' => '+77015550003',
                'format' => VolunteerParticipationFormat::Team, 'team' => 'Новые лица',
                'direction' => $directions['Уборка парков и скверов'],
                'time' => ['Будние дни утром', 'Выходные дни'], 'comment' => 'Просим рассмотреть нашу новую команду.',
                'status' => VolunteerApplicationStatus::Pending, 'created' => $now->copy()->subHours(20),
            ],
            // 4. Одобрена — из неё создан user29 (А.4).
            [
                'name' => $this->users[29]->name, 'email' => $this->users[29]->email, 'phone' => $this->users[29]->phone,
                'format' => VolunteerParticipationFormat::Individual, 'team' => null,
                'direction' => $directions['Очистка берегов водоёмов'],
                'time' => ['Выходные дни'], 'comment' => 'Занимаюсь сёрфингом, берегам не привыкать.',
                'status' => VolunteerApplicationStatus::Approved, 'created' => $now->copy()->subDays(5),
                'decided' => $now->copy()->subDays(3),
            ],
            // 5. Отклонена (причина не менее 10 символов, п. 5.4).
            [
                'name' => 'Виктор Пестов', 'email' => 'viktor.pestov@example.com', 'phone' => '+77015550005',
                'format' => VolunteerParticipationFormat::Individual, 'team' => null,
                'direction' => $directions['Уборка парков и скверов'],
                'time' => ['Будние дни утром'], 'comment' => 'Готов выходить на субботники по будням.',
                'status' => VolunteerApplicationStatus::Rejected, 'created' => $now->copy()->subDays(4),
                'decided' => $now->copy()->subDays(1),
                'decision' => 'Заявка не соответствует текущим потребностям направления',
            ],
        ];

        foreach ($applications as $application) {
            VolunteerApplication::create([
                'name' => $application['name'],
                'email' => $application['email'],
                'phone' => $application['phone'],
                'participation_format' => $application['format'],
                'team_name' => $application['team'],
                'activity_direction_id' => $application['direction'],
                'available_time' => $application['time'],
                'comment' => $application['comment'],
                'status' => $application['status'],
                'decided_at' => $application['decided'] ?? null,
                'decision_comment' => $application['decision'] ?? null,
                'ip' => '127.0.0.1',
                'created_at' => $application['created'],
                'updated_at' => $application['created'],
            ]);
        }
    }

    /**
     * У user01 — 2 непрочитанных и 1 прочитанное уведомление (А.4).
     * Форма данных повторяет toArray() соответствующих классов уведомлений.
     */
    private function seedNotifications(): void
    {
        $user01 = $this->users[1];
        $events = Event::orderBy('id')->get();

        $this->notification(
            $user01,
            RegistrationConfirmed::class,
            [
                'type' => 'registration_confirmed',
                'event_id' => $events[0]->id,
                'event_title' => $events[0]->title,
                'message' => __('messages.notification_registration_confirmed', [
                    'team' => 'Зелёный патруль',
                    'event' => $events[0]->title,
                ]),
            ],
            $this->at(-4, 9)->copy()->addMinutes(5),
        );

        $this->notification(
            $user01,
            JoinRequestCreated::class,
            [
                'type' => 'join_request_created',
                'applicant_id' => $this->users[28]->id,
                'applicant_name' => $this->users[28]->name,
                'team_id' => $this->teams['Зелёный патруль']->id,
                'team_name' => 'Зелёный патруль',
                'message' => __('messages.notification_join_request', [
                    'name' => $this->users[28]->name,
                    'team' => 'Зелёный патруль',
                ]),
            ],
            $this->nowUtc()->copy()->subHours(3),
        );

        // Прочитанное: подтверждение регистрации на завершённое №5.
        $this->notification(
            $user01,
            RegistrationConfirmed::class,
            [
                'type' => 'registration_confirmed',
                'event_id' => $events[4]->id,
                'event_title' => $events[4]->title,
                'message' => __('messages.notification_registration_confirmed', [
                    'team' => 'Зелёный патруль',
                    'event' => $events[4]->title,
                ]),
            ],
            $this->at(-34, 10)->copy()->addMinutes(5),
            $this->at(-33, 8),
        );
    }

    private function notification(User $user, string $class, array $data, Carbon $createdAt, ?Carbon $readAt = null): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => $class,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'read_at' => $readAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
