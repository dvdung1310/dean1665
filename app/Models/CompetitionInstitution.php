<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitionInstitution extends Model
{
    public const QUOTA_GROUPS = [
        'school' => 'Tỉnh/Thành phố',
        'school_extended' => 'Tỉnh/Thành phố hưởng hạn mức mở rộng (Hà Nội, TP. Hồ Chí Minh)',
        'university' => 'Trường GDĐH',
        'vocational' => 'Trường GDNN',
    ];

    /** Tiền tố của tên tỉnh/thành phố trước đây. */
    public const LEGACY_PROVINCE_PREFIX = 'Sở Giáo dục và Đào tạo ';

    protected $fillable = ['name', 'description', 'quota_group', 'parent_id'];

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function schools(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function institutionGroup(): string
    {
        return match ($this->quota_group) {
            'university', 'vocational' => $this->quota_group,
            default => 'school',
        };
    }

    /**
     * Sort key following the Vietnamese alphabet (a ă â b c d đ e ê …), tones as a tie-breaker,
     * ignoring the "Tỉnh/Thành phố" prefix (and the former "Sở Giáo dục và Đào tạo" one). Compare keys with SORT_STRING.
     */
    public static function sortKey(string $name): string
    {
        static $letters = null;
        if ($letters === null) {
            $letters = [];
            $alphabet = ['a','ă','â','b','c','d','đ','e','ê','f','g','h','i','j','k','l','m','n','o','ô','ơ','p','q','r','s','t','u','ư','v','w','x','y','z'];
            foreach ($alphabet as $index => $letter) $letters[$letter] = [chr(65 + $index), '0'];
            $toned = [
                'a' => 'àảãáạ', 'ă' => 'ằẳẵắặ', 'â' => 'ầẩẫấậ', 'e' => 'èẻẽéẹ', 'ê' => 'ềểễếệ', 'i' => 'ìỉĩíị',
                'o' => 'òỏõóọ', 'ô' => 'ồổỗốộ', 'ơ' => 'ờởỡớợ', 'u' => 'ùủũúụ', 'ư' => 'ừửữứự', 'y' => 'ỳỷỹýỵ',
            ];
            foreach ($toned as $base => $chars) {
                foreach (mb_str_split($chars) as $tone => $char) $letters[$char] = [$letters[$base][0], (string) ($tone + 1)];
            }
        }

        if (class_exists(\Normalizer::class)) $name = \Normalizer::normalize($name, \Normalizer::FORM_C) ?: $name;
        $name = preg_replace('/^(?:Sở Giáo dục và Đào tạo )?(?:Thành phố|tỉnh)\s+/iu', '', trim($name));
        $primary = $tones = '';
        foreach (mb_str_split(mb_strtolower($name)) as $char) {
            if (isset($letters[$char])) {
                $primary .= $letters[$char][0];
                $tones .= $letters[$char][1];
            } else {
                $primary .= preg_match('/[\p{L}\p{N}]/u', $char) ? $char : ' ';
            }
        }

        return preg_replace('/\s+/', ' ', $primary)."\x01".$tones;
    }

    /** Slug để so khớp tên đơn vị; tên "Sở Giáo dục và Đào tạo tỉnh X" cũ khớp với "Tỉnh X". */
    public static function nameKey(?string $name): string
    {
        return preg_replace('/^so-giao-duc-va-dao-tao-(?=tinh-|thanh-pho-)/', '', \Illuminate\Support\Str::slug($name ?? ''));
    }

    public function isProvince(): bool
    {
        return in_array($this->quota_group, ['school', 'school_extended'], true) && $this->parent_id === null;
    }
}
