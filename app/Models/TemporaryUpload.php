<?php
namespace App\Models;use Illuminate\Database\Eloquent\Model;
class TemporaryUpload extends Model{protected $fillable=['token','session_key','kind','original_name','path','mime_type','size','consumed_at'];protected function casts():array{return ['consumed_at'=>'datetime'];}}
