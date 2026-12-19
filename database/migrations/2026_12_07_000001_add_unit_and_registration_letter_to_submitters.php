<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submitters', function (Blueprint $table) {
            $table->string('unit_province')->nullable()->after('unit');
            $table->string('registration_letter_path')->nullable()->after('unit_province');
            $table->string('registration_letter_name')->nullable()->after('registration_letter_path');
            $table->string('registration_letter_mime', 100)->nullable()->after('registration_letter_name');
            $table->unsignedBigInteger('registration_letter_size')->nullable()->after('registration_letter_mime');
        });
    }

    public function down(): void
    {
        Schema::table('submitters', function (Blueprint $table) {
            $table->dropColumn(['unit_province', 'registration_letter_path', 'registration_letter_name', 'registration_letter_mime', 'registration_letter_size']);
        });
    }
};
