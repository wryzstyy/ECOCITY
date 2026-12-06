<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class NotificationsAuditAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_read_own_notifications_and_gets_404_for_others(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user02 = User::query()->where('email', 'user02@ecocity.wsk')->firstOrFail();

        $this->assertSame(2, $user01->unreadNotifications()->count());

        $notif = $user01->unreadNotifications()->firstOrFail();

        // Попытка отметить чужое уведомление -> 404
        $this->actingAs($user02)
            ->post('/notifications/'.$notif->id.'/read')
            ->assertNotFound();

        // Отметка своего уведомления
        $this->actingAs($user01)
            ->post('/notifications/'.$notif->id.'/read')
            ->assertRedirect('/notifications');

        $this->assertSame(1, $user01->fresh()->unreadNotifications()->count());

        // Отметка всех уведомлений
        $this->actingAs($user01)
            ->post('/notifications/read-all')
            ->assertRedirect('/notifications');

        $this->assertSame(0, $user01->fresh()->unreadNotifications()->count());
    }

    public function test_audit_log_access_immutability_and_no_secrets(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        $this->actingAs($user01)->get('/audit')->assertForbidden();
        auth()->logout();

        // Выполним вход чтобы создать запись в аудите
        $this->post('/login', [
            'email' => 'admin@ecocity.wsk',
            'password' => 'adminpass',
        ]);

        $this->actingAs($admin)
            ->get('/audit')
            ->assertOk()
            ->assertSee('auth.login')
            ->assertDontSee('adminpass');

        $log = AuditLog::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_reports_and_csv_export_require_admin_and_return_correct_data(): void
    {
        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event5 = Event::query()->where('title', 'Весенняя уборка набережной')->firstOrFail();

        $this->actingAs($user01)->get('/reports')->assertForbidden();
        $this->actingAs($user01)->get('/reports/events/'.$event5->id.'.csv')->assertForbidden();

        $this->actingAs($admin)
            ->get('/reports')
            ->assertOk()
            ->assertSee('Сводный отчёт по направлениям')
            ->assertSee('Топ-10 волонтёров за период')
            ->assertSee('Айгерим Садыкова');

        $this->actingAs($admin)
            ->get('/reports/events/'.$event5->id)
            ->assertOk()
            ->assertSee('Весенняя уборка набережной')
            ->assertSee('Присутствовал')
            ->assertSee('Отсутствовал');

        $csvResponse = $this->actingAs($admin)->get('/reports/events/'.$event5->id.'.csv');
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Мероприятие;', $csv);
        $this->assertStringContainsString('Дата проведения', $csv);
        $this->assertStringContainsString('Команда;Участник;', $csv);
        $this->assertStringContainsString('Присутствовал', $csv);
        $this->assertStringContainsString('Отсутствовал', $csv);
    }
}
