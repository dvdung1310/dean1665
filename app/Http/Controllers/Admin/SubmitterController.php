<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, Submitter};
use App\Services\{CompetitionTableManager, OfficerAccount, OfficerAccountImport};
use App\Support\OfficerAudiences;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Illuminate\Validation\{Rule, ValidationException};
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Tài khoản cán bộ nộp bài: cán bộ tự đăng ký, hoặc quản trị viên tạo (từng tài khoản hay import Excel) rồi cán bộ tự nộp công văn. */
class SubmitterController extends Controller
{
    public function __construct(private OfficerAccount $officer) {}

    public function index(Request $request)
    {
        $filters=$request->validate(['q'=>['nullable','string','max:190'],'per_page'=>['nullable','integer',Rule::in([20,50,100,200])]]);
        $query=Submitter::query();
        if(filled($filters['q']??null)){
            $keyword=trim($filters['q']);
            $query->where(fn($q)=>$q->where('name','like','%'.$keyword.'%')->orWhere('email','like','%'.$keyword.'%')->orWhere('phone','like','%'.$keyword.'%')->orWhere('unit','like','%'.$keyword.'%'));
        }
        $perPage=(int)($filters['per_page']??20);
        return view('admin.submitters.index',['submitters'=>$query->latest()->latest('id')->paginate($perPage)->withQueryString(),'filters'=>$filters,'perPage'=>$perPage,'total'=>Submitter::count()]);
    }

    public function create()
    {
        return $this->form(new Submitter);
    }

    public function store(Request $request)
    {
        $competition = $this->officer->competition();
        $d = $this->validated($request);
        DB::transaction(function () use ($d, $competition) {
            $unit = $competition ? $this->officer->unitValues($competition, $d, true) : [];
            Submitter::create($this->accountValues($d) + $unit);
        });

        return redirect()->route('admin.submitters.index')->with('success', 'Đã tạo tài khoản cán bộ nộp bài.');
    }

    public function show(Submitter $submitter, CompetitionTableManager $tables)
    {
        $projects = collect();
        foreach (Competition::latest('id')->get() as $competition) {
            $table = $tables->table($competition, 'projects');
            if (!Schema::hasTable($table)) continue;
            $rows = DB::table($table)->where('submitted_by', $submitter->id)->where('status', '!=', 'hidden')->latest('id')->get(['id', 'code', 'title', 'status', 'submitted_at']);
            foreach ($rows as $row) {
                $row->competition = $competition->name;
                $projects->push($row);
            }
        }

        return view('admin.submitters.show', ['submitter' => $submitter, 'projects' => $projects, 'hasLetter' => $this->officer->hasLetter($submitter)]);
    }

    public function edit(Submitter $submitter)
    {
        return $this->form($submitter);
    }

    public function update(Request $request, Submitter $submitter)
    {
        $competition = $this->officer->competition();
        $d = $this->validated($request, $submitter);
        DB::transaction(function () use ($d, $competition, $submitter) {
            // Không chọn đối tượng thì giữ nguyên đối tượng và đơn vị đã lưu.
            $unit = $competition ? $this->officer->unitValues($competition, $d, false) : [];
            $submitter->update($this->accountValues($d) + $unit);
        });

        return redirect()->route('admin.submitters.index')->with('success', 'Đã cập nhật tài khoản cán bộ nộp bài.');
    }

    public function destroy(Submitter $submitter)
    {
        $submitter->delete();
        // Mỗi dự án đã nộp giữ bản sao công văn riêng.
        if ($submitter->registration_letter_path) Storage::disk('local')->delete($submitter->registration_letter_path);

        return redirect()->route('admin.submitters.index')->with('success', 'Đã xóa tài khoản cán bộ nộp bài. Các dự án đã nộp vẫn được giữ lại.');
    }

    public function letter(Request $request, Submitter $submitter)
    {
        abort_unless($this->officer->hasLetter($submitter), 404);
        $disk = Storage::disk('local');
        $name = $submitter->registration_letter_name ?: 'cong-van.pdf';

        return $request->boolean('download')
            ? $disk->download($submitter->registration_letter_path, $name)
            : $disk->response($submitter->registration_letter_path, $name, ['Content-Type' => 'application/pdf']);
    }

    public function template(OfficerAccountImport $import)
    {
        $book = $import->template($this->officer->competition());

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'mau-import-tai-khoan-can-bo-nop-bai.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(Request $request, OfficerAccountImport $import)
    {
        $file = $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']], ['file.required' => 'Vui lòng chọn file Excel.'])['file'];
        $competition = $this->officer->competition();
        if (!$competition) throw ValidationException::withMessages(['file' => 'Chưa có cuộc thi nào để lấy danh mục đối tượng và đơn vị.']);
        $result = $import->import($file, $competition);

        return redirect()->route('admin.submitters.index')->with('success', "Import thành công: tạo {$result['added']} tài khoản"
            .($result['skipped'] ? ", bỏ qua {$result['skipped']} email đã có tài khoản." : '.'));
    }

    private function form(Submitter $submitter)
    {
        $competition = $this->officer->competition();

        return view('admin.submitters.form', [
            'submitter' => $submitter,
            'competition' => $competition,
            'audienceIds' => $competition ? OfficerAudiences::idsByName($competition, $submitter->audiences) : [],
            'institutionId' => $competition ? OfficerAudiences::institutionId($competition, $submitter) : null,
        ]);
    }

    private function validated(Request $request, ?Submitter $submitter = null): array
    {
        $rules = $this->officer->rules();
        unset($rules['registration_letter']);

        return $request->validate([
            'name' => 'required|string|max:150',
            'position' => ($submitter ? 'nullable' : 'required').'|string|max:150',
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('submitters')->ignore($submitter?->id)],
            'phone' => ['required', 'regex:/^0[0-9]{9}$/'],
            'password' => ($submitter ? 'nullable' : 'required').'|string|min:6|max:100|confirmed',
        ] + $rules, [
            'email.unique' => 'Email này đã có tài khoản.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
            'password.min' => 'Mật khẩu cần ít nhất 6 ký tự.',
            'new_institution_name.min' => 'Tên trường cần ít nhất 3 ký tự.',
            'new_institution_name.max' => 'Tên trường tối đa 150 ký tự.',
        ]);
    }

    private function accountValues(array $d): array
    {
        $values = ['name' => $d['name'], 'position' => $d['position'] ?? null, 'phone' => $d['phone'], 'email' => strtolower(trim($d['email']))];
        if (filled($d['password'] ?? null)) $values['password'] = $d['password'];

        return $values;
    }
}
