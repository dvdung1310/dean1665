<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->json('review_settings')->nullable();
        });

        // Kết quả thẩm định hiện tại của mỗi dự án.
        Schema::create('project_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id');
            $table->string('decision', 20)->nullable()->index();
            $table->text('reason')->nullable();
            $table->dateTime('supplement_deadline')->nullable();
            $table->timestamp('supplemented_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('original_category_id')->nullable();
            $table->string('original_category_name')->nullable();
            $table->timestamps();
            $table->unique(['competition_id', 'project_id']);
        });

        // Lịch sử: kết quả thẩm định, chuyển lĩnh vực, đơn vị bổ sung, thông báo đã gửi.
        Schema::create('project_review_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_review_id')->constrained()->cascadeOnDelete();
            $table->string('action', 20);
            $table->string('decision', 20)->nullable();
            $table->text('reason')->nullable();
            $table->dateTime('supplement_deadline')->nullable();
            $table->unsignedBigInteger('from_category_id')->nullable();
            $table->string('from_category_name')->nullable();
            $table->unsignedBigInteger('to_category_id')->nullable();
            $table->string('to_category_name')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notified_to')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->string('notify_error', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_events');
        Schema::dropIfExists('project_reviews');
        Schema::table('competitions', fn (Blueprint $table) => $table->dropColumn('review_settings'));
    }
};
