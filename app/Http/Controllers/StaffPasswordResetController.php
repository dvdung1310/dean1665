<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetCode;
use App\Models\User;
use App\Support\StaffPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Mail, RateLimiter, Validator};
use Throwable;

class StaffPasswordResetController extends Controller
{
    private const CHALLENGE = 'staff_password_reset';

    public function requestForm()
    {
        return response()->view('auth.password-reset', ['reset' => false])->header('Cache-Control', 'no-store');
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190']);
        $user = User::where('email', $data['email'])->first();
        $code = (string) random_int(100000, 999999);
        $challenge = ['expires' => now()->addMinutes(5)->timestamp, 'attempts' => 0, 'code' => Hash::make($code)];

        if ($user?->canAccessAdmin() && RateLimiter::attempt('staff-reset-send:'.$user->id, 3, fn () => true, 300)) {
            try {
                Mail::mailer('smtp')->to($user->email)->send(new PasswordResetCode($code));
                $challenge['user_id'] = $user->id;
                $challenge['password_fingerprint'] = hash('sha256', $user->getAuthPassword());
            } catch (Throwable $error) {
                report($error);
            }
        }

        $request->session()->put(self::CHALLENGE, $challenge);

        return redirect()->route('staff.password.reset');
    }

    public function resetForm(Request $request)
    {
        if (!$request->session()->has(self::CHALLENGE)) {
            return redirect()->route('staff.password.request');
        }

        return response()->view('auth.password-reset', ['reset' => true])->header('Cache-Control', 'no-store');
    }

    public function reset(Request $request)
    {
        $challenge = $request->session()->get(self::CHALLENGE);
        if (!$challenge || now()->timestamp >= $challenge['expires'] || $challenge['attempts'] >= 5) {
            $request->session()->forget(self::CHALLENGE);

            return redirect()->route('staff.password.request')
                ->withErrors(['email' => 'Mã OTP đã hết hạn hoặc vượt số lần thử. Vui lòng yêu cầu mã mới.']);
        }

        $validator = Validator::make($request->only('password', 'password_confirmation'), [
            'password' => ['required', 'confirmed', ...StaffPassword::rules()],
        ]);
        if ($validator->fails()) {
            return redirect()->route('staff.password.reset')->withErrors($validator);
        }
        $data = $validator->validated();
        $code = $request->input('code');
        $challenge['attempts']++;
        $request->session()->put(self::CHALLENGE, $challenge);

        if (!is_string($code) || !preg_match('/^\d{6}$/D', $code) || !Hash::check($code, $challenge['code']) || !isset($challenge['user_id'])) {
            return redirect()->route('staff.password.reset')->withErrors(['code' => 'Mã OTP không chính xác.']);
        }

        $request->session()->forget(self::CHALLENGE);
        $user = User::find($challenge['user_id']);
        if (!$user?->canAccessAdmin() || !hash_equals($challenge['password_fingerprint'], hash('sha256', $user->getAuthPassword()))
            || !User::whereKey($user->id)->where('password', $user->getAuthPassword())
                ->update(['password' => Hash::make($data['password']), 'remember_token' => null])) {
            return redirect()->route('staff.password.request')->withErrors(['email' => 'Vui lòng yêu cầu mã OTP mới.']);
        }

        $request->session()->regenerate(true);

        return redirect()->route('login')->with('password_reset_status', 'Đã đổi mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
