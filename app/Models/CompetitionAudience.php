<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class CompetitionAudience extends Model
{
    protected $fillable=['competition_id','name','description','sort_order'];
    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
}
