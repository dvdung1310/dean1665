<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition,Media,Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SettingController extends Controller
{
    public function edit()
    {
        $settings=Setting::all()->mapWithKeys(fn($item)=>[$item->key=>$item->readableValue()])->all();
        $menuItems=json_decode($settings['menu.items']??'',true);
        if(!is_array($menuItems) || $menuItems === [])$menuItems=$this->defaultMenuItems();
        $menuItems=collect($menuItems)->reject(fn($item)=>($item['id']??null)==='judging')->map(function($item){if(str_starts_with($item['id']??'','judging_competition_')){if(($item['parent_id']??null)==='judging'&&!str_starts_with($item['label']??'','Chấm thi'))$item['label']='Chấm thi - '.$item['label'];$item['parent_id']=null;}return $item;})->values()->all();
        $excludedIds=collect(json_decode($settings['menu.excluded_judge_competitions']??'[]',true) ?: []);
        $existingIds=collect($menuItems)->pluck('id');foreach($this->competitionJudgeMenuItems() as $item)if(!$existingIds->contains($item['id'])&&!$excludedIds->contains($item['id']))$menuItems[]=$item;
        return view('admin.settings.edit',['settings'=>$settings,'media'=>Media::latest()->get(),'menuItems'=>$menuItems]);
    }
    public function update(Request $request)
    {
        $data=$request->validate([
            'site_name'=>'required|max:150','favicon_image_id'=>'nullable|exists:media,id','header_brand_logo_image_id'=>'nullable|exists:media,id','header_left_text'=>'nullable|string|max:120','header_right_text'=>'nullable|string|max:120','header_left_url'=>['nullable','string','max:500','regex:~^(https?://[^\s/]|/(?![/\\\\]))\S*$~i'],'header_right_url'=>['nullable','string','max:500','regex:~^(https?://[^\s/]|/(?![/\\\\]))\S*$~i'],'header_left_logo_image_id'=>'nullable|exists:media,id','header_right_logo_image_id'=>'nullable|exists:media,id','seo.*.title'=>'nullable|max:180','seo.*.description'=>'nullable|max:320','seo.*.image_id'=>'nullable|exists:media,id',
            'intro.title'=>'nullable|max:180','intro.content'=>'nullable|max:3000','intro.media_type'=>'nullable|in:image,video','intro.image_id'=>'nullable|exists:media,id','intro.video_url'=>'nullable|url|max:500','intro.button_text'=>'nullable|max:80','intro.button_url'=>'nullable|max:500',
            'smtp.host'=>'nullable|max:180','smtp.port'=>'nullable|integer|min:1|max:65535','smtp.username'=>'nullable|max:180','smtp.password'=>'nullable|max:500','smtp.encryption'=>'nullable|in:tls,ssl,none','smtp.from_address'=>'nullable|email|max:180','smtp.from_name'=>'nullable|max:180',
            'menu_items'=>['required','array','min:1'],
            'menu_items.*.id'=>['required','string','max:100','distinct'],
            'menu_items.*.label'=>['required','string','max:80'],
            'menu_items.*.url'=>['nullable','string','max:500'],
            'menu_items.*.parent_id'=>['nullable','string','max:100'],
            'menu_items.*.enabled'=>['required','boolean'],
            'officer.register_enabled'=>'nullable|boolean','officer.login_enabled'=>'nullable|boolean',
            'contact.address'=>'nullable|max:255','contact.phone'=>'nullable|max:50','contact.email'=>'nullable|email|max:150','contact.map_embed'=>'nullable|max:2000','contact.description'=>'nullable|max:1000',
        ],['header_left_url.regex'=>'Link logo bên trái phải bắt đầu bằng https://, http:// hoặc / (ví dụ /gioi-thieu).','header_right_url.regex'=>'Link logo bên phải phải bắt đầu bằng https://, http:// hoặc / (ví dụ /gioi-thieu).']);
        Setting::put('general','site.name',$data['site_name']);
        if(isset($data['officer']['register_enabled']))Setting::put('officer',\App\Support\OfficerPortal::REGISTER_KEY,(bool)$data['officer']['register_enabled']);
        if(isset($data['officer']['login_enabled']))Setting::put('officer',\App\Support\OfficerPortal::LOGIN_KEY,(bool)$data['officer']['login_enabled']);
        Setting::put('general','site.favicon_image_id',$data['favicon_image_id']??null);
        Setting::put('header','header.brand_logo_image_id',$data['header_brand_logo_image_id']??null);
        // Để trống = ẩn dòng chữ; form không gửi lên thì giữ nguyên.
        foreach(['left','right'] as $side)if($request->has("header_{$side}_text"))Setting::put('header',"header.{$side}_text",trim((string)($data["header_{$side}_text"]??'')));
        foreach(['left','right'] as $side)if($request->has("header_{$side}_url"))Setting::put('header',"header.{$side}_url",trim((string)($data["header_{$side}_url"]??'')));
        Setting::put('header','header.left_logo_image_id',$data['header_left_logo_image_id']??null);
        Setting::put('header','header.right_logo_image_id',$data['header_right_logo_image_id']??null);
        foreach(['title','content','media_type','image_id','video_url','button_text','button_url'] as $field)Setting::put('home_intro',"home.intro.$field",data_get($data,"intro.$field"));
        foreach(['home','news','contact'] as $page){foreach(['title','description','image_id'] as $field)Setting::put('seo',"seo.$page.$field",data_get($data,"seo.$page.$field"));}
        foreach(['host','port','username','encryption','from_address','from_name'] as $field)Setting::put('smtp',"smtp.$field",data_get($data,"smtp.$field"));
        if (filled(data_get($data, 'smtp.password'))) Setting::put('smtp','smtp.password',data_get($data,'smtp.password'),true);
        $menuItems=collect($data['menu_items'])->values()->map(function($item,$index){
            return ['id'=>$item['id'],'label'=>trim($item['label']),'url'=>trim($item['url']??''),'parent_id'=>$item['parent_id']?:null,'enabled'=>(bool)($item['enabled']??false),'order'=>$index];
        });
        $ids=$menuItems->pluck('id');
        $menuItems=$menuItems->map(function($item)use($ids){if($item['parent_id']===$item['id']||!$ids->contains($item['parent_id']))$item['parent_id']=null;return $item;})->all();
        $judgeMenuIds=collect($this->competitionJudgeMenuItems())->pluck('id');
        $excludedJudgeMenuIds=$judgeMenuIds->diff($ids)->values()->all();
        Setting::put('menu','menu.items',json_encode($menuItems,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        Setting::put('menu','menu.excluded_judge_competitions',json_encode($excludedJudgeMenuIds,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        foreach (['address', 'phone', 'email', 'map_embed', 'description'] as $field) {
            Setting::put('contact', "contact.$field", data_get($data, "contact.$field"));
        }
        return back()->with('success','Đã lưu cấu hình website.');
    }

    private function defaultMenuItems(): array
    {
        return [
            ['id'=>'home','label'=>'Trang chủ','url'=>'/','parent_id'=>null,'enabled'=>true,'order'=>0],
            ['id'=>'about','label'=>'Giới thiệu','url'=>'/gioi-thieu','parent_id'=>null,'enabled'=>true,'order'=>1],
            ['id'=>'honors','label'=>'Vinh danh','url'=>'/vinh-danh','parent_id'=>null,'enabled'=>true,'order'=>2],
            ['id'=>'news','label'=>'Tin tức','url'=>'/tin-tuc-su-kien','parent_id'=>null,'enabled'=>true,'order'=>3],
            ['id'=>'contact','label'=>'Liên hệ','url'=>'/lien-he','parent_id'=>null,'enabled'=>true,'order'=>4],
            ['id'=>'submissions','label'=>'Nộp bài','url'=>'/nop-bai','parent_id'=>null,'enabled'=>true,'order'=>5],
            ['id'=>'policy','label'=>'Chính sách','url'=>'/chinh-sach','parent_id'=>null,'enabled'=>true,'order'=>6],
            ['id'=>'account','label'=>'Tài khoản','url'=>'/tai-khoan','parent_id'=>null,'enabled'=>true,'order'=>7],
        ];
    }
    private function competitionJudgeMenuItems(): array
    {
        $items=[];
        foreach(Competition::where('is_active',true)->orderByDesc('submission_ends_at')->get() as $competition)$items[]=['id'=>'judging_competition_'.$competition->id,'label'=>'Chấm thi - '.$competition->name,'url'=>'/cham-thi/'.$competition->slug,'parent_id'=>null,'enabled'=>true,'order'=>90+$competition->id];
        return $items;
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
