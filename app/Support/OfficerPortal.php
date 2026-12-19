<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Bật/tắt đăng ký và đăng nhập tài khoản cán bộ nộp bài (cấu hình trong Admin > Cấu hình).
 * Mặc định: mở đăng ký, tắt đăng nhập (giai đoạn đầu chưa ai có tài khoản).
 */
final class OfficerPortal
{
    public const REGISTER_KEY = 'officer.register_enabled';
    public const LOGIN_KEY = 'officer.login_enabled';

    public static function registerEnabled(): bool
    {
        return self::flag(self::REGISTER_KEY, true);
    }

    public static function loginEnabled(): bool
    {
        return self::flag(self::LOGIN_KEY, false);
    }

    /** Trang dành cho khách chưa đăng nhập: đăng nhập nếu mở, nếu không thì đăng ký, nếu cả hai tắt thì trang chủ. */
    public static function guestUrl(array $registerQuery = []): string
    {
        if (self::loginEnabled()) return route('portal.login');
        if (self::registerEnabled()) return route('portal.register', $registerQuery);

        return url('/');
    }

    private static function flag(string $key, bool $default): bool
    {
        $value = Setting::where('key', $key)->value('value');

        return $value === null || $value === '' ? $default : $value === '1';
    }
}
