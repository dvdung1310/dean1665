<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class CompetitionAudience extends Model
{
    protected $fillable=['competition_id','name','description','sort_order','project_limit','extended_project_limit'];
    protected $casts = ['project_limit' => 'integer', 'extended_project_limit' => 'integer'];
    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }

    public function requiresInstitution(): bool
    {
        return $this->institutionGroup() !== null;
    }

    public function institutionGroup(): ?string
    {
        if ($this->isSchoolAudience()) {
            return 'school';
        }

        if (preg_match('/\b(?:GDNN|giáo dục nghề nghiệp)\b/iu', $this->name)) return 'vocational';
        if (preg_match('/\b(?:GDĐH|giáo dục đại học)\b/iu', $this->name)) return 'university';

        return $this->project_limit === null ? null : 'university';
    }


    public function isSchoolAudience(): bool
    {
        return preg_match('/\b(?:THCS|THPT|trung học cơ sở|trung học phổ thông)\b/iu', $this->name) === 1;
    }
}
