<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration {public function up():void{Schema::table('submitters',function(Blueprint $t){$t->string('position')->nullable()->after('name');$t->string('unit')->nullable()->after('position');});}public function down():void{Schema::table('submitters',fn(Blueprint $t)=>$t->dropColumn(['position','unit']));}};
