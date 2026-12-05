<?php

use App\Models\Competition;
use App\Services\CompetitionTableManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = app(CompetitionTableManager::class);

        foreach (Competition::query()->lazyById() as $competition) {
            $rounds = $tables->table($competition, 'rounds');

            if (Schema::hasTable($rounds)) {
                $tables->ensureDefaultRounds($rounds);
            }
        }
    }

    public function down(): void
    {
        // Preserve restored rounds and any data associated with them.
    }
};
