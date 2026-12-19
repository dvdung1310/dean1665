<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Services\CompetitionScores;
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompetitionScoringController extends Controller
{
    public function index(Request $request, Competition $competition, CompetitionTableManager $tables, bool $download = false)
    {
        $projectsTable=$tables->table($competition,'projects');$judgesTable=$tables->table($competition,'judges');[$stage,$stageConfig]=$this->stage($request);$pivotTable=$tables->table($competition,$stageConfig['table']);$scoresTable=$tables->table($competition,'scores');$semifinalId=DB::table($tables->table($competition,'rounds'))->where('name',$stageConfig['round'])->value('id');
        $filters=$request->validate(['q'=>['nullable','string','max:200'],'category_id'=>['nullable','integer'],'audience_id'=>['nullable','integer'],'judge_id'=>['nullable','integer',Rule::exists($judgesTable,'id')],'province_id'=>['nullable','integer'],'institution_id'=>['nullable','integer'],'sort'=>['nullable',Rule::in(CompetitionController::SCORE_SORTS)],'che_do'=>['nullable',Rule::in([self::PREVIEW])]]);
        if(($filters['che_do']??null)===self::PREVIEW){
            if($stage==='ban-ket')return $this->finalPreview($request,$competition,$filters,$download);
            unset($filters['che_do']);
        }
        $query=DB::table($projectsTable)->whereIn('status',['submitted','reviewed'])->whereIn('id',\App\Services\ProjectReviews::validIds($competition)->all()?:[0]);
        if($stage==='chung-ket')$query->where(fn($builder)=>$builder->where('current_round_id',$semifinalId?:0)->orWhereExists(fn($exists)=>$exists->selectRaw('1')->from($pivotTable)->whereColumn($pivotTable.'.project_id',$projectsTable.'.id')));
        if(filled($filters['q']??null)){$keyword=trim($filters['q']);$query->where(fn($builder)=>$builder->where('code','like','%'.$keyword.'%')->orWhere('title','like','%'.$keyword.'%'));}
        if(filled($filters['category_id']??null))$query->where('category_id',(int)$filters['category_id']);
        if(filled($filters['audience_id']??null))$query->where('audience_id',(int)$filters['audience_id']);
        CompetitionController::filterProjectsByInstitution($query,$competition,$filters);
        if(filled($filters['judge_id']??null))$query->whereExists(fn($builder)=>$builder->selectRaw('1')->from($pivotTable)->whereColumn($pivotTable.'.project_id',$projectsTable.'.id')->where($pivotTable.'.judge_id',(int)$filters['judge_id']));
        $query->select($projectsTable.'.id', $projectsTable.'.title', $projectsTable.'.category_id', $projectsTable.'.audience_id')
            ->selectSub(DB::table($scoresTable)->selectRaw('AVG(total_score)')
                ->whereColumn('project_id', $projectsTable.'.id')
                ->when($semifinalId, fn ($builder) => $builder->where('round_id', $semifinalId)), 'average_score');
        CompetitionController::orderByScore($query, $filters['sort'] ?? null, $projectsTable);
        $projects = $download ? $query->get() : $query->paginate(20)->withQueryString();
        $projectRows = $download ? $projects : $projects->getCollection();
        $projectJudges = DB::table($pivotTable.' as assignments')
            ->join($judgesTable.' as judges', 'judges.id', '=', 'assignments.judge_id')
            ->leftJoin($scoresTable.' as scores', function ($join) use ($semifinalId) {
                $join->on('scores.project_id', '=', 'assignments.project_id')->on('scores.judge_id', '=', 'assignments.judge_id');
                if ($semifinalId) {
                    $join->where('scores.round_id', '=', $semifinalId);
                }
            })
            ->whereIntegerInRaw('assignments.project_id', $projectRows->pluck('id'))
            ->select('assignments.project_id', 'judges.id', 'judges.name', 'scores.total_score')
            ->orderBy('judges.name')->orderBy('scores.round_id')->get()->groupBy('project_id');
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        if ($download) {
            return $this->downloadScores($competition, $projectRows, $projectJudges, $categories, $audiences, $stageConfig['round']);
        }

        $projectRows->each(fn ($project) => $project->code = (string) $project->id);
        $judges = DB::table($judgesTable)->orderBy('name')->get(['id', 'name']);
        $preview=false;
        $pendingTransfers=$stage==='ban-ket'?\App\Models\SlotTransfer::where('competition_id',$competition->id)->where('status','pending')->count():0;
        return view('admin.scoring.index',compact('competition','projects','projectJudges','categories','audiences','judges','filters','stage','preview','pendingTransfers')+$this->locationOptions($competition));
    }

    /** Bộ lọc chế độ xem: danh sách dự kiến vào Chung kết (xếp hạng theo khối, lĩnh vực trên điểm bán kết đã chốt). */
    public const PREVIEW = 'du-kien';

    private function finalPreview(Request $request, Competition $competition, array $filters, bool $download)
    {
        ['projects' => $selected, 'summary' => $summary] = app(CompetitionScores::class)->finalPreview($competition);
        $keyword = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $locationIds = null;
        if (filled($filters['province_id'] ?? null) || filled($filters['institution_id'] ?? null)) {
            $locationQuery = DB::table(app(CompetitionTableManager::class)->table($competition, 'projects'));
            CompetitionController::filterProjectsByInstitution($locationQuery, $competition, $filters);
            $locationIds = $locationQuery->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        $projects = $selected
            ->when($keyword !== '', fn ($items) => $items->filter(fn ($project) => str_contains(mb_strtolower($project->id.' '.$project->code.' '.$project->title), $keyword)))
            ->when(filled($filters['category_id'] ?? null), fn ($items) => $items->where('category_id', (int) $filters['category_id']))
            ->when(filled($filters['audience_id'] ?? null), fn ($items) => $items->where('audience_id', (int) $filters['audience_id']))
            ->when(filled($filters['judge_id'] ?? null), fn ($items) => $items->filter(fn ($project) => $project->judges->contains('id', (int) $filters['judge_id'])))
            ->when($locationIds !== null, fn ($items) => $items->filter(fn ($project) => in_array((int) $project->id, $locationIds, true)))
            ->values()
            ->each(fn ($project) => $project->average_score = $project->average);
        $projectJudges = $projects->mapWithKeys(fn ($project) => [$project->id => $project->judges->map(fn ($judge) => (object) ['id' => $judge->id, 'name' => $judge->name, 'total_score' => $judge->total])]);
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        if ($download) {
            return $this->downloadScores($competition, $projects, $projectJudges, $categories, $audiences, 'Vòng bán kết', true);
        }

        return view('admin.scoring.index', [
            'competition' => $competition, 'projects' => $projects, 'projectJudges' => $projectJudges, 'categories' => $categories, 'audiences' => $audiences,
            'judges' => DB::table(app(CompetitionTableManager::class)->table($competition, 'judges'))->orderBy('name')->get(['id', 'name']),
            'filters' => $filters, 'stage' => 'ban-ket', 'preview' => true, 'summary' => $summary,
            'canConfigure' => CompetitionResultController::canApprove($request->user(), $competition),
            'slotTransfers' => \App\Models\SlotTransfer::with(['panel', 'proposer', 'reviewer'])->where('competition_id', $competition->id)
                ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")->latest('id')->limit(30)->get(),
        ] + $this->locationOptions($competition));
    }

    /** Lựa chọn lọc theo đơn vị: Đối tượng (THCS, THPT) → Sở; Đối tượng (GDĐH, GDNN) → Tỉnh → Trường. */
    private function locationOptions(Competition $competition): array
    {
        return [
            'audienceGroups' => $competition->audiences->mapWithKeys(fn ($audience) => [$audience->id => $audience->institutionGroup()]),
            'provinces' => $competition->provincesByName(),
            'institutions' => $competition->institutionsByName(),
        ];
    }

    private function downloadScores(
        Competition $competition,
        Collection $projects,
        Collection $projectJudges,
        Collection $categories,
        Collection $audiences,
        string $roundName = 'Vòng bán kết',
        bool $preview = false,
    ): StreamedResponse {
        $last = $preview ? 'I' : 'F';
        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet()->setTitle($preview ? 'Dự kiến Chung kết' : 'Tổng hợp điểm');
        $sheet->mergeCells('A1:'.$last.'1');
        $sheet->setCellValueExplicit('A1', $preview ? 'Danh sách dự kiến vào Chung kết (điểm Vòng bán kết đã chốt) - '.$competition->name : 'Tổng hợp điểm '.($roundName === 'Vòng bán kết' ? '' : $roundName.' - ').$competition->name, DataType::TYPE_STRING);
        $sheet->fromArray(array_merge(['ID dự án', 'Tiêu đề', 'Lĩnh vực', 'Đối tượng', 'Giám khảo và điểm chấm', 'Điểm trung bình'], $preview ? ['Thứ tự trong khối', 'Hạng trong lĩnh vực', 'Ghi chú'] : []), null, 'A2');

        $row = 3;
        foreach ($projects as $project) {
            $judges = $projectJudges->get($project->id, collect())->map(function ($judge) {
                $score = $judge->total_score === null
                    ? 'Chưa chấm'
                    : number_format((float) $judge->total_score, 2, ',', '.').' điểm';

                return $judge->name.': '.$score;
            });
            $text = [
                'A' => (string) $project->id,
                'B' => $project->title,
                'C' => $categories[$project->category_id] ?? '',
                'D' => $audiences[$project->audience_id] ?? '',
                'E' => $judges->isEmpty() ? 'Chưa phân công' : $judges->implode("\n"),
            ];
            foreach ($text as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }
            if ($project->average_score !== null) {
                $sheet->setCellValue('F'.$row, (float) $project->average_score);
            }
            if ($preview) {
                $sheet->setCellValue('G'.$row, (int) $project->preview_rank);
                $sheet->setCellValue('H'.$row, (int) $project->category_rank);
                $sheet->setCellValueExplicit('I'.$row, $project->boundary_tie ? 'Đồng điểm với dự án ngoài danh sách' : '', DataType::TYPE_STRING);
            }
            $row++;
        }

        $sheet->getStyle('A1:'.$last.'2')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:'.$last.'2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0B3D91');
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(24);
        foreach (['A' => 12, 'B' => 42, 'C' => 24, 'D' => 24, 'E' => 40, 'F' => 19, 'G' => 16, 'H' => 18, 'I' => 34] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('B3');
        if ($row > 3) {
            $lastRow = $row - 1;
            $sheet->setAutoFilter('A2:'.$last.$lastRow);
            $sheet->getStyle('B3:E'.$lastRow)->getAlignment()->setWrapText(true);
            $sheet->getStyle('F3:F'.$lastRow)->getNumberFormat()->setFormatCode('0.00');
        }

        return response()->streamDownload(
            fn () => (new Xlsx($workbook))->save('php://output'),
            ($preview ? 'du-kien-chung-ket-' : 'tong-hop-diem-'.($roundName === 'Vòng bán kết' ? '' : \Illuminate\Support\Str::slug($roundName).'-')).$competition->id.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function show(Request $request,Competition $competition,int $project,CompetitionTableManager $tables)
    {
        [$stage,$stageConfig]=$this->stage($request);
        $projectsTable=$tables->table($competition,'projects');$judgesTable=$tables->table($competition,'judges');$pivotTable=$tables->table($competition,$stageConfig['table']);$scoresTable=$tables->table($competition,'scores');$roundsTable=$tables->table($competition,'rounds');
        $item=DB::table($projectsTable)->where('id',$project)->whereIn('status',['submitted','reviewed'])->first();abort_unless($item,404);
        $category=$competition->categories()->find($item->category_id);$audience=$competition->audiences()->find($item->audience_id);
        $judges=DB::table($pivotTable.' as assignments')->join($judgesTable.' as judges','judges.id','=','assignments.judge_id')->where('assignments.project_id',$project)->select('judges.id','judges.name','judges.email','judges.is_active')->orderBy('judges.name')->get();
        $rounds=DB::table($roundsTable)->where('name',$stageConfig['round'])->orderBy('sort_order')->orderBy('id')->get()->map(function($round)use($item){$all=json_decode($round->criteria ?: '[]',true) ?: [];$round->criteria=array_values(array_filter($all,fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id));return $round;});
        $scores=DB::table($scoresTable)->where('project_id',$project)->get()->map(function($score){$score->criteria_scores=json_decode($score->criteria_scores ?: '[]',true) ?: [];return $score;})->groupBy('judge_id')->map(fn($items)=>$items->keyBy('round_id'));
        $round=$rounds->first();
        $sheets=$round?app(\App\Services\ScoreSheets::class)->forProject($competition,$project,(int)$round->id,$judges->pluck('id'))->each->load('events.user'):collect();
        return view('admin.scoring.show',compact('competition','item','category','audience','judges','rounds','scores','sheets','stage','stageConfig'));
    }

    public function updateScore(Request $request,Competition $competition,int $project,int $judge,CompetitionTableManager $tables)
    {
        $projects=$tables->table($competition,'projects');$judges=$tables->table($competition,'judges');$rounds=$tables->table($competition,'rounds');$scores=$tables->table($competition,'scores');
        $item=DB::table($projects)->where('id',$project)->whereIn('status',['submitted','reviewed'])->first();abort_unless($item,404);abort_unless(DB::table($judges)->where('id',$judge)->exists(),404);
        [,$stageConfig]=$this->stage($request);
        $round=DB::table($rounds)->where('name',$stageConfig['round'])->first();abort_unless($round,404);$criteria=collect(json_decode($round->criteria ?: '[]',true) ?: [])->filter(fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id)->keyBy('id');$parentIds=$criteria->pluck('parent_id')->filter()->unique();$leaves=$criteria->reject(fn($criterion,$id)=>$parentIds->contains($id));
        $data=$request->validate(['criteria_scores'=>['required','array'],'comments'=>['nullable','string','max:3000']]);$values=[];
        foreach($leaves as $id=>$criterion){$value=$data['criteria_scores'][$id]??null;validator(['score'=>$value],['score'=>['required','numeric','min:0','max:'.(float)$criterion['max_score']]])->validate();$values[$id]=(float)$value;}
        $calculate=function(string $id)use(&$calculate,$criteria,&$values){if(array_key_exists($id,$values))return $values[$id];return $values[$id]=$criteria->filter(fn($criterion)=>($criterion['parent_id']??null)===$id)->sum(fn($criterion)=>$calculate($criterion['id']));};$total=$criteria->filter(fn($criterion)=>blank($criterion['parent_id']??null))->sum(fn($criterion)=>$calculate($criterion['id']));
        DB::table($scores)->updateOrInsert(['project_id'=>$project,'round_id'=>$round->id,'judge_id'=>$judge],['criteria_scores'=>json_encode($values),'total_score'=>$total,'comments'=>$data['comments']??null,'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        app(\App\Services\ScoreSheets::class)->adminUpdated($competition,$project,(int)$round->id,$judge,$values,$data['comments']??null,(float)$total,$request->user());
        return back()->with('success','Đã cập nhật điểm '.$stageConfig['round'].' của giám khảo.');
    }

    /** Mở lại phiếu chấm đã nộp: bắt buộc ghi lý do, lưu nhật ký. */
    public function reopen(Request $request,Competition $competition,int $project,int $judge,CompetitionTableManager $tables,\App\Services\ScoreSheets $sheets)
    {
        $data=$request->validate(['reason'=>['required','string','min:5','max:1000']],['reason.required'=>'Vui lòng ghi lý do mở lại phiếu chấm.','reason.min'=>'Lý do mở lại cần ít nhất 5 ký tự.']);
        $item=DB::table($tables->table($competition,'projects'))->where('id',$project)->first();abort_unless($item,404);
        [,$stageConfig]=$this->stage($request);
        $round=DB::table($tables->table($competition,'rounds'))->where('name',$stageConfig['round'])->first();abort_unless($round,404);
        $sheets->reopen($competition,$project,(int)$round->id,$judge,$data['reason'],$request->user());
        return back()->with('success','Đã mở lại phiếu chấm. Giám khảo có thể sửa và nộp lại.');
    }

    /** Vòng đang xem: ?vong=ban-ket (mặc định) hoặc ?vong=chung-ket. */
    private function stage(Request $request): array
    {
        $stage=$request->input('vong');
        if(!isset(\App\Http\Controllers\JudgePortalController::STAGES[$stage]))$stage='ban-ket';
        return [$stage,\App\Http\Controllers\JudgePortalController::STAGES[$stage]];
    }
}
