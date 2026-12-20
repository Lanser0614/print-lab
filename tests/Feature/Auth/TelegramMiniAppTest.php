<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductPrintArea;
use App\Models\OrderRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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
            ->assertOk()->assertJsonPath('redirect_to', '/ru/mini-app?screen=home');

        $this->assertAuthenticatedAs($user);
        $this->get('/ru/mini-app?screen=home')->assertOk()->assertSee('data-printlab-mini-app', false);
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

    private function postDemo(string $url): TestResponse
    {
        // Switching the app to local enables CSRF checks, including after session regeneration.
        $token = bin2hex(random_bytes(20));

        return $this->withSession(['_token' => $token])->postJson($url, ['_token' => $token]);
    }

    public function test_local_demo_logs_in_only_dedicated_customer_and_reuses_it(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config()->set('services.telegram.mini_app_dev_mode', true);
        config()->set('services.telegram.driver', 'fake');

        $this->postDemo('http://localhost/ru/auth/telegram/mini-app/demo')
            ->assertOk()->assertJsonPath('redirect_to', '/ru/mini-app?screen=home');
        $user = User::query()->where('email', 'miniapp-demo@printlab.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->telegram_id);
        $this->assertNull($user->password);

        $this->postDemo('http://127.0.0.1/ru/auth/telegram/mini-app/demo')->assertOk();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_demo_is_denied_outside_local_even_when_flag_is_enabled(): void
    {
        config()->set('services.telegram.mini_app_dev_mode', true);
        $this->postDemo('http://localhost/ru/auth/telegram/mini-app/demo')->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_is_denied_on_external_host_or_with_real_driver_or_disabled_flag(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config()->set('services.telegram.mini_app_dev_mode', true);
        config()->set('services.telegram.driver', 'fake');
        $this->postDemo('https://printlab.uz/ru/auth/telegram/mini-app/demo')->assertNotFound();

        config()->set('services.telegram.driver', 'http');
        $this->postDemo('http://localhost/ru/auth/telegram/mini-app/demo')->assertNotFound();

        config()->set('services.telegram.driver', 'fake');
        config()->set('services.telegram.mini_app_dev_mode', false);
        $this->postDemo('http://localhost/ru/auth/telegram/mini-app/demo')->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_never_uses_an_admin_account(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config()->set('services.telegram.mini_app_dev_mode', true);
        config()->set('services.telegram.driver', 'fake');
        config()->set('filament-admin.emails', ['miniapp-demo@printlab.test']);
        $this->postDemo('http://localhost/ru/auth/telegram/mini-app/demo')->assertForbidden();
        $this->assertGuest();
    }

    public function test_short_app_url_redirects_to_localized_entry(): void
    {
        $this->get('/app')->assertRedirect(route('mini-app.show', ['locale' => 'ru']));
    }

    public function test_mini_app_has_own_catalog_studio_profile_and_orders(): void
    {
        $user = User::factory()->create(['telegram_id' => 123456789]);
        $other = User::factory()->create();
        $ownOrder = OrderRequest::factory()->create(['user_id' => $user->id]);
        $otherOrder = OrderRequest::factory()->create(['user_id' => $other->id]);
        $product = Product::factory()->create(['is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'is_active' => true]);
        ProductPrintArea::factory()->create(['product_variant_id' => $variant->id, 'side' => 'front']);

        $this->postJson('/ru/auth/telegram/mini-app', ['init_data' => $this->signedData(now()->timestamp)])->assertOk();

        foreach (['home', 'catalog', 'studio', 'profile', 'orders'] as $screen) {
            $this->get('/ru/mini-app?screen='.$screen)->assertOk()
                ->assertSee('data-printlab-mini-app', false)->assertSee('data-screen="'.$screen.'"', false)
                ->assertDontSee('pl-topbar', false);
        }

        $this->get('/ru/mini-app?screen=studio')->assertSee($product->localizedName())
            ->assertSee('/ru/mini-app/studio/'.$product->slug, false)
            ->assertSee('/ru/mini-app/ai-studio/'.$product->slug, false)
            ->assertDontSee('/ru/constructor/v2/', false);
        $this->get('/ru/mini-app?screen=orders')->assertSee('#'.$ownOrder->id.' ·')->assertDontSee('#'.$otherOrder->id.' ·');
        $this->get('/ru/mini-app/studio/'.$product->slug)->assertOk()
            ->assertSee('constructor-mini-app', false)
            ->assertSee('@media all', false)
            ->assertSee('screen=orders', false)
            ->assertSee('/ru/mini-app/ai-studio/'.$product->slug, false)
            ->assertDontSee('<header class="site-header">', false);
        $this->get('/ru/mini-app/ai-studio/'.$product->slug)->assertOk()
            ->assertSee('studio-mini-app', false)
            ->assertSee('@media all', false)
            ->assertSee('/ru/mini-app/studio/'.$product->slug, false)
            ->assertDontSee('/ru/constructor/v2/', false);
        $this->get('/ru/constructor/v2/'.$product->slug)->assertOk()
            ->assertDontSee('class="constructor-v2 constructor-mini-app"', false)
            ->assertSee('@media (max-width: 768px)', false);
    }

    public function test_guest_cannot_enter_dedicated_editor_routes(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $this->get('/ru/mini-app/studio/'.$product->slug)
            ->assertRedirect(route('mini-app.show', ['screen' => 'studio']));
        $this->get('/ru/mini-app/ai-studio/'.$product->slug)
            ->assertRedirect(route('mini-app.show', ['screen' => 'studio']));
    }

    public function test_guest_and_unrelated_web_session_cannot_open_private_mini_app_shell(): void
    {
        $this->get('/ru/mini-app?screen=orders')->assertOk()->assertDontSee('data-printlab-mini-app', false);
        $this->actingAs(User::factory()->create())
            ->get('/ru/mini-app?screen=orders')->assertOk()->assertDontSee('data-printlab-mini-app', false);
    }

    public function test_entry_page_is_not_cacheable(): void
    {
        $response = $this->get('/ru/mini-app')->assertOk()->assertSee('telegram-web-app.js');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
}
