<?php

use App\Models\Competition;
use App\Support\CompetitionProvinces;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('competition_institutions', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('competition_id')
                ->constrained('competition_institutions')->nullOnDelete();
        });

        Competition::query()->lazyById()->each(fn (Competition $competition) => CompetitionProvinces::seed($competition));
    }

    public function down(): void
    {
        Schema::table('competition_institutions', fn (Blueprint $table) => $table->dropConstrainedForeignId('parent_id'));
    }
};
