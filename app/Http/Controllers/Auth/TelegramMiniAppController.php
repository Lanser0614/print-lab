<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Telegram\MiniAppInitData;
use App\UseCases\Auth\AttachGuestOrderRequestsUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class TelegramMiniAppController extends Controller
{
    public function show(): Response
    {
        abort_unless(config('services.telegram.mini_app_enabled'), 404);

        return response()->view('auth.mini-app')->header('Cache-Control', 'no-store, private');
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

        return response()->json(['redirect_to' => route('catalog.index')])
            ->header('Cache-Control', 'no-store, private');
    }
}
