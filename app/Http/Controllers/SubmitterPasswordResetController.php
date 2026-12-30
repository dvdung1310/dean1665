<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetCode;
use App\Models\Submitter;
use App\Support\OfficerPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Mail, RateLimiter};
use Throwable;

/** Quên mật khẩu của cán bộ nộp bài: gửi mã OTP qua email, nhập mã cùng mật khẩu mới. Đóng theo công tắc đăng nhập. */
class SubmitterPasswordResetController extends Controller
{
    private const CHALLENGE = 'officer_password_reset';

    public function requestForm()
    {
        if (! OfficerPortal::loginEnabled()) return redirect(OfficerPortal::guestUrl());

        return response()->view('portal.password-reset', ['reset' => false])->header('Cache-Control', 'no-store');
    }

    public function send(Request $request)
    {
        if (! OfficerPortal::loginEnabled()) return redirect(OfficerPortal::guestUrl());
        $data = $request->validate(['email' => 'required|email|max:190']);
        $account = Submitter::where('email', trim($data['email']))->first();
        $code = (string) random_int(100000, 999999);
        $challenge = ['expires' => now()->addMinutes(5)->timestamp, 'attempts' => 0, 'code' => Hash::make($code)];

        // Email không có tài khoản vẫn đi tiếp như thường để không lộ email nào đã đăng ký.
        if ($account && RateLimiter::attempt('officer-reset-send:'.$account->id, 3, fn () => true, 300)) {
            try {
                Mail::mailer('smtp')->to($account->email)->send(new PasswordResetCode($code));
                $challenge['account_id'] = $account->id;
                $challenge['password_fingerprint'] = hash('sha256', $account->getAuthPassword());
            } catch (Throwable $error) {
                report($error);
            }
        }
        $request->session()->put(self::CHALLENGE, $challenge);

        return redirect()->route('portal.password.reset');
    }

    public function resetForm(Request $request)
    {
        if (! OfficerPortal::loginEnabled()) return redirect(OfficerPortal::guestUrl());
        if (! $request->session()->has(self::CHALLENGE)) return redirect()->route('portal.password.request');

        return response()->view('portal.password-reset', ['reset' => true])->header('Cache-Control', 'no-store');
    }

    public function reset(Request $request)
    {
        if (! OfficerPortal::loginEnabled()) return redirect(OfficerPortal::guestUrl());
        $challenge = $request->session()->get(self::CHALLENGE);
        if (! $challenge || now()->timestamp >= $challenge['expires'] || $challenge['attempts'] >= 5) {
            $request->session()->forget(self::CHALLENGE);

            return redirect()->route('portal.password.request')
                ->withErrors(['email' => 'Mã OTP đã hết hạn hoặc vượt số lần thử. Vui lòng yêu cầu mã mới.']);
        }

        $password = $request->validate(['password' => 'required|string|min:6|max:100|confirmed'], [
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
            'password.min' => 'Mật khẩu cần ít nhất 6 ký tự.',
        ])['password'];
        $code = $request->input('code');
        $challenge['attempts']++;
        $request->session()->put(self::CHALLENGE, $challenge);
        if (! is_string($code) || ! preg_match('/^\d{6}$/D', $code) || ! Hash::check($code, $challenge['code']) || ! isset($challenge['account_id'])) {
            return redirect()->route('portal.password.reset')->withErrors(['code' => 'Mã OTP không chính xác.']);
        }

        // Mã chỉ dùng một lần và mất hiệu lực nếu mật khẩu đã đổi từ lúc gửi mã.
        $request->session()->forget(self::CHALLENGE);
        $account = Submitter::find($challenge['account_id']);
        if (! $account || ! hash_equals($challenge['password_fingerprint'], hash('sha256', $account->getAuthPassword()))
            || ! Submitter::whereKey($account->id)->where('password', $account->getAuthPassword())
                ->update(['password' => Hash::make($password), 'remember_token' => null])) {
            return redirect()->route('portal.password.request')->withErrors(['email' => 'Vui lòng yêu cầu mã OTP mới.']);
        }

        return redirect()->route('portal.login')->with('success', 'Đã đổi mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
