<?php
namespace App\Http\Controllers;
use App\Models\TemporaryUpload;use App\Support\SubmissionFiles;use Illuminate\Http\Request;use Illuminate\Support\Facades\Storage;use Illuminate\Support\Str;
class TemporaryUploadController extends Controller
{
 private const IMAGE_MIME_TYPES = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'];
 private const IMAGE_ERROR = 'Ảnh phải là tệp JPG, JPEG, PNG, WEBP hoặc GIF hợp lệ.';

 public function chunk(Request $r){$d=$r->validate(['upload_id'=>'required|uuid','chunk'=>'required|file|max:6144','chunk_index'=>'required|integer|min:0','total_chunks'=>'required|integer|min:1|max:100','file_name'=>'required|string|max:240','file_size'=>'required|integer|min:1|max:524288000','mime_type'=>'nullable|string|max:150','kind'=>'required|in:team_image,registration_letter,explanation,video,evidence'], ['file_size.max' => 'Tệp không được vượt quá 500 MB.']);
  $imageUpload = $d['kind'] === 'team_image';
  $extension = strtolower(pathinfo($d['file_name'], PATHINFO_EXTENSION));
  abort_if($imageUpload && !isset(self::IMAGE_MIME_TYPES[$extension]), 422, self::IMAGE_ERROR);
  if(in_array($d['kind'], ['explanation','video','evidence','registration_letter'], true)){
   $limits=['explanation'=>20,'video'=>500,'evidence'=>500,'registration_letter'=>50];
   abort_if($d['file_size']>$limits[$d['kind']]*SubmissionFiles::MB,422,'Tệp vượt quá dung lượng cho phép.');
  }
  $key=hash('sha256',$r->session()->token());$dir="temporary/chunks/{$key}/{$d['upload_id']}";$r->file('chunk')->storeAs($dir,(string)$d['chunk_index'],'local');
  $received=count(Storage::disk('local')->files($dir));if($received<$d['total_chunks'])return response()->json(['complete'=>false,'received'=>$received]);
  $token=(string)Str::uuid();$ext=pathinfo($d['file_name'],PATHINFO_EXTENSION);$final="temporary/uploads/{$key}/{$token}".($ext?'.'.Str::lower($ext):'');Storage::disk('local')->makeDirectory(dirname($final));$out=fopen(Storage::disk('local')->path($final),'wb');try{for($i=0;$i<$d['total_chunks'];$i++){ $part=Storage::disk('local')->path("{$dir}/{$i}");if(!is_file($part))abort(422,'Thiếu dữ liệu file tải lên.');$in=fopen($part,'rb');stream_copy_to_stream($in,$out);fclose($in);}}finally{fclose($out);}Storage::disk('local')->deleteDirectory($dir);
  $size=Storage::disk('local')->size($final);
  if ($imageUpload) {
   $image = @getimagesize(Storage::disk('local')->path($final));
   if (($image['mime'] ?? null) !== self::IMAGE_MIME_TYPES[$extension]) {
    Storage::disk('local')->delete($final);
    abort(422, self::IMAGE_ERROR);
   }
   $d['mime_type'] = $image['mime'];
  }
  if (in_array($d['kind'], ['registration_letter','explanation','video','evidence'], true)) {
   $file = new \Illuminate\Http\File(Storage::disk('local')->path($final));
   $mime=$file->getMimeType();
   try { SubmissionFiles::validate($d['kind'],$d['file_name'],$mime,$size); }
   catch (\Illuminate\Validation\ValidationException $exception) { Storage::disk('local')->delete($final); throw $exception; }
   if($d['kind']==='video'){
    try { SubmissionFiles::validateVideoMetadata(Storage::disk('local')->path($final)); }
    catch (\Illuminate\Validation\ValidationException $exception) { Storage::disk('local')->delete($final); throw $exception; }
   }
   $d['mime_type'] = $mime;
  }
  if ($size > 524288000) {
   Storage::disk('local')->delete($final);
   abort(422, 'Tệp không được vượt quá 500 MB.');
  }
  $upload=TemporaryUpload::create(['token'=>$token,'session_key'=>$key,'kind'=>$d['kind'],'original_name'=>$d['file_name'],'path'=>$final,'mime_type'=>$d['mime_type'],'size'=>$size]);return response()->json(['complete'=>true,'token'=>$upload->token,'name'=>$upload->original_name,'size'=>$upload->size]);
 }
}
