<?php

namespace App\Http\Controllers;

use App\Models\Submitter;
use App\Services\OfficerAccount;
use App\Support\OfficerPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Storage};

/** Đăng ký tài khoản cán bộ nộp bài (thông tin cán bộ, đối tượng, đơn vị, công văn) rồi quay lại trang nộp bài. */
class SubmitterRegistrationController extends Controller
{
    public function __construct(private OfficerAccount $officer) {}

    public function create(Request $request)
    {
        if (! OfficerPortal::registerEnabled()) return redirect(OfficerPortal::guestUrl());
        return view('portal.register', ['competition' => $this->officer->competition($request->query('cuoc-thi'))]);
    }

    public function store(Request $request)
    {
        if (! OfficerPortal::registerEnabled()) return redirect(OfficerPortal::guestUrl());
        $competition = $this->officer->competition($request->input('competition'));
        $d = $request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:150',
            'phone' => ['required', 'regex:/^0[0-9]{9}$/'],
            'email' => 'required|email:rfc|max:190|unique:submitters,email',
            'password' => 'required|string|min:6|max:100|confirmed',
            'registration_letter' => 'required|file|mimes:pdf|extensions:pdf|max:51200',
            'competition' => 'nullable|string|max:255',
        ] + $this->officer->rules(), [
            'email.unique' => 'Email này đã có tài khoản. Vui lòng đăng nhập.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
            'password.min' => 'Mật khẩu cần ít nhất 6 ký tự.',
            'new_institution_name.min' => 'Tên trường cần ít nhất 3 ký tự.',
            'new_institution_name.max' => 'Tên trường tối đa 150 ký tự.',
            'registration_letter.required' => 'Vui lòng tải lên công văn cử dự thi.',
        ]);

        $letterPath = null;
        try {
            $account = DB::transaction(function () use ($request, $d, $competition, &$letterPath) {
                $unit = $competition ? $this->officer->unitValues($competition, $d, true) : [];
                $account = Submitter::create([
                    'name' => $d['name'], 'position' => $d['position'], 'phone' => $d['phone'],
                    'email' => strtolower(trim($d['email'])), 'password' => $d['password'],
                ] + $unit);
                $letter = $this->officer->storeLetter($account, $request->file('registration_letter'));
                $letterPath = $letter['registration_letter_path'];
                $account->update($letter);

                return $account;
            });
        } catch (\Throwable $exception) {
            if ($letterPath) Storage::disk('local')->delete($letterPath);
            throw $exception;
        }

        Auth::guard('submitter')->login($account);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.projects'))->with('success', 'Đăng ký tài khoản thành công.');
    }
}
