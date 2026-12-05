<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, User};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\Rule;

class JudgeAccountController extends Controller
{
    private const LEADERSHIP_ROLES = ['leader' => 'Tổ trưởng', 'deputy' => 'Tổ phó'];

    public function index(Request $request)
    {
        $query=User::query()->where('is_judge',true);
        if($keyword=trim((string)$request->q))$query->where(fn($q)=>$q->where('name','like','%'.$keyword.'%')->orWhere('email','like','%'.$keyword.'%'));
        $judges = $query->orderBy('name')->paginate(20)->withQueryString();
        $leaderships = DB::table('judge_leaderships as leadership')
            ->join('competitions', 'competitions.id', '=', 'leadership.competition_id')
            ->leftJoin('competition_categories as categories', 'categories.id', '=', 'leadership.category_id')
            ->leftJoin('competition_audiences as audiences', 'audiences.id', '=', 'leadership.audience_id')
            ->whereIntegerInRaw('leadership.user_id', $judges->pluck('id'))
            ->orderBy('competitions.name')
            ->get(['leadership.user_id', 'leadership.role', 'competitions.name as competition', 'categories.name as category', 'audiences.name as audience'])
            ->groupBy('user_id');
        return view('admin.judges.index', ['judges' => $judges, 'leaderships' => $leaderships, 'roles' => self::LEADERSHIP_ROLES]);
    }

    public function create() { return $this->form(new User); }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $leaderships = $this->validatedLeaderships($request);
        DB::transaction(function () use ($data, $leaderships) {
            $judge = User::create($data + ['is_judge' => true]);
            $this->saveLeaderships($judge, $leaderships);
        });
        return redirect()->route('admin.judge-accounts.index')->with('success','Đã tạo tài khoản cán bộ chấm thi.');
    }

    public function edit(Request $request, User $judge_account)
    {
        abort_unless($judge_account->is_judge,404);
        abort_if($judge_account->canAccessAdmin() && !$request->user()->is_admin, 403);
        return $this->form($judge_account);
    }

    public function update(Request $request, User $judge_account, CompetitionTableManager $tables)
    {
        abort_unless($judge_account->is_judge,404);
        abort_if($judge_account->canAccessAdmin() && !$request->user()->is_admin, 403);
        $data=$this->validated($request,$judge_account);if(blank($data['password']??null))unset($data['password']);
        $leaderships = $request->has('leaderships') ? $this->validatedLeaderships($request) : null;
        DB::transaction(function () use ($judge_account, $data, $leaderships) {
            $judge_account->update($data);
            if ($leaderships !== null) {
                $this->saveLeaderships($judge_account, $leaderships);
            }
        });
        foreach(Competition::all() as $competition){$table=$tables->table($competition,'judges');if(Schema::hasTable($table))DB::table($table)->where('user_id',$judge_account->id)->update(['name'=>$judge_account->name,'email'=>$judge_account->email,'updated_at'=>now()]);}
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
            'password' => [$judge ? 'nullable' : 'required', 'confirmed', ...\App\Support\StaffPassword::rules()],
        ]);
    }

    private function form(User $judge)
    {
        return view('admin.judges.form', [
            'judge' => $judge,
            'competitions' => Competition::with(['categories', 'audiences'])->orderBy('name')->get(),
            'leaderships' => $judge->exists
                ? DB::table('judge_leaderships')->where('user_id', $judge->id)->get()->keyBy('competition_id')
                : collect(),
            'roles' => self::LEADERSHIP_ROLES,
        ]);
    }

    private function validatedLeaderships(Request $request): array
    {
        $rows = $request->validate(['leaderships' => ['sometimes', 'array'], 'leaderships.*' => ['array:role,category_id,audience_id']]);
        $leaderships = [];
        foreach ($rows['leaderships'] ?? [] as $competitionId => $row) {
            if (blank($row['role'] ?? null)) {
                continue;
            }
            abort_unless(ctype_digit((string) $competitionId) && Competition::whereKey($competitionId)->exists(), 422);
            $key = 'leaderships.'.$competitionId;
            $data = $request->validate([
                $key.'.role' => ['required', Rule::in(array_keys(self::LEADERSHIP_ROLES))],
                $key.'.category_id' => ['nullable', 'required_without:'.$key.'.audience_id', 'integer', Rule::exists('competition_categories', 'id')->where('competition_id', $competitionId)],
                $key.'.audience_id' => ['nullable', 'integer', Rule::exists('competition_audiences', 'id')->where('competition_id', $competitionId)],
            ], [
                $key.'.category_id.required_without' => 'Hãy chọn lĩnh vực hoặc đối tượng dự thi cho tổ trưởng, tổ phó.',
            ])['leaderships'][$competitionId];
            $leaderships[] = [
                'competition_id' => $competitionId,
                'role' => $data['role'],
                'category_id' => $data['category_id'] ?? null,
                'audience_id' => $data['audience_id'] ?? null,
            ];
        }
        return $leaderships;
    }

    private function saveLeaderships(User $judge, array $leaderships): void
    {
        DB::table('judge_leaderships')->where('user_id', $judge->id)->delete();
        if ($leaderships) {
            DB::table('judge_leaderships')->insert(array_map(fn ($row) => $row + ['user_id' => $judge->id], $leaderships));
        }
    }
}
