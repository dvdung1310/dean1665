{{-- Một thành viên đội thi. $index, $member (array), $required (bool), $compact (bool: nhãn nằm trong placeholder) --}}
@php
    $compact = $compact ?? false;
    $memberFields = [
        'name' => ['Họ và tên', 'Nguyễn Văn A', 150, true],
        'birth_date' => ['Ngày sinh', null, null, $required],
        'school' => ['Trường học', 'VD: Trường Đại học ABC', 200, false],
        'class' => ['Sinh viên năm thứ/lớp', 'VD: Sinh viên năm thứ 2 / Lớp 11A1', 200, $required],
        'team_role' => ['Vai trò', 'VD: Thiết kế, Lập trình, Thuyết trình…', 150, $required],
        'task' => ['Phần việc trực tiếp thực hiện', 'Mô tả phần việc thành viên trực tiếp thực hiện trong dự án', 1000, $required],
    ];
@endphp
<div class="pm-row" data-pm-row data-index="{{ $index }}">
    <div class="pm-row-head">
        <b><i class="fa-regular fa-user"></i> Thành viên <span data-pm-number>{{ is_numeric($index) ? $index + 1 : '' }}</span></b>
        <button type="button" class="pm-remove" data-pm-remove aria-label="Xóa thành viên" title="Xóa thành viên"><i class="fa-regular fa-trash-can"></i> Xóa</button>
    </div>
    <div class="pm-grid">
        @foreach($memberFields as $field => [$label, $hint, $limit, $isRequired])
            @php
                $value = $member[$field] ?? '';
                $star = $isRequired ? ' *' : '';
                $placeholder = $compact ? $label.$star.($hint ? ' ('.$hint.')' : '') : $hint;
                if ($compact && $field === 'name') $placeholder = $label.$star;
            @endphp
            <label @class(['pm-wide' => $field === 'task'])>
                @unless($compact)<span class="pm-label">{{ $label }} @if($isRequired)<b>*</b>@endif</span>@endunless
                @if($field === 'task')
                    <textarea name="members[{{ $index }}][task]" rows="2" maxlength="{{ $limit }}" placeholder="{{ $placeholder }}" aria-label="{{ $label }}" @required($isRequired)>{{ $value }}</textarea>
                @elseif($field === 'birth_date')
                    <input type="date" name="members[{{ $index }}][birth_date]" value="{{ $value }}" aria-label="{{ $label }}" title="{{ $label.$star }}" max="{{ now()->subDay()->format('Y-m-d') }}" @required($isRequired)>
                @else
                    <input name="members[{{ $index }}][{{ $field }}]" value="{{ $value }}" maxlength="{{ $limit }}" placeholder="{{ $placeholder }}" aria-label="{{ $label }}" @required($isRequired) @if($field === 'school') data-member-school @endif>
                @endif
            </label>
        @endforeach
    </div>
</div>
