<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class Submitter extends Authenticatable
{
 protected $fillable=['name','position','unit','email','phone','password']; protected $hidden=['password','remember_token'];
 protected function casts():array{return ['password'=>'hashed'];}
}
