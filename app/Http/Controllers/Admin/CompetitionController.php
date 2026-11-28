<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, Media};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\CompetitionTableManager;
use Illuminate\Support\Facades\DB;

class CompetitionController extends Controller
{
    public function index(Request $request)
    {
        $competitions=Competition::with('image')->withCount(['categories','audiences'])->latest()->paginate(15);
        return view('admin.competitions.index',compact('competitions'));
    }
    public function create() { return $this->form(new Competition); }
    public function store(Request $request, CompetitionTableManager $tables)
    {
        $competition=Competition::create($this->data($request));
        try { $tables->provision($competition); }
        catch (\Throwable $exception) { $competition->delete(); throw $exception; }
        return redirect()->route('admin.competitions.show',$competition)->with('success','Đã tạo cuộc thi mới.');
    }
    public function show(Competition $competition)
    {
        return view('admin.competitions.show',['competition'=>$competition->load(['image','categories','audiences'])]);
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
        ]);
        $data['slug']=Str::slug(($data['slug'] ?? null) ?: $data['name']);
        validator(['slug'=>$data['slug']],['slug'=>Rule::unique('competitions')->ignore($competition?->id)])->validate();
        $data['is_active']=$request->boolean('is_active');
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
