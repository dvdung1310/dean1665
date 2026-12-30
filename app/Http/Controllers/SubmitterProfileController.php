<?php

namespace App\Http\Controllers;

use App\Models\{Competition, Submitter};
use App\Services\{CompetitionTableManager, OfficerAccount};
use App\Support\OfficerAudiences;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Illuminate\Validation\Rule;

/** Thông tin cán bộ nộp bài: liên hệ, đối tượng dự thi, đơn vị và công văn — lưu trên tài khoản. */
class SubmitterProfileController extends Controller
{
    public function __construct(private OfficerAccount $officer) {}

    public function edit()
    {
        $account = $this->account();
        $competition = $this->officer->competition();

        return view('portal.profile', [
            'account' => $account,
            'competition' => $competition,
            'audienceIds' => $competition ? OfficerAudiences::idsByName($competition, $account->audiences) : [],
            'institutionId' => $competition ? OfficerAudiences::institutionId($competition, $account) : null,
            'hasLetter' => $this->officer->hasLetter($account),
        ]);
    }

    public function update(Request $request, CompetitionTableManager $tables)
    {
        $account = $this->account();
        $competition = $this->officer->competition();
        $d = $request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:150',
            'phone' => ['required', 'regex:/^0[0-9]{9}$/'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('submitters', 'email')->ignore($account->id)],
        ] + $this->officer->rules(), [
            'email.unique' => 'Email này đang thuộc một tài khoản khác.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
            'new_institution_name.min' => 'Tên trường cần ít nhất 3 ký tự.',
            'new_institution_name.max' => 'Tên trường tối đa 150 ký tự.',
        ]);

        $values = [
            'name' => $d['name'], 'position' => $d['position'],
            'phone' => $d['phone'], 'email' => strtolower(trim($d['email'])),
        ];
        $newLetter = null;
        if ($file = $request->file('registration_letter')) {
            $values += $this->officer->storeLetter($account, $file);
            $newLetter = $values['registration_letter_path'];
        }

        $oldLetter = $account->registration_letter_path;
        try {
            DB::transaction(function () use ($account, $values, $tables, $competition, $d) {
                if ($competition) $values += $this->officer->unitValues($competition, $d, true);
                $account->update($values);
                $this->refreshProjectOfficer($account, $tables);
            });
        } catch (\Throwable $exception) {
            if ($newLetter) Storage::disk('local')->delete($newLetter);
            throw $exception;
        }
        if ($newLetter && $oldLetter) Storage::disk('local')->delete($oldLetter);

        return redirect()->route('portal.profile')->with('success', 'Đã cập nhật thông tin cán bộ.');
    }

    /** Bước bắt buộc sau khi đăng nhập nếu tài khoản chưa có công văn; nộp xong mới được nộp bài. */
    public function letterForm()
    {
        $account = $this->account();
        if ($this->officer->hasLetter($account)) return redirect()->route('portal.profile');

        return view('portal.letter', ['account' => $account]);
    }

    public function storeLetter(Request $request)
    {
        $account = $this->account();
        $request->validate(
            ['registration_letter' => 'required|file|mimes:pdf|extensions:pdf|max:51200'],
            ['registration_letter.required' => 'Vui lòng chọn tệp công văn cử dự thi.'],
        );
        $oldLetter = $account->registration_letter_path;
        $account->update($this->officer->storeLetter($account, $request->file('registration_letter')));
        if ($oldLetter) Storage::disk('local')->delete($oldLetter);

        return redirect()->intended(route('portal.projects'))->with('success', 'Đã nộp công văn. Bạn có thể nộp bài dự thi.');
    }

    public function letter(Request $request)
    {
        $account = $this->account();
        abort_unless($this->officer->hasLetter($account), 404);
        $disk = Storage::disk('local');
        $name = $account->registration_letter_name ?: 'cong-van.pdf';

        return $request->boolean('download')
            ? $disk->download($account->registration_letter_path, $name)
            : $disk->response($account->registration_letter_path, $name, ['Content-Type' => 'application/pdf']);
    }

    /** Keeps the officer contact shown on the officer's projects in step with the account (reviewed projects are left as they were). */
    private function refreshProjectOfficer(Submitter $account, CompetitionTableManager $tables): void
    {
        foreach (Competition::all() as $competition) {
            $table = $tables->table($competition, 'projects');
            if (!Schema::hasTable($table)) continue;
            $rows = DB::table($table)->where('submitted_by', $account->id)->whereNotIn('status', ['reviewed', 'hidden'])->get(['id', 'data']);
            foreach ($rows as $row) {
                $data = json_decode($row->data ?: '{}', true) ?: [];
                $data['officer'] = array_replace($data['officer'] ?? [], [
                    'name' => $account->name, 'position' => $account->position,
                    'phone' => $account->phone, 'email' => $account->email,
                ]);
                DB::table($table)->where('id', $row->id)->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }
    }

    private function account(): Submitter
    {
        return auth('submitter')->user();
    }
}
