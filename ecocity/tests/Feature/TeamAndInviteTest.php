<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamAndInviteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_scenario_5_approve_user28_updates_events_and_cancels_other_requests(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user28 = User::query()->where('email', 'user28@ecocity.wsk')->firstOrFail();
        $patrol = Team::query()->where('name', 'Зелёный патруль')->firstOrFail();
        $desant = Team::query()->where('name', 'Эко-десант')->firstOrFail();

        $reqToPatrol = TeamJoinRequest::query()
            ->where('team_id', $patrol->id)
            ->where('user_id', $user28->id)
            ->where('status', TeamJoinRequestStatus::Pending->value)
            ->firstOrFail();

        $this->actingAs($user01)
            ->post('/teams/'.$patrol->id.'/requests/'.$reqToPatrol->id.'/approve')
            ->assertRedirect('/teams/'.$patrol->id);

        // В команде 6 человек
        $this->assertSame(6, $patrol->activeMemberships()->count());

        // На №1 занято 13 (6 + 7)
        $event1 = Event::query()->where('title', 'Субботник в Центральном парке')->firstOrFail();
        $this->assertSame(13, $event1->occupiedSeats());

        // Размер команды в листе ожидания №3 — 6
        $event3 = Event::query()->where('title', 'Чистые улицы Старого города')->firstOrFail();
        $waitReg = EventRegistration::query()
            ->where('event_id', $event3->id)
            ->where('team_id', $patrol->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->firstOrFail();
        $this->assertSame(6, $waitReg->participants_count);

        // Заявка user28 в «Эко-десант» аннулирована
        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $desant->id,
            'user_id' => $user28->id,
            'status' => TeamJoinRequestStatus::Cancelled->value,
        ]);
    }

    public function test_12_approve_request_exceeding_event_limit_is_blocked_and_rolls_back(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user28 = User::query()->where('email', 'user28@ecocity.wsk')->firstOrFail();
        $patrol = Team::query()->where('name', 'Зелёный патруль')->firstOrFail();
        $event1 = Event::query()->where('title', 'Субботник в Центральном парке')->firstOrFail();

        // Уменьшаем лимит до 12 (сейчас занято ровно 12: 5 + 7), чтобы новый участник не поместился
        $event1->max_participants = 12;
        $event1->save();

        $reqToPatrol = TeamJoinRequest::query()
            ->where('team_id', $patrol->id)
            ->where('user_id', $user28->id)
            ->firstOrFail();

        $this->actingAs($user01)
            ->post('/teams/'.$patrol->id.'/requests/'.$reqToPatrol->id.'/approve')
            ->assertRedirect('/teams/'.$patrol->id)
            ->assertSessionHas('error', __('ecocity.messages.roster_limit_exceeded', [
                'event' => $event1->title,
                'available' => 0,
                'required' => 1,
            ]));

        // Проверка полного отката транзакции
        $this->assertSame(5, $patrol->activeMemberships()->count());
        $this->assertSame(TeamJoinRequestStatus::Pending, $reqToPatrol->fresh()->status);
        $this->assertSame(12, $event1->fresh()->occupiedSeats());
    }

    public function test_13_member_cannot_leave_or_join_team_registered_on_closed_event(): void
    {
        $user21 = User::query()->where('email', 'user21@ecocity.wsk')->firstOrFail();
        $user22 = User::query()->where('email', 'user22@ecocity.wsk')->firstOrFail();
        $user27 = User::query()->where('email', 'user27@ecocity.wsk')->firstOrFail();
        $listopad = Team::query()->where('name', 'Листопад')->firstOrFail();
        $event4 = Event::query()->where('title', 'Высадка деревьев в сквере Победы')->firstOrFail();

        // Сценарий 6: капитан одобряет user27 -> отказ
        $req27 = TeamJoinRequest::query()
            ->where('team_id', $listopad->id)
            ->where('user_id', $user27->id)
            ->firstOrFail();

        $this->actingAs($user21)
            ->post('/teams/'.$listopad->id.'/requests/'.$req27->id.'/approve')
            ->assertSessionHas('error', __('ecocity.messages.roster_registration_closed', ['event' => $event4->title]));

        $this->assertSame(3, $listopad->activeMemberships()->count());
        $this->assertSame(TeamJoinRequestStatus::Pending, $req27->fresh()->status);

        // Сценарий 7 / Тест 13: user22 пытается покинуть «Листопад» -> отказ
        $this->actingAs($user22)
            ->post('/teams/'.$listopad->id.'/leave')
            ->assertSessionHas('error', __('ecocity.messages.roster_registration_closed', ['event' => $event4->title]));

        $this->assertSame(3, $listopad->activeMemberships()->count());
    }

    public function test_14_captain_cannot_leave_with_other_members_and_sole_captain_disbands(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $patrol = Team::query()->where('name', 'Зелёный патруль')->firstOrFail();

        $this->actingAs($user01)
            ->post('/teams/'.$patrol->id.'/leave')
            ->assertSessionHas('error', __('ecocity.messages.captain_cannot_leave'));

        $this->assertNull($patrol->fresh()->disbanded_at);

        // Единственный участник «Одиночка» расформировывает команду
        $user26 = User::query()->where('email', 'user26@ecocity.wsk')->firstOrFail();
        $solo = Team::query()->where('name', 'Одиночка')->firstOrFail();

        $this->actingAs($user26)
            ->post('/teams/'.$solo->id.'/leave')
            ->assertRedirect('/teams');

        $this->assertNotNull($solo->fresh()->disbanded_at);
        $this->assertSame(0, $solo->activeMemberships()->count());
    }

    public function test_15_expired_and_exhausted_invites_fail_and_guest_returns_to_invite_after_register(): void
    {
        // Просроченное приглашение -> 404 с единым сообщением
        $this->get('/invite/TESTINVITE0000000000000000000000000000002')
            ->assertNotFound()
            ->assertSee(__('ecocity.messages.invalid_invite'));

        // Гость открывает активное приглашение, регистрируется и возвращается на страницу приглашения
        $activeToken = 'TESTINVITE0000000000000000000000000000001';
        $this->get('/invite/'.$activeToken)
            ->assertOk()
            ->assertSee('Чистый берег');

        $registerResp = $this->post('/register', [
            'name' => 'Новый Участник',
            'email' => 'invited.new@example.kz',
            'phone' => '+7 (708) 555-44-33',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $registerResp->assertRedirect(url('/invite/'.$activeToken));

        $shore = Team::query()->where('name', 'Чистый берег')->firstOrFail();
        $this->post('/invite/'.$activeToken.'/accept')
            ->assertRedirect('/teams/'.$shore->id);

        $newUser = User::query()->where('email', 'invited.new@example.kz')->firstOrFail();
        $this->assertSame($shore->id, $newUser->currentTeam()?->id);

        // Исчерпанное приглашение -> 404
        $invite = TeamInvitation::query()
            ->where('token_hash', hash('sha256', $activeToken))
            ->firstOrFail();
        $invite->uses_count = $invite->max_uses;
        $invite->save();

        $user29 = User::query()->where('email', 'user29@ecocity.wsk')->firstOrFail();
        $this->actingAs($user29)
            ->get('/invite/'.$activeToken)
            ->assertNotFound()
            ->assertSee(__('ecocity.messages.invalid_invite'));
    }

    public function test_team_name_uniqueness_ignores_case_and_extra_spaces_and_allows_disbanded_reuse(): void
    {
        $user29 = User::query()->where('email', 'user29@ecocity.wsk')->firstOrFail();

        $this->actingAs($user29)
            ->post('/teams', [
                'name' => '  зелёный    патруль ',
                'description' => 'Попытка дубля',
            ])
            ->assertSessionHasErrors('name');

        // Название расформированной команды «Старая гвардия» можно использовать повторно
        $this->actingAs($user29)
            ->post('/teams', [
                'name' => 'Старая гвардия',
                'description' => 'Возрождение команды',
            ])
            ->assertRedirect();

        $this->assertSame('Старая гвардия', $user29->fresh()->currentTeam()?->name);
    }

    public function test_admin_gets_403_on_create_team_and_invite_pages(): void
    {
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        $this->actingAs($admin)->get('/teams/new')->assertForbidden();
        $this->actingAs($admin)->get('/invite/TESTINVITE0000000000000000000000000000001')->assertForbidden();
    }
}
