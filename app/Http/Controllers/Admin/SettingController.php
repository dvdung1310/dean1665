<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Media,Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SettingController extends Controller
{
    public function edit()
    {
        $settings=Setting::all()->mapWithKeys(fn($item)=>[$item->key=>$item->readableValue()])->all();
        return view('admin.settings.edit',['settings'=>$settings,'media'=>Media::latest()->get()]);
    }
    public function update(Request $request)
    {
        $data=$request->validate([
            'site_name'=>'required|max:150','favicon_image_id'=>'nullable|exists:media,id','header_left_logo_image_id'=>'nullable|exists:media,id','header_right_logo_image_id'=>'nullable|exists:media,id','seo.*.title'=>'nullable|max:180','seo.*.description'=>'nullable|max:320','seo.*.image_id'=>'nullable|exists:media,id',
            'intro.title'=>'nullable|max:180','intro.content'=>'nullable|max:3000','intro.media_type'=>'nullable|in:image,video','intro.image_id'=>'nullable|exists:media,id','intro.video_url'=>'nullable|url|max:500','intro.button_text'=>'nullable|max:80','intro.button_url'=>'nullable|max:500',
            'smtp.host'=>'nullable|max:180','smtp.port'=>'nullable|integer|min:1|max:65535','smtp.username'=>'nullable|max:180','smtp.password'=>'nullable|max:500','smtp.encryption'=>'nullable|in:tls,ssl,none','smtp.from_address'=>'nullable|email|max:180','smtp.from_name'=>'nullable|max:180',
            'menu.*.label'=>'nullable|max:80','menu.*.enabled'=>'nullable|boolean',
            'contact.address'=>'nullable|max:255','contact.phone'=>'nullable|max:50','contact.email'=>'nullable|email|max:150','contact.map_embed'=>'nullable|max:2000','contact.description'=>'nullable|max:1000',
        ]);
        Setting::put('general','site.name',$data['site_name']);
        Setting::put('general','site.favicon_image_id',$data['favicon_image_id']??null);
        Setting::put('header','header.left_logo_image_id',$data['header_left_logo_image_id']??null);
        Setting::put('header','header.right_logo_image_id',$data['header_right_logo_image_id']??null);
        foreach(['title','content','media_type','image_id','video_url','button_text','button_url'] as $field)Setting::put('home_intro',"home.intro.$field",data_get($data,"intro.$field"));
        foreach(['home','news','contact'] as $page){foreach(['title','description','image_id'] as $field)Setting::put('seo',"seo.$page.$field",data_get($data,"seo.$page.$field"));}
        foreach(['host','port','username','encryption','from_address','from_name'] as $field)Setting::put('smtp',"smtp.$field",data_get($data,"smtp.$field"));
        if (filled(data_get($data, 'smtp.password'))) Setting::put('smtp','smtp.password',data_get($data,'smtp.password'),true);
        foreach(['home','news','contact'] as $item){Setting::put('menu',"menu.$item.label",data_get($data,"menu.$item.label"));Setting::put('menu',"menu.$item.enabled",$request->boolean("menu.$item.enabled"));}
        
        // Contact info settings
        foreach(['address','phone','email','map_embed','description'] as $field) {
            Setting::put('contact', "contact.$field", data_get($data, "contact.$field"));
        }
        
        return back()->with('success','Đã lưu cấu hình website.');
    }
    public function testMail(Request $request)
    {
        $data=$request->validate(['test_email'=>'required|email']);
        try {
            Mail::raw('Email kiểm tra cấu hình SMTP từ website Dean1665.', fn ($mail) => $mail->to($data['test_email'])->subject('Kiểm tra SMTP Dean1665'));
            return back()->with('success', 'Đã gửi email kiểm tra. Vui lòng kiểm tra hộp thư.');
        } catch (TransportExceptionInterface $e) {
            report($e);
            $message = str_contains($e->getMessage(), '535')
                ? 'Gmail từ chối đăng nhập. Hãy dùng địa chỉ Gmail đầy đủ làm tài khoản và Mật khẩu ứng dụng 16 ký tự, không dùng mật khẩu đăng nhập Gmail.'
                : 'Không thể kết nối máy chủ SMTP. Vui lòng kiểm tra host, cổng và chế độ bảo mật.';
            return back()->withErrors(['test_email' => $message]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['test_email' => 'Không thể gửi email kiểm tra. Vui lòng kiểm tra lại cấu hình SMTP.']);
        }
    }
}
