<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $competitionIds = DB::table('competitions')->pluck('id');
        DB::table('roles')->chunkById(100, function ($roles) use ($competitionIds) {
            foreach ($roles as $role) {
                $permissions = collect(json_decode($role->permissions ?? '[]', true) ?? []);
                [$competitionPermissions, $otherPermissions] = $permissions->partition(
                    fn ($permission) => str_starts_with($permission, 'submissions.')
                );
                if ($competitionPermissions->isEmpty()) {
                    continue;
                }

                $scoped = $competitionIds->flatMap(fn ($id) => $competitionPermissions
                    ->map(fn ($permission) => 'competition.'.$id.'.'.$permission));
                $retained = $otherPermissions->merge($scoped);
                if ($competitionPermissions->contains('submissions.rounds.manage')) {
                    $retained->push('competitions.create');
                }

                DB::table('roles')->where('id', $role->id)
                    ->update(['permissions' => $retained->unique()->values()->toJson()]);
            }
        });
    }

    public function down(): void
    {
        // Scoped grants remain valid. Restoring global grants would widen access.
    }
};
