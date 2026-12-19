<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submitters', function (Blueprint $table) {
            // Names of the audiences the officer represents (audiences are per competition, so names are matched on reuse).
            $table->json('audiences')->nullable()->after('unit_province');
        });
    }

    public function down(): void
    {
        Schema::table('submitters', fn (Blueprint $table) => $table->dropColumn('audiences'));
    }
};
