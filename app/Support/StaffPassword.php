<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

final class StaffPassword
{
    public static function rules(): array
    {
        return [
            'bail',
            'string',
            Password::min(12)->mixedCase()->numbers()->symbols(),
            static function (string $attribute, string $value, \Closure $fail): void {
                if (strlen($value) > 72) {
                    $fail('Mật khẩu không được vượt quá 72 byte.');
                }
            },
        ];
    }
}
