@php
    $mentorInput = old('mentors', $mentors ?? []);
    $mentorRows = is_array($mentorInput) ? array_values($mentorInput) : [];
@endphp
<p class="project-mentor-help">Tối đa 02 người hướng dẫn. Điền đủ ba mục cho mỗi người hoặc để trống cả ba.</p>
<div class="project-mentor-fields">
    @for($index = 0; $index < \App\Support\ProjectMentors::LIMIT; $index++)
        <div class="project-mentor-entry">
            <h3>Người hướng dẫn {{ $index + 1 }}</h3>
            <div class="project-mentor-grid">
                @foreach(['name' => ['Họ và tên', 150], 'unit' => ['Đơn vị công tác', 200], 'role' => ['Vai trò hướng dẫn', 150]] as $field => [$label, $limit])
                    <label>{{ $label }}
                        <input name="mentors[{{ $index }}][{{ $field }}]"
                            value="{{ is_string($mentorRows[$index][$field] ?? null) ? $mentorRows[$index][$field] : '' }}"
                            maxlength="{{ $limit }}">
                    </label>
                @endforeach
            </div>
        </div>
    @endfor
</div>
