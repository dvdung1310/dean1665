<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Services\CompetitionTableManager;
use App\Services\JudgeProjectAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JudgePortalController extends Controller
{
    public function index(CompetitionTableManager $tables)
    {
        $items=$this->assignedProjects(Competition::all(),$tables);
        return view('judge.projects',['projects'=>$this->orderForJudge($items)]);
    }

    public function competitionIndex(Competition $competition,CompetitionTableManager $tables)
    {
        $items=$this->assignedProjects(collect([$competition]),$tables);
        return view('judge.projects',['projects'=>$this->orderForJudge($items),'selectedCompetition'=>$competition]);
    }

    public function show(Competition $competition,string $project,CompetitionTableManager $tables)
    {
        [$judge,$item]=$this->assigned($competition,$project,$tables);$item->route_slug=$this->projectSlug($item);$item->data=json_decode($item->data ?: '{}',true) ?: [];
        $rounds=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->orderBy('sort_order')->orderBy('id')->get()->map(function($round)use($item){$all=json_decode($round->criteria ?: '[]',true) ?: [];$round->criteria=array_values(array_filter($all,fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id));return $round;});$scores=DB::table($tables->table($competition,'scores'))->where('project_id',$item->id)->where('judge_id',$judge->id)->get()->map(function($score){$score->criteria_scores=json_decode($score->criteria_scores ?: '[]',true) ?: [];return $score;})->keyBy('round_id');
        $members=DB::table($tables->table($competition,'members'))->where('project_id',$item->id)->orderBy('id')->get()->map(function($member){$member->data=json_decode($member->data ?: '{}',true) ?: [];return $member;});
        $documents=DB::table($tables->table($competition,'documents'))->where('project_id',$item->id)->orderBy('id')->get();
        $category=$competition->categories()->find($item->category_id);
        $audience=$competition->audiences()->find($item->audience_id);
        return view('judge.show',compact('competition','item','rounds','scores','members','documents','category','audience'));
    }

    public function score(Request $request,Competition $competition,string $project,CompetitionTableManager $tables)
    {
        [$judge,$item]=$this->assigned($competition,$project,$tables);$rounds=$tables->table($competition,'rounds');$data=$request->validate(['round_id'=>['required','integer',Rule::exists($rounds,'id')->where('name','Vòng bán kết')],'criteria_scores'=>['nullable','array'],'comments'=>['nullable','string','max:3000']]);
        $round=DB::table($rounds)->where('id',$data['round_id'])->firstOrFail();$criteria=collect(json_decode($round->criteria ?: '[]',true) ?: [])->filter(fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id)->keyBy('id');$parentIds=$criteria->pluck('parent_id')->filter()->unique();$leafCriteria=$criteria->reject(fn($criterion,$id)=>$parentIds->contains($id));$values=[];
        foreach($leafCriteria as $id=>$criterion){$value=$data['criteria_scores'][$id]??null;validator(['score'=>$value],['score'=>['required','numeric','min:0','max:'.(float)$criterion['max_score']]],['score.required'=>'Vui lòng nhập đủ điểm cho các tiêu chí.','score.max'=>'Điểm tiêu chí không được vượt quá điểm tối đa.'])->validate();$values[$id]=(float)$value;}
        $calculate=function(string $id)use(&$calculate,$criteria,&$values){if(array_key_exists($id,$values))return $values[$id];$children=$criteria->filter(fn($item)=>($item['parent_id']??null)===$id);return $values[$id]=$children->sum(fn($child)=>$calculate($child['id']));};
        $roots=$criteria->filter(fn($criterion)=>blank($criterion['parent_id']??null));$total=$roots->sum(fn($criterion)=>$calculate($criterion['id']));
        DB::table($tables->table($competition,'scores'))->updateOrInsert(['project_id'=>$item->id,'round_id'=>$data['round_id'],'judge_id'=>$judge->id],['criteria_scores'=>json_encode($values),'total_score'=>$total,'comments'=>$data['comments']??null,'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Đã lưu điểm dự án.');
    }

    public function analyze(Request $request, Competition $competition, string $project, CompetitionTableManager $tables, JudgeProjectAnalysis $analysis)
    {
        [, $item] = $this->assigned($competition, $project, $tables);
        $data = $request->validate([
            'round_id' => ['required_with:criterion_id', 'integer'],
            'criterion_id' => ['nullable', 'required_with:round_id', 'string', 'max:80'],
        ]);

        $criterion = null;
        if (isset($data['criterion_id'])) {
            $round = DB::table($tables->table($competition, 'rounds'))
                ->where('name', 'Vòng bán kết')->where('id', $data['round_id'])->first();
            abort_unless($round, 404);
            $criterion = collect(json_decode($round->criteria ?: '[]', true) ?: [])
                ->first(fn (array $entry) => (int) ($entry['audience_id'] ?? 0) === (int) $item->audience_id
                    && (string) $entry['id'] === $data['criterion_id']);
            abort_unless($criterion, 404);
        }

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => 'Tính năng phân tích AI chưa được cấu hình trên máy chủ.'], 503);
        }

        $documents = DB::table($tables->table($competition, 'documents'))
            ->where('project_id', $item->id)->orderBy('id')->get();
        $categoryName = $competition->categories()->whereKey($item->category_id)->value('name');
        $result = $analysis->run($item, $documents, $criterion, $categoryName);

        return $result
            ? response()->json($result)->header('Cache-Control', 'no-store')
            : response()->json(['message' => 'Chưa phân tích được hồ sơ. Vui lòng thử lại sau.'], 503);
    }

    private function assigned(Competition $competition,string $project,CompetitionTableManager $tables): array
    {
        $projects=DB::table($tables->table($competition,'projects'))->get();
        $item=ctype_digit($project) ? $projects->firstWhere('id',(int)$project) : $projects->first(fn($item)=>$this->projectSlug($item)===$project);
        abort_unless($item,404);
        $judge=DB::table($tables->table($competition,'judges'))->where('user_id',auth()->id())->where('is_active',true)->first();abort_unless($judge,403);$allowed=DB::table($tables->table($competition,'project_judge'))->where('judge_id',$judge->id)->where('project_id',$item->id)->exists();abort_unless($allowed,403);return[$judge,$item];
    }
    private function assignedProjects($competitions,CompetitionTableManager $tables)
    {
        $items=collect();foreach($competitions as $competition){$judges=$tables->table($competition,'judges');$pivot=$tables->table($competition,'project_judge');$projects=$tables->table($competition,'projects');if(!Schema::hasTable($pivot))continue;$judge=DB::table($judges)->where('user_id',auth()->id())->where('is_active',true)->first();if(!$judge)continue;$semifinalId=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');$scoreByProject=DB::table($tables->table($competition,'scores'))->where('judge_id',$judge->id)->when($semifinalId,fn($query)=>$query->where('round_id',$semifinalId))->pluck('total_score','project_id');$categoryNames=$competition->categories()->pluck('name','id');$audienceNames=$competition->audiences()->pluck('name','id');$assigned=DB::table($pivot)->join($projects,$projects.'.id','=',$pivot.'.project_id')->where($pivot.'.judge_id',$judge->id)->select($projects.'.*')->get();foreach($assigned as $project){$data=json_decode($project->data ?: '{}',true) ?: [];$image=collect($data['project_images']??[])->first() ?: ($data['team_image']??null);$project->competition=$competition;$project->route_slug=$this->projectSlug($project);$project->image_url=$image?'/storage/'.ltrim($image,'/'):null;$project->category_name=$categoryNames[$project->category_id]??'Chưa xác định';$project->audience_name=$audienceNames[$project->audience_id]??'Chưa xác định';$project->judge_score=$scoreByProject[$project->id]??null;$items->push($project);}}return $items;
    }

    /** Chưa chấm lên trên (mới nộp trước), đã chấm xuống dưới (điểm cao trước). */
    private function orderForJudge($items)
    {
        return $items->sort(function ($a, $b) {
            $aScored = $a->judge_score !== null;
            $bScored = $b->judge_score !== null;
            if ($aScored !== $bScored) {
                return $aScored <=> $bScored;
            }
            if ($aScored && (float) $a->judge_score !== (float) $b->judge_score) {
                return (float) $b->judge_score <=> (float) $a->judge_score;
            }

            return strcmp((string) $b->submitted_at, (string) $a->submitted_at);
        })->values();
    }

    private function projectSlug(object $project): string
    {
        return Str::slug($project->title).'-'.Str::lower($project->code);
    }
}
