<?php

namespace App\Http\Controllers;

use App\Mail\LoginCode;
use App\Models\User;
use App\Support\StaffPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash, Mail, RateLimiter, Validator};
use Throwable;

class StaffLoginController extends Controller
{
    private const CHALLENGE = 'staff_login_challenge';

    public function start(Request $request, bool $judge = false)
    {
        $request->session()->forget(self::CHALLENGE);
        $credentials = $request->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:1024']);
        $guard = Auth::guard('web');
        if (!$guard->validate($credentials)) {
            return back()->withErrors(['email' => 'Email hoặc mật khẩu không chính xác.'])->onlyInput('email');
        }

        $user = $guard->getLastAttempted();
        if (!$this->allowed($user, $judge)) {
            return back()->withErrors(['email' => $judge
                ? 'Tài khoản không có quyền vào cổng chấm thi.'
                : 'Tài khoản không có quyền vào trang quản trị. Cán bộ chấm thi đăng nhập tại cổng chấm thi.'])->onlyInput('email');
        }

        if ($judge || $user->admin_otp_verified_at) {
            return $this->login($request, $user, $judge);
        }

        $key = 'staff-otp-send:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['email' => 'Bạn đã yêu cầu nhiều mã. Vui lòng thử lại sau một phút.'])->onlyInput('email');
        }
        RateLimiter::hit($key, 60);

        $code = (string) random_int(100000, 999999);
        try {
            Mail::mailer('smtp')->to($user->email)->send(new LoginCode($code));
        } catch (Throwable $error) {
            report($error);
            return back()->withErrors(['email' => 'Không gửi được mã xác thực. Vui lòng thử lại sau.'])->onlyInput('email');
        }

        $request->session()->regenerate(true);
        $request->session()->put(self::CHALLENGE, [
            'user_id' => $user->id,
            'account' => $this->fingerprint($user),
            'code' => Hash::make($code),
            'expires' => now()->addMinutes(5)->timestamp,
            'attempts' => 0,
            'change_password' => Validator::make($credentials, ['password' => StaffPassword::rules()])->fails(),
        ]);

        return redirect()->route('staff.otp');
    }

    public function show(Request $request)
    {
        $challenge = $request->session()->get(self::CHALLENGE);
        if (!$this->pendingUser($challenge)) {
            return $this->restart($request, $challenge);
        }

        return response()->view('auth.admin-otp', [
            'changePassword' => !isset($challenge['code']),
            'loginRoute' => 'login',
        ])->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request)
    {
        $challenge = $request->session()->get(self::CHALLENGE);
        $user = $this->pendingUser($challenge);
        if (!$user) {
            return $this->restart($request, $challenge);
        }

        if (isset($challenge['code'])) {
            // Read the code directly so failed validation never flashes it to the session.
            $code = $request->input('code');
            if (!is_string($code) || !preg_match('/^\d{6}$/D', $code) || !Hash::check($code, $challenge['code'])) {
                if (++$challenge['attempts'] >= 5) {
                    return $this->restart($request, $challenge);
                }
                $request->session()->put(self::CHALLENGE, $challenge);
                return back()->withErrors(['code' => 'Mã xác thực không đúng.']);
            }
            if ($challenge['change_password']) {
                unset($challenge['code']);
                $request->session()->regenerate(true);
                $request->session()->put(self::CHALLENGE, $challenge);
                return redirect()->route('staff.otp');
            }
        } else {
            $data = $request->validate(['password' => ['required', 'confirmed', ...StaffPassword::rules()]]);
            $user->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
        }

        if (!$user->admin_otp_verified_at) {
            $user->forceFill(['admin_otp_verified_at' => now()])->save();
        }

        return $this->login($request, $user, false);
    }

    private function allowed(User $user, bool $judge): bool
    {
        return $judge ? $user->is_judge : $user->canAccessAdmin();
    }

    private function pendingUser(?array $challenge): ?User
    {
        if (!$challenge || ($challenge['judge'] ?? false) || now()->timestamp >= $challenge['expires']) {
            return null;
        }
        $user = User::find($challenge['user_id']);

        return $user && $user->canAccessAdmin()
            && hash_equals($challenge['account'], $this->fingerprint($user)) ? $user : null;
    }

    private function fingerprint(User $user): string
    {
        return hash('sha256', $user->email."\n".$user->getAuthPassword());
    }

    private function login(Request $request, User $user, bool $judge)
    {
        $request->session()->forget(self::CHALLENGE);
        Auth::guard('web')->login($user);
        $request->session()->regenerate(true);
        $request->session()->put('staff_otp_user', $user->getAuthIdentifier());
        $request->session()->put('staff_judge_login', $judge);

        if ($judge) {
            return redirect()->intended(route('judge.projects'));
        }

        $request->session()->forget('url.intended');

        return redirect()->route($user->adminHomeRoute());
    }

    private function restart(Request $request, ?array $challenge)
    {
        $request->session()->forget(self::CHALLENGE);

        return redirect()->route(($challenge['judge'] ?? false) ? 'judge.login' : 'login')
            ->withErrors(['email' => 'Phiên xác thực đã hết hạn hoặc vượt số lần thử. Vui lòng đăng nhập lại.']);
    }
}
