<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class Submitter extends Authenticatable
{
 protected $fillable=['name','position','unit','unit_province','audiences','registration_letter_path','registration_letter_name','registration_letter_mime','registration_letter_size','email','phone','password']; protected $hidden=['password','remember_token'];
 protected function casts():array{return ['password'=>'hashed','audiences'=>'array'];}
}
