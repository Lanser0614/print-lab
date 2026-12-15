<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelegramMiniAppTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '123456:local-test-token';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.telegram.mini_app_enabled', true);
        config()->set('services.telegram.bot_token', self::TOKEN);
        config()->set('services.telegram.mini_app_auth_ttl', 300);
    }

    private function signedData(int $timestamp, int $id = 123456789): string
    {
        $fields = [
            'auth_date' => (string) $timestamp,
            'query_id' => 'test-query',
            'user' => json_encode(['id' => $id, 'first_name' => 'Test'], JSON_THROW_ON_ERROR),
        ];
        ksort($fields);
        $check = implode("\n", array_map(fn ($key, $value) => $key.'='.$value, array_keys($fields), array_values($fields)));
        $fields['hash'] = hash_hmac('sha256', $check, hash_hmac('sha256', self::TOKEN, 'WebAppData', true));

        return http_build_query($fields);
    }

    public function test_valid_signed_data_logs_in_existing_telegram_user(): void
    {
        $user = User::factory()->create(['telegram_id' => 123456789]);

        $this->postJson('/ru/auth/telegram/mini-app', ['init_data' => $this->signedData(now()->timestamp)])
            ->assertOk()->assertJsonStructure(['redirect_to']);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_valid_signed_data_creates_customer(): void
    {
        $this->postJson('/uz/auth/telegram/mini-app', ['init_data' => $this->signedData(now()->timestamp)])
            ->assertOk();

        $this->assertDatabaseHas('users', ['telegram_id' => 123456789, 'locale' => 'uz']);
        $this->assertAuthenticated();
    }

    public function test_tampered_expired_future_and_duplicate_data_are_rejected(): void
    {
        $valid = $this->signedData(now()->timestamp);
        foreach ([
            str_replace('123456789', '987654321', $valid),
            $this->signedData(now()->timestamp - 301),
            $this->signedData(now()->timestamp + 31),
            $valid.'&auth_date='.now()->timestamp,
        ] as $invalid) {
            $this->postJson('/ru/auth/telegram/mini-app', ['init_data' => $invalid])->assertUnauthorized();
            $this->assertGuest();
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_disabled_feature_and_missing_token_fail_closed(): void
    {
        config()->set('services.telegram.bot_token', '');
        $data = ['init_data' => $this->signedData(now()->timestamp)];
        $this->postJson('/ru/auth/telegram/mini-app', $data)->assertUnauthorized();

        config()->set('services.telegram.mini_app_enabled', false);
        $this->get('/ru/mini-app')->assertNotFound();
        $this->postJson('/ru/auth/telegram/mini-app', $data)->assertNotFound();
    }

    public function test_local_demo_logs_in_only_dedicated_customer_and_reuses_it(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config()->set('services.telegram.mini_app_dev_mode', true);
        config()->set('services.telegram.driver', 'fake');

        $this->postJson('http://localhost/ru/auth/telegram/mini-app/demo')
            ->assertOk()->assertJsonStructure(['redirect_to']);
        $user = User::query()->where('email', 'miniapp-demo@printlab.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->telegram_id);
        $this->assertNull($user->password);

        $this->postJson('http://127.0.0.1/ru/auth/telegram/mini-app/demo')->assertOk();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_demo_is_denied_outside_local_even_when_flag_is_enabled(): void
    {
        config()->set('services.telegram.mini_app_dev_mode', true);
        $this->postJson('http://localhost/ru/auth/telegram/mini-app/demo')->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_is_denied_on_external_host_or_with_real_driver_or_disabled_flag(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config()->set('services.telegram.mini_app_dev_mode', true);
        config()->set('services.telegram.driver', 'fake');
        $this->postJson('https://printlab.uz/ru/auth/telegram/mini-app/demo')->assertNotFound();

        config()->set('services.telegram.driver', 'http');
        $this->postJson('http://localhost/ru/auth/telegram/mini-app/demo')->assertNotFound();

        config()->set('services.telegram.driver', 'fake');
        config()->set('services.telegram.mini_app_dev_mode', false);
        $this->postJson('http://localhost/ru/auth/telegram/mini-app/demo')->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_never_uses_an_admin_account(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config()->set('services.telegram.mini_app_dev_mode', true);
        config()->set('services.telegram.driver', 'fake');
        config()->set('filament-admin.emails', ['miniapp-demo@printlab.test']);
        $this->postJson('http://localhost/ru/auth/telegram/mini-app/demo')->assertForbidden();
        $this->assertGuest();
    }

    public function test_short_app_url_redirects_to_localized_entry(): void
    {
        $this->get('/app')->assertRedirect(route('mini-app.show', ['locale' => 'ru']));
    }

    public function test_entry_page_is_not_cacheable(): void
    {
        $response = $this->get('/ru/mini-app')->assertOk()->assertSee('telegram-web-app.js');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
}
