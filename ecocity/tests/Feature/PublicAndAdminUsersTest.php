<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Enums\VolunteerApplicationStatus;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicAndAdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_and_seo_routes_work(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('EcoCity в цифрах')
            ->assertSee('Стать волонтёром');

        $this->get('/about')
            ->assertOk()
            ->assertSee('Уборка парков и скверов');

        $published = Event::query()->where('status', EventStatus::RegistrationOpen->value)->firstOrFail();
        $draft = Event::query()->where('status', EventStatus::Draft->value)->firstOrFail();

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('/events/'.$published->id);
        $sitemap->assertDontSee('/events/'.$draft->id);

        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $robots->assertSee('Disallow: /users');
        $robots->assertSee('Sitemap:');
    }

    public function test_volunteer_form_honeypot_does_not_save(): void
    {
        $before = VolunteerApplication::query()->count();
        $direction = Direction::query()->firstOrFail();

        $this->post('/volunteer', [
            'full_name' => 'Бот Спамов',
            'email' => 'bot@example.kz',
            'phone' => '+77070001122',
            'participation_format' => 'individual',
            'direction_id' => $direction->id,
            'preferred_times' => ['weekends'],
            'consent' => '1',
            'website' => 'http://spam.example',
        ])->assertRedirect('/volunteer/thanks');

        $this->assertSame($before, VolunteerApplication::query()->count());
    }

    public function test_approving_volunteer_application_creates_user_sends_mail_and_creates_team_join_request(): void
    {
        Mail::fake();

        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $app = VolunteerApplication::query()
            ->where('status', VolunteerApplicationStatus::Pending->value)
            ->where('team_name', 'Листопад')
            ->firstOrFail();

        $this->actingAs($admin)
            ->post('/applications/'.$app->id.'/approve')
            ->assertRedirect('/applications');

        $app->refresh();
        $this->assertSame(VolunteerApplicationStatus::Approved, $app->status);
        $this->assertNotNull($app->created_user_id);

        $createdUser = User::query()->findOrFail($app->created_user_id);
        $this->assertTrue($createdUser->must_change_password);

        Mail::assertSent(VolunteerApprovedMail::class, function (VolunteerApprovedMail $mail) use ($createdUser): bool {
            return $mail->hasTo($createdUser->email) && strlen($mail->temporaryPassword) === 12;
        });

        $listopad = Team::query()->where('name', 'Листопад')->firstOrFail();
        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $listopad->id,
            'user_id' => $createdUser->id,
            'status' => TeamJoinRequestStatus::Pending->value,
        ]);

        // Повторное рассмотрение запрещено
        $this->actingAs($admin)
            ->post('/applications/'.$app->id.'/approve')
            ->assertSessionHas('error', __('ecocity.messages.volunteer_application_already_reviewed', ['id' => $app->id]));
    }

    public function test_rejecting_volunteer_application_sends_mail(): void
    {
        Mail::fake();

        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $app = VolunteerApplication::query()
            ->where('status', VolunteerApplicationStatus::Pending->value)
            ->firstOrFail();

        $this->actingAs($admin)
            ->post('/applications/'.$app->id.'/reject', [
                'reason' => 'Недостаточно данных в заявке для подтверждения участия.',
            ])
            ->assertRedirect('/applications');

        Mail::assertSent(VolunteerRejectedMail::class, fn (VolunteerRejectedMail $mail) => $mail->hasTo($app->email));
    }

    public function test_regular_user_gets_403_on_users_and_applications(): void
    {
        $user = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();

        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/users/export.csv')->assertForbidden();
        $this->actingAs($user)->get('/applications')->assertForbidden();
    }

    public function test_admin_can_search_users_by_phone_and_export_csv(): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        $this->actingAs($admin)
            ->get('/users?q=87011000001')
            ->assertOk()
            ->assertSee('user01@ecocity.wsk');

        $csvResponse = $this->actingAs($admin)->get('/users/export.csv');
        $csvResponse->assertOk();
        $content = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Имя;Телефон;', $content);
    }
}
