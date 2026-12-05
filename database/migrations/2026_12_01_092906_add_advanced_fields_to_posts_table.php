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
            // Nhóm tin
            $table->string('post_group')->nullable()->after('content'); // 'featured' hoặc 'latest'
            
            // Các keyword và tag
            $table->text('keywords')->nullable()->after('post_group');
            $table->text('tags')->nullable()->after('keywords');
            
            // Các tùy chọn checkbox
            $table->boolean('featured_on_homepage')->default(false)->after('tags');
            $table->boolean('allow_comments')->default(true)->after('featured_on_homepage');
            $table->boolean('allow_print')->default(true)->after('allow_comments');
            $table->boolean('allow_send')->default(true)->after('allow_print');
            $table->boolean('keep_copyright')->default(true)->after('allow_send');
            
            // Bố cục
            $table->unsignedBigInteger('layout_id')->nullable()->after('keep_copyright');
            
            // Thời gian hết hạn
            $table->timestamp('expires_at')->nullable()->after('layout_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn([
                'post_group',
                'keywords',
                'tags',
                'featured_on_homepage',
                'allow_comments',
                'allow_print',
                'allow_send',
                'keep_copyright',
                'layout_id',
                'expires_at'
            ]);
        });
    }
};
