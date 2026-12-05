<?php

namespace App\Services;

use App\Models\{Competition, CompetitionAudience, CompetitionInstitution};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompetitionProjectQuota
{
    public function __construct(private CompetitionTableManager $tables) {}

    public function institution(Competition $competition, CompetitionAudience $audience, ?int $id): ?CompetitionInstitution
    {
        if (!$audience->requiresInstitution()) {
            return null;
        }

        $institution = $competition->institutions()->find($id);
        $group=$audience->institutionGroup();
        $valid=$institution && ($group==='school'
            ? $institution->isProvince()
            : ($institution->quota_group===$group && $institution->parent_id!==null
                && $competition->provinces()->whereKey($institution->parent_id)->exists()));
        if (!$valid) {
            throw ValidationException::withMessages(['institution_id' => 'Vui lòng chọn đơn vị phù hợp với khối dự thi.']);
        }

        return $institution;
    }

    // Call inside the transaction that writes the project.
    public function reserve(
        Competition $competition,
        int $audienceId,
        ?int $institutionId,
        ?object $currentProject = null,
    ): ?CompetitionInstitution {
        $audience = $competition->audiences()->lockForUpdate()->findOrFail($audienceId);
        $institution = $this->institution($competition, $audience, $institutionId);
        if (!$institution || $audience->project_limit === null) {
            return $institution;
        }

        if ($currentProject && in_array($currentProject->status,['submitted','reviewed'],true) && (int) $currentProject->audience_id === $audience->id
            && $this->matchesInstitution($currentProject->data, $institution)) {
            return $institution;
        }

        $limit = ($institution->quota_group === 'school_extended')
            ? ($audience->extended_project_limit ?? $audience->project_limit)
            : $audience->project_limit;
        $projects = DB::table($this->tables->table($competition, 'projects'))
            ->where('audience_id', $audienceId)->whereIn('status',['submitted','reviewed'])->select('data')->cursor();
        $used = 0;
        foreach ($projects as $project) {
            if ($this->matchesInstitution($project->data, $institution) && ++$used >= $limit) {
                throw ValidationException::withMessages([
                    'institution_id' => "{$institution->name} đã đủ {$limit} dự án ở {$audience->name}.",
                ]);
            }
        }

        return $institution;
    }

    private function matchesInstitution(?string $data, CompetitionInstitution $institution): bool
    {
        $project = json_decode($data ?? '{}', true);
        $savedId = $project['institution']['id'] ?? null;
        if ($savedId !== null) {
            return (int) $savedId === $institution->id;
        }

        // Older GDĐH/GDNN submissions recorded their unit as free text.
        $legacyUnit = $project['officer']['unit'] ?? null;
        return $institution->institutionGroup() !== 'school'
            && is_string($legacyUnit) && filled($legacyUnit)
            && Str::slug($legacyUnit) === Str::slug($institution->name);
    }
}
