<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionInstitution;
use App\Models\Submitter;
use App\Services\CompetitionTableManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CompetitionInstitutionController extends Controller
{
    public function template(Competition $competition): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $book=new Spreadsheet();
        $sheet=$book->getActiveSheet();
        $sheet->setTitle('Truong du thi');
        $sheet->fromArray([['Tên trường','Tỉnh/Thành phố','Đối tượng dự thi']],null,'A1');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:C1')->getFill()->setFillType('solid')->getStartColor()->setRGB('0B3D91');
        foreach(['A'=>48,'B'=>62,'C'=>25] as $column=>$width)$sheet->getColumnDimension($column)->setWidth($width);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:C1000');

        $directory=$book->createSheet();
        $directory->setTitle('Danh muc');
        $directory->fromArray([['Tỉnh/Thành phố hợp lệ','Đối tượng dự thi hợp lệ']],null,'A1');
        foreach($competition->provinces as $index=>$province)$directory->setCellValue('A'.($index+2),$province->name);
        $directory->setCellValue('B2','Khối GDĐH');
        $directory->setCellValue('B3','Khối GDNN');
        $directory->getStyle('A1:B1')->getFont()->setBold(true);
        $directory->getColumnDimension('A')->setWidth(62);
        $directory->getColumnDimension('B')->setWidth(30);
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(function()use($book){
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        },'mau-import-truong-'.$competition->id.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        $file=$request->validate(['file'=>['required','file','mimes:xlsx,xls','max:5120']])['file'];
        try{
            $reader=IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $sheets=$reader->listWorksheetInfo($file->getRealPath());
            if(($sheets[0]['totalRows']??0)>5001)throw ValidationException::withMessages(['file'=>'Mỗi file chỉ được nhập tối đa 5.000 dòng dữ liệu.']);
            $book=$reader->load($file->getRealPath());
        }catch(ValidationException $error){
            throw $error;
        }catch(\Throwable $error){
            throw ValidationException::withMessages(['file'=>'Không đọc được file Excel. Vui lòng dùng file mẫu .xlsx hoặc .xls.']);
        }
        try{
            $sheet=$book->getSheet(0);
            $headers=array_map(fn($column)=>Str::slug(trim((string)$sheet->getCell($column.'1')->getValue())),['A','B','C']);
            // Vẫn nhận file mẫu cũ có cột "Tên Sở".
            if($headers[0]!=='ten-truong'||!in_array($headers[1],[Str::slug('Tỉnh/Thành phố'),'ten-so'],true)||$headers[2]!=='doi-tuong-du-thi')throw ValidationException::withMessages(['file'=>'Dòng đầu phải gồm đúng ba cột: Tên trường, Tỉnh/Thành phố, Đối tượng dự thi.']);
            $last=$sheet->getHighestDataRow();
            if($last>5001)throw ValidationException::withMessages(['file'=>'Mỗi file chỉ được nhập tối đa 5.000 dòng dữ liệu.']);
            $provinces=$competition->provinces->keyBy(fn($province)=>CompetitionInstitution::nameKey($province->name));
            $groups=['khoi-gddh'=>'university','gddh'=>'university','khoi-gdnn'=>'vocational','gdnn'=>'vocational'];
            $existing=$competition->institutions()->get()->keyBy(fn($item)=>Str::slug($item->name));
            $rows=[];$errors=[];
            for($row=2;$row<=$last;$row++){
                $values=[];
                foreach(['A','B','C'] as $column){
                    $cell=$sheet->getCell($column.$row);
                    if($cell->getDataType()==='f'){$errors[]="Dòng {$row}: không dùng công thức.";continue 2;}
                    $values[]=trim((string)$cell->getValue());
                }
                if($values===['','',''])continue;
                [$name,$provinceName,$audience]=$values;
                if($name===''||$provinceName===''||$audience===''){$errors[]="Dòng {$row}: cần điền đủ ba cột.";continue;}
                if(mb_strlen($name)>150){$errors[]="Dòng {$row}: tên trường vượt quá 150 ký tự.";continue;}
                $province=$provinces->get(CompetitionInstitution::nameKey($provinceName));
                $group=$groups[Str::slug($audience)]??null;
                if(!$province||!$group){$errors[]="Dòng {$row}: Tỉnh/Thành phố hoặc Đối tượng dự thi không có trong sheet Danh muc.";continue;}
                $key=Str::slug($name);
                $previous=$rows[$key]??$existing->get($key);
                $previousParent=is_array($previous)?($previous['parent_id']??null):($previous?->parent_id);
                $previousGroup=is_array($previous)?($previous['quota_group']??null):($previous?->quota_group);
                if($previous && (($previousParent!==null && (int)$previousParent!==$province->id) || $previousGroup!==$group)){
                    $errors[]="Dòng {$row}: trường {$name} đã tồn tại với tỉnh thành hoặc đối tượng khác.";
                    continue;
                }
                $rows[$key]=['name'=>$name,'parent_id'=>$province->id,'quota_group'=>$group,'existing'=>$existing->get($key)];
            }
            if($errors)throw ValidationException::withMessages(['file'=>implode(' ',array_slice($errors,0,10)).(count($errors)>10?' Và '.(count($errors)-10).' lỗi khác.':'')]);
            if(!$rows)throw ValidationException::withMessages(['file'=>'File chưa có trường nào để import.']);
            $added=0;$linked=0;$skipped=0;
            DB::transaction(function()use($competition,$tables,$rows,&$added,&$linked,&$skipped){
                foreach($rows as $data){
                    $existing=$data['existing'];
                    if($existing){
                        if($existing->parent_id!==null){$skipped++;continue;}
                        $existing->update(['parent_id'=>$data['parent_id']]);
                        $this->syncSchoolProjects($competition,$existing,$tables);
                        $linked++;
                    }else{
                        $competition->institutions()->create(['name'=>$data['name'],'parent_id'=>$data['parent_id'],'quota_group'=>$data['quota_group']]);
                        $added++;
                    }
                }
            });
            return back()->with('success',"Import thành công: thêm {$added} trường, gắn tỉnh {$linked} trường cũ, bỏ qua {$skipped} trường đã có.");
        }finally{
            $book->disconnectWorksheets();
        }
    }

    public function store(Request $request, Competition $competition)
    {
        $competition->institutions()->create($this->validateInstitution($request, $competition));

        return back()->with('success', 'Đã thêm trường vào tỉnh thành.');
    }

    public function update(Request $request, Competition $competition, int $institution, CompetitionTableManager $tables)
    {
        $item = $competition->institutions()->findOrFail($institution);
        abort_if($item->isProvince(), 403);
        $data=$this->validateInstitution($request, $competition, $item->id);
        if($this->inUse($competition,$item,$tables) && $item->quota_group!==$data['quota_group']){
            throw \Illuminate\Validation\ValidationException::withMessages(['quota_group'=>'Trường đã có hồ sơ dự thi nên không thể đổi khối.']);
        }
        DB::transaction(function()use($competition,$item,$tables,$data){
            $item->update($data);
            $this->syncSchoolProjects($competition,$item,$tables);
        });

        return back()->with('success', 'Đã cập nhật trường.');
    }

    /** Đổi tên tỉnh/thành phố; cập nhật theo ở hồ sơ dự án đã nộp và tài khoản cán bộ (lưu đơn vị theo tên). */
    public function updateProvince(Request $request, Competition $competition, int $province, CompetitionTableManager $tables)
    {
        $item = $competition->provinces()->findOrFail($province);
        $name = $this->validateProvinceName($request, $competition, $item->id);
        DB::transaction(function () use ($competition, $item, $tables, $name) {
            $oldKey = CompetitionInstitution::nameKey($item->name);
            $item->update(['name' => $name]);

            $projects = DB::table($tables->table($competition, 'projects'));
            $linked = (clone $projects)->where(fn ($query) => $query->where('data->institution->id', $item->id)->orWhere('data->province->id', $item->id))->lockForUpdate()->get(['id', 'data']);
            foreach ($linked as $project) {
                $payload = json_decode($project->data ?: '{}', true) ?: [];
                foreach (['institution', 'province'] as $field) {
                    if ((int) ($payload[$field]['id'] ?? 0) === $item->id) $payload[$field]['name'] = $name;
                }
                (clone $projects)->where('id', $project->id)->update(['data' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            }

            foreach (Submitter::whereNotNull('unit')->orWhereNotNull('unit_province')->lazyById() as $account) {
                foreach (['unit', 'unit_province'] as $field) {
                    if (filled($account->$field) && CompetitionInstitution::nameKey($account->$field) === $oldKey) $account->$field = $name;
                }
                if ($account->isDirty()) $account->save();
            }
        });

        return back()->with('success', 'Đã đổi tên thành "'.$name.'".');
    }

    public function storeProvince(Request $request, Competition $competition)
    {
        $name = $this->validateProvinceName($request, $competition);
        $group = $request->validate(['province_quota_group' => ['required', Rule::in(['school', 'school_extended'])]])['province_quota_group'];
        $competition->institutions()->create(['name' => $name, 'quota_group' => $group]);

        return back()->with('success', 'Đã thêm "'.$name.'".');
    }

    /** Chỉ xóa tỉnh/thành phố chưa có trường liên kết và chưa có hồ sơ dự thi. */
    public function destroyProvince(Competition $competition, int $province, CompetitionTableManager $tables)
    {
        $item = $competition->provinces()->findOrFail($province);
        $schools = $item->schools()->count();
        if ($schools) {
            throw ValidationException::withMessages(['province' => "\"{$item->name}\" đang có {$schools} trường. Hãy chuyển các trường sang tỉnh thành khác hoặc xóa trước."]);
        }
        $projects = DB::table($tables->table($competition, 'projects'))
            ->where(fn ($query) => $query->where('data->institution->id', $item->id)->orWhere('data->province->id', $item->id))->count();
        if ($projects) {
            throw ValidationException::withMessages(['province' => "\"{$item->name}\" đã có {$projects} hồ sơ dự thi, không thể xóa."]);
        }
        $item->delete();

        return back()->with('success', 'Đã xóa "'.$item->name.'".');
    }

    private function validateProvinceName(Request $request, Competition $competition, ?int $ignore = null): string
    {
        $request->merge(['name' => Str::squish((string) $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('competition_institutions')->where('competition_id', $competition->id)->ignore($ignore)],
        ], ['name.required' => 'Vui lòng nhập tên tỉnh/thành phố.', 'name.max' => 'Tên tỉnh/thành phố tối đa 150 ký tự.', 'name.unique' => 'Tên này đã có trong danh sách của cuộc thi.'])['name'];
    }

    private function validateInstitution(Request $request, Competition $competition, ?int $institution = null): array
    {
        $data=$request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('competition_institutions')->where('competition_id', $competition->id)->ignore($institution)],
            'description' => ['nullable', 'string', 'max:1000'],
            'quota_group' => ['required', Rule::in(['university','vocational'])],
            'parent_id' => ['required','integer',Rule::exists('competition_institutions','id')->where('competition_id',$competition->id)->whereIn('quota_group',['school','school_extended'])->whereNull('parent_id')],
        ], ['name.unique' => 'Trường này đã có trong danh sách của cuộc thi.']);
        return $data;
    }

    public function destroy(Competition $competition, int $institution, CompetitionTableManager $tables)
    {
        $item=$competition->institutions()->findOrFail($institution);
        abort_if($item->isProvince(),403);
        if ($this->inUse($competition, $item, $tables)) {
            throw ValidationException::withMessages(['institution' => "Trường \"{$item->name}\" đã có hồ sơ dự thi, không thể xóa."]);
        }
        $item->delete();

        return back()->with('success', 'Đã xóa trường.');
    }

    private function inUse(Competition $competition, CompetitionInstitution $item, CompetitionTableManager $tables): bool
    {
        return DB::table($tables->table($competition,'projects'))->where('data->institution->id',$item->id)->exists();
    }

    private function syncSchoolProjects(Competition $competition, CompetitionInstitution $school, CompetitionTableManager $tables): void
    {
        $province=$competition->provinces()->findOrFail($school->parent_id);
        $projects=DB::table($tables->table($competition,'projects'));
        foreach((clone $projects)->where('data->institution->id',$school->id)->select('id','data')->get() as $project){
            $payload=json_decode($project->data?:'{}',true)?:[];
            $payload['institution']=['id'=>$school->id,'name'=>$school->name];
            $payload['province']=$province->only(['id','name']);
            (clone $projects)->where('id',$project->id)->update(['data'=>json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'updated_at'=>now()]);
        }
    }
}
