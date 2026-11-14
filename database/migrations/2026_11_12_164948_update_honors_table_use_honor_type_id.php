<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Map old type values to new honor_type_id
        DB::table('honors')->where('type', 'individual')->update(['type' => '1']);
        DB::table('honors')->where('type', 'team')->update(['type' => '2']);
        DB::table('honors')->where('type', 'project')->update(['type' => '3']);

        Schema::table('honors', function (Blueprint $table) {
            $table->renameColumn('type', 'honor_type_id');
        });

        Schema::table('honors', function (Blueprint $table) {
            $table->unsignedBigInteger('honor_type_id')->change();
            $table->foreign('honor_type_id')->references('id')->on('honor_types')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('honors', function (Blueprint $table) {
            $table->dropForeign(['honor_type_id']);
        });

        Schema::table('honors', function (Blueprint $table) {
            $table->renameColumn('honor_type_id', 'type');
        });

        Schema::table('honors', function (Blueprint $table) {
            $table->string('type')->change();
        });
    }
};
