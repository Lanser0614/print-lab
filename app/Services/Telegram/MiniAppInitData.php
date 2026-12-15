<?php

namespace App\Services\Telegram;

use App\Services\Telegram\Dto\TelegramUser;

final class MiniAppInitData
{
    public function validate(string $initData, string $botToken, int $ttl): ?TelegramUser
    {
        if ($botToken === '' || $ttl < 1 || strlen($initData) > 16384) {
            return null;
        }

        $fields = [];
        foreach (explode('&', $initData) as $part) {
            $pair = explode('=', $part, 2);
            if (count($pair) !== 2) {
                return null;
            }
            $key = urldecode($pair[0]);
            if (! preg_match('/^[a-zA-Z0-9_]+$/D', $key) || array_key_exists($key, $fields)) {
                return null;
            }
            $fields[$key] = urldecode($pair[1]);
        }

        $hash = $fields['hash'] ?? '';
        unset($fields['hash']);
        if (! preg_match('/^[a-f0-9]{64}$/D', $hash)) {
            return null;
        }

        ksort($fields, SORT_STRING);
        $check = implode("\n", array_map(
            fn (string $key, string $value): string => $key.'='.$value,
            array_keys($fields),
            array_values($fields),
        ));
        $secret = hash_hmac('sha256', $botToken, 'WebAppData', true);
        if (! hash_equals(hash_hmac('sha256', $check, $secret), $hash)) {
            return null;
        }

        $date = filter_var($fields['auth_date'] ?? null, FILTER_VALIDATE_INT);
        $now = now()->timestamp;
        if ($date === false || $date < $now - $ttl || $date > $now + 30) {
            return null;
        }

        $user = json_decode($fields['user'] ?? '', true);
        if (! is_array($user) || ! is_int($user['id'] ?? null) || $user['id'] <= 0) {
            return null;
        }

        $optional = static fn (string $key): ?string => is_string($user[$key] ?? null)
            ? mb_substr($user[$key], 0, 255) : null;

        return new TelegramUser(
            telegramId: $user['id'],
            firstName: $optional('first_name'),
            lastName: $optional('last_name'),
            username: $optional('username'),
            photoUrl: $optional('photo_url'),
        );
    }
}
