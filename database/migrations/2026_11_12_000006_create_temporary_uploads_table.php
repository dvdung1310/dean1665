<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration{public function up():void{Schema::create('temporary_uploads',function(Blueprint $t){$t->id();$t->uuid('token')->unique();$t->string('session_key',100)->index();$t->string('kind',30);$t->string('original_name');$t->string('path');$t->string('mime_type')->nullable();$t->unsignedBigInteger('size');$t->timestamp('consumed_at')->nullable();$t->timestamps();});}public function down():void{Schema::dropIfExists('temporary_uploads');}};
