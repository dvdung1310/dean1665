<?php

namespace App\Support;

class ProjectMentors
{
    public const LIMIT = 2;

    public static function rules(): array
    {
        return [
            'mentors' => ['sometimes', 'array', 'max:'.self::LIMIT],
            'mentors.*' => ['array:name,unit,role'],
            'mentors.*.name' => ['nullable', 'required_with:mentors.*.unit,mentors.*.role', 'string', 'max:150'],
            'mentors.*.unit' => ['nullable', 'required_with:mentors.*.name,mentors.*.role', 'string', 'max:200'],
            'mentors.*.role' => ['nullable', 'required_with:mentors.*.name,mentors.*.unit', 'string', 'max:150'],
        ];
    }

    public static function messages(): array
    {
        return [
            'mentors.max' => 'Mỗi dự án có tối đa 02 người hướng dẫn.',
            'mentors.*.*.required_with' => 'Vui lòng điền đủ họ tên, đơn vị công tác và vai trò cho người hướng dẫn đã nhập.',
        ];
    }

    public static function filledRows(array $rows): array
    {
        return array_values(array_filter($rows, fn (array $row) => filled($row['name'] ?? null)));
    }
}
