<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, JudgePanel, JudgePanelMember, User};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\Rule;

class JudgeAccountController extends Controller
{
    public function index(Request $request, CompetitionTableManager $tables)
    {
        $query=User::query()->where('is_judge',true);
        if($keyword=trim((string)$request->q))$query->where(fn($q)=>$q->where('name','like','%'.$keyword.'%')->orWhere('email','like','%'.$keyword.'%'));
        $judges = $query->orderBy('name')->paginate(20)->withQueryString();
        $memberships = collect();
        foreach (Competition::orderBy('name')->get() as $competition) {
            $table = $tables->table($competition, 'judges');
            if (!Schema::hasTable($table)) continue;
            $userOf = DB::table($table)->whereIntegerInRaw('user_id', $judges->pluck('id'))->pluck('user_id', 'id');
            if ($userOf->isEmpty()) continue;
            JudgePanelMember::with('panel')->whereIn('judge_id', $userOf->keys())
                ->whereHas('panel', fn ($q) => $q->where('competition_id', $competition->id))->get()
                ->each(fn ($member) => $memberships->push((object) ['user_id' => $userOf[$member->judge_id], 'competition' => $competition->name, 'panel' => $member->panel->name, 'role' => $member->role]));
        }
        return view('admin.judges.index', ['judges' => $judges, 'memberships' => $memberships->groupBy('user_id'), 'roles' => JudgePanelMember::ROLES]);
    }

    public function create(CompetitionTableManager $tables) { return $this->form(new User, $tables); }

    public function store(Request $request, CompetitionTableManager $tables)
    {
        $data = $this->validated($request);
        $panels = $this->validatedPanels($request, null, $tables);
        DB::transaction(function () use ($data, $panels, $tables) {
            $judge = User::create($data + ['is_judge' => true]);
            $this->savePanels($judge, $panels, $tables);
        });
        return redirect()->route('admin.judge-accounts.index')->with('success','Đã tạo tài khoản cán bộ chấm thi.');
    }

    public function edit(Request $request, User $judge_account, CompetitionTableManager $tables)
    {
        abort_unless($judge_account->is_judge,404);
        abort_if($judge_account->canAccessAdmin() && !$request->user()->is_admin, 403);
        return $this->form($judge_account, $tables);
    }

    public function update(Request $request, User $judge_account, CompetitionTableManager $tables)
    {
        abort_unless($judge_account->is_judge,404);
        abort_if($judge_account->canAccessAdmin() && !$request->user()->is_admin, 403);
        $data=$this->validated($request,$judge_account);if(blank($data['password']??null))unset($data['password']);
        $panels = $request->has('panels') ? $this->validatedPanels($request, $judge_account, $tables) : null;
        DB::transaction(function () use ($judge_account, $data, $panels, $tables) {
            $judge_account->update($data);
            foreach(Competition::all() as $competition){$table=$tables->table($competition,'judges');if(Schema::hasTable($table))DB::table($table)->where('user_id',$judge_account->id)->update(['name'=>$judge_account->name,'email'=>$judge_account->email,'updated_at'=>now()]);}
            if ($panels !== null) $this->savePanels($judge_account, $panels, $tables);
        });
        return redirect()->route('admin.judge-accounts.index')->with('success','Đã cập nhật tài khoản cán bộ chấm thi.');
    }

    public function destroy(Request $request, User $judge_account, CompetitionTableManager $tables)
    {
        abort_unless($judge_account->is_judge,404);
        abort_if($judge_account->canAccessAdmin() && !$request->user()->is_admin, 403);
        foreach(Competition::all() as $competition){$table=$tables->table($competition,'judges');if(Schema::hasTable($table)&&DB::table($table)->where('user_id',$judge_account->id)->exists())return back()->withErrors('Không thể xóa tài khoản đang được phân công chấm thi.');}
        $judge_account->delete();return back()->with('success','Đã xóa tài khoản cán bộ chấm thi.');
    }

    private function validated(Request $request,?User $judge=null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($judge?->id)],
            'work_unit' => ['nullable', 'string', 'max:255'],
            'password' => [$judge ? 'nullable' : 'required', 'confirmed', ...\App\Support\StaffPassword::rules()],
        ]);
    }

    private function form(User $judge, CompetitionTableManager $tables)
    {
        $competitions = Competition::with(['judgePanels.members', 'categories', 'audiences'])->orderBy('name')->get();
        $roles = collect();
        if ($judge->exists) {
            foreach ($competitions as $competition) {
                $judgeId = $this->competitionJudgeId($competition, $judge, $tables);
                if (!$judgeId) continue;
                foreach ($competition->judgePanels as $panel) {
                    if ($member = $panel->members->firstWhere('judge_id', $judgeId)) $roles[$panel->id] = $member->role;
                }
            }
        }
        $judgeNames = $competitions->mapWithKeys(fn ($competition) => [$competition->id => Schema::hasTable($tables->table($competition, 'judges')) ? DB::table($tables->table($competition, 'judges'))->pluck('name', 'id') : collect()]);

        return view('admin.judges.form', ['judge' => $judge, 'competitions' => $competitions, 'panelRoles' => $roles, 'roles' => JudgePanelMember::ROLES, 'judgeNames' => $judgeNames]);
    }

    /** panels[panel_id] = vai trò ('' = không tham gia). Trả về [panel_id => role|null]. */
    private function validatedPanels(Request $request, ?User $judge, CompetitionTableManager $tables): array
    {
        $request->validate(['panels' => ['sometimes', 'array'], 'panels.*' => ['nullable', Rule::in(array_keys(JudgePanelMember::ROLES))]], ['panels.*.in' => 'Vai trò trong tổ không hợp lệ.']);
        $input = collect($request->input('panels', []))->mapWithKeys(fn ($role, $id) => [(int) $id => filled($role) ? $role : null]);
        $panels = JudgePanel::with('members')->whereIn('id', $input->keys())->get()->keyBy('id');
        $errors = [];
        foreach ($input as $panelId => $role) {
            $panel = $panels->get($panelId);
            if (!$panel) continue;
            if ($role !== 'leader') continue;
            $myId = $judge ? $this->competitionJudgeId($panel->competition, $judge, $tables) : null;
            $leader = $panel->members->first(fn ($member) => $member->role === 'leader' && (int) $member->judge_id !== (int) $myId);
            if ($leader) {
                $name = DB::table($tables->table($panel->competition, 'judges'))->where('id', $leader->judge_id)->value('name');
                $errors['panels.'.$panelId] = $panel->name.' đã có tổ trưởng '.$name.'. Mỗi tổ chỉ có một tổ trưởng.';
            }
        }
        if ($errors) throw \Illuminate\Validation\ValidationException::withMessages($errors);
        return $input->filter(fn ($role, $id) => $panels->has($id))->all();
    }

    /** Đồng bộ vai trò của cán bộ trong các tổ; tự thêm cán bộ vào cuộc thi khi được xếp vào tổ. */
    private function savePanels(User $judge, array $panels, CompetitionTableManager $tables): void
    {
        foreach (JudgePanel::with('competition')->whereIn('id', array_keys($panels))->get() as $panel) {
            $role = $panels[$panel->id];
            $judgeId = $this->competitionJudgeId($panel->competition, $judge, $tables);
            if (!$judgeId && $role) {
                $judgeId = DB::table($tables->table($panel->competition, 'judges'))->insertGetId(['user_id' => $judge->id, 'name' => $judge->name, 'email' => $judge->email, 'year' => (int) ($panel->competition->submission_ends_at?->format('Y') ?? now()->year), 'is_active' => true, 'data' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
            }
            if (!$judgeId) continue;
            if ($role) JudgePanelMember::updateOrCreate(['judge_panel_id' => $panel->id, 'judge_id' => $judgeId], ['role' => $role]);
            else JudgePanelMember::where('judge_panel_id', $panel->id)->where('judge_id', $judgeId)->delete();
        }
    }

    private function competitionJudgeId(Competition $competition, User $judge, CompetitionTableManager $tables): ?int
    {
        $table = $tables->table($competition, 'judges');
        if (!Schema::hasTable($table)) return null;
        $id = DB::table($table)->where('user_id', $judge->id)->value('id');
        return $id ? (int) $id : null;
    }
}
