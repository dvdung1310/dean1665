<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class LoginCode extends Mailable
{
    public function __construct(public string $code) {}

    public function build(): self
    {
        return $this->subject('Mã xác thực đăng nhập Dean1665')->text('auth.otp-email');
    }
}
