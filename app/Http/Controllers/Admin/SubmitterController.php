<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Submitter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SubmitterController extends Controller
{
    public function index(Request $request)
    {
        $filters=$request->validate(['q'=>['nullable','string','max:190'],'per_page'=>['nullable','integer',Rule::in([20,50,100,200])]]);
        $query=Submitter::query();
        if(filled($filters['q']??null)){
            $keyword=trim($filters['q']);
            $query->where(fn($q)=>$q->where('name','like','%'.$keyword.'%')->orWhere('email','like','%'.$keyword.'%')->orWhere('phone','like','%'.$keyword.'%')->orWhere('unit','like','%'.$keyword.'%'));
        }
        $perPage=(int)($filters['per_page']??20);
        return view('admin.submitters.index',['submitters'=>$query->latest()->paginate($perPage)->withQueryString(),'filters'=>$filters,'perPage'=>$perPage,'total'=>Submitter::count()]);
    }

    public function edit(Submitter $submitter)
    {
        return view('admin.submitters.edit',compact('submitter'));
    }

    public function update(Request $request, Submitter $submitter)
    {
        $data=$request->validate(['name'=>'required|string|max:150','position'=>'nullable|string|max:150','unit'=>'nullable|string|max:200','email'=>['required','email','max:190',Rule::unique('submitters')->ignore($submitter->id)],'phone'=>['required','regex:/^0[0-9]{9}$/'],'password'=>'nullable|string|min:6|confirmed']);
        if(blank($data['password']??null))unset($data['password']);else $data['password']=Hash::make($data['password']);
        $submitter->update($data);
        return redirect()->route('admin.submitters.index')->with('success','Đã cập nhật tài khoản người đại diện.');
    }

    public function destroy(Submitter $submitter)
    {
        $submitter->delete();
        return back()->with('success','Đã xóa tài khoản người đại diện. Các dự án đã nộp vẫn được giữ lại.');
    }
}
