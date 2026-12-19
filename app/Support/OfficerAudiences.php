<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionInstitution;
use App\Models\Submitter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Đối tượng dự thi của cán bộ nộp bài: chọn nhiều đối tượng cùng một khối
 * (THCS/THPT thuộc Tỉnh/Thành phố, GDĐH hoặc GDNN); mỗi dự án lấy một trong số đó.
 */
class OfficerAudiences
{
    public static function rules(): array
    {
        return ['officer_audience_ids' => 'nullable|array', 'officer_audience_ids.*' => 'integer|distinct'];
    }

    /**
     * Validates the officer's audiences and fills audience_id when only one was chosen.
     * Adds 'officer_audiences' (names, in the chosen order) to the returned data.
     */
    public static function resolve(Competition $competition, array $d, bool $draft): array
    {
        $ids = collect($d['officer_audience_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty() && isset($d['audience_id'])) $ids = collect([(int) $d['audience_id']]);
        $chosen = $competition->audiences->whereIn('id', $ids->all());
        if ($chosen->count() !== $ids->count()) self::fail('officer_audience_ids', 'Đối tượng dự thi không hợp lệ.');
        if ($chosen->isEmpty() && !$draft) self::fail('officer_audience_ids', 'Vui lòng chọn ít nhất một đối tượng dự thi.');
        if ($chosen->map(fn ($audience) => $audience->institutionGroup() ?? '')->unique()->count() > 1) {
            self::fail('officer_audience_ids', 'Chỉ chọn các đối tượng cùng khối (THCS/THPT, GDĐH hoặc GDNN).');
        }
        if (empty($d['audience_id']) && $chosen->count() === 1) $d['audience_id'] = $chosen->first()->id;
        if (isset($d['audience_id']) && !$ids->contains((int) $d['audience_id'])) {
            self::fail('audience_id', 'Đối tượng dự thi của dự án phải thuộc các đối tượng đã chọn.');
        }
        if (empty($d['audience_id']) && !$draft) self::fail('audience_id', 'Vui lòng chọn đối tượng dự thi của dự án.');
        $d['officer_audiences'] = $chosen->sortBy(fn ($audience) => $ids->search($audience->id))->pluck('name')->values()->all();

        return $d;
    }

    /** Audience ids of this competition whose names match the saved ones (audiences are per competition). */
    public static function idsByName(Competition $competition, ?array $names): array
    {
        $slugs = collect($names ?? [])->map(fn ($name) => Str::slug($name));

        return $competition->audiences->filter(fn ($audience) => $slugs->contains(Str::slug($audience->name)))->pluck('id')->all();
    }

    /** This competition's unit matching the one saved on the officer's account (stored by name, since units are per competition). */
    public static function institutionId(Competition $competition, Submitter $account): ?int
    {
        if (!filled($account->unit)) return null;
        $byId = $competition->institutions->keyBy('id');
        $match = $competition->institutions->first(function ($institution) use ($account, $byId) {
            if (CompetitionInstitution::nameKey($institution->name) !== CompetitionInstitution::nameKey($account->unit)) return false;
            if ($institution->isProvince()) return true;
            if (!$institution->parent_id) return false;

            return !filled($account->unit_province)
                || CompetitionInstitution::nameKey($byId->get($institution->parent_id)?->name) === CompetitionInstitution::nameKey($account->unit_province);
        });

        return $match?->id;
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
