<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Competition extends Model
{
    protected $fillable = ['name','slug','image_id','description','submission_starts_at','submission_ends_at','is_active','evidence_max_files','evidence_total_mb','review_settings','result_settings'];
    protected function casts(): array { return ['submission_starts_at'=>'datetime','submission_ends_at'=>'datetime','tables_provisioned_at'=>'datetime','is_active'=>'boolean','review_settings'=>'array','result_settings'=>'array']; }
    public function image(): BelongsTo { return $this->belongsTo(Media::class); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $ids = $user->visibleCompetitionIds();

        return $ids === null ? $query : $query->whereKey($ids);
    }

    /** Cấu hình thông báo kết quả thẩm định cho đơn vị: valid, supplement, invalid, category (bật/tắt) và email nhận bản sao. */
    public function judgePanels(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JudgePanel::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviewNotifies(string $event): bool
    {
        return (bool) (($this->review_settings['notify'] ?? \App\Services\ProjectReviews::DEFAULT_NOTIFY)[$event] ?? false);
    }

    public function reviewCopyEmails(): array
    {
        return collect(preg_split('/[\s,;]+/', (string) ($this->review_settings['cc'] ?? '')))->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))->values()->all();
    }

    /** Mức thưởng mặc định theo giải (đồng); Ban Tổ chức sửa ở mục Xét chọn & giải thưởng. */
    public const AWARD_AMOUNTS = ['first' => 15000000, 'second' => 10000000, 'third' => 8000000, 'encouragement' => 5000000];

    public function awardAmounts(): array
    {
        return array_map('intval', array_replace(self::AWARD_AMOUNTS, array_filter($this->result_settings['award_amounts'] ?? [], 'is_numeric')));
    }

    /** Số suất Chung kết mặc định theo Thể lệ (tổng 150), nhận diện theo tên khối; Ban Tổ chức có thể cấu hình lại. */
    public const DEFAULT_FINAL_SLOTS = ['GDĐH' => 50, 'GDNN' => 40, 'THPT' => 30, 'THCS' => 30];

    /** Số suất vào Chung kết của một khối: theo cấu hình, không có thì theo Thể lệ; null = không xác định. */
    public function finalSlots(?int $audienceId): ?int
    {
        $slots = $this->result_settings['final_slots'][$audienceId] ?? null;
        if ($slots !== null) return (int) $slots;
        $name = mb_strtoupper((string) $this->audiences->firstWhere('id', $audienceId)?->name);
        foreach (self::DEFAULT_FINAL_SLOTS as $key => $value) {
            if ($name !== '' && str_contains($name, $key)) return $value;
        }

        return null;
    }

    /** Số suất theo lĩnh vực trong một khối: [category_id => số suất]; lĩnh vực không có trong mảng thì không giới hạn riêng. */
    public function categorySlots(int $audienceId): array
    {
        return array_map('intval', array_filter($this->result_settings['category_slots'][$audienceId] ?? [], 'is_numeric'));
    }

    /** 05 tiêu chí xét Talent Pool: [['name' => …, 'max' => …, 'indicators' => biểu hiện cần xem xét], …]. */
    public function talentCriteria(): array
    {
        $saved = $this->result_settings['talent_criteria'] ?? [];
        return collect(range(0, 4))->map(fn ($i) => [
            'name' => ($saved[$i]['name'] ?? null) ?: 'Tiêu chí '.($i + 1),
            'max' => (float) ($saved[$i]['max'] ?? 20),
            'indicators' => trim((string) ($saved[$i]['indicators'] ?? '')),
        ])->all();
    }

    public function acceptsProjectEdits(): bool
    {
        return $this->is_active && $this->submission_ends_at && now()->lt($this->submission_ends_at);
    }
    public function categories(): HasMany { return $this->hasMany(CompetitionCategory::class)->orderBy('sort_order')->orderBy('name'); }
    public function audiences(): HasMany { return $this->hasMany(CompetitionAudience::class)->orderBy('sort_order')->orderBy('name'); }
    public function institutions(): HasMany { return $this->hasMany(CompetitionInstitution::class)->orderBy('name'); }

    public function provinces(): HasMany { return $this->hasMany(CompetitionInstitution::class)->whereNull('parent_id')->whereIn('quota_group',['school','school_extended'])->orderBy('name'); }

    public function institutionsByName(): Collection
    {
        return $this->institutions->sortBy(fn (CompetitionInstitution $institution) => CompetitionInstitution::sortKey($institution->name), SORT_STRING)->values();
    }

    public function provincesByName(): Collection
    {
        return $this->provinces->sortBy(fn (CompetitionInstitution $province) => CompetitionInstitution::sortKey($province->name), SORT_STRING)->values();
    }
}
