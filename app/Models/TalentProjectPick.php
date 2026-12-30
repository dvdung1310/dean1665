<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Quyết định của một giám khảo Vòng chung kết: chọn hay không chọn dự án vào Talent Pool. Chưa có dòng nào là chưa quyết định. */
class TalentProjectPick extends Model
{
    protected $fillable = ['competition_id', 'project_id', 'judge_id', 'selected'];

    protected $casts = ['selected' => 'boolean'];
}
