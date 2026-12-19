<?php

namespace App\Support;

class ProjectMentors
{
    public const LIMIT = 2;

    /** $required = bắt buộc có ít nhất 01 người hướng dẫn (người thứ nhất điền đủ ba mục). */
    public static function rules(bool $required = true): array
    {
        $rules = [
            'mentors' => ['sometimes', 'array', 'max:'.self::LIMIT],
            'mentors.*' => ['array:name,unit,role'],
            'mentors.*.name' => ['nullable', 'required_with:mentors.*.unit,mentors.*.role', 'string', 'max:150'],
            'mentors.*.unit' => ['nullable', 'required_with:mentors.*.name,mentors.*.role', 'string', 'max:200'],
            'mentors.*.role' => ['nullable', 'required_with:mentors.*.name,mentors.*.unit', 'string', 'max:150'],
        ];
        if ($required) {
            $rules['mentors'] = ['required', 'array', 'max:'.self::LIMIT];
            foreach (['name' => 150, 'unit' => 200, 'role' => 150] as $field => $max) {
                $rules["mentors.0.$field"] = ['required', 'string', 'max:'.$max];
            }
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'mentors.required' => 'Vui lòng nhập thông tin ít nhất 01 người hướng dẫn.',
            'mentors.max' => 'Mỗi dự án có tối đa 02 người hướng dẫn.',
            'mentors.0.name.required' => 'Vui lòng nhập họ tên người hướng dẫn 1.',
            'mentors.0.unit.required' => 'Vui lòng nhập đơn vị công tác của người hướng dẫn 1.',
            'mentors.0.role.required' => 'Vui lòng nhập vai trò hướng dẫn của người hướng dẫn 1.',
            'mentors.*.*.required_with' => 'Vui lòng điền đủ họ tên, đơn vị công tác và vai trò cho người hướng dẫn đã nhập.',
        ];
    }

    public static function filledRows(array $rows): array
    {
        return array_values(array_filter($rows, fn (array $row) => filled($row['name'] ?? null)));
    }
}
