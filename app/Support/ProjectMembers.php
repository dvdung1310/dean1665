<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Thành viên đội thi: tối đa 05 người, gồm trưởng nhóm và tối đa 04 thành viên.
 * Thông tin bổ sung (ngày sinh, trường/lớp/ngành, vai trò, phần việc) lưu trong cột JSON `data`.
 */
class ProjectMembers
{
    public const TEAM_MAX = 5;
    public const MAX_MEMBERS = self::TEAM_MAX - 1;
    public const FIELDS = ['name', 'birth_date', 'school', 'class', 'team_role', 'task', 'phone', 'email'];
    public const LEADER_FIELDS = ['name', 'birth_date', 'school', 'class', 'phone', 'email', 'task'];

    /** Quy tắc cho danh sách thành viên dạng members[i][field]. $strict = nộp chính thức. */
    public static function rules(bool $strict = true, string $key = 'members'): array
    {
        $need = $strict ? 'required' : 'nullable';

        return [
            $key => ['nullable', 'array', 'max:'.self::MAX_MEMBERS],
            "$key.*" => ['array:'.implode(',', self::FIELDS)],
            "$key.*.name" => ['required', 'string', 'max:150'],
            "$key.*.birth_date" => [$need, 'date', 'before:today', 'after:1900-01-01'],
            "$key.*.school" => ['nullable', 'string', 'max:200'],
            "$key.*.class" => [$need, 'string', 'max:200'],
            "$key.*.team_role" => [$need, 'string', 'max:150'],
            "$key.*.task" => [$need, 'string', 'max:1000'],
            "$key.*.phone" => ['nullable', 'string', 'max:30'],
            "$key.*.email" => ['nullable', 'email', 'max:190'],
        ];
    }

    public static function messages(string $key = 'members'): array
    {
        return [
            "$key.max" => 'Đội thi có tối đa 05 người (trưởng nhóm và tối đa 04 thành viên).',
            "$key.*.name.required" => 'Vui lòng nhập họ tên thành viên.',
            "$key.*.birth_date.required" => 'Vui lòng nhập ngày sinh của thành viên.',
            "$key.*.birth_date.before" => 'Ngày sinh phải trước ngày hôm nay.',
            "$key.*.class.required" => 'Vui lòng nhập sinh viên năm thứ/lớp của thành viên.',
            "$key.*.team_role.required" => 'Vui lòng nhập vai trò của thành viên.',
            "$key.*.task.required" => 'Vui lòng nhập phần việc trực tiếp thực hiện của thành viên.',
            'leader_birth_date.required' => 'Vui lòng nhập ngày sinh của trưởng nhóm.',
            'leader_task.required' => 'Vui lòng nhập phần việc trực tiếp thực hiện của trưởng nhóm.',
            'leader.birth_date.required_with' => 'Vui lòng nhập ngày sinh của trưởng nhóm.',
            'leader.task.required_with' => 'Vui lòng nhập phần việc trực tiếp thực hiện của trưởng nhóm.',
        ];
    }

    /** Bỏ các dòng thành viên để trống hoàn toàn (người dùng bấm thêm nhưng không nhập). */
    public static function withoutBlankRows(mixed $rows): mixed
    {
        if (!is_array($rows)) return $rows;

        return array_values(array_filter($rows, fn ($row) => !is_array($row)
            || collect($row)->contains(fn ($value) => is_string($value) ? trim($value) !== '' : filled($value))));
    }

    /** Dữ liệu JSON lưu cho dòng thành viên. */
    public static function memberData(array $member): array
    {
        return [
            'school' => $member['school'] ?? null,
            'class' => $member['class'] ?? null,
            'birth_date' => $member['birth_date'] ?? null,
            'team_role' => $member['team_role'] ?? null,
            'task' => $member['task'] ?? null,
        ];
    }

    /** Dữ liệu JSON lưu cho dòng trưởng nhóm. */
    public static function leaderData(array $leader): array
    {
        return [
            'school' => $leader['school'] ?? null,
            'class' => $leader['class'] ?? null,
            'birth_date' => $leader['birth_date'] ?? null,
            'team_role' => 'Trưởng nhóm',
            'task' => $leader['task'] ?? null,
        ];
    }

    /** Chuyển dòng DB thành mảng cho form. */
    public static function formRow(object $member): array
    {
        $data = is_array($member->data) ? $member->data : (json_decode($member->data ?: '{}', true) ?: []);

        return [
            'name' => $member->name, 'phone' => $member->phone, 'email' => $member->email,
            'school' => $data['school'] ?? '', 'class' => $data['class'] ?? '', 'birth_date' => $data['birth_date'] ?? '',
            'team_role' => $data['team_role'] ?? '', 'task' => $data['task'] ?? '',
        ];
    }

    public static function date(?string $value): string
    {
        if (blank($value)) return '—';
        try {
            return Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return $value;
        }
    }
}
