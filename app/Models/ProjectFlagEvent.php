<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectFlagEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['project_flag_id', 'from_status', 'to_status', 'note', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
