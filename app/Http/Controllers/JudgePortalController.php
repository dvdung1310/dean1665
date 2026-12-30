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
    /** Hai vòng chấm của cổng giám khảo: bảng phân công và vòng tương ứng. */
    public const STAGES = [
        'ban-ket' => ['label' => 'Bán kết', 'round' => 'Vòng bán kết', 'table' => 'project_judge'],
        'chung-ket' => ['label' => 'Chung kết', 'round' => 'Vòng chung kết', 'table' => 'final_judge'],
    ];

    /** Vòng này có chấm điểm dự án không: phiếu Vòng chung kết đang tạm ẩn (config judging.final_project_scoring). */
    public static function scoresProjects(string $stage): bool
    {
        return $stage!=='chung-ket'||config('judging.final_project_scoring');
    }

    public function index(Request $request,CompetitionTableManager $tables)
    {
        return $this->listing($request,Competition::all(),$tables);
    }

    public function competitionIndex(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        return $this->listing($request,collect([$competition]),$tables,$competition);
    }

    private function listing(Request $request,$competitions,CompetitionTableManager $tables,?Competition $selected=null)
    {
        $byStage=collect(self::STAGES)->map(fn($stage,$key)=>$this->orderForJudge($this->assignedProjects($competitions,$tables,$key)));
        $stage=$request->query('vong');
        // Vòng không hợp lệ hoặc không được giao thì chuyển sang vòng có dự án (bán kết ưu tiên).
        if(!isset(self::STAGES[$stage])||$byStage[$stage]->isEmpty())$stage=$byStage->filter->isNotEmpty()->keys()->first()??'ban-ket';
        return view('judge.projects',['projects'=>$byStage[$stage],'stage'=>$stage,'talentStage'=>!self::scoresProjects($stage),'stageCounts'=>$byStage->map->count(),'selectedCompetition'=>$selected,'managedPanels'=>JudgePanelScoreController::managedPanels($competitions,$tables),'slotTransferCompetitions'=>$competitions->filter(fn($competition)=>app(\App\Services\SlotTransfers::class)->panelsFor($competition,$request->user())->isNotEmpty())->values()]);
    }

    public function show(Request $request,Competition $competition,string $project,CompetitionTableManager $tables)
    {
        [$judge,$item,$stages]=$this->assigned($competition,$project,$tables);$item->route_slug=$this->projectSlug($item);$item->data=json_decode($item->data ?: '{}',true) ?: [];
        $stage=$request->query('vong');
        if($stage!==null)abort_unless(in_array($stage,$stages,true),403,'Bạn không được phân công chấm vòng này.');
        $stage??=$stages[0];
        $rounds=DB::table($tables->table($competition,'rounds'))->where('name',self::STAGES[$stage]['round'])->orderBy('sort_order')->orderBy('id')->get()->map(function($round)use($item){$all=json_decode($round->criteria ?: '[]',true) ?: [];$round->criteria=array_values(array_filter($all,fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id));return $round;});$scores=DB::table($tables->table($competition,'scores'))->where('project_id',$item->id)->where('judge_id',$judge->id)->get()->map(function($score){$score->criteria_scores=json_decode($score->criteria_scores ?: '[]',true) ?: [];return $score;})->keyBy('round_id');
        $members=DB::table($tables->table($competition,'members'))->where('project_id',$item->id)->orderBy('id')->get()->map(function($member){$member->data=json_decode($member->data ?: '{}',true) ?: [];return $member;});
        $documents=DB::table($tables->table($competition,'documents'))->where('project_id',$item->id)->orderBy('id')->get();
        $category=$competition->categories()->find($item->category_id);
        $audience=$competition->audiences()->find($item->audience_id);
        $sheetService=app(\App\Services\ScoreSheets::class);
        $sheets=$rounds->mapWithKeys(fn($round)=>[$round->id=>$sheetService->sheet($competition,(int)$item->id,(int)$round->id,(int)$judge->id)?->load('events.user')]);
        // Vòng chung kết: giám khảo chọn dự án vào Talent Pool (bước 1) rồi mới chấm cá nhân từng thành viên theo 05 tiêu chí (bước 2).
        $talentStage=$stage==='chung-ket';
        $talentChoice=$talentStage?app(\App\Services\TalentJudging::class)->choiceOf($competition,(int)$item->id,(int)$judge->id):null;
        $talentOpen=$talentChoice===true;
        $talentCriteria=$talentOpen?$competition->talentCriteria():[];
        $talentScores=$talentOpen?app(\App\Services\TalentJudging::class)->forJudge($competition,(int)$item->id,(int)$judge->id):collect();
        $semifinal=$stage==='chung-ket'?$this->semifinalScore($competition,$item,$tables):null;
        $projectScoring=self::scoresProjects($stage);
        if(!$projectScoring)$rounds=collect();
        return view('judge.show',compact('talentStage','talentChoice','projectScoring','semifinal','competition','item','rounds','scores','members','documents','category','audience','sheets','stage','stages','talentOpen','talentCriteria','talentScores'));
    }

    /** Điểm trung bình Vòng bán kết của dự án (các phiếu đã nộp) để giám khảo chung kết tham khảo; average null khi chưa có điểm. */
    private function semifinalScore(Competition $competition,object $item,CompetitionTableManager $tables): object
    {
        $round=DB::table($tables->table($competition,'rounds'))->where('name',self::STAGES['ban-ket']['round'])->first();
        $totals=$round?DB::table($tables->table($competition,'scores'))->where('project_id',$item->id)->where('round_id',$round->id)->whereNotNull('total_score')->pluck('total_score'):collect();
        $criteria=collect(json_decode($round?->criteria ?: '[]',true) ?: [])->filter(fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id);
        $parents=$criteria->pluck('parent_id')->filter();
        return (object)['average'=>$totals->isEmpty()?null:round($totals->avg(),2),'judges'=>$totals->count(),'max'=>(float)$criteria->reject(fn($criterion)=>$parents->contains($criterion['id']))->sum('max_score')];
    }

    public function score(Request $request,Competition $competition,string $project,CompetitionTableManager $tables,\App\Services\ScoreSheets $sheets)
    {
        [$judge,$item,$stages]=$this->assigned($competition,$project,$tables);$rounds=$tables->table($competition,'rounds');
        $data=$request->validate(['round_id'=>['required','integer',Rule::exists($rounds,'id')->whereIn('name',$this->roundNames(array_filter($stages,self::scoresProjects(...))))],'criteria_scores'=>['nullable','array'],'comments'=>['nullable','string','max:3000'],'action'=>['nullable',Rule::in(['draft','submit'])]]);
        $round=DB::table($rounds)->where('id',$data['round_id'])->firstOrFail();
        $criteria=collect(json_decode($round->criteria ?: '[]',true) ?: [])->filter(fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id)->keyBy('id');
        $submit=($data['action']??'submit')==='submit';
        $sheets->save($competition,$item,$round,(int)$judge->id,$criteria,$data,$submit,$request->user());
        return back()->with('success',$submit?'Đã nộp phiếu chấm. Phiếu đã được khóa.':'Đã lưu nháp phiếu chấm.');
    }

    /** Bước 1 Vòng chung kết: giám khảo được phân công chọn hoặc không chọn dự án vào Talent Pool. */
    public function pickTalent(Request $request,Competition $competition,string $project,CompetitionTableManager $tables,\App\Services\TalentJudging $talent)
    {
        [$judge,$item,$stages]=$this->assigned($competition,$project,$tables);
        abort_unless(in_array('chung-ket',$stages,true),403,'Chỉ giám khảo chấm Vòng chung kết được chọn dự án vào Talent Pool.');
        $data=$request->validate(['selected'=>['required','boolean'],'from'=>['nullable',Rule::in(['list','show'])]]);
        $selected=(bool)$data['selected'];
        $talent->pick($competition,(int)$item->id,(int)$judge->id,$selected);
        $message=$selected?'Đã chọn dự án vào Talent Pool. Bạn có thể chấm điểm từng thành viên.':'Đã ghi nhận bạn không chọn dự án vào Talent Pool.';
        return back()->withFragment(($data['from']??'show')==='list'?'du-an-'.$competition->id.'-'.$item->id:'jd-talent')->with('success',$message);
    }

    /** Bước 2: chấm cá nhân các thành viên nhóm (Vòng chung kết) theo 05 tiêu chí Talent Pool, kèm ý kiến đồng ý đề xuất. */
    public function scoreMembers(Request $request,Competition $competition,string $project,CompetitionTableManager $tables,\App\Services\TalentJudging $talent)
    {
        [$judge,$item,$stages]=$this->assigned($competition,$project,$tables);
        abort_unless(in_array('chung-ket',$stages,true),403,'Chỉ giám khảo chấm Vòng chung kết được chấm cá nhân thành viên.');
        abort_unless($talent->choiceOf($competition,(int)$item->id,(int)$judge->id)===true,403,'Bạn cần chọn dự án vào Talent Pool trước khi chấm thành viên.');
        $members=DB::table($tables->table($competition,'members'))->where('project_id',$item->id)->orderBy('id')->get();
        $criteria=$competition->talentCriteria();
        $rules=['members'=>['nullable','array']];$messages=[];
        foreach($members as $member){
            $rules["members.{$member->id}.agree"]=['nullable','boolean'];
            foreach($criteria as $i=>$criterion){
                $rules["members.{$member->id}.scores.$i"]=['nullable','numeric','min:0','max:'.$criterion['max'],"required_with:".implode(',',array_map(fn($j)=>"members.{$member->id}.scores.$j",array_diff(array_keys($criteria),[$i])))];
                $messages["members.{$member->id}.scores.$i.required_with"]='Chấm đủ 05 tiêu chí cho '.$member->name.' (hoặc để trống cả 05 nếu không chấm).';
                $messages["members.{$member->id}.scores.$i.max"]='Điểm "'.$criterion['name'].'" của '.$member->name.' tối đa '.$criterion['max'].'.';
            }
        }
        $data=$request->validate($rules,$messages);
        $talent->save($competition,(int)$item->id,(int)$judge->id,$members,$data['members']??[]);
        return redirect()->to(route('judge.show',[$competition,$item->route_slug??$this->projectSlug($item),'vong'=>'chung-ket']).'#jd-talent-members')->with('success','Đã lưu điểm cá nhân các thành viên.');
    }

    /** Giám khảo tự mở lại phiếu đã nộp của mình: bắt buộc lý do, ghi nhật ký. */
    public function reopen(Request $request,Competition $competition,string $project,CompetitionTableManager $tables,\App\Services\ScoreSheets $sheets)
    {
        [$judge,$item,$stages]=$this->assigned($competition,$project,$tables);$rounds=$tables->table($competition,'rounds');
        $data=$request->validate(['round_id'=>['required','integer',Rule::exists($rounds,'id')->whereIn('name',$this->roundNames(array_filter($stages,self::scoresProjects(...))))],'reason'=>['required','string','min:5','max:1000']],['reason.required'=>'Vui lòng ghi lý do mở lại phiếu chấm.','reason.min'=>'Lý do mở lại cần ít nhất 5 ký tự.']);
        $sheets->reopen($competition,(int)$item->id,(int)$data['round_id'],(int)$judge->id,$data['reason'],$request->user());
        return back()->with('success','Đã mở lại phiếu chấm. Bạn có thể sửa và nộp lại; điểm đã nộp trước đó vẫn được giữ tới khi nộp lại.');
    }

    /** Phát/xem tệp hồ sơ ngay trên trình duyệt; chỉ giám khảo được phân công, không có liên kết tải trực tiếp. */
    public function media(Competition $competition,string $project,int $document,CompetitionTableManager $tables)
    {
        [,$item]=$this->assigned($competition,$project,$tables);
        $file=DB::table($tables->table($competition,'documents'))->where('project_id',$item->id)->where('id',$document)->first();
        abort_unless($file && $file->disk!=='external' && !\App\Support\ProjectAttachment::isLink($file->path),404);
        $disk=\Illuminate\Support\Facades\Storage::disk($file->disk);
        abort_unless($disk->exists($file->path),404);
        $mime=$file->mime_type ?: ($disk->mimeType($file->path) ?: 'application/octet-stream');
        abort_unless(Str::startsWith($mime,['video/','image/'])||$mime==='application/pdf',404);
        return response()->file($disk->path($file->path),[
            'Content-Type'=>$mime,
            'Content-Disposition'=>'inline; filename="'.rawurlencode(Str::ascii(pathinfo($file->name,PATHINFO_FILENAME))).'.'.pathinfo($file->path,PATHINFO_EXTENSION).'"',
            'Cache-Control'=>'private, no-store, max-age=0',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function analyze(Request $request, Competition $competition, string $project, CompetitionTableManager $tables, JudgeProjectAnalysis $analysis)
    {
        [, $item, $stages] = $this->assigned($competition, $project, $tables);
        $data = $request->validate([
            'round_id' => ['required_with:criterion_id', 'integer'],
            'criterion_id' => ['nullable', 'required_with:round_id', 'string', 'max:80'],
        ]);

        $criterion = null;
        if (isset($data['criterion_id'])) {
            $round = DB::table($tables->table($competition, 'rounds'))
                ->whereIn('name', $this->roundNames($stages))->where('id', $data['round_id'])->first();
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

    /**
     * Dự án hợp lệ mà giám khảo được phân công chấm ở ít nhất một vòng.
     * @return array{0: object, 1: object, 2: list<string>} [giám khảo, dự án, các vòng được chấm]
     */
    private function assigned(Competition $competition,string $project,CompetitionTableManager $tables): array
    {
        $projects=DB::table($tables->table($competition,'projects'))->get();
        $item=ctype_digit($project) ? $projects->firstWhere('id',(int)$project) : $projects->first(fn($item)=>$this->projectSlug($item)===$project);
        abort_unless($item,404);
        $judge=DB::table($tables->table($competition,'judges'))->where('user_id',auth()->id())->where('is_active',true)->first();abort_unless($judge,403);
        $stages=collect(self::STAGES)->filter(function($stage)use($competition,$tables,$judge,$item){
            $table=$tables->table($competition,$stage['table']);
            return Schema::hasTable($table)&&DB::table($table)->where('judge_id',$judge->id)->where('project_id',$item->id)->exists();
        })->keys()->all();
        abort_unless($stages,403);
        abort_unless(\App\Services\ProjectReviews::validIds($competition)->contains((int)$item->id),403,'Hồ sơ chưa được thẩm định Hợp lệ.');
        return [$judge,$item,$stages];
    }

    /** @param list<string> $stages */
    private function roundNames(array $stages): array
    {
        return array_map(fn($stage)=>self::STAGES[$stage]['round'],$stages);
    }

    private function assignedProjects($competitions,CompetitionTableManager $tables,string $stage='ban-ket')
    {
        $items=collect();$config=self::STAGES[$stage];
        foreach($competitions as $competition){
            $pivot=$tables->table($competition,$config['table']);$projects=$tables->table($competition,'projects');
            if(!Schema::hasTable($pivot))continue;
            $judge=DB::table($tables->table($competition,'judges'))->where('user_id',auth()->id())->where('is_active',true)->first();if(!$judge)continue;
            $roundId=DB::table($tables->table($competition,'rounds'))->where('name',$config['round'])->value('id');
            $scoreByProject=$roundId?DB::table($tables->table($competition,'scores'))->where('judge_id',$judge->id)->where('round_id',$roundId)->pluck('total_score','project_id'):collect();
            // Vòng chung kết khi ẩn phiếu dự án: theo dõi việc chọn Talent Pool và điểm trung bình các thành viên giám khảo đã chấm.
            $talentStage=!self::scoresProjects($stage);$picked=$talentScores=$memberCounts=collect();
            if($talentStage){
                $mine=['competition_id'=>$competition->id,'judge_id'=>$judge->id];
                $picked=\App\Models\TalentProjectPick::where($mine)->pluck('selected','project_id');
                $talentScores=\App\Models\TalentMemberScore::where($mine)->get(['project_id','total'])->groupBy('project_id');
                $memberCounts=DB::table($tables->table($competition,'members'))->selectRaw('project_id, COUNT(*) as total')->groupBy('project_id')->pluck('total','project_id');
            }
            $categoryNames=$competition->categories()->pluck('name','id');$audienceNames=$competition->audiences()->pluck('name','id');
            $assigned=DB::table($pivot)->join($projects,$projects.'.id','=',$pivot.'.project_id')->where($pivot.'.judge_id',$judge->id)->whereIn($projects.'.id',\App\Services\ProjectReviews::validIds($competition)->all()?:[0])->select($projects.'.*')->get();
            foreach($assigned as $project){
                $data=json_decode($project->data ?: '{}',true) ?: [];$image=collect($data['project_images']??[])->first() ?: ($data['team_image']??null);
                $project->competition=$competition;$project->route_slug=$this->projectSlug($project);$project->stage=$stage;
                $project->image_url=$image?'/storage/'.ltrim($image,'/'):null;
                $project->category_name=$categoryNames[$project->category_id]??'Chưa xác định';$project->audience_name=$audienceNames[$project->audience_id]??'Chưa xác định';
                $project->judge_score=$talentStage?$talentScores->get($project->id)?->avg('total'):($scoreByProject[$project->id]??null);
                $project->talent_choice=$picked->get($project->id);$project->talent_picked=$project->talent_choice===true;
                $project->talent_scored=$talentScores->get($project->id)?->count()??0;$project->member_count=(int)($memberCounts[$project->id]??0);
                $items->push($project);
            }
        }
        return $items;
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
