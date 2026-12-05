<section id="registration-letter">
    <h3>Công văn cử dự thi</h3>
    @if($letter)
        @php
            $url = \App\Support\ProjectAttachment::url($letter->path, $letter->disk);
            $name = Str::after($letter->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX);
            $isPdf = \App\Http\Controllers\RegistrationLetterController::isPdf($letter);
        @endphp
        <p>{{ $name }}</p>
        @if($letter->disk === 'external')
            <a href="{{ $url }}" target="_blank" rel="noopener">Mở công văn</a>
        @elseif($isPdf && !empty($directPreview))
            <a href="{{ $url }}" target="_blank" rel="noopener">Xem PDF</a>
        @elseif($isPdf)
            <button type="button" data-project-preview data-preview-type="pdf" data-preview-url="{{ $url }}" data-preview-name="{{ $name }}">Xem PDF</button>
        @endif
        @if($letter->disk !== 'external')
            <a href="{{ $url }}" download="{{ $name }}">Tải xuống</a>
        @endif
    @else
        <p>Chưa có công văn.</p>
    @endif

    @isset($updateUrl)
    @if(!isset($deleteUrl) && session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif
    @error('registration_letter')<p role="alert">{{ $message }}</p>@enderror

    <form method="post" action="{{ $updateUrl }}" enctype="multipart/form-data">
        @csrf
        @method('put')
        <label for="registration-letter-file">{{ $letter ? 'Chọn tệp thay thế' : 'Chọn công văn' }}</label>
        <input id="registration-letter-file" type="file" name="registration_letter" accept=".pdf" required>
        <small>PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB.</small>
        <button type="submit">{{ $letter ? 'Thay công văn' : 'Tải lên công văn' }}</button>
    </form>

    @if(isset($deleteUrl) && $letter)
        <form method="post" action="{{ $deleteUrl }}" onsubmit="return confirm('Xóa công văn đăng ký dự thi này?')">
            @csrf
            @method('delete')
            <button type="submit">Xóa công văn</button>
        </form>
    @endif
    @endisset
</section>
