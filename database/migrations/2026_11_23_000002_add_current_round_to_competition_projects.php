<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        if(!Schema::hasTable('competitions'))return;
        foreach(DB::table('competitions')->get(['id','table_prefix']) as $competition){
            $prefix=$competition->table_prefix ?: 'competition_'.$competition->id.'_';
            $projects=$prefix.'projects';$rounds=$prefix.'rounds';
            if(!Schema::hasTable($projects)||!Schema::hasTable($rounds))continue;
            if(!Schema::hasColumn($projects,'current_round_id'))Schema::table($projects,fn(Blueprint $table)=>$table->unsignedBigInteger('current_round_id')->nullable()->index()->after('audience_id'));
            $baseRoundId=DB::table($rounds)->where('name','Vòng cơ sở')->value('id');
            if($baseRoundId)DB::table($projects)->whereNull('current_round_id')->update(['current_round_id'=>$baseRoundId]);
        }
    }
    public function down(): void {}
};
