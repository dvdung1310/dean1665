<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = ['name', 'slug', 'keyword'];

    public function posts()
    {
        return $this->belongsToMany(Post::class);
    }
}
