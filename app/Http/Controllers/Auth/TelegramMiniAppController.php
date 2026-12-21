<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Product;
use App\Services\Telegram\MiniAppInitData;
use App\UseCases\Auth\AttachGuestOrderRequestsUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class TelegramMiniAppController extends Controller
{
    public function show(Request $request): Response
    {
        abort_unless(config('services.telegram.mini_app_enabled'), 404);

        $screen = $request->query('screen');
        $mode = $request->session()->get('mini_app_mode');
        $user = $request->user();
        if (is_string($screen) && in_array($screen, ['home', 'catalog', 'studio', 'orders', 'profile'], true)
            && $user !== null && $request->session()->get('mini_app_user_id') === $user->id
            && ($mode === 'telegram' || ($mode === 'demo' && $this->localDemoAllowed($request)))) {
            $products = Product::query()->where('is_active', true)
                ->whereHas('variants', fn ($query) => $query->where('is_active', true)->whereHas('printAreas'))
                ->with(['variants' => fn ($query) => $query->where('is_active', true)->whereHas('printAreas')->with('printAreas')->orderBy('id')])
                ->orderBy('id')->get();
            $orders = $screen === 'orders' ? $user->orderRequests()->with('items.product')->latest()->limit(50)->get() : collect();
            $drafts = in_array($screen, ['studio', 'profile'], true)
                ? $user->designDrafts()->with('product')->latest('updated_at')->get()
                : collect();

            return response()->view('mini-app.index', [
                'screen' => $screen,
                'products' => $products,
                'orders' => $orders,
                'drafts' => $drafts,
                'user' => $user,
                'isDemo' => $mode === 'demo',
            ])->header('Cache-Control', 'no-store, private');
        }

        return response()->view('auth.mini-app', [
            'localDemo' => $this->localDemoAllowed($request),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function localDemoAllowed(Request $request): bool
    {
        return app()->environment('local')
            && config('services.telegram.mini_app_enabled')
            && config('services.telegram.mini_app_dev_mode')
            && config('services.telegram.driver') === 'fake'
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]', '::1'], true);
    }

    public function demo(Request $request): JsonResponse
    {
        abort_unless($this->localDemoAllowed($request), 404);

        // Isolated local customer, never a real Telegram identity or administrator.
        $user = User::query()->firstOrCreate(
            ['email' => 'miniapp-demo@printlab.test'],
            ['name' => 'PrintLab Demo', 'locale' => app()->getLocale()],
        );

        abort_if($user->telegram_id !== null || $user->password !== null
            || in_array(strtolower((string) $user->email), config('filament-admin.emails', []), true), 403);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(['mini_app_user_id' => $user->id, 'mini_app_mode' => 'demo']);

        return response()->json(['redirect_to' => route('mini-app.show', ['screen' => 'home'], false)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function login(Request $request, MiniAppInitData $validator, AttachGuestOrderRequestsUseCase $attach): JsonResponse
    {
        abort_unless(config('services.telegram.mini_app_enabled'), 404);

        $data = $request->validate(['init_data' => ['required', 'string', 'max:16384']]);
        $telegramUser = $validator->validate(
            $data['init_data'],
            (string) config('services.telegram.bot_token'),
            (int) config('services.telegram.mini_app_auth_ttl'),
        );
        if ($telegramUser === null) {
            return response()->json(['message' => __('site.mini_app_auth_error')], 401);
        }

        // Never link by an unverified username, name or phone number.
        $user = User::query()->firstOrCreate(
            ['telegram_id' => $telegramUser->telegramId],
            [
                'name' => $telegramUser->firstName ?? $telegramUser->username ?? 'User',
                'first_name' => $telegramUser->firstName,
                'last_name' => $telegramUser->lastName,
                'telegram_username' => $telegramUser->username,
                'photo_url' => $telegramUser->photoUrl,
                'locale' => app()->getLocale(),
            ],
        );

        if ($user->phone !== null) {
            $attach->execute($user);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(['mini_app_user_id' => $user->id, 'mini_app_mode' => 'telegram']);

        return response()->json(['redirect_to' => route('mini-app.show', ['screen' => 'home'], false)])
            ->header('Cache-Control', 'no-store, private');
    }
}
