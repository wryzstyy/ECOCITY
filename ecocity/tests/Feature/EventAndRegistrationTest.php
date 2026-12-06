<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use App\Support\DateTimeHelper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_scenario_1_and_4_guest_sees_7_events_and_user_gets_404_on_draft(): void
    {
        $response = $this->get('/events');
        $response->assertOk();
        $response->assertSee('Субботник в Центральном парке');
        $response->assertSee('Занято 12, свободно 8 из 20');
        $response->assertDontSee('Озеленение школьного двора');

        $draft = Event::query()->where('status', EventStatus::Draft->value)->firstOrFail();
        $user02 = User::query()->where('email', 'user02@ecocity.wsk')->firstOrFail();

        $this->actingAs($user02)->get('/events/'.$draft->id)->assertNotFound();
    }

    public function test_3_regular_user_gets_403_on_admin_event_routes_and_status_post(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $event1 = Event::query()->where('title', 'Субботник в Центральном парке')->firstOrFail();

        $this->actingAs($user01)->get('/events/new')->assertForbidden();
        $this->actingAs($user01)->get('/events/'.$event1->id.'/edit')->assertForbidden();
        $this->actingAs($user01)
            ->post('/events/'.$event1->id.'/status', ['status' => EventStatus::Cancelled->value])
            ->assertForbidden();
    }

    #[DataProvider('invalidTransitionsProvider')]
    public function test_5_every_invalid_status_transition_is_rejected(string $fromValue, string $toValue): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event = Event::query()->where('title', 'Озеленение школьного двора')->firstOrFail();
        $from = EventStatus::from($fromValue);
        $to = EventStatus::from($toValue);

        $event->status = $from;
        $event->save();

        $this->actingAs($admin)
            ->post('/events/'.$event->id.'/status', [
                'status' => $to->value,
                'comment' => 'Тестовая попытка недопустимого перехода статуса',
            ])
            ->assertRedirect('/events/'.$event->id)
            ->assertSessionHas('error', __('ecocity.messages.invalid_status_transition', [
                'from' => $from->label(),
                'to' => $to->label(),
            ]));

        $this->assertSame($from, $event->fresh()->status);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidTransitionsProvider(): array
    {
        $cases = [];
        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                if (! $from->canTransitionTo($to)) {
                    $cases["{$from->value}_to_{$to->value}"] = [$from->value, $to->value];
                }
            }
        }

        return $cases;
    }

    public function test_6_transition_to_completed_before_event_end_is_rejected(): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        // Мероприятие №4 в статусе «Регистрация закрыта», но дата проведения в будущем (D+2)
        $event4 = Event::query()->where('title', 'Высадка деревьев в сквере Победы')->firstOrFail();

        $this->actingAs($admin)
            ->post('/events/'.$event4->id.'/status', [
                'status' => EventStatus::Completed->value,
            ])
            ->assertSessionHas('error', __('ecocity.errors.event_not_finished_yet'));

        $this->assertSame(EventStatus::RegistrationClosed, $event4->fresh()->status);
    }

    public function test_7_registration_with_not_enough_seats_is_not_confirmed_and_counts_by_people(): void
    {
        // На №2 занято 8 из 15 (свободно 7). Уменьшим лимит до 10 (свободно 2), попробуем зарегистрировать «Листопад» (3 чел.)
        $event2 = Event::query()->where('title', 'Очистка берега реки Есиль')->firstOrFail();
        $event2->max_participants = 10;
        $event2->save();

        $user21 = User::query()->where('email', 'user21@ecocity.wsk')->firstOrFail();
        $listopad = Team::query()->where('name', 'Листопад')->firstOrFail();

        $this->actingAs($user21)
            ->post('/events/'.$event2->id.'/registrations')
            ->assertSessionHas('error', __('ecocity.messages.not_enough_seats', [
                'required' => 3,
                'available' => 2,
            ]));

        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event2->id,
            'team_id' => $listopad->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
    }

    public function test_8_registration_on_overlapping_event_is_rejected(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $event1 = Event::query()->where('title', 'Субботник в Центральном парке')->firstOrFail();
        $event2 = Event::query()->where('title', 'Очистка берега реки Есиль')->firstOrFail();

        $this->actingAs($user01)
            ->post('/events/'.$event2->id.'/registrations')
            ->assertSessionHas('error', __('ecocity.messages.time_overlap', [
                'team' => 'Зелёный патруль',
                'event' => $event1->title,
            ]));
    }

    public function test_9_registration_of_team_smaller_than_min_team_size_is_rejected_and_config_changes_behavior(): void
    {
        $event1 = Event::query()->where('title', 'Субботник в Центральном парке')->firstOrFail();
        $user26 = User::query()->where('email', 'user26@ecocity.wsk')->firstOrFail();

        $this->actingAs($user26)
            ->post('/events/'.$event1->id.'/registrations')
            ->assertSessionHas('error', __('ecocity.messages.team_too_small', ['min' => 2]));

        // Сценарий 20: изменение min_team_size в config/ecocity.php немедленно меняет поведение
        config()->set('ecocity.min_team_size', 4);
        $event2 = Event::query()->where('title', 'Очистка берега реки Есиль')->firstOrFail();
        $user21 = User::query()->where('email', 'user21@ecocity.wsk')->firstOrFail();

        $this->actingAs($user21)
            ->post('/events/'.$event2->id.'/registrations')
            ->assertSessionHas('error', __('ecocity.messages.team_too_small', ['min' => 4]));
    }

    public function test_10_registration_after_period_end_is_rejected_even_when_status_is_open(): void
    {
        $event2 = Event::query()->where('title', 'Очистка берега реки Есиль')->firstOrFail();
        $event2->registration_ends_at = now()->subMinute();
        $event2->save();

        $user21 = User::query()->where('email', 'user21@ecocity.wsk')->firstOrFail();

        $this->actingAs($user21)
            ->post('/events/'.$event2->id.'/registrations')
            ->assertSessionHas('error', __('ecocity.messages.registration_closed', ['event' => $event2->title]));
    }

    public function test_11_cancelling_registration_promotes_fitting_waitlist_teams_preserving_non_fitting_order(): void
    {
        $event3 = Event::query()->where('title', 'Чистые улицы Старого города')->firstOrFail();
        $user13 = User::query()->where('email', 'user13@ecocity.wsk')->firstOrFail();
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $patrol = Team::query()->where('name', 'Зелёный патруль')->firstOrFail();

        // Добавим ещё две команды в лист ожидания: «Чистый берег» (7) раньше, «Листопад» (3) позже
        $shore = Team::query()->where('name', 'Чистый берег')->firstOrFail();
        $listopad = Team::query()->where('name', 'Листопад')->firstOrFail();
        $user06 = User::query()->where('email', 'user06@ecocity.wsk')->firstOrFail();
        $user21 = User::query()->where('email', 'user21@ecocity.wsk')->firstOrFail();

        $this->actingAs($user06)->post('/events/'.$event3->id.'/registrations', ['waitlist' => 1]);
        $this->actingAs($user21)->post('/events/'.$event3->id.'/registrations', ['waitlist' => 1]);

        $unreadBefore = $user01->unreadNotifications()->count();

        // «Эко-десант» (8) отменяет регистрацию на №3 (лимит 10):
        // «Зелёный патруль» (5) подтверждается (занято 5), «Чистый берег» (7) НЕ помещается (остаётся в листе ожидания),
        // «Листопад» (3) помещается (занято 8) и тоже подтверждается!
        $this->actingAs($user13)
            ->post('/events/'.$event3->id.'/registrations/cancel')
            ->assertRedirect('/events/'.$event3->id);

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $patrol->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $shore->id,
            'status' => RegistrationStatus::Waitlisted->value,
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $listopad->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);

        $this->assertGreaterThan($unreadBefore, $user01->fresh()->unreadNotifications()->count());
    }

    public function test_18_cancelling_event_updates_all_registrations_and_queues_emails(): void
    {
        Queue::fake();

        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event3 = Event::query()->where('title', 'Чистые улицы Старого города')->firstOrFail();

        $this->actingAs($admin)
            ->post('/events/'.$event3->id.'/status', [
                'status' => EventStatus::Cancelled->value,
                'comment' => 'Сильное ухудшение погодных условий в районе проведения.',
            ])
            ->assertRedirect('/events/'.$event3->id);

        $this->assertSame(EventStatus::Cancelled, $event3->fresh()->status);
        $this->assertSame(
            0,
            EventRegistration::query()
                ->where('event_id', $event3->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                ->count()
        );

        Queue::assertPushed(SendQueuedMailable::class, function (SendQueuedMailable $job): bool {
            return $job->mailable instanceof EventCancelledMail;
        });
    }

    public function test_19_optimistic_locking_prevents_stale_overwrite(): void
    {
        $admin1 = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $admin2 = User::query()->where('email', 'admin2@ecocity.wsk')->firstOrFail();
        $event3 = Event::query()->where('title', 'Чистые улицы Старого города')->firstOrFail();
        $initialVersion = $event3->version;

        $payload = [
            'title' => 'Обновлённые чистые улицы',
            'direction_id' => $event3->direction_id,
            'description' => str_repeat('Подробное описание экологической акции в Старом городе. ', 2),
            'starts_at' => DateTimeHelper::formatInput($event3->starts_at),
            'ends_at' => DateTimeHelper::formatInput($event3->ends_at),
            'address' => $event3->address,
            'max_participants' => $event3->max_participants,
            'registration_starts_at' => DateTimeHelper::formatInput($event3->registration_starts_at),
            'registration_ends_at' => DateTimeHelper::formatInput($event3->registration_ends_at),
            'version' => $initialVersion,
        ];

        // Первый администратор сохраняет успешно
        $this->actingAs($admin1)
            ->put('/events/'.$event3->id, $payload)
            ->assertRedirect('/events/'.$event3->id);

        $this->assertSame('Обновлённые чистые улицы', $event3->fresh()->title);

        // Второй администратор отправляет устаревшую версию -> отказ с сообщением
        $payload['title'] = 'Перезапись второго администратора';
        $this->actingAs($admin2)
            ->put('/events/'.$event3->id, $payload)
            ->assertSessionHas('error', __('ecocity.messages.optimistic_lock'));

        $this->assertSame('Обновлённые чистые улицы', $event3->fresh()->title);
    }

    public function test_20_close_registrations_command_closes_expired_events_and_is_idempotent(): void
    {
        $event3 = Event::query()->where('title', 'Чистые улицы Старого города')->firstOrFail();
        $event3->registration_ends_at = now()->subMinutes(5);
        $event3->save();

        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 1')
            ->assertExitCode(0);

        $this->assertSame(EventStatus::RegistrationClosed, $event3->fresh()->status);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'status' => RegistrationStatus::WaitlistExpired->value,
        ]);
        $this->assertDatabaseHas('event_status_histories', [
            'event_id' => $event3->id,
            'is_system' => 1,
            'to_status' => EventStatus::RegistrationClosed->value,
        ]);

        // Повторный запуск ничего не меняет
        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 0')
            ->assertExitCode(0);
    }
}
