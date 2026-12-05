<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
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
        $projectsTable=$tables->table($competition,'projects');$judgesTable=$tables->table($competition,'judges');$pivotTable=$tables->table($competition,'project_judge');$scoresTable=$tables->table($competition,'scores');$semifinalId=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');
        $filters=$request->validate(['q'=>['nullable','string','max:200'],'category_id'=>['nullable','integer'],'audience_id'=>['nullable','integer'],'judge_id'=>['nullable','integer',Rule::exists($judgesTable,'id')]]);
        $query=DB::table($projectsTable)->whereIn('status',['submitted','reviewed']);
        if(filled($filters['q']??null)){$keyword=trim($filters['q']);$query->where(fn($builder)=>$builder->where('code','like','%'.$keyword.'%')->orWhere('title','like','%'.$keyword.'%'));}
        if(filled($filters['category_id']??null))$query->where('category_id',(int)$filters['category_id']);
        if(filled($filters['audience_id']??null))$query->where('audience_id',(int)$filters['audience_id']);
        if(filled($filters['judge_id']??null))$query->whereExists(fn($builder)=>$builder->selectRaw('1')->from($pivotTable)->whereColumn($pivotTable.'.project_id',$projectsTable.'.id')->where($pivotTable.'.judge_id',(int)$filters['judge_id']));
        $query->select($projectsTable.'.id', $projectsTable.'.title', $projectsTable.'.category_id', $projectsTable.'.audience_id')
            ->selectSub(DB::table($scoresTable)->selectRaw('AVG(total_score)')
                ->whereColumn('project_id', $projectsTable.'.id')
                ->when($semifinalId, fn ($builder) => $builder->where('round_id', $semifinalId)), 'average_score')
            ->orderByDesc('submitted_at')->orderByDesc('id');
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
            return $this->downloadScores($competition, $projectRows, $projectJudges, $categories, $audiences);
        }

        $projectRows->each(fn ($project) => $project->code = (string) $project->id);
        $judges = DB::table($judgesTable)->orderBy('name')->get(['id', 'name']);
        return view('admin.scoring.index',compact('competition','projects','projectJudges','categories','audiences','judges','filters'));
    }

    private function downloadScores(
        Competition $competition,
        Collection $projects,
        Collection $projectJudges,
        Collection $categories,
        Collection $audiences,
    ): StreamedResponse {
        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet()->setTitle('Tổng hợp điểm');
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValueExplicit('A1', 'Tổng hợp điểm '.$competition->name, DataType::TYPE_STRING);
        $sheet->fromArray(['ID dự án', 'Tiêu đề', 'Lĩnh vực', 'Đối tượng', 'Giám khảo và điểm chấm', 'Điểm trung bình'], null, 'A2');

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
            $row++;
        }

        $sheet->getStyle('A1:F2')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:F2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0B3D91');
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(24);
        foreach (['A' => 12, 'B' => 42, 'C' => 24, 'D' => 24, 'E' => 40, 'F' => 19] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('B3');
        if ($row > 3) {
            $last = $row - 1;
            $sheet->setAutoFilter('A2:F'.$last);
            $sheet->getStyle('B3:E'.$last)->getAlignment()->setWrapText(true);
            $sheet->getStyle('F3:F'.$last)->getNumberFormat()->setFormatCode('0.00');
        }

        return response()->streamDownload(
            fn () => (new Xlsx($workbook))->save('php://output'),
            'tong-hop-diem-'.$competition->id.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function show(Competition $competition,int $project,CompetitionTableManager $tables)
    {
        $projectsTable=$tables->table($competition,'projects');$judgesTable=$tables->table($competition,'judges');$pivotTable=$tables->table($competition,'project_judge');$scoresTable=$tables->table($competition,'scores');$roundsTable=$tables->table($competition,'rounds');
        $item=DB::table($projectsTable)->where('id',$project)->whereIn('status',['submitted','reviewed'])->first();abort_unless($item,404);
        $category=$competition->categories()->find($item->category_id);$audience=$competition->audiences()->find($item->audience_id);
        $judges=DB::table($pivotTable.' as assignments')->join($judgesTable.' as judges','judges.id','=','assignments.judge_id')->where('assignments.project_id',$project)->select('judges.id','judges.name','judges.email','judges.is_active')->orderBy('judges.name')->get();
        $rounds=DB::table($roundsTable)->where('name','Vòng bán kết')->orderBy('sort_order')->orderBy('id')->get()->map(function($round)use($item){$all=json_decode($round->criteria ?: '[]',true) ?: [];$round->criteria=array_values(array_filter($all,fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id));return $round;});
        $scores=DB::table($scoresTable)->where('project_id',$project)->get()->map(function($score){$score->criteria_scores=json_decode($score->criteria_scores ?: '[]',true) ?: [];return $score;})->groupBy('judge_id')->map(fn($items)=>$items->keyBy('round_id'));
        return view('admin.scoring.show',compact('competition','item','category','audience','judges','rounds','scores'));
    }

    public function updateScore(Request $request,Competition $competition,int $project,int $judge,CompetitionTableManager $tables)
    {
        $projects=$tables->table($competition,'projects');$judges=$tables->table($competition,'judges');$rounds=$tables->table($competition,'rounds');$scores=$tables->table($competition,'scores');
        $item=DB::table($projects)->where('id',$project)->whereIn('status',['submitted','reviewed'])->first();abort_unless($item,404);abort_unless(DB::table($judges)->where('id',$judge)->exists(),404);
        $round=DB::table($rounds)->where('name','Vòng bán kết')->first();abort_unless($round,404);$criteria=collect(json_decode($round->criteria ?: '[]',true) ?: [])->filter(fn($criterion)=>(int)($criterion['audience_id']??0)===(int)$item->audience_id)->keyBy('id');$parentIds=$criteria->pluck('parent_id')->filter()->unique();$leaves=$criteria->reject(fn($criterion,$id)=>$parentIds->contains($id));
        $data=$request->validate(['criteria_scores'=>['required','array'],'comments'=>['nullable','string','max:3000']]);$values=[];
        foreach($leaves as $id=>$criterion){$value=$data['criteria_scores'][$id]??null;validator(['score'=>$value],['score'=>['required','numeric','min:0','max:'.(float)$criterion['max_score']]])->validate();$values[$id]=(float)$value;}
        $calculate=function(string $id)use(&$calculate,$criteria,&$values){if(array_key_exists($id,$values))return $values[$id];return $values[$id]=$criteria->filter(fn($criterion)=>($criterion['parent_id']??null)===$id)->sum(fn($criterion)=>$calculate($criterion['id']));};$total=$criteria->filter(fn($criterion)=>blank($criterion['parent_id']??null))->sum(fn($criterion)=>$calculate($criterion['id']));
        DB::table($scores)->updateOrInsert(['project_id'=>$project,'round_id'=>$round->id,'judge_id'=>$judge],['criteria_scores'=>json_encode($values),'total_score'=>$total,'comments'=>$data['comments']??null,'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Đã cập nhật điểm Vòng bán kết của giám khảo.');
    }
}
