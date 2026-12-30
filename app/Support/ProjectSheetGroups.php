<?php

namespace App\Support;

use App\Models\Competition;
use Illuminate\Support\Collection;

/** Chia danh sách dự án thành các tab Excel: mỗi lĩnh vực một tab, rồi mỗi đối tượng một tab. */
class ProjectSheetGroups
{
    /**
     * @param  Collection<int, array|object>  $projects  mỗi dòng có category_id và audience_id
     * @return list<array{tab: string, label: string, projects: Collection}>  chỉ gồm nhóm có dự án
     */
    public static function for(Competition $competition, Collection $projects): array
    {
        $groups = [];
        foreach ([
            ['LV', 'Lĩnh vực', 'category_id', $competition->categories()->pluck('name', 'id')],
            ['ĐT', 'Đối tượng', 'audience_id', $competition->audiences()->pluck('name', 'id')],
        ] as [$prefix, $label, $field, $names]) {
            // Dự án chưa chọn (hoặc mục đã bị xóa) gom vào khóa 0, xếp cuối.
            $byId = $projects->groupBy(fn ($item) => $names->has(data_get($item, $field)) ? data_get($item, $field) : 0);
            foreach ($names->keys()->push(0) as $index => $id) {
                if (! $byId->has($id)) continue;
                $name = $names[$id] ?? '(Chưa chọn)';
                $groups[] = [
                    'tab' => self::tabTitle($prefix.($index + 1).'. '.$name),
                    'label' => $label.': '.$name,
                    'projects' => $byId[$id]->values(),
                ];
            }
        }

        return $groups;
    }

    /** Tên tab Excel: tối đa 31 ký tự, không chứa []:*?/\ và không kết thúc bằng dấu nháy. */
    private static function tabTitle(string $title): string
    {
        $title = preg_replace('/\s+/u', ' ', str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $title));
        if (mb_strlen($title) > 31) $title = rtrim(mb_substr($title, 0, 30)).'…';

        return rtrim($title, " '");
    }
}
