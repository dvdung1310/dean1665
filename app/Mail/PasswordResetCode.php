<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class PasswordResetCode extends Mailable
{
    public function __construct(public string $code) {}

    public function build(): self
    {
        return $this->subject('Mã đặt lại mật khẩu Dean1665')->text('auth.password-reset-email');
    }
}
