<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->unsignedTinyInteger('evidence_max_files')->default(5);
            $table->unsignedSmallInteger('evidence_total_mb')->default(50);
        });
    }

    public function down(): void
    {
        Schema::table('competitions', fn (Blueprint $table) => $table->dropColumn(['evidence_max_files', 'evidence_total_mb']));
    }
};
