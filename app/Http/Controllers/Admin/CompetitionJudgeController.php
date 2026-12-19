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
    /** Hai loại phân công: chấm Vòng bán kết và Ban giám khảo chấm Vòng chung kết. */
    public const STAGES = [
        'ban-ket' => ['label' => 'Phân công chấm bán kết', 'round' => 'bán kết', 'table' => 'project_judge'],
        'chung-ket' => ['label' => 'Phân công BGK chấm chung kết', 'round' => 'chung kết', 'table' => 'final_judge'],
    ];

    public function index(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        [$stage,$round,$pivot]=$this->stage($request,$competition,$tables);
        $judgesTable=$tables->table($competition,'judges');
        $judges=DB::table($judgesTable)->orderBy('name')->get();
        $projects=$this->eligibleProjects($competition,$tables,$round)->orderBy('title')->get(['id','code','title','category_id','audience_id','current_round_id','status']);
        $eligibleRounds=collect($round?[$round]:[]);
        $projectRoundIds=$projects->mapWithKeys(fn($project)=>[$project->id=>[(int)$project->current_round_id]]);
        $assignments=DB::table($pivot)->whereIn('project_id',$projects->pluck('id')->all()?:[0])->get()->groupBy('judge_id')->map(fn($items)=>$items->pluck('project_id')->map(fn($id)=>(int)$id)->all());
        $projectAssignmentCounts=DB::table($pivot)->selectRaw('project_id, COUNT(*) as total')->groupBy('project_id')->pluck('total','project_id');
        $projectJudges=DB::table($pivot)->whereIn('project_id',$projects->pluck('id')->all()?:[0])->orderBy('created_at')->get()->groupBy('project_id')->map(fn($items)=>$items->pluck('judge_id')->map(fn($id)=>(int)$id)->all());
        $scoredPairs=$this->scoredPairs($competition,$tables,$round,$projects->pluck('id'));
        $usedUserIds=$judges->pluck('user_id')->filter();$accounts=User::where('is_judge',true)->whereNotIn('id',$usedUserIds)->orderBy('name')->get();
        $categories=$competition->categories()->pluck('name','id');$audiences=$competition->audiences()->pluck('name','id');
        $stageCounts=collect(self::STAGES)->map(function($config)use($competition,$tables){$round=$this->round($competition,$tables,$config['round']);return $round?$this->eligibleProjects($competition,$tables,$round)->count():0;});
        $stages=self::STAGES;
        return view('admin.competitions.judges.index',compact('competition','judges','projects','assignments','projectAssignmentCounts','projectJudges','scoredPairs','accounts','categories','audiences','eligibleRounds','projectRoundIds','stage','stages','stageCounts','round'));
    }

    public function store(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        // Nhận nhiều cán bộ (user_ids) hoặc một cán bộ (user_id).
        if(!$request->has('user_ids')&&$request->filled('user_id'))$request->merge(['user_ids'=>[$request->input('user_id')]]);
        $data=$request->validate([
            'user_ids'=>['required','array','min:1'],'user_ids.*'=>['required','integer','distinct',Rule::exists('users','id')->where('is_judge',true)],
        ],['user_ids.required'=>'Chọn ít nhất một cán bộ để thêm.','user_ids.*.exists'=>'Có tài khoản không phải cán bộ chấm thi, vui lòng tải lại trang.']);
        $users=User::whereIn('id',$data['user_ids'])->orderBy('name')->get();
        DB::transaction(function()use($users,$competition,$tables){
            foreach($users as $user)DB::table($tables->table($competition,'judges'))->updateOrInsert(['user_id'=>$user->id],['name'=>$user->name,'email'=>$user->email,'year'=>(int)($competition->submission_ends_at?->format('Y')??now()->year),'is_active'=>true,'data'=>json_encode([]),'created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('success','Đã thêm '.$users->count().' cán bộ vào cuộc thi.');
    }

    public function assign(Request $request,Competition $competition,int $judge,CompetitionTableManager $tables)
    {
        [$stage,$round,$pivot]=$this->stage($request,$competition,$tables);
        abort_unless(DB::table($tables->table($competition,'judges'))->where('id',$judge)->exists(),404);
        $data=$request->validate(['project_ids'=>['nullable','array'],'project_ids.*'=>['integer']]);$ids=collect($data['project_ids']??[])->map(fn($id)=>(int)$id)->unique();$this->onlyEligible($competition,$tables,$round,$ids);
        $eligibleIds=$this->eligibleProjects($competition,$tables,$round)->pluck('id')->all();
        // Cặp đã nộp điểm luôn được giữ (như khi gỡ phân công).
        $scored=collect(array_keys($this->scoredPairs($competition,$tables,$round,collect($eligibleIds))))->filter(fn($key)=>str_ends_with($key,'-'.$judge))->map(fn($key)=>(int)explode('-',$key)[0]);
        $ids=$ids->merge($scored)->unique();
        // Chỉ thay phân công trong các dự án đang hiển thị ở vòng này; giữ nguyên phân công khác (vd. dự án đã sang vòng sau).
        DB::transaction(function()use($pivot,$judge,$ids,$eligibleIds){DB::table($pivot)->where('judge_id',$judge)->whereIn('project_id',$eligibleIds?:[0])->delete();if($ids->isNotEmpty())DB::table($pivot)->insert($ids->map(fn($id)=>['project_id'=>$id,'judge_id'=>$judge,'created_at'=>now(),'updated_at'=>now()])->all());});
        return redirect()->route('admin.competitions.judges.index',[$competition,'vong'=>$stage])->with('success','Đã cập nhật phân công dự án.');
    }

    public function bulkAssign(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        [$stage,$round,$pivot]=$this->stage($request,$competition,$tables);
        $data=$request->validate([
            'project_ids'=>['required','array','min:1'],'project_ids.*'=>['integer'],
            'judge_ids'=>['required','array','min:1'],'judge_ids.*'=>['integer',Rule::exists($tables->table($competition,'judges'),'id')],
        ]);
        $projectIds=collect($data['project_ids'])->map(fn($id)=>(int)$id)->unique();$this->onlyEligible($competition,$tables,$round,$projectIds);$judgeIds=collect($data['judge_ids'])->map(fn($id)=>(int)$id)->unique();$now=now();$rows=[];
        foreach($judgeIds as $judgeId)foreach($projectIds as $projectId)$rows[]=['project_id'=>$projectId,'judge_id'=>$judgeId,'created_at'=>$now,'updated_at'=>$now];
        DB::table($pivot)->insertOrIgnore($rows);
        return redirect()->route('admin.competitions.judges.index',[$competition,'vong'=>$stage])->with('success','Đã phân công '.$judgeIds->count().' cán bộ cho '.$projectIds->count().' dự án ('.self::STAGES[$stage]['label'].').');
    }

    /** [mã loại phân công, vòng thi, bảng phân công] */
    /** Gỡ phân công các cặp (dự án × cán bộ) đã chọn; cặp đã nộp điểm ở vòng này được giữ lại. */
    public function unassign(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        [$stage,$round,$pivot]=$this->stage($request,$competition,$tables);
        $data=$request->validate([
            'project_ids'=>['required','array','min:1'],'project_ids.*'=>['integer'],
            'judge_ids'=>['required','array','min:1'],'judge_ids.*'=>['integer'],
        ],['project_ids.required'=>'Chọn ít nhất một dự án.','judge_ids.required'=>'Chọn ít nhất một cán bộ.']);
        $projectIds=collect($data['project_ids'])->map(fn($id)=>(int)$id)->unique();$judgeIds=collect($data['judge_ids'])->map(fn($id)=>(int)$id)->unique();
        $pairs=DB::table($pivot)->whereIn('project_id',$projectIds->all())->whereIn('judge_id',$judgeIds->all())->get(['project_id','judge_id']);
        $scored=$this->scoredPairs($competition,$tables,$round,$projectIds);
        [$locked,$removable]=$pairs->partition(fn($pair)=>isset($scored[$pair->project_id.'-'.$pair->judge_id]));
        DB::transaction(function()use($pivot,$removable,$competition,$round){
            if($removable->isEmpty())return;
            foreach($removable as $pair)DB::table($pivot)->where(['project_id'=>$pair->project_id,'judge_id'=>$pair->judge_id])->delete();
            // Phiếu nháp của cặp đã gỡ không còn dùng được: xóa cùng (phiếu đã nộp không thuộc nhóm này).
            if($round)foreach($removable as $pair)\App\Models\ScoreSheet::where(['competition_id'=>$competition->id,'project_id'=>$pair->project_id,'judge_id'=>$pair->judge_id,'round_id'=>$round->id,'status'=>'draft'])->delete();
        });
        $message=$removable->isEmpty()?'Không có phân công nào được gỡ.':'Đã gỡ '.$removable->count().' lượt phân công ('.self::STAGES[$stage]['label'].').';
        if($locked->isNotEmpty())$message.=' Giữ lại '.$locked->count().' lượt vì cán bộ đã nộp điểm; cần mở lại phiếu hoặc xóa điểm trước khi gỡ.';
        $redirect=redirect()->route('admin.competitions.judges.index',[$competition,'vong'=>$stage]);
        return $removable->isEmpty()?$redirect->withErrors(['judge_ids'=>$message]):$redirect->with('success',$message);
    }

    /** Các cặp "projectId-judgeId" đã có điểm ở vòng này. */
    private function scoredPairs(Competition $competition,CompetitionTableManager $tables,?object $round,\Illuminate\Support\Collection $projectIds): array
    {
        if(!$round)return [];
        return DB::table($tables->table($competition,'scores'))->where('round_id',$round->id)->whereIn('project_id',$projectIds->all()?:[0])->whereNotNull('total_score')
            ->get(['project_id','judge_id'])->mapWithKeys(fn($row)=>[$row->project_id.'-'.$row->judge_id=>true])->all();
    }

    private function stage(Request $request,Competition $competition,CompetitionTableManager $tables): array
    {
        $stage=array_key_exists((string)$request->input('vong'),self::STAGES)?(string)$request->input('vong'):'ban-ket';
        $tables->ensureFinalJudgeTable($competition);
        return [$stage,$this->round($competition,$tables,self::STAGES[$stage]['round']),$tables->table($competition,self::STAGES[$stage]['table'])];
    }

    private function round(Competition $competition,CompetitionTableManager $tables,string $keyword): ?object
    {
        return DB::table($tables->table($competition,'rounds'))->orderBy('sort_order')->orderBy('id')->get()->first(fn($round)=>Str::contains(Str::lower($round->name),$keyword));
    }

    /** Dự án Hợp lệ đang ở đúng vòng thi. */
    private function eligibleProjects(Competition $competition,CompetitionTableManager $tables,?object $round)
    {
        return DB::table($tables->table($competition,'projects'))->whereIn('status',['submitted','reviewed'])
            ->whereIn('id',\App\Services\ProjectReviews::validIds($competition)->all()?:[0])
            ->where('current_round_id',$round?->id??0);
    }

    private function onlyEligible(Competition $competition,CompetitionTableManager $tables,?object $round,\Illuminate\Support\Collection $ids): void
    {
        $this->onlyValid($competition,$ids);
        $allowed=$this->eligibleProjects($competition,$tables,$round)->pluck('id')->map(fn($id)=>(int)$id);
        if($ids->diff($allowed)->isNotEmpty())throw \Illuminate\Validation\ValidationException::withMessages(['project_ids'=>'Chỉ phân công dự án Hợp lệ đang ở '.($round->name??'vòng thi này').'.']);
    }

    /** Chỉ hồ sơ đã thẩm định Hợp lệ mới được phân công chấm. */
    private function onlyValid(Competition $competition,\Illuminate\Support\Collection $ids): void
    {
        if($ids->diff(\App\Services\ProjectReviews::validIds($competition))->isNotEmpty())throw \Illuminate\Validation\ValidationException::withMessages(['project_ids'=>'Chỉ hồ sơ đã thẩm định Hợp lệ mới được đưa vào chấm.']);
    }

    public function destroy(Competition $competition,int $judge,CompetitionTableManager $tables)
    {
        $deleted=DB::table($tables->table($competition,'judges'))->where('id',$judge)->delete();abort_unless($deleted,404);return back()->with('success','Đã gỡ cán bộ khỏi cuộc thi.');
    }
}
