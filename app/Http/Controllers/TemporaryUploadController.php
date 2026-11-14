<?php
namespace App\Http\Controllers;
use App\Models\TemporaryUpload;use Illuminate\Http\Request;use Illuminate\Support\Facades\Storage;use Illuminate\Support\Str;
class TemporaryUploadController extends Controller
{
 public function chunk(Request $r){$d=$r->validate(['upload_id'=>'required|uuid','chunk'=>'required|file|max:6144','chunk_index'=>'required|integer|min:0','total_chunks'=>'required|integer|min:1|max:100','file_name'=>'required|string|max:240','file_size'=>'required|integer|min:1|max:524288000','mime_type'=>'nullable|string|max:150','kind'=>'required|in:team_image,project_image,document']);
  $key=hash('sha256',$r->session()->token());$dir="temporary/chunks/{$key}/{$d['upload_id']}";$r->file('chunk')->storeAs($dir,(string)$d['chunk_index'],'local');
  $received=count(Storage::disk('local')->files($dir));if($received<$d['total_chunks'])return response()->json(['complete'=>false,'received'=>$received]);
  $token=(string)Str::uuid();$ext=pathinfo($d['file_name'],PATHINFO_EXTENSION);$final="temporary/uploads/{$key}/{$token}".($ext?'.'.Str::lower($ext):'');Storage::disk('local')->makeDirectory(dirname($final));$out=fopen(Storage::disk('local')->path($final),'wb');try{for($i=0;$i<$d['total_chunks'];$i++){ $part=Storage::disk('local')->path("{$dir}/{$i}");if(!is_file($part))abort(422,'Thiếu dữ liệu file tải lên.');$in=fopen($part,'rb');stream_copy_to_stream($in,$out);fclose($in);}}finally{fclose($out);}Storage::disk('local')->deleteDirectory($dir);
  $size=Storage::disk('local')->size($final);abort_if($size>524288000,422,'File không được vượt quá 500MB.');$upload=TemporaryUpload::create(['token'=>$token,'session_key'=>$key,'kind'=>$d['kind'],'original_name'=>$d['file_name'],'path'=>$final,'mime_type'=>$d['mime_type'],'size'=>$size]);return response()->json(['complete'=>true,'token'=>$upload->token,'name'=>$upload->original_name,'size'=>$upload->size]);
 }
}
