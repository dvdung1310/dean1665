<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, User};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompetitionJudgeController extends Controller
{
    public function index(Competition $competition,CompetitionTableManager $tables)
    {
        $judgesTable=$tables->table($competition,'judges');$projectsTable=$tables->table($competition,'projects');$pivot=$tables->table($competition,'project_judge');$roundsTable=$tables->table($competition,'rounds');$scoresTable=$tables->table($competition,'scores');
        $rounds=DB::table($roundsTable)->orderBy('sort_order')->orderBy('id')->get();$semifinal=$rounds->first(fn($round)=>Str::contains(Str::lower($round->name),'bán kết'));$eligibleRounds=$semifinal?$rounds->filter(fn($round)=>(int)$round->sort_order>=(int)$semifinal->sort_order)->values():collect();
        $judges=DB::table($judgesTable)->orderBy('name')->get();$eligibleRoundIds=$eligibleRounds->pluck('id')->map(fn($id)=>(int)$id);$projects=DB::table($projectsTable)->whereIn('status',['submitted','reviewed'])->whereIn('current_round_id',$eligibleRoundIds)->orderBy('title')->get(['id','code','title','category_id','audience_id','current_round_id','status']);
        $projectRoundIds=$projects->mapWithKeys(fn($project)=>[$project->id=>[(int)$project->current_round_id]]);
        $assignments=DB::table($pivot)->get()->groupBy('judge_id')->map(fn($items)=>$items->pluck('project_id')->map(fn($id)=>(int)$id)->all());
        $projectAssignmentCounts=DB::table($pivot)->selectRaw('project_id, COUNT(*) as total')->groupBy('project_id')->pluck('total','project_id');
        $usedUserIds=$judges->pluck('user_id')->filter();$accounts=User::where('is_judge',true)->whereNotIn('id',$usedUserIds)->orderBy('name')->get();
        $categories=$competition->categories()->pluck('name','id');$audiences=$competition->audiences()->pluck('name','id');
        return view('admin.competitions.judges.index',compact('competition','judges','projects','assignments','projectAssignmentCounts','accounts','categories','audiences','eligibleRounds','projectRoundIds'));
    }

    public function store(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        $data=$request->validate(['user_id'=>['required','integer',Rule::exists('users','id')->where('is_judge',true)]]);$user=User::findOrFail($data['user_id']);
        DB::table($tables->table($competition,'judges'))->updateOrInsert(['user_id'=>$user->id],['name'=>$user->name,'email'=>$user->email,'year'=>(int)($competition->submission_ends_at?->format('Y')??now()->year),'is_active'=>true,'data'=>json_encode([]),'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Đã thêm cán bộ vào cuộc thi.');
    }

    public function assign(Request $request,Competition $competition,int $judge,CompetitionTableManager $tables)
    {
        $judges=$tables->table($competition,'judges');$projects=$tables->table($competition,'projects');$pivot=$tables->table($competition,'project_judge');abort_unless(DB::table($judges)->where('id',$judge)->exists(),404);
        $data=$request->validate(['project_ids'=>['nullable','array'],'project_ids.*'=>['integer',Rule::exists($projects,'id')]]);$ids=collect($data['project_ids']??[])->map(fn($id)=>(int)$id)->unique();
        DB::transaction(function()use($pivot,$judge,$ids){DB::table($pivot)->where('judge_id',$judge)->delete();if($ids->isNotEmpty())DB::table($pivot)->insert($ids->map(fn($id)=>['project_id'=>$id,'judge_id'=>$judge,'created_at'=>now(),'updated_at'=>now()])->all());});
        return back()->with('success','Đã cập nhật phân công dự án.');
    }

    public function bulkAssign(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        $judges=$tables->table($competition,'judges');$projects=$tables->table($competition,'projects');$pivot=$tables->table($competition,'project_judge');
        $data=$request->validate([
            'project_ids'=>['required','array','min:1'],'project_ids.*'=>['integer',Rule::exists($projects,'id')],
            'judge_ids'=>['required','array','min:1'],'judge_ids.*'=>['integer',Rule::exists($judges,'id')],
        ]);
        $projectIds=collect($data['project_ids'])->map(fn($id)=>(int)$id)->unique();$judgeIds=collect($data['judge_ids'])->map(fn($id)=>(int)$id)->unique();$now=now();$rows=[];
        foreach($judgeIds as $judgeId)foreach($projectIds as $projectId)$rows[]=['project_id'=>$projectId,'judge_id'=>$judgeId,'created_at'=>$now,'updated_at'=>$now];
        DB::table($pivot)->insertOrIgnore($rows);
        return back()->with('success','Đã phân công '.$judgeIds->count().' cán bộ cho '.$projectIds->count().' dự án.');
    }

    public function destroy(Competition $competition,int $judge,CompetitionTableManager $tables)
    {
        $deleted=DB::table($tables->table($competition,'judges'))->where('id',$judge)->delete();abort_unless($deleted,404);return back()->with('success','Đã gỡ cán bộ khỏi cuộc thi.');
    }
}
