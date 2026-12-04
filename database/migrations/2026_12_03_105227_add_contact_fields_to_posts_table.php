<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('contact_fanpage', 300)->nullable()->after('author_name');
            $table->string('contact_email', 150)->nullable()->after('contact_fanpage');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['contact_fanpage', 'contact_email']);
        });
    }
};
