<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->string('table_prefix')->nullable()->unique()->after('slug');
            $table->timestamp('tables_provisioned_at')->nullable()->after('is_active');
        });
    }
    public function down(): void
    {
        Schema::table('competitions', fn (Blueprint $table) => $table->dropColumn(['table_prefix','tables_provisioned_at']));
    }
};
