<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('source_name')->nullable()->after('author_name');
            $table->boolean('source_link_new_tab')->default(false)->after('source_name');
            $table->string('seo_title')->nullable()->after('source_link_new_tab');
            $table->text('seo_description')->nullable()->after('seo_title');
            $table->boolean('archive_after_expire')->default(true)->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['source_name','source_link_new_tab','seo_title','seo_description','archive_after_expire']);
        });
    }
};
