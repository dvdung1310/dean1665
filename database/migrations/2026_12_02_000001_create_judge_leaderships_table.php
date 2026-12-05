<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('judge_leaderships', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16);
            $table->foreignId('category_id')->nullable()->constrained('competition_categories')->cascadeOnDelete();
            $table->foreignId('audience_id')->nullable()->constrained('competition_audiences')->cascadeOnDelete();
            $table->primary(['user_id', 'competition_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_leaderships');
    }
};
