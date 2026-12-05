<?php

namespace Database\Seeders;

use App\Models\{Competition, Role};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FeatureGroupSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('permissions.navigation') as $name => $items) {
            Role::firstOrCreate(
                ['slug' => 'feature-menu-'.Str::slug($name)],
                ['name' => $name, 'permissions' => array_keys($items)],
            );
        }

        $features = array_keys(config('permissions.competition_menu'));
        foreach (Competition::select('id', 'name')->cursor() as $competition) {
            Role::firstOrCreate(
                ['slug' => 'feature-competition-'.$competition->id],
                [
                    'name' => Str::limit($competition->name, 100, ''),
                    'permissions' => array_map(
                        fn (string $feature) => 'competition.'.$competition->id.'.'.$feature,
                        $features,
                    ),
                ],
            );
        }
    }
}
