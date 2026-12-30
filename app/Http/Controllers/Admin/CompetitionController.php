<?php

namespace App\Http\Controllers\Admin;

use App\Support\ProjectMentors;
use App\Support\SubmissionFiles;

use App\Http\Controllers\Controller;
use App\Models\{Competition, Media};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\CompetitionTableManager;
use Illuminate\Support\Facades\{DB,Storage};
use PhpOffice\PhpSpreadsheet\{Spreadsheet,Style\Alignment,Style\Border,Style\Fill};
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CompetitionController extends Controller
{
    public function index(Request $request)
    {
        $competitions=Competition::visibleTo($request->user())->with('image')->withCount(['categories','audiences'])->latest()->paginate(15);
        return view('admin.competitions.index',compact('competitions'));
    }
    public function create() { return $this->form(new Competition); }
    public function store(Request $request, CompetitionTableManager $tables)
    {
        $competition=Competition::create($this->data($request));
        try { $tables->provision($competition); }
        catch (\Throwable $exception) { $competition->delete(); throw $exception; }
        \App\Support\CompetitionProvinces::seed($competition);
        $redirect = $request->user()->canOpenCompetitionSection($competition, 'configuration')
            ? redirect()->route('admin.competitions.show', $competition)
            : redirect()->route('admin.competitions.index');

        return $redirect->with('success','Đã tạo cuộc thi mới.');
    }
    public function show(Competition $competition, CompetitionTableManager $tables)
    {
        $rounds=DB::table($tables->table($competition,'rounds'))->orderBy('sort_order')->orderBy('id')->get();
        $competition->load(['image','categories','audiences','institutions']);
        $institutions = $competition->institutionsByName();
        $provinces=$competition->institutions->filter(fn($item)=>$item->isProvince())->sortBy(fn($item)=>\App\Models\CompetitionInstitution::sortKey($item->name),SORT_STRING)->values();
        $schoolsByProvince=$competition->institutions->whereNotNull('parent_id')->groupBy('parent_id');
        $unlinkedSchools=$competition->institutions->filter(fn($item)=>!$item->isProvince()&&$item->parent_id===null);

        return view('admin.competitions.show', compact('competition', 'rounds', 'institutions','provinces','schoolsByProvince','unlinkedSchools'));
    }
    public function storeRound(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        $data=$request->validate(['name'=>'required|string|max:150']);
        $table=$tables->table($competition,'rounds');$data['sort_order']=(int)DB::table($table)->max('sort_order')+1;$data['status']='draft';$data['criteria']=json_encode([]);$data['settings']=json_encode([]);$data['created_at']=now();$data['updated_at']=now();DB::table($table)->insert($data);
        return back()->with('success','Đã thêm vòng thi.');
    }
    public function destroyRound(Competition $competition, int $round, CompetitionTableManager $tables)
    {
        $table=$tables->table($competition,'rounds');$item=DB::table($table)->where('id',$round)->first();abort_unless($item,404);
        abort_if(in_array($item->name,CompetitionTableManager::DEFAULT_ROUNDS,true),422,'Không thể xóa vòng thi mặc định.');
        DB::table($table)->where('id',$round)->delete();
        return back()->with('success','Đã xóa vòng thi.');
    }
    public function projects(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        $projectsTable=$tables->table($competition,'projects');
        abort_unless(\Schema::hasTable($projectsTable),404);
        $filters=$request->validate([
            'q'=>['nullable','string','max:200'],
            'category_id'=>['nullable','integer'],
            'audience_id'=>['nullable','integer'],
            'institution_id'=>['nullable','integer'],
            'province_id'=>['nullable','integer'],
            'province_ids'=>self::PICKED_IDS_RULES,
            'institution_ids'=>self::PICKED_IDS_RULES,
            'current_round_id'=>['nullable','integer'],
            'status'=>['nullable',Rule::in(['draft','submitted','reviewed'])],
            'per_page'=>['nullable','integer',Rule::in([20,50,100,200,300,400,500])],
            'sort'=>['nullable',Rule::in(self::SCORE_SORTS)],
        ]);
        $query=DB::table($projectsTable);
        if(filled($filters['q']??null)){
            $keyword=trim($filters['q']);
            $query->where(fn($q)=>$q->where('title','like','%'.$keyword.'%')->orWhere('code','like','%'.$keyword.'%'));
        }
        if(filled($filters['category_id']??null))$query->where('category_id',(int)$filters['category_id']);
        if(filled($filters['audience_id']??null))$query->where('audience_id',(int)$filters['audience_id']);
        $this->filterProjectsByInstitution($query, $competition, $filters);
        if(filled($filters['current_round_id']??null))$query->where('current_round_id',(int)$filters['current_round_id']);
        if(filled($filters['status']??null))$query->where('status',$filters['status']);
        $perPage=(int)($filters['per_page']??20);
        $scoresTable=$tables->table($competition,'scores');
        $query->select($projectsTable.'.*')->selectSub(DB::table($scoresTable)->selectRaw('AVG(total_score)')->whereColumn('project_id',$projectsTable.'.id'),'average_score');
        self::orderByScore($query,$filters['sort']??null,$projectsTable,unscoredAsZero:true);
        $projects=$query->paginate($perPage)->withQueryString();
        $projects->getCollection()->transform(function ($project) {
            $project->data=json_decode($project->data ?: '{}',true) ?: [];
            return $project;
        });
        $categories=$competition->categories()->pluck('name','id');
        $audiences=$competition->audiences;
        $institutions=$competition->institutionsByName();
        $provinces=$competition->provincesByName();
        $projectProvinces=self::projectProvinces($projects->getCollection(),$institutions);
        $registrations=app(\App\Services\Reports\RegistrationReport::class)->rows($competition,$projects->getCollection())->keyBy('id');
        $statuses=collect(['draft','submitted','reviewed']);
        $rounds=DB::table($tables->table($competition,'rounds'))->orderBy('sort_order')->orderBy('id')->get();
        $roundScores=DB::table($scoresTable)->selectRaw('project_id, round_id, AVG(total_score) as score')->whereIn('project_id',$projects->pluck('id'))->groupBy('project_id','round_id')->get()->groupBy('project_id')->map(fn($items)=>$items->pluck('score','round_id'));
        $semifinalId = $rounds->firstWhere('name', 'Vòng bán kết')?->id;
        $scoreWarnings = collect();
        if ($semifinalId !== null) {
            $scoreWarnings = DB::table($scoresTable.' as scores')
                ->join($tables->table($competition, 'project_judge').' as assignments', function ($join) {
                    $join->on('scores.project_id', '=', 'assignments.project_id')
                        ->on('scores.judge_id', '=', 'assignments.judge_id');
                })
                ->where('scores.round_id', $semifinalId)
                ->whereIntegerInRaw('scores.project_id', $projects->pluck('id'))
                ->groupBy('scores.project_id')
                ->havingRaw('MAX(scores.total_score) - MIN(scores.total_score) >= ?', [20])
                ->pluck('scores.project_id')
                ->flip();
        }
        return view('admin.competitions.projects.index',compact('competition','projects','projectProvinces','registrations','categories','audiences','institutions','provinces','statuses','filters','perPage','rounds','roundScores','scoreWarnings'));
    }

    /** Tỉnh của dự án: theo đơn vị dự thi (cùng cách với bộ lọc Tỉnh/Thành phố), không có thì lấy tên lưu trong hồ sơ. */
    private static function projectProvinces(\Illuminate\Support\Collection $projects,\Illuminate\Support\Collection $institutions): \Illuminate\Support\Collection
    {
        $units=$institutions->keyBy('id');
        return $projects->mapWithKeys(function($project)use($units){
            $unit=$units->get($project->data['province']['id']??null)??$units->get($project->data['institution']['id']??null);
            if($unit?->parent_id)$unit=$units->get($unit->parent_id);
            return [$project->id=>$unit?->isProvince()?$unit->name:($project->data['province']['name']??null)];
        });
    }

    /** Sắp xếp danh sách dự án theo điểm trung bình (cột average_score); dự án chưa có điểm ở cuối, hoặc tính là 0 điểm ở trang hiển thị chúng là 0. */
    public const SCORE_SORTS=['score_desc','score_asc'];

    public static function orderByScore(\Illuminate\Database\Query\Builder $query, ?string $sort, string $projectsTable, bool $unscoredAsZero = false): void
    {
        if(in_array($sort,self::SCORE_SORTS,true)){
            $direction=$sort==='score_asc'?'asc':'desc';
            if($unscoredAsZero)$query->orderByRaw('COALESCE(average_score, 0) '.$direction);
            else $query->orderByRaw('average_score IS NULL')->orderBy('average_score',$direction);
        }
        $query->orderByDesc($projectsTable.'.submitted_at')->orderByDesc($projectsTable.'.id');
    }

    /** Bộ lọc chọn nhiều đơn vị: "all" hoặc danh sách ID cách nhau bằng dấu phẩy (gọn để URL không quá dài). */
    private const PICKED_IDS_RULES=['nullable','string','max:6000','regex:/^(all|\d+(,\d+)*)$/D'];

    /** Các ID được chọn và thuộc danh sách cho phép; null khi không dùng bộ lọc. */
    private static function pickedIds(?string $value, \Illuminate\Support\Collection $allowed): ?\Illuminate\Support\Collection
    {
        if(blank($value))return null;
        return $value==='all'?$allowed->values():$allowed->intersect(array_map('intval',explode(',',$value)))->values();
    }

    public static function filterProjectsByInstitution(\Illuminate\Database\Query\Builder $query, Competition $competition, array $filters): void
    {
        // Đã chọn sở/trường ở "Bộ lọc +" thì bỏ qua ô tỉnh/trường bên ngoài.
        if(filled($filters['province_ids']??null)||filled($filters['institution_ids']??null)){
            $provinceIds=self::pickedIds($filters['province_ids']??null,$competition->provinces()->pluck('id'));
            $schoolIds=self::pickedIds($filters['institution_ids']??null,$competition->institutions()->where('quota_group','university')->pluck('id'));
            if($provinceIds!==null){
                $unitIds=$provinceIds->merge($competition->institutions()->whereIn('parent_id',$provinceIds)->pluck('id'));
                $query->where(fn($q)=>$q->whereIn('data->province->id',$provinceIds)->orWhereIn('data->institution->id',$unitIds));
            }
            if($schoolIds!==null)$query->whereIn('data->institution->id',$schoolIds);

            return;
        }
        $institutionId = $filters['institution_id'] ?? null;
        $provinceId=$filters['province_id']??null;
        if($provinceId){
            abort_unless($competition->provinces()->whereKey($provinceId)->exists(),422);
            $childIds=$competition->institutions()->where('parent_id',$provinceId)->pluck('id');
            $query->where(function($q)use($provinceId,$childIds){
                $q->where('data->province->id',(int)$provinceId)
                    ->orWhere('data->institution->id',(int)$provinceId);
                if($childIds->isNotEmpty())$q->orWhereIn('data->institution->id',$childIds);
            });
        }
        if($institutionId){
            abort_unless($competition->institutions()->whereKey($institutionId)->exists(), 422);
            $query->where('data->institution->id', (int) $institutionId);
        }
    }
    public function showProject(Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $item=$this->findProject($competition,$project,$tables);
        $item->data=json_decode($item->data ?: '{}',true) ?: [];
        $members=DB::table($tables->table($competition,'members'))->where('project_id',$project)->orderBy('id')->get();
        $documents=DB::table($tables->table($competition,'documents'))->where('project_id',$project)->orderBy('id')->get();
        $category=$competition->categories()->find($item->category_id);$audience=$competition->audiences()->find($item->audience_id);
        $review=\App\Services\ProjectReviews::for($competition,$project);
        $roundName=$item->current_round_id?DB::table($tables->table($competition,'rounds'))->where('id',$item->current_round_id)->value('name'):null;
        return view('admin.competitions.projects.show',compact('competition','item','members','documents','category','audience','review','roundName'));
    }
    /** Truy vấn dự án theo đúng bộ lọc của trang Quản lý dự án (dùng chung cho các bản xuất Excel). */
    private function exportQuery(Request $request,Competition $competition,CompetitionTableManager $tables): array
    {
        $filters=$request->validate(['q'=>['nullable','string','max:200'],'category_id'=>['nullable','integer'],'audience_id'=>['nullable','integer'],'institution_id'=>['nullable','integer'],'province_id'=>['nullable','integer'],'province_ids'=>self::PICKED_IDS_RULES,'institution_ids'=>self::PICKED_IDS_RULES,'current_round_id'=>['nullable','integer'],'status'=>['nullable',Rule::in(['draft','submitted','reviewed'])]]);
        $query=DB::table($tables->table($competition,'projects'));
        if(filled($filters['q']??null)){$keyword=trim($filters['q']);$query->where(fn($builder)=>$builder->where('title','like','%'.$keyword.'%')->orWhere('code','like','%'.$keyword.'%'));}
        foreach(['category_id','audience_id','current_round_id'] as $field)if(filled($filters[$field]??null))$query->where($field,(int)$filters[$field]);
        $this->filterProjectsByInstitution($query, $competition, $filters);
        if(filled($filters['status']??null))$query->where('status',$filters['status']);

        return [$query,$filters];
    }

    private const STATUS_LABELS=['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định','hidden'=>'Ẩn (cũ)'];

    /** Mô tả bộ lọc đang dùng, ghi ở đầu file Excel. */
    private function filterNote(Competition $competition,CompetitionTableManager $tables,array $filters): string
    {
        $picked=filled($filters['province_ids']??null)||filled($filters['institution_ids']??null);
        $pickedNote=function(string $label,?string $value)use($competition){
            if(blank($value))return null;
            if($value==='all')return $label.': Tất cả';
            $names=$competition->institutions()->whereKey(explode(',',$value))->pluck('name');
            return $label.': '.($names->count()>10?$names->count().' đơn vị đã chọn':$names->implode(', '));
        };
        return collect([
            filled($filters['q']??null)?'Từ khóa "'.$filters['q'].'"':null,
            filled($filters['category_id']??null)?'Lĩnh vực: '.$competition->categories()->whereKey($filters['category_id'])->value('name'):null,
            filled($filters['audience_id']??null)?'Đối tượng: '.$competition->audiences()->whereKey($filters['audience_id'])->value('name'):null,
            $pickedNote('Đơn vị',$filters['province_ids']??null),
            $pickedNote('Trường đại học',$filters['institution_ids']??null),
            !$picked&&filled($filters['province_id']??null)?'Đơn vị: '.$competition->provinces()->whereKey($filters['province_id'])->value('name'):null,
            !$picked&&filled($filters['institution_id']??null)?'Trường: '.$competition->institutions()->whereKey($filters['institution_id'])->value('name'):null,
            filled($filters['current_round_id']??null)?'Vòng: '.DB::table($tables->table($competition,'rounds'))->where('id',$filters['current_round_id'])->value('name'):null,
            filled($filters['status']??null)?'Trạng thái: '.self::STATUS_LABELS[$filters['status']]:null,
        ])->filter()->implode('; ');
    }

    /** Xuất theo bộ lọc: đúng các dự án, thứ tự và các cột đang hiện ở trang Quản lý dự án (mọi trang, không chỉ trang đang xem). */
    public function exportFiltered(Request $request,Competition $competition,CompetitionTableManager $tables,\App\Services\Reports\RegistrationReport $registration,\App\Services\Reports\FilteredProjectReport $report)
    {
        $options=$request->validate(['cols'=>['nullable','string','max:300','regex:/^[a-z]+(,[a-z]+)*$/D'],'sort'=>['nullable',Rule::in(self::SCORE_SORTS)]]);
        [$query,$filters]=$this->exportQuery($request,$competition,$tables);
        $projectsTable=$tables->table($competition,'projects');
        $query->select($projectsTable.'.*')->selectSub(DB::table($tables->table($competition,'scores'))->selectRaw('AVG(total_score)')->whereColumn('project_id',$projectsTable.'.id'),'average_score');
        self::orderByScore($query,$options['sort']??null,$projectsTable,unscoredAsZero:true);
        $projects=$query->get()->each(function($project){$project->data=json_decode($project->data ?: '{}',true) ?: [];});
        $provinces=self::projectProvinces($projects,$competition->institutionsByName());
        $rounds=DB::table($tables->table($competition,'rounds'))->pluck('name','id');
        $details=$registration->rows($competition,$projects)->keyBy('id');
        $rows=$projects->map(fn($project)=>[
            'province'=>$provinces[$project->id],
            'round'=>$rounds[$project->current_round_id]??null,
            'status'=>self::STATUS_LABELS[$project->status]??$project->status,
            'manager'=>collect([$project->submitted_by,$project->data['officer']['name']??null])->filter()->implode("\n"),
            'submitted'=>$details[$project->id]['submitted_at'],
            'score'=>$project->average_score===null?null:(float)$project->average_score,
        ]+$details[$project->id]);
        $book=$report->build($competition,$rows,$report::columns($options['cols']??null),$this->filterNote($competition,$tables,$filters));
        $filename='du-an-theo-bo-loc-'.$competition->slug.'-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function()use($book){(new Xlsx($book))->save('php://output');$book->disconnectWorksheets();},$filename,['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Báo cáo 01 – Danh sách hồ sơ đăng ký/tiếp nhận (bản tổng hợp hoặc bản nội bộ có thông tin cá nhân). */
    public function exportRegistrations(Request $request,Competition $competition,CompetitionTableManager $tables,\App\Services\Reports\RegistrationReport $report)
    {
        $internal=$request->query('ban')==='noi-bo';
        abort_if($internal && !$request->user()->canExportPersonalData($competition),403,'Bạn chưa được phân quyền xuất bản nội bộ có thông tin cá nhân.');
        [$query,$filters]=$this->exportQuery($request,$competition,$tables);
        $projects=$query->orderBy('submitted_at')->orderBy('id')->get();
        $note=$this->filterNote($competition,$tables,$filters);
        $book=$report->build($competition,$projects,$internal,$note);
        $filename='01-danh-sach-ho-so-dang-ky-'.$competition->slug.'-'.($internal?'noi-bo':'tong-hop').'-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function()use($book){(new Xlsx($book))->save('php://output');$book->disconnectWorksheets();},$filename,['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function exportProjects(Request $request,Competition $competition,CompetitionTableManager $tables)
    {
        [$query]=$this->exportQuery($request,$competition,$tables);
        $projects=$query->orderBy('id')->get()->map(function($project){$project->data=json_decode($project->data ?: '{}',true) ?: [];return $project;});
        $projectIds=$projects->pluck('id');$categories=$competition->categories()->pluck('name','id');$audiences=$competition->audiences()->pluck('name','id');$documents=DB::table($tables->table($competition,'documents'))->whereIn('project_id',$projectIds)->get()->groupBy('project_id');$semifinalId=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');$scores=DB::table($tables->table($competition,'scores'))->whereIn('project_id',$projectIds)->when($semifinalId,fn($builder)=>$builder->where('round_id',$semifinalId))->get();$scoreMap=$scores->keyBy(fn($score)=>$score->project_id.'_'.$score->judge_id);$averageScores=$scores->groupBy('project_id')->map(fn($items)=>$items->avg('total_score'));
        $assignedJudgeIds=DB::table($tables->table($competition,'project_judge'))->whereIn('project_id',$projectIds)->distinct()->pluck('judge_id');
        $judges=DB::table($tables->table($competition,'judges'))->whereIn('id',$assignedJudgeIds->merge($scores->pluck('judge_id'))->unique())->orderBy('name')->get();
        $firstMentorColumn = 15 + $judges->count() * 3;
        $memberColumn = $firstMentorColumn + ProjectMentors::LIMIT * 3;
        $lastColumnIndex = $memberColumn;
        $teamMembers = DB::table($tables->table($competition, 'members'))->whereIn('project_id', $projectIds)->orderBy('id')->get()->groupBy('project_id');
        // Ghi một danh sách dự án vào một tab; tab tổng và các tab theo lĩnh vực / đối tượng dùng chung mẫu này.
        $fillSheet=function(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,string $heading,\Illuminate\Support\Collection $projects)use($categories,$audiences,$documents,$scoreMap,$averageScores,$judges,$teamMembers,$firstMentorColumn,$memberColumn,$lastColumnIndex){
        $sheet->setShowGridlines(true);$sheet->mergeCells('A1:'.\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex).'1');$sheet->setCellValueExplicit('A1',$heading,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $groups=[['A2:A3','STT'],['B2:B3','Tên dự án'],['C2:C3','Lĩnh vực'],['D2:D3','Đối tượng'],['E2:H2','Cán bộ nộp bài'],['I2:L2','Trưởng nhóm'],['M2:M3','File tài liệu'],['N2:N3','Điểm TB']];foreach($groups as [$range,$label]){$sheet->mergeCells($range);$sheet->setCellValue(explode(':',$range)[0],$label);}foreach(['E'=>'Họ tên','F'=>'Email','G'=>'Chức vụ','H'=>'Đơn vị','I'=>'Họ tên','J'=>'SĐT','K'=>'Email','L'=>'Lớp'] as $column=>$label)$sheet->setCellValue($column.'3',$label);
        $column=15;foreach($judges as $judge){$start=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);$end=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column+2);$sheet->mergeCells($start.'2:'.$end.'2');$sheet->setCellValue($start.'2','Người chấm');$sheet->setCellValue($start.'3','Tên');$sheet->setCellValue(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column+1).'3','Email');$sheet->setCellValue($end.'3','Điểm');$column+=3;}
        $row=4;foreach($projects as $index=>$project){$officer=$project->data['officer']??[];$leader=$project->data['leader']??[];$values=[$index+1,$project->title,$categories[$project->category_id]??'',$audiences[$project->audience_id]??'',$officer['name']??'',$officer['email']??'',$officer['position']??'',$officer['unit']??'',$leader['name']??'',$leader['phone']??'',$leader['email']??'',$leader['class']??'',collect($documents[$project->id]??[])->pluck('name')->implode(', '),$averageScores[$project->id]??null];$col=1;foreach($values as $value)$sheet->setCellValue([$col++,$row],$value);foreach($judges as $judge){$score=$scoreMap[$project->id.'_'.$judge->id]??null;$sheet->setCellValue([$col++,$row],$judge->name);$sheet->setCellValue([$col++,$row],$judge->email);$sheet->setCellValue([$col++,$row],$score?->total_score);}$row++;}
        for ($index = 0; $index < ProjectMentors::LIMIT; $index++) {
            $column = $firstMentorColumn + $index * 3;
            $sheet->mergeCells([$column, 2, $column + 2, 2]);
            $sheet->setCellValue([$column, 2], 'Người hướng dẫn '.($index + 1));
            foreach (['Họ và tên', 'Đơn vị công tác', 'Vai trò hướng dẫn'] as $offset => $label) {
                $sheet->setCellValue([$column + $offset, 3], $label);
                $sheet->getColumnDimensionByColumn($column + $offset)->setWidth(24);
            }
        }
        $sheet->mergeCells([$memberColumn, 2, $memberColumn, 3]);
        $sheet->setCellValue([$memberColumn, 2], 'Thành viên đội thi (họ tên – ngày sinh – trường/lớp/ngành – vai trò)');
        $sheet->getColumnDimensionByColumn($memberColumn)->setWidth(70);
        foreach ($projects as $index => $project) {
            $lines = collect($teamMembers[$project->id] ?? [])->sortBy(fn ($m) => $m->role === 'leader' ? 0 : 1)->values()->map(function ($m, $i) {
                $d = json_decode($m->data ?: '{}', true) ?: [];
                $role = $m->role === 'leader' ? 'Trưởng nhóm' : (($d['team_role'] ?? null) ?: 'Thành viên');
                $study = collect([$d['class'] ?? null, $d['school'] ?? null])->filter()->implode(', ');
                return ($i + 1).'. '.collect([$m->name, \App\Support\ProjectMembers::date($d['birth_date'] ?? null), $study ?: '—', $role])->implode(' – ');
            });
            $sheet->setCellValueExplicit([$memberColumn, $index + 4], $lines->implode("
"), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getStyle([$memberColumn, $index + 4])->getAlignment()->setWrapText(true);
            foreach ($project->data['mentors'] ?? [] as $mentorIndex => $mentor) {
                $column = $firstMentorColumn + $mentorIndex * 3;
                foreach (['name', 'unit', 'role'] as $offset => $field) {
                    $sheet->setCellValueExplicit(
                        [$column + $offset, $index + 4],
                        $mentor[$field],
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING,
                    );
                }
            }
        }
        $lastColumn=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex);$sheet->getStyle("A1:{$lastColumn}1")->applyFromArray(['font'=>['bold'=>true,'size'=>14],'alignment'=>['horizontal'=>Alignment::HORIZONTAL_CENTER]]);$sheet->getStyle("A2:{$lastColumn}3")->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'0563C1']],'alignment'=>['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER,'wrapText'=>true],'borders'=>['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'1F1F1F']]]]);$lastDataRow=max(4,$row-1);$sheet->getStyle("A4:{$lastColumn}{$lastDataRow}")->applyFromArray(['alignment'=>['vertical'=>Alignment::VERTICAL_CENTER,'wrapText'=>true],'borders'=>['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'808080']]]]);$sheet->freezePane('A4');$sheet->getStyle('N4:N'.$lastDataRow)->getNumberFormat()->setFormatCode('0.00');foreach($judges as $index=>$judge){$scoreColumn=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(17+$index*3);$sheet->getStyle($scoreColumn.'4:'.$scoreColumn.$lastDataRow)->getNumberFormat()->setFormatCode('0.00');}foreach(range(1,14+$judges->count()*3) as $index)$sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index))->setWidth(in_array($index,[2,13])?28:(in_array($index,[6,11])?24:16));$sheet->getRowDimension(1)->setRowHeight(24);$sheet->getRowDimension(2)->setRowHeight(22);$sheet->getRowDimension(3)->setRowHeight(22);
        };
        $book=new Spreadsheet();$heading='Danh sách dự án '.$competition->name;
        $fillSheet($book->getActiveSheet()->setTitle('Danh sách dự án'),$heading,$projects);
        foreach(\App\Support\ProjectSheetGroups::for($competition,$projects) as $group)$fillSheet($book->createSheet()->setTitle($group['tab']),$heading.' – '.$group['label'],$group['projects']);
        $book->setActiveSheetIndex(0);
        $filename='danh-sach-du-an-'.$competition->slug.'-'.now()->format('Ymd-His').'.xlsx';$path=storage_path('app/'.$filename);(new Xlsx($book))->save($path);$book->disconnectWorksheets();return response()->download($path,$filename)->deleteFileAfterSend(true);
    }
    public function editProject(Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $item=$this->findProject($competition,$project,$tables);$item->data=json_decode($item->data ?: '{}',true) ?: [];
        if(empty($item->data['province'])&&!empty($item->data['institution']['id'])){
            $linked=$competition->institutions()->find($item->data['institution']['id']);
            $province=$linked?->isProvince()?$linked:$competition->provinces()->find($linked?->parent_id);
            $item->data['province']=$province?->only(['id','name']);
        }
        $members=DB::table($tables->table($competition,'members'))->where('project_id',$project)->where('role','member')->orderBy('id')->get()->map(fn($member)=>\App\Support\ProjectMembers::formRow($member))->all();
        $documents=DB::table($tables->table($competition,'documents'))->where('project_id',$project)->orderBy('id')->get();$rounds=DB::table($tables->table($competition,'rounds'))->orderBy('sort_order')->get();
        $account=$item->submitted_by?\App\Models\Submitter::find($item->submitted_by):null;
        return view('admin.competitions.projects.edit',compact('competition','item','members','documents','rounds','account')+['categories'=>$competition->categories,'audiences'=>$competition->audiences]);
    }
    /** Thông báo lỗi tiếng Việt cho form sửa dự án của ban tổ chức. */
    private const PROJECT_FORM_MESSAGES = [
        'required' => 'Vui lòng nhập :attribute.',
        'max' => ':attribute vượt quá độ dài/dung lượng cho phép (:max).',
        'min' => ':attribute phải từ :min trở lên.',
        'email' => ':attribute không đúng định dạng email.',
        'date' => ':attribute không phải ngày hợp lệ.',
        'before' => ':attribute phải trước ngày hôm nay.',
        'after' => ':attribute không hợp lệ.',
        'integer' => ':attribute phải là số nguyên.',
        'image' => ':attribute phải là tệp ảnh.',
        'file' => ':attribute phải là tệp.',
        'mimes' => ':attribute phải có định dạng: :values.',
        'extensions' => ':attribute phải có định dạng: :values.',
        'exists' => ':attribute không hợp lệ.',
        'in' => ':attribute không hợp lệ.',
        'array' => ':attribute không hợp lệ.',
        'prohibits' => 'Chỉ chọn tệp ảnh đội thi hoặc nhập đường dẫn ảnh, không dùng cả hai.',
    ];

    private const PROJECT_FORM_ATTRIBUTES = [
        'title' => 'tên dự án', 'category_id' => 'lĩnh vực', 'audience_id' => 'đối tượng', 'institution_id' => 'đơn vị dự thi',
        'province_id' => 'tỉnh thành', 'current_round_id' => 'vòng hiện tại', 'status' => 'trạng thái',
        'officer_name' => 'họ tên người đại diện', 'officer_position' => 'chức vụ người đại diện', 'officer_unit' => 'đơn vị người đại diện',
        'officer_phone' => 'điện thoại người đại diện', 'officer_email' => 'email người đại diện',
        'leader_name' => 'họ tên trưởng nhóm', 'leader_school' => 'trường của trưởng nhóm', 'leader_phone' => 'điện thoại trưởng nhóm',
        'leader_email' => 'email trưởng nhóm', 'leader_class' => 'năm học/lớp của trưởng nhóm', 'leader_birth_date' => 'ngày sinh trưởng nhóm',
        'idea' => 'ý tưởng', 'description' => 'mô tả dự án',
        'ai_usage' => 'nội dung sử dụng AI', 'competition_history' => 'lịch sử dự thi', 'new_development' => 'phần phát triển mới',
        'team_image' => 'ảnh đội thi', 'team_image_url' => 'đường dẫn ảnh đội thi', 'explanation_content_pages' => 'số trang nội dung thuyết minh',
        'explanation' => 'tệp thuyết minh', 'video' => 'video thuyết minh', 'evidence' => 'minh chứng', 'evidence.*' => 'tệp minh chứng',
        'members.*.name' => 'họ tên thành viên', 'members.*.birth_date' => 'ngày sinh thành viên', 'members.*.school' => 'trường của thành viên',
        'members.*.class' => 'năm học/lớp của thành viên', 'members.*.team_role' => 'vai trò thành viên',
        'mentors.*.name' => 'họ tên người hướng dẫn', 'mentors.*.unit' => 'đơn vị người hướng dẫn', 'mentors.*.role' => 'vai trò người hướng dẫn',
    ];

    public function updateProject(Request $request, Competition $competition, int $project, CompetitionTableManager $tables, \App\Services\CompetitionProjectQuota $quota)
    {
        $imageReference = static function (string $attribute, mixed $value, \Closure $fail): void {
            if (!is_string($value)) return;
            if (\App\Support\ProjectAttachment::isUploadPath($value)) {
                if (!\App\Support\ProjectAttachment::validExistingImage($value)) {
                    $fail('Không tìm thấy ảnh hợp lệ trong thư mục public/uploads.');
                }
                return;
            }

            if (validator(['url' => $value], ['url' => 'url:http,https'])->fails()) {
                $fail('Nhập đường dẫn /uploads/... hoặc URL http://, https:// hợp lệ.');
            }
        };
        $this->findProject($competition,$project,$tables);
        $request->merge(['members'=>\App\Support\ProjectMembers::withoutBlankRows($request->input('members'))]);
        $data=$request->validate([
            'project_images'=>'prohibited','project_image_urls'=>'prohibited','keep_project_images'=>'prohibited',
            'title'=>'required|string|max:250','category_id'=>'required|integer','audience_id'=>'required|integer','institution_id'=>'nullable|integer','province_id'=>'nullable|integer','current_round_id'=>['required','integer',Rule::exists($tables->table($competition,'rounds'),'id')],'status'=>['required',Rule::in(['draft','submitted','reviewed'])],
            'officer_name'=>'sometimes|required|max:150','officer_position'=>'nullable|max:150','officer_unit'=>'nullable|max:200','officer_phone'=>'nullable|max:30','officer_email'=>'nullable|email|max:190',
            'leader_name'=>'required|max:150','leader_school'=>'nullable|max:200','leader_phone'=>'nullable|max:30','leader_email'=>'nullable|email|max:190','leader_class'=>'nullable|max:200','leader_birth_date'=>'nullable|date|before:today|after:1900-01-01',
            'idea'=>'nullable|string|max:10000','description'=>'nullable|string|max:30000','ai_usage'=>'nullable|string|max:5000','competition_history'=>'nullable|string|max:5000','new_development'=>'nullable|string|max:10000','team_image'=>'nullable|image|max:10240','explanation_content_pages'=>'nullable|integer|min:1|max:1000','explanation'=>'nullable|file|mimes:pdf|extensions:pdf|max:20480','video'=>'nullable|file|mimes:mp4|extensions:mp4|max:512000','evidence'=>'nullable|array|max:'.SubmissionFiles::evidenceMax($competition),'evidence.*'=>'file|mimes:pdf,jpg,jpeg,png,mp4|max:512000','keep_document_ids'=>'nullable|array','keep_document_ids.*'=>'integer',
            'team_image_url' => ['nullable', 'string', 'max:255', 'prohibits:team_image', $imageReference],
            'minor_confirmation' => 'nullable|boolean',
            'category_reason' => 'nullable|string|max:2000',
        ] + ProjectMentors::rules($request->input('status') !== 'draft') + \App\Support\ProjectMembers::rules(false), ProjectMentors::messages() + \App\Support\ProjectMembers::messages() + self::PROJECT_FORM_MESSAGES, self::PROJECT_FORM_ATTRIBUTES);
        $audience = $competition->audiences()->find($data['audience_id']);
        $invalid = [];
        if (!$competition->categories()->whereKey($data['category_id'])->exists()) $invalid['category_id'] = 'Lĩnh vực không thuộc cuộc thi này, vui lòng chọn lại.';
        if (!$audience) $invalid['audience_id'] = 'Đối tượng không thuộc cuộc thi này, vui lòng chọn lại.';
        if (isset($data['province_id']) && !$competition->provinces()->whereKey($data['province_id'])->exists()) $invalid['province_id'] = 'Tỉnh thành không hợp lệ, vui lòng chọn lại.';
        if ($invalid) throw \Illuminate\Validation\ValidationException::withMessages($invalid);
        foreach(['explanation','video'] as $kind)if($request->hasFile($kind))SubmissionFiles::validateUploaded($request->file($kind),$kind);
        foreach($request->file('evidence',[]) as $file)SubmissionFiles::validateUploaded($file,'evidence');
        return DB::transaction(function () use ($request, $competition, $project, $tables, $quota, $data) {
            $item = DB::table($tables->table($competition, 'projects'))->where('id', $project)->lockForUpdate()->first();
            abort_unless($item, 404);
            $activity = app(\App\Services\ProjectActivityLog::class);
            $before = $activity->snapshot($competition, $project);
            $oldData = json_decode($item->data ?: '{}', true) ?: [];
            // Chuyển lĩnh vực: lưu lĩnh vực ban đầu, lý do và thông báo cho đơn vị theo cấu hình.
            if ((int) $data['category_id'] !== (int) $item->category_id && $item->category_id) {
                app(\App\Services\ProjectReviews::class)->changeCategory($competition, $item, (int) $data['category_id'], (string) ($data['category_reason'] ?? ''), $request->user());
            }
            $institution = $data['status']==='draft'
                ? (isset($data['institution_id'])?$quota->institution($competition,$competition->audiences()->findOrFail($data['audience_id']),$data['institution_id']):null)
                : $quota->reserve($competition, $data['audience_id'], $data['institution_id'] ?? null, $item);
            if($institution&&!$institution->isProvince()&&(int)$institution->parent_id!==(int)($data['province_id']??0))throw \Illuminate\Validation\ValidationException::withMessages(['province_id'=>'Vui lòng chọn tỉnh thành của trường.']);
            $province=$institution?->isProvince()?$institution:$competition->provinces()->find($data['province_id']??$institution?->parent_id);
            $teamImage = $oldData['team_image'] ?? null;
            $previousTeamImage = null;
            if ($request->hasFile('team_image') || !empty($data['team_image_url'])) {
                $previousTeamImage = $teamImage;
                $teamImage = $data['team_image_url'] ?? $request->file('team_image')->store("competitions/{$competition->id}/teams", 'public');
                abort_unless($teamImage, 500);
            }
            $projectData=['institution'=>$institution?->only(['id', 'name']),'province'=>$province?->only(['id','name']),'officer'=>$request->has('officer_name')?array_replace($oldData['officer']??[],['name'=>$data['officer_name'],'position'=>$data['officer_position']??null,'unit'=>$request->has('officer_unit')?($data['officer_unit']??null):($oldData['officer']['unit']??$institution?->name),'phone'=>$data['officer_phone']??null,'email'=>$data['officer_email']??null]):($oldData['officer']??[]),'leader'=>['name'=>$data['leader_name'],'school'=>$data['leader_school']??null,'phone'=>$request->has('leader_phone')?($data['leader_phone']??null):($oldData['leader']['phone']??null),'email'=>$request->has('leader_email')?($data['leader_email']??null):($oldData['leader']['email']??null),'class'=>$data['leader_class']??null,'birth_date'=>$data['leader_birth_date']??null],'idea'=>$data['idea']??null,'description'=>$data['description']??null,'explanation_content_pages'=>$data['explanation_content_pages']??null,'explanation_pages_confirmed'=>$oldData['explanation_pages_confirmed']??false,'minor_confirmation'=>$request->has('minor_confirmation')?$request->boolean('minor_confirmation'):($oldData['minor_confirmation']??false),'additional_info'=>['ai_usage'=>$data['ai_usage']??null,'competition_history'=>$data['competition_history']??null,'new_development'=>$data['new_development']??null],'team_image'=>$teamImage,'project_images'=>$oldData['project_images']??[]];
            $projectData['mentors'] = array_key_exists('mentors', $data)
                ? ProjectMentors::filledRows($data['mentors'])
                : ($oldData['mentors'] ?? []);
            $membersTable=$tables->table($competition,'members');$documentsTable=$tables->table($competition,'documents');
            $projectQuery = DB::table($tables->table($competition, 'projects'))->where('id', $project);
            $projectQuery->update([
                'title' => $data['title'],
                'category_id' => $data['category_id'],
                'audience_id' => $data['audience_id'],
                'current_round_id' => $data['current_round_id'],
                'summary' => Str::limit($data['idea'] ?? '', 1000, ''),
                'status' => $data['status'],
                'submitted_at' => $data['status']==='draft'?null:($item->submitted_at??now()),
                'data' => json_encode($projectData, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
            DB::table($membersTable)->where('project_id', $project)->delete();
            DB::table($membersTable)->insert([
                'project_id' => $project, 'name' => $data['leader_name'], 'email' => $projectData['leader']['email'] ?? null,
                'phone' => $projectData['leader']['phone'] ?? null, 'role' => 'leader',
                'data' => json_encode(\App\Support\ProjectMembers::leaderData(['school' => $data['leader_school'] ?? null, 'class' => $data['leader_class'] ?? null, 'birth_date' => $data['leader_birth_date'] ?? null]), JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($data['members'] ?? [] as $member) {
                DB::table($membersTable)->insert([
                    'project_id' => $project, 'name' => $member['name'], 'email' => $member['email'] ?? null,
                    'phone' => $member['phone'] ?? null, 'role' => 'member',
                    'data' => json_encode(\App\Support\ProjectMembers::memberData($member), JSON_UNESCAPED_UNICODE),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $keep = collect($data['keep_document_ids'] ?? [])->map(fn ($id) => (int) $id);
            $existingFiles=DB::table($documentsTable)->where('project_id',$project)->get();
            $keptEvidence=$existingFiles->filter(fn($document)=>SubmissionFiles::type($document)==='evidence'&&$keep->contains($document->id));
            if($keptEvidence->count()+count($request->file('evidence',[]))>max(SubmissionFiles::evidenceMax($competition),$existingFiles->filter(fn($document)=>SubmissionFiles::type($document)==='evidence')->count()))throw \Illuminate\Validation\ValidationException::withMessages(['evidence'=>'Số minh chứng vượt quá giới hạn của cuộc thi.']);
            if($keptEvidence->sum('size')+collect($request->file('evidence',[]))->sum(fn($file)=>$file->getSize())>SubmissionFiles::evidenceBytes($competition))throw \Illuminate\Validation\ValidationException::withMessages(['evidence'=>'Tổng dung lượng minh chứng vượt quá giới hạn của cuộc thi.']);
            $obsoleteDocuments = DB::table($documentsTable)->where('project_id', $project)
                ->whereNotIn('id', $keep)
                ->where('name', 'not like', \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX.'%');
            foreach(['explanation','video'] as $kind)if($request->hasFile($kind))$obsoleteDocuments->orWhere(fn($query)=>$query->where('project_id',$project)->where('name','like',SubmissionFiles::prefix($kind).'%'));
            foreach ($obsoleteDocuments->get() as $document) {
                DB::afterCommit(fn () => \App\Support\ProjectAttachment::delete($document->disk, $document->path));
            }
            $obsoleteDocuments->delete();
            foreach(['explanation','video','evidence'] as $kind){
                $uploads=$kind==='evidence'?$request->file('evidence',[]):array_filter([$request->file($kind)]);
                foreach($uploads as $file){
                    $path=$file->store("competitions/{$competition->id}/projects/{$project}",'public');
                    DB::table($documentsTable)->insert([
                        'project_id'=>$project,'name'=>Str::limit(SubmissionFiles::prefix($kind).$file->getClientOriginalName(),255,''),'path'=>$path,
                        'disk'=>'public','mime_type'=>$file->getMimeType(),'size'=>$file->getSize(),'created_at'=>now(),'updated_at'=>now(),
                    ]);
                }
            }
            DB::afterCommit(function () use ($previousTeamImage, $teamImage) {
                if ($previousTeamImage && $previousTeamImage !== $teamImage) \App\Support\ProjectAttachment::delete('public', $previousTeamImage);
            });
            $activity->recordEdit($competition, $project, $before);
            return redirect()->route('admin.competitions.projects.show',[$competition,$project])->with('success','Đã cập nhật dự án.');
        });
    }
    public function updateProjectStatus(Request $request, Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $item=$this->findProject($competition,$project,$tables);$data=$request->validate(['status'=>['required',Rule::in(['draft','submitted','reviewed'])]]);
        DB::table($tables->table($competition,'projects'))->where('id',$project)->update(['status'=>$data['status'],'submitted_at'=>$data['status']==='draft'?null:($item->submitted_at??now()),'updated_at'=>now()]);
        if($item->status!==$data['status']){$labels=\App\Services\ProjectActivityLog::STATUSES;app(\App\Services\ProjectActivityLog::class)->record($competition,$project,'status','Đổi trạng thái: '.($labels[$data['status']]??$data['status']),['Trạng thái'=>[$labels[$item->status]??$item->status,$labels[$data['status']]??$data['status']]]);}
        return back()->with('success','Đã cập nhật trạng thái dự án.');
    }
    public function updateProjectRound(Request $request, Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $item=$this->findProject($competition,$project,$tables);$rounds=$tables->table($competition,'rounds');$data=$request->validate(['current_round_id'=>['required','integer',Rule::exists($rounds,'id')]]);
        DB::table($tables->table($competition,'projects'))->where('id',$project)->update(['current_round_id'=>$data['current_round_id'],'updated_at'=>now()]);
        app(\App\Services\ProjectActivityLog::class)->recordRound($competition,$project,(int)$item->current_round_id,(int)$data['current_round_id']);
        return back()->with('success','Đã cập nhật vòng thi của dự án.');
    }
    public function destroyProject(Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $projectsTable = $tables->table($competition, 'projects');
        $competitionDirectory = "competitions/{$competition->id}";
        $projectDirectory = "{$competitionDirectory}/projects/{$project}";
        $cleanupFailed = false;

        DB::transaction(function () use ($competition, $projectsTable, $project, $competitionDirectory, $projectDirectory, &$cleanupFailed) {
            $query = DB::table($projectsTable)->where('id', $project);
            $item = (clone $query)->lockForUpdate()->first();
            abort_unless($item, 404);
            $activity = app(\App\Services\ProjectActivityLog::class);
            $activity->recordDelete($competition, $project, $activity->snapshot($competition, $project));

            $data = json_decode($item->data ?? '{}', true) ?: [];
            $ownedImages = collect((array) ($data['project_images'] ?? []))->push($data['team_image'] ?? null)
                ->filter(fn ($path) => is_string($path) && preg_match(
                    '~^'.preg_quote($competitionDirectory, '~').'/(?:teams|projects/images)/[a-zA-Z0-9][a-zA-Z0-9._-]*$~D',
                    $path,
                ))
                ->unique();

            $query->delete();

            DB::afterCommit(function () use ($ownedImages, $projectsTable, $projectDirectory, &$cleanupFailed) {
                $disk = Storage::disk('public');
                foreach ([
                    fn () => $disk->deleteDirectory($projectDirectory),
                    function () use ($disk, $ownedImages, $projectsTable) {
                        $paths = $ownedImages->reject(fn (string $path) => DB::table($projectsTable)
                            ->where('data->team_image', $path)
                            ->orWhereJsonContains('data->project_images', $path)
                            ->exists())->values()->all();

                        return $paths === [] || $disk->delete($paths);
                    },
                ] as $cleanup) {
                    try {
                        if (!$cleanup()) {
                            throw new \RuntimeException('Không thể dọn tệp dự án tại '.$projectDirectory);
                        }
                    } catch (\Throwable $error) {
                        report($error);
                        $cleanupFailed = true;
                    }
                }
            });
        });

        $redirect = redirect()->route('admin.competitions.projects.index', $competition);
        if ($cleanupFailed) {
            return $redirect->withErrors(['files' => 'Đã xóa dự án, nhưng hệ thống không thể dọn hết tệp đính kèm.']);
        }

        return $redirect->with('success', 'Đã xóa dự án và các tệp lưu riêng của dự án.');
    }
    private function findProject(Competition $competition,int $project,CompetitionTableManager $tables): object
    {
        $item=DB::table($tables->table($competition,'projects'))->where('id',$project)->first();abort_unless($item,404);return $item;
    }
    public function edit(Competition $competition) { return $this->form($competition); }
    public function update(Request $request, Competition $competition)
    {
        $competition->update($this->data($request,$competition));
        return redirect()->route('admin.competitions.show',$competition)->with('success','Đã cập nhật cuộc thi.');
    }
    public function destroy(Competition $competition, CompetitionTableManager $tables)
    {
        $tables->drop($competition);
        $competition->delete();
        return redirect()->route('admin.competitions.index')->with('success','Đã xóa cuộc thi và dữ liệu cấu hình liên quan.');
    }
    private function data(Request $request, ?Competition $competition=null): array
    {
        $data=$request->validate([
            'name'=>['required','string','max:200'],
            'slug'=>['nullable','string','max:220',Rule::unique('competitions')->ignore($competition?->id)],
            'description'=>['nullable','string','max:5000'],
            'submission_starts_at'=>['required','date'],
            'submission_ends_at'=>['required','date','after:submission_starts_at'],
            'image_id'=>[$competition?->image_id?'nullable':'required_without:image','nullable','integer','exists:media,id'],
            'image'=>[$competition?->image_id?'nullable':'required_without:image_id','nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'is_active'=>['nullable','boolean'],
            'evidence_max_files'=>['nullable','integer','min:1','max:20'],
            'evidence_total_mb'=>['nullable','integer','min:1','max:500'],
            'review_notify'=>['nullable','array'],'review_notify.*'=>['boolean'],
            'review_cc'=>['nullable','string','max:1000'],
        ],['review_cc.max'=>'Danh sách email nhận bản sao quá dài.']);
        if($request->has('review_settings_form')){
            $data['review_settings']=['notify'=>collect(\App\Services\ProjectReviews::DEFAULT_NOTIFY)->map(fn($default,$key)=>!empty($data['review_notify'][$key]))->all(),'cc'=>trim((string)($data['review_cc']??''))];
        }
        unset($data['review_notify'],$data['review_cc']);
        $data['slug']=Str::slug(($data['slug'] ?? null) ?: $data['name']);
        validator(['slug'=>$data['slug']],['slug'=>Rule::unique('competitions')->ignore($competition?->id)])->validate();
        $data['is_active']=$request->boolean('is_active');
        $data['evidence_max_files']=$data['evidence_max_files']??$competition?->evidence_max_files??5;
        $data['evidence_total_mb']=$data['evidence_total_mb']??$competition?->evidence_total_mb??50;
        if($request->hasFile('image')){
            $file=$request->file('image');$path=$file->store('media/competitions','public');
            $media=Media::create(['name'=>pathinfo($file->getClientOriginalName(),PATHINFO_FILENAME),'file_name'=>$file->getClientOriginalName(),'path'=>$path,'disk'=>'public','mime_type'=>$file->getMimeType(),'size'=>$file->getSize(),'alt_text'=>'Ảnh đại diện '.$data['name']]);
            $data['image_id']=$media->id;
        }
        unset($data['image']);
        return $data;
    }

    private function form(Competition $competition)
    {
        return view('admin.competitions.form', [
            'competition'=>$competition->loadMissing('image'),
            'media'=>Media::where('mime_type','like','image/%')->latest()->limit(60)->get(),
        ]);
    }
}
