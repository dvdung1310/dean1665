<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Mail\ContactMessageNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact');
    }
    
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:150'],
            'title' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'g-recaptcha-response' => ['required'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'message.required' => 'Vui lòng nhập nội dung cần liên hệ.',
            'g-recaptcha-response.required' => 'Vui lòng xác nhận bạn không phải là robot.',
        ]);

        // Verify reCAPTCHA
        $recaptcha = $request->input('g-recaptcha-response');
        $secretKey = env('RECAPTCHA_SECRET_KEY');
        
        $response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secretKey}&response={$recaptcha}");
        $responseKeys = json_decode($response, true);
        
        if (!$responseKeys["success"]) {
            return back()->withErrors(['g-recaptcha-response' => 'Xác thực reCAPTCHA không thành công. Vui lòng thử lại.'])->withInput();
        }

        $contact = ContactMessage::create($data);
        $recipient = config('mail.from.address');

        if (filled($recipient)) {
            try {
                Mail::to($recipient)->send(new ContactMessageNotification($contact));
                $contact->update(['mail_sent_at' => now()]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('contact_success', 'Cảm ơn bạn! Thông tin đã được ghi nhận, chúng tôi sẽ liên hệ lại sớm nhất.');
    }
}
