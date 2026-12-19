<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** "Nội dung nổi trội được ghi nhận" của thí sinh nổi trội (Talent Pool). */
    public function up(): void
    {
        Schema::table('talent_candidates', function (Blueprint $table) {
            $table->text('highlights')->nullable()->after('evidence');
        });
    }

    public function down(): void
    {
        Schema::table('talent_candidates', fn (Blueprint $table) => $table->dropColumn('highlights'));
    }
};
