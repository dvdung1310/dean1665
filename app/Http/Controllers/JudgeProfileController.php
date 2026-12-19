<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use App\Support\StaffPassword;

class JudgeProfileController extends Controller
{
    public function edit(Request $request)
    {
        $judge = $request->user();
        $tables = app(CompetitionTableManager::class);
        $involvements = collect();
        foreach (Competition::orderByDesc('submission_ends_at')->get() as $competition) {
            $judgesTable = $tables->table($competition, 'judges');
            if (!Schema::hasTable($judgesTable)) continue;
            $judgeId = DB::table($judgesTable)->where('user_id', $judge->id)->value('id');
            if (!$judgeId) continue;
            $finalTable = $tables->table($competition, 'final_judge');
            $involvements->push((object) [
                'competition' => $competition,
                'semifinal' => DB::table($tables->table($competition, 'project_judge'))->where('judge_id', $judgeId)->count(),
                'final' => Schema::hasTable($finalTable) ? DB::table($finalTable)->where('judge_id', $judgeId)->count() : 0,
                'panels' => \App\Models\JudgePanelMember::with('panel')->where('judge_id', $judgeId)
                    ->whereHas('panel', fn ($query) => $query->where('competition_id', $competition->id))->get(),
            ]);
        }

        return view('judge.profile', ['judge' => $judge, 'involvements' => $involvements]);
    }

    public function update(Request $request, CompetitionTableManager $tables)
    {
        $judge = $request->user();
        $requiresPassword = $request->filled('password') || $request->input('email') !== $judge->email;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($judge->id)],
            'current_password' => [Rule::requiredIf($requiresPassword), 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', ...StaffPassword::rules()],
        ], [
            'email.unique' => 'Email này đã được một tài khoản khác sử dụng.',
            'current_password.required' => 'Nhập mật khẩu hiện tại để đổi email hoặc mật khẩu.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'password.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.',
        ]);

        DB::transaction(function () use ($judge, $data, $tables) {
            $judge->fill(['name' => $data['name'], 'email' => $data['email']]);
            if ($judge->isDirty('email')) $judge->email_verified_at = null;
            if (filled($data['password'] ?? null)) $judge->password = $data['password'];
            $syncAssignments = $judge->isDirty(['name', 'email']);
            $judge->save();
            if (!$syncAssignments) return;

            foreach (Competition::cursor() as $competition) {
                $table = $tables->table($competition, 'judges');
                if (!Schema::hasTable($table)) continue;
                DB::table($table)->where('user_id', $judge->id)->update([
                    'name' => $judge->name,
                    'email' => $judge->email,
                    'updated_at' => now(),
                ]);
            }
        });

        if (filled($data['password'] ?? null)) $request->session()->regenerate();

        return redirect()->route('judge.profile.edit')->with('success', 'Đã cập nhật tài khoản của bạn.');
    }
}
