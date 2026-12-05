<div class="chunk-upload" data-uploader data-kind="{{ $kind }}" data-max-files="{{ $max }}" @if(isset($maxTotal)) data-max-total="{{ $maxTotal }}" @endif>
    <b>{{ $heading }}</b>
    <div>
        <input type="file" aria-label="{{ $heading }}" @if(isset($accept)) accept="{{ $accept }}" @endif @if($max > 1) multiple @endif>
        <button type="button" data-upload-button>{{ $kind === 'team_image' && !empty($paths) ? 'Tải ảnh thay thế' : 'Tải lên' }}</button>
    </div>
    <small>
        @if($kind === 'team_image') Ảnh đội thi là bắt buộc. Tải ảnh mới để thay ảnh hiện tại khi lưu.
        @elseif($kind === 'registration_letter') PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB. Một công văn cho đợt đăng ký của đơn vị.
        @elseif($kind === 'explanation') PDF, tối đa 20 MB. Tệp mới sẽ thay thuyết minh hiện tại.
        @elseif($kind === 'video') MP4, tối đa 3 phút và 500 MB, tối thiểu 720p.
        @elseif($kind === 'evidence') PDF/JPG/PNG; tối đa {{ $max }} tệp, tổng {{ $competition->evidence_total_mb ?? 50 }} MB.
        @else Tối đa 10 ảnh dự án.
        @endif
    </small>
    @if(in_array($kind, ['registration_letter', 'explanation', 'video', 'evidence'], true))
        <div class="document-previews edit-project-gallery" data-document-previews @if(empty($files) || $files->isEmpty()) hidden @endif>
            @foreach($files ?? [] as $file)
                @php
                    $name = Str::after(Str::after($file->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX), \App\Support\SubmissionFiles::prefix($kind));
                    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    $icon = match ($extension) {
                        'pdf' => 'fa-file-pdf',
                        'doc', 'docx' => 'fa-file-word',
                        'mp4', 'mov', 'avi', 'mkv', 'webm' => 'fa-file-video',
                        default => 'fa-file',
                    };
                @endphp
                <figure data-existing-upload data-file-size="{{ $file->size }}">
                    <div class="edit-file-visual"><i class="fa-regular {{ $icon }}" aria-hidden="true"></i></div>
                    <figcaption title="{{ $name }}">{{ $name }}</figcaption>
                    <label class="edit-image-action">
                        <input type="checkbox" name="remove_documents[]" value="{{ $file->id }}"
                            aria-label="Đánh dấu xóa {{ $name }} khi lưu"
                            @checked(in_array($file->id, old('remove_documents', [])))>
                        <span class="edit-image-delete" title="Xóa khi lưu"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></span>
                        <span class="edit-image-restore" title="Giữ lại tệp"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></span>
                    </label>
                    <figcaption class="edit-image-removal">Sẽ xóa khi lưu</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
    @if($kind === 'team_image')
        <div class="project-image-previews edit-project-gallery">
            @if(!empty($paths))
                <figure data-existing-upload>
                    <img src="{{ route('portal.team-image', [$competition, $p->id], false) }}" alt="Ảnh đội thi hiện tại">
                    <figcaption>Ảnh hiện tại</figcaption>
                    <label class="edit-image-action">
                        <input type="checkbox" name="remove_team_image" value="1"
                            aria-label="Thay ảnh đội thi khi lưu" @checked(old('remove_team_image'))>
                        <span class="edit-image-delete" title="Đánh dấu thay ảnh"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></span>
                        <span class="edit-image-restore" title="Bỏ đánh dấu thay ảnh"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></span>
                    </label>
                    <figcaption class="edit-image-removal">Cần ảnh thay thế</figcaption>
                </figure>
            @endif
            <figure data-team-image-preview hidden>
                <img alt="Xem trước ảnh đội thi"><figcaption></figcaption>
            </figure>
        </div>
        <input type="hidden" name="team_image_token" value="{{ old('team_image_token') }}">
    @elseif(in_array($kind, ['registration_letter', 'explanation', 'video'], true))
        <input type="hidden" name="{{ $kind }}_token" value="{{ old($kind.'_token') }}">
    @else
        @if($kind === 'project_image')
            <div class="project-image-previews edit-project-gallery" data-project-image-previews @if(empty($paths)) hidden @endif>
                @foreach($paths ?? [] as $path)
                    <figure data-existing-upload>
                        <img src="{{ \App\Support\ProjectAttachment::url($path) }}" alt="Ảnh dự án {{ $loop->iteration }}" loading="lazy">
                        <label class="edit-image-action">
                            <input type="checkbox" name="remove_images[]" value="{{ $path }}"
                                aria-label="Đánh dấu xóa ảnh {{ $loop->iteration }} khi lưu"
                                @checked(in_array($path, old('remove_images', [])))>
                            <span class="edit-image-delete" title="Xóa khi lưu"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></span>
                            <span class="edit-image-restore" title="Giữ lại ảnh"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></span>
                        </label>
                        <figcaption class="edit-image-removal">Sẽ xóa khi lưu</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
        <div data-upload-tokens>
            @foreach(old($kind.'_tokens', []) as $token)
                <div><input type="hidden" name="{{ $kind }}_tokens[]" value="{{ $token }}">Tệp đã tải lên <button type="button" class="add-member" data-discard-restored-upload>Bỏ tệp mới</button></div>
            @endforeach
        </div>
    @endif
    @if($max === 1 && old($kind.'_token'))
        <div data-restored-single-upload>Tệp đã tải lên <button type="button" class="add-member" data-discard-restored-upload>Bỏ tệp mới</button></div>
    @endif
    <div class="upload-queue" data-upload-queue></div>
</div>
