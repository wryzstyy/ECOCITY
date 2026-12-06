<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_registration_with_existing_email_in_different_case_is_rejected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Иван Иванов',
            'email' => '  USER01@ECOCITY.WSK  ',
            'phone' => '+7 (707) 999-88-77',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasErrors([
            'email' => __('ecocity.messages.email_taken'),
        ]);
    }

    #[DataProvider('phoneFormatsProvider')]
    public function test_phone_in_various_formats_is_saved_normalized(string $inputPhone, string $expectedNormalized): void
    {
        $response = $this->post('/register', [
            'name' => 'Тест Пользователь',
            'email' => 'newphoneuser@example.kz',
            'phone' => $inputPhone,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/teams');
        $this->assertDatabaseHas('users', [
            'email' => 'newphoneuser@example.kz',
            'phone' => $expectedNormalized,
        ]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function phoneFormatsProvider(): array
    {
        return [
            'formatted with parens' => ['+7 (705) 123-45-67', '+77051234567'],
            'starting with 8' => ['87051234568', '+77051234568'],
            'with spaces' => ['7 705 123 45 69', '+77051234569'],
            'already normalized' => ['+77051234570', '+77051234570'],
        ];
    }

    public function test_blocked_user_cannot_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'user30@ecocity.wsk',
            'password' => 'userpass1',
        ]);

        $response->assertSessionHasErrors([
            'email' => __('ecocity.messages.user_blocked'),
        ]);
        $this->assertGuest();
    }

    public function test_get_logout_returns_405(): void
    {
        $user = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();

        $this->actingAs($user)
            ->get('/logout')
            ->assertStatus(405);
    }

    public function test_user05_does_not_see_event5_in_profile_history(): void
    {
        $user05 = User::query()->where('email', 'user05@ecocity.wsk')->firstOrFail();

        $response = $this->actingAs($user05)->get('/profile');
        $response->assertOk();
        $response->assertDontSee('Весенняя уборка набережной');
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("script-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_user_with_temporary_password_is_redirected_to_password_change(): void
    {
        $user = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user->must_change_password = true;
        $user->save();

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect('/profile/password');
    }
}
