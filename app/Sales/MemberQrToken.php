<?php

namespace App\Sales;

use App\Models\User;

/**
 * Short-lived signed member QR: {expires:10}{signature:15}{user_id}.
 * Digits only so keyboard-wedge scanners work under any keyboard layout,
 * and expiry stops screenshots being shared to farm points.
 */
final class MemberQrToken
{
    public const TTL_SECONDS = 300;

    public function issue(User $member): string
    {
        $expires = now()->addSeconds(self::TTL_SECONDS)->getTimestamp();

        return $expires.$this->sign($member->id, $expires).$member->id;
    }

    public function resolve(string $token): ?User
    {
        $token = strtr(trim($token), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (! preg_match('/^(\d{10})(\d{15})(\d{1,19})$/', $token, $parts)) {
            return null;
        }

        [, $expires, $signature, $userId] = $parts;
        $now = now()->getTimestamp();

        if ((int) $expires < $now
            || (int) $expires > $now + self::TTL_SECONDS
            || ! hash_equals($this->sign((int) $userId, (int) $expires), $signature)) {
            return null;
        }

        return User::query()
            ->whereKey((int) $userId)
            ->where('role', 'member')
            ->where('is_active', true)
            ->first();
    }

    private function sign(int $userId, int $expires): string
    {
        $hmac = hash_hmac('sha256', "member-qr|{$userId}|{$expires}", (string) config('app.key'));

        return str_pad((string) hexdec(substr($hmac, 0, 12)), 15, '0', STR_PAD_LEFT);
    }
}
