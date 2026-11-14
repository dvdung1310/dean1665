<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->text('description')->nullable();
            $table->dateTime('submission_starts_at');
            $table->dateTime('submission_ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('competition_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['competition_id', 'name']);
        });
        Schema::create('competition_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['competition_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_audiences');
        Schema::dropIfExists('competition_categories');
        Schema::dropIfExists('competitions');
    }
};
