@php
    $mentorInput = old('mentors', $mentors ?? []);
    $mentorRows = is_array($mentorInput) ? array_values($mentorInput) : [];
    $mentorRequired = $required ?? true;
    $mentorCompact = $compact ?? false;
@endphp
<p class="project-mentor-help">Bắt buộc ít nhất 01 người hướng dẫn, tối đa 02 người. Người hướng dẫn 2 (nếu có) điền đủ ba mục hoặc để trống cả ba.</p>
@if($errors->has('mentors'))<p class="field-error" style="color:#b42318;font-size:13px;margin:4px 0">{{ $errors->first('mentors') }}</p>@endif
<div class="project-mentor-fields">
    @for($index = 0; $index < \App\Support\ProjectMentors::LIMIT; $index++)
        <div class="project-mentor-entry">
            <h3>Người hướng dẫn {{ $index + 1 }}@if($index === 0) *@endif</h3>
            <div class="project-mentor-grid">
                @foreach(['name' => ['Họ và tên', 150, 'VD: ThS. Nguyễn Văn B'], 'unit' => ['Đơn vị công tác', 200, 'VD: Trường Đại học ABC'], 'role' => ['Vai trò hướng dẫn', 150, 'VD: Hướng dẫn chuyên môn']] as $field => [$label, $limit, $hint])
                    @php($mentorStar = $index === 0 ? ' *' : '')
                    <label>@unless($mentorCompact){{ $label }}{{ $mentorStar }}@endunless
                        <input name="mentors[{{ $index }}][{{ $field }}]"
                            value="{{ is_string($mentorRows[$index][$field] ?? null) ? $mentorRows[$index][$field] : '' }}"
                            maxlength="{{ $limit }}" placeholder="{{ $mentorCompact ? $label.$mentorStar.' ('.$hint.')' : $hint }}" aria-label="{{ $label }} người hướng dẫn {{ $index + 1 }}" @required($index === 0 && $mentorRequired)>
                    </label>
                @endforeach
            </div>
        </div>
    @endfor
</div>
