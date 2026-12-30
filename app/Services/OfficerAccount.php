<?php

namespace App\Services;

use App\Models\{Competition, CompetitionAudience, CompetitionInstitution, Submitter};
use App\Support\{OfficerAudiences, SubmissionFiles};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Thông tin cán bộ lưu trên tài khoản: đối tượng dự thi, đơn vị và công văn — dùng cho Đăng ký, Thông tin cán bộ, form quản trị và import Excel. */
class OfficerAccount
{
    public function __construct(private CompetitionProjectQuota $quota) {}

    /** Audiences and units are configured per competition: the given one, else the one open now, else the latest. */
    public function competition(?string $slug = null): ?Competition
    {
        $competition = ($slug ? Competition::where('slug', $slug)->first() : null)
            ?? Competition::where('is_active', true)
                ->where('submission_starts_at', '<=', now())->where('submission_ends_at', '>=', now())
                ->latest('submission_ends_at')->first()
            ?? Competition::where('is_active', true)->latest('submission_ends_at')->first()
            ?? Competition::latest('id')->first();

        return $competition?->load(['audiences', 'institutions']);
    }

    public function rules(): array
    {
        return [
            'institution_id' => 'nullable|integer',
            'province_id' => 'nullable|integer',
            'new_institution_name' => 'nullable|string|min:3|max:150',
            'registration_letter' => 'nullable|file|mimes:pdf|extensions:pdf|max:51200',
        ] + OfficerAudiences::rules();
    }

    /**
     * Validates the chosen audiences (one institution group) and unit; returns the account columns to save.
     * With $required, at least one audience and (when the group needs it) a unit must be chosen.
     * May add the officer's own school to the competition, so call it inside the transaction that saves the account.
     */
    public function unitValues(Competition $competition, array $d, bool $required): array
    {
        $d = OfficerAudiences::resolve($competition, $d + ['audience_id' => null], true);
        if ($required && !$d['officer_audiences']) {
            throw ValidationException::withMessages(['officer_audience_ids' => 'Vui lòng chọn ít nhất một đối tượng dự thi.']);
        }
        // All chosen audiences share one institution group, so the first one tells which unit list applies.
        $audience = $competition->audiences->find($d['officer_audience_ids'][0] ?? null);
        if (!$audience) return [];

        $institution = null;
        if ($audience->requiresInstitution()) {
            $newSchool = $audience->institutionGroup() !== 'school' && empty($d['institution_id']) && filled($d['new_institution_name'] ?? null);
            if ($newSchool) {
                $d['institution_id'] = $this->addSchool($competition, $audience, $d['new_institution_name'], (int) ($d['province_id'] ?? 0))->id;
            }
            if (empty($d['institution_id'])) {
                throw ValidationException::withMessages(['institution_id' => $audience->institutionGroup() === 'school' ? 'Vui lòng chọn Tỉnh/Thành phố.' : 'Vui lòng chọn trường.']);
            }
            $institution = $this->quota->institution($competition, $audience, (int) $d['institution_id']);
            if (!$institution->isProvince() && (int) $institution->parent_id !== (int) ($d['province_id'] ?? 0)) {
                throw ValidationException::withMessages(['province_id' => 'Vui lòng chọn tỉnh thành của trường.']);
            }
        }
        $province = $institution?->isProvince() ? $institution : $competition->institutions->find($institution?->parent_id);

        return ['audiences' => $d['officer_audiences'], 'unit' => $institution?->name, 'unit_province' => $province?->name];
    }

    /** Adds a school missing from the list to the chosen province; reuses it when the province already has it. */
    private function addSchool(Competition $competition, CompetitionAudience $audience, string $name, int $provinceId): CompetitionInstitution
    {
        $name = Str::squish($name);
        $key = CompetitionInstitution::nameKey($name);
        if ($key === '') throw ValidationException::withMessages(['new_institution_name' => 'Tên trường không hợp lệ.']);
        // Serialises officers adding the same school at the same time.
        Competition::whereKey($competition->id)->lockForUpdate()->value('id');
        $units = $competition->institutions()->get();
        $province = $units->first(fn ($unit) => $unit->id === $provinceId && $unit->isProvince());
        if (!$province) throw ValidationException::withMessages(['province_id' => 'Vui lòng chọn tỉnh thành của trường.']);

        $group = $audience->institutionGroup();
        $existing = $units->first(fn ($unit) => CompetitionInstitution::nameKey($unit->name) === $key);
        if ($existing) {
            if ($existing->quota_group === $group && (int) $existing->parent_id === $province->id) return $existing;
            $place = $units->firstWhere('id', $existing->parent_id)?->name;
            $label = CompetitionInstitution::QUOTA_GROUPS[$existing->quota_group] ?? null;
            throw ValidationException::withMessages(['new_institution_name' => "\"{$existing->name}\" đã có trong danh sách"
                .($place ? " ({$label}, {$place})" : '').'. Vui lòng chọn đúng đối tượng và tỉnh thành của trường.']);
        }

        return $competition->institutions()->create([
            'name' => $name, 'description' => 'Thêm từ tài khoản cán bộ nộp bài', 'quota_group' => $group, 'parent_id' => $province->id,
        ]);
    }

    /** Stores the letter privately for the account; returns the account columns (the caller saves them and removes the old file). */
    public function storeLetter(Submitter $account, UploadedFile $file): array
    {
        SubmissionFiles::validateUploaded($file, 'registration_letter');
        $path = $file->storeAs("submitters/{$account->id}/registration-letter", Str::uuid().'.pdf', 'local');
        abort_if(!$path, 500, 'Không thể lưu công văn.');

        return [
            'registration_letter_path' => $path,
            'registration_letter_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'registration_letter_mime' => 'application/pdf',
            'registration_letter_size' => $file->getSize(),
        ];
    }

    public function hasLetter(Submitter $account): bool
    {
        return filled($account->registration_letter_path) && Storage::disk('local')->exists($account->registration_letter_path);
    }
}
