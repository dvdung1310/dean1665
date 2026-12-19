<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Phiếu chấm cá nhân một thành viên nhóm của một giám khảo Vòng chung kết. */
class TalentMemberScore extends Model
{
    protected $fillable = ['competition_id', 'project_id', 'member_id', 'judge_id', 'scores', 'total', 'agree'];

    protected $casts = ['scores' => 'array', 'total' => 'float', 'agree' => 'boolean'];
}
