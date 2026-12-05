<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Competition;

class JudgeAuthController extends Controller
{
    public function entry(Request $request)
    {
        if(!Auth::check())return redirect()->route('judge.login');
        if(!Auth::user()->is_judge)return $this->rejectNonJudge($request);
        return redirect()->route('judge.projects');
    }
    public function competitionEntry(Request $request,Competition $competition)
    {
        if(!Auth::check())return redirect()->guest(route('judge.login'));
        if(!Auth::user()->is_judge)return $this->rejectNonJudge($request);
        return redirect()->route('judge.competition.projects',$competition);
    }
    public function create() { return view('judge.login'); }

    public function store(Request $request, StaffLoginController $login)
    {
        return $login->start($request, judge: true);
    }

    public function destroy(Request $request)
    {
        Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect()->route('judge.login');
    }

    private function rejectNonJudge(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('judge.login')->withErrors(['email'=>'Tài khoản này không có quyền truy cập cổng chấm thi.']);
    }
}
