<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        if(!Schema::hasTable('competitions'))return;

        $now=now();
        foreach(DB::table('competitions')->get(['id','table_prefix']) as $competition){
            $table=$competition->table_prefix ?: 'competition_'.$competition->id.'_rounds';
            if(!Schema::hasTable($table))continue;

            foreach(['Vòng cơ sở','Vòng bán kết','Vòng chung kết'] as $index=>$name){
                if(DB::table($table)->where('name',$name)->exists())continue;
                DB::table($table)->insert([
                    'name'=>$name,
                    'sort_order'=>($index+1)*10,
                    'status'=>'draft',
                    'criteria'=>json_encode([],JSON_UNESCAPED_UNICODE),
                    'settings'=>json_encode([],JSON_UNESCAPED_UNICODE),
                    'created_at'=>$now,
                    'updated_at'=>$now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Existing competition configuration is intentionally preserved.
    }
};
