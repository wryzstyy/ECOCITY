<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use App\Services\EventRegistrationService;
use App\Services\StatsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtendedScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_event_image_upload_generates_webp_thumb_and_full_with_gd(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $direction = Direction::query()->firstOrFail();

        $file = UploadedFile::fake()->image('park-photo.jpg', 1000, 800);

        $response = $this->actingAs($admin)->post('/events', [
            'title' => 'Экологический субботник с фото',
            'direction_id' => $direction->id,
            'description' => str_repeat('Подробное описание мероприятия с загрузкой фотографии. ', 2),
            'starts_at' => now('Asia/Almaty')->addDays(10)->format('Y-m-d\TH:i'),
            'ends_at' => now('Asia/Almaty')->addDays(10)->addHours(3)->format('Y-m-d\TH:i'),
            'address' => 'Центральный парк, Астана',
            'max_participants' => 25,
            'registration_starts_at' => now('Asia/Almaty')->addDays(1)->format('Y-m-d\TH:i'),
            'registration_ends_at' => now('Asia/Almaty')->addDays(9)->format('Y-m-d\TH:i'),
            'image' => $file,
        ]);

        $response->assertRedirect();

        $event = Event::query()->where('title', 'Экологический субботник с фото')->firstOrFail();
        $this->assertNotNull($event->image_thumb);
        $this->assertNotNull($event->image_full);
        $this->assertStringEndsWith('.webp', $event->image_thumb);
        $this->assertStringEndsWith('.webp', $event->image_full);
        $this->assertStringNotContainsString('park-photo', $event->image_thumb);

        Storage::disk('public')->assertExists($event->image_thumb);
        Storage::disk('public')->assertExists($event->image_full);

        $thumbInfo = getimagesizefromstring((string) Storage::disk('public')->get($event->image_thumb));
        $fullInfo = getimagesizefromstring((string) Storage::disk('public')->get($event->image_full));

        $this->assertSame(400, $thumbInfo[0]);
        $this->assertSame(225, $thumbInfo[1]);
        $this->assertSame(1200, $fullInfo[0]);
        $this->assertSame(675, $fullInfo[1]);
    }

    public function test_login_throttling_blocks_after_configured_attempts(): void
    {
        config()->set('ecocity.login_max_attempts', 2);

        for ($i = 0; $i < 2; $i++) {
            $this->post('/login', [
                'email' => 'user01@ecocity.wsk',
                'password' => 'wrongpass1',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'user01@ecocity.wsk',
            'password' => 'userpass1',
        ]);

        $response->assertSessionHasErrors('email');
        $error = session('errors')->first('email');
        $this->assertStringContainsString('Слишком много попыток входа. Повторите через', $error);
    }

    public function test_volunteer_form_rate_limit_returns_429(): void
    {
        config()->set('ecocity.volunteer_form_rate_limit', 2);
        $direction = Direction::query()->firstOrFail();

        for ($i = 1; $i <= 2; $i++) {
            $this->post('/volunteer', [
                'full_name' => 'Анна Смирнова',
                'email' => "ratelimit{$i}@example.kz",
                'phone' => '+7705555000'.$i,
                'participation_format' => 'individual',
                'direction_id' => $direction->id,
                'preferred_times' => ['weekends'],
                'consent' => '1',
            ])->assertRedirect('/volunteer/thanks');
        }

        $this->post('/volunteer', [
            'full_name' => 'Анна Смирнова',
            'email' => 'ratelimit3@example.kz',
            'phone' => '+77055550003',
            'participation_format' => 'individual',
            'direction_id' => $direction->id,
            'preferred_times' => ['weekends'],
            'consent' => '1',
        ])->assertStatus(429);
    }

    public function test_attendance_marking_works_within_7_days_and_flushes_stats_cache(): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event5 = Event::query()->where('title', 'Весенняя уборка набережной')->firstOrFail();

        // Сделаем дату окончания 2 дня назад, чтобы окно редактирования было открыто
        $event5->starts_at = now()->subDays(2)->subHours(3);
        $event5->ends_at = now()->subDays(2);
        $event5->save();

        $statsBefore = app(StatsService::class)->getPublicStats();
        $this->assertSame(10, $statsBefore['attended_volunteers']); // 4 + 6 из сидера

        // Отметим только первых 3 участников как присутствовавших
        $participantIds = $event5->confirmedRegistrations()
            ->with('participants')
            ->get()
            ->flatMap->participants
            ->take(3)
            ->pluck('id')
            ->all();

        $this->actingAs($admin)
            ->post('/events/'.$event5->id.'/attendance', ['attended' => $participantIds])
            ->assertRedirect('/events/'.$event5->id);

        $statsAfter = app(StatsService::class)->getPublicStats();
        $this->assertSame(3, $statsAfter['attended_volunteers']);

        // Через 8 дней редактирование заблокировано
        $event5->starts_at = now()->subDays(8)->subHours(3);
        $event5->ends_at = now()->subDays(8);
        $event5->save();

        $this->actingAs($admin)
            ->post('/events/'.$event5->id.'/attendance', ['attended' => []])
            ->assertSessionHas('error');
    }

    public function test_blocking_member_promotes_waitlisted_team_via_hotfix(): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event3 = Event::query()->where('title', 'Чистые улицы Старого города')->firstOrFail();
        // На №3 лимит 10, «Эко-десант» (8), «Зелёный патруль» (5) в листе ожидания.
        // Добавим «Городские садовники» (2) в лист ожидания и поднимем лимит до 10 -> сейчас свободно 2?
        // Чтобы «Городские садовники» (2) не поместились сначала, уменьшим лимит до 9 (занято 8, свободно 1).
        $event3->max_participants = 9;
        $event3->save();

        $user24 = User::query()->where('email', 'user24@ecocity.wsk')->firstOrFail();
        $gardeners = Team::query()->where('name', 'Городские садовники')->firstOrFail();
        $this->actingAs($user24)->post('/events/'.$event3->id.'/registrations', ['waitlist' => 1]);

        // Теперь блокируем обычного участника user20 из «Эко-десанта» -> размер становится 7, свободно 2 -> «Городские садовники» (2) автоматически подтверждаются!
        $user20 = User::query()->where('email', 'user20@ecocity.wsk')->firstOrFail();
        $this->actingAs($admin)
            ->post('/users/'.$user20->id.'/block', ['reason' => 'Систематическое нарушение правил'])
            ->assertRedirect();

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $gardeners->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
    }

    public function test_multiple_team_registrations_never_exceed_event_capacity(): void
    {
        $direction = Direction::query()->firstOrFail();
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        $event = new Event([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Тест лимита мест',
            'description' => str_repeat('Описание мероприятия для проверки строгого соблюдения лимита участников. ', 2),
            'starts_at' => now()->addDays(18),
            'ends_at' => now()->addDays(18)->addHours(3),
            'address' => 'Астана, тестовая площадка',
            'max_participants' => 10,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(15),
        ]);
        $event->status = EventStatus::RegistrationOpen;
        $event->save();

        $service = app(EventRegistrationService::class);
        $teams = Team::query()
            ->whereNull('disbanded_at')
            ->with('captainMembership.user')
            ->get();

        foreach ($teams as $team) {
            $captain = $team->captainMembership?->user;
            if ($captain === null) {
                continue;
            }
            try {
                $service->registerTeam($event, $team, $captain, false);
            } catch (\Throwable) {
                // Ожидаемые отказы при нехватке мест или малом размере команды
            }
        }

        $totalConfirmedSeats = (int) EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->sum('participants_count');

        $this->assertLessThanOrEqual(10, $totalConfirmedSeats);
        $this->assertGreaterThan(0, $totalConfirmedSeats);
    }

    public function test_list_pages_have_no_n_plus_one_queries(): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        foreach (['/events', '/teams', '/users', '/applications', '/audit'] as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->actingAs($admin)->get($url)->assertOk();

            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(15, $count, "Слишком много SQL-запросов ($count) на странице $url");
        }
    }
}
