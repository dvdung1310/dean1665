<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\Media;
use App\Models\Setting;
use App\Services\CompetitionTableManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Svs2027ConfigurationSeeder extends Seeder
{
    public function run(CompetitionTableManager $tables): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/svs-2027.json'), true, flags: JSON_THROW_ON_ERROR);
        $overview = $data['competition'];
        $competition = Competition::firstOrCreate(
            ['slug' => $overview['slug']],
            Arr::except($overview, ['image']),
        );
        \App\Support\CompetitionProvinces::seed($competition);

        $existingTables = collect(CompetitionTableManager::TABLES)
            ->filter(fn ($suffix) => Schema::hasTable($tables->table($competition, $suffix)));
        if ($existingTables->isEmpty()) {
            $tables->provision($competition);
        } elseif ($existingTables->count() !== count(CompetitionTableManager::TABLES)) {
            throw new \RuntimeException('Các bảng dữ liệu SVS 2027 chưa đầy đủ.');
        }

        DB::transaction(function () use ($data, $overview, $competition, $tables) {
            $mediaIds = $this->importMedia($data['media']);
            $competition->fill(Arr::except($overview, ['image']));
            if (isset($mediaIds[$overview['image']])) {
                $competition->image_id = $mediaIds[$overview['image']];
            }
            $competition->save();

            foreach ($data['categories'] as $category) {
                $competition->categories()->updateOrCreate(['name' => $category['name']], Arr::only($category, ['sort_order']));
            }

            $audienceIds = [];
            foreach ($data['audiences'] as $audience) {
                $record = $competition->audiences()->firstOrNew(['name' => $audience['name']]);
                if (!$record->exists) {
                    $record->fill(Arr::only($audience, ['project_limit', 'extended_project_limit']));
                }
                $record->fill(Arr::only($audience, ['description', 'sort_order']))->save();
                $audienceIds[$audience['id']] = $record->id;
            }

            foreach ($data['rounds'] as $round) {
                foreach ($round['criteria'] as &$criterion) {
                    $criterion['audience_id'] = $audienceIds[$criterion['audience_id']];
                }
                unset($criterion);
                $round['criteria'] = json_encode($round['criteria'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $round['settings'] = json_encode($round['settings'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $query = DB::table($tables->table($competition, 'rounds'));
                $existing = (clone $query)->where('name', $round['name'])->first();
                if ($existing) {
                    $query->where('id', $existing->id)->update($round + ['updated_at' => now()]);
                } else {
                    $query->insert($round + ['created_at' => now(), 'updated_at' => now()]);
                }
            }

            foreach ($data['settings'] as $setting) {
                $key = $setting['key'];
                $value = $setting['value'];
                if (str_ends_with($key, '_image_id') || str_ends_with($key, '.image_id')) {
                    if (filled($value) && !isset($mediaIds[$value])) {
                        continue;
                    }
                    $value = $mediaIds[$value] ?? null;
                } elseif ($key === 'menu.items') {
                    $items = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
                    foreach ($items as &$item) {
                        if ($item['url'] === '/cham-thi/'.$competition->slug) {
                            $item['id'] = 'judging_competition_'.$competition->id;
                        }
                    }
                    unset($item);
                    $value = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                }
                Setting::put($setting['group'], $key, $value);
            }
        });
    }

    private function importMedia(array $assets): array
    {
        $ids = [];
        foreach ($assets as $asset) {
            $exists = $asset['disk'] === 'uploads'
                ? is_file(public_path('uploads/'.$asset['path']))
                : Storage::disk('public')->exists($asset['path']);
            if (!$exists) {
                $this->command?->warn('Thiếu tệp ảnh '.$asset['disk'].'/'.$asset['path']);
                continue;
            }

            $media = Media::firstOrCreate(Arr::only($asset, ['disk', 'path']), Arr::except($asset, ['id']));
            $ids[$asset['id']] = $media->id;
        }

        return $ids;
    }
}
