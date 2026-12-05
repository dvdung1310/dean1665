<figure>
    @if(isset($imageUrl))
        <img src="{{ $imageUrl }}" alt="{{ $name }}" loading="lazy">
    @else
        @php
            $icon = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
                'pdf' => 'fa-file-pdf',
                'doc', 'docx' => 'fa-file-word',
                'mp4', 'mov', 'avi', 'mkv', 'webm' => 'fa-file-video',
                default => 'fa-file',
            };
        @endphp
        <div class="edit-file-visual"><i class="fa-regular {{ $icon }}" aria-hidden="true"></i></div>
    @endif
    <figcaption title="{{ $name }}">
        @if(isset($fileUrl))
            <a href="{{ $fileUrl }}" @if(!empty($externalLink) || $icon === 'fa-file-pdf') target="_blank" rel="noopener" @else download @endif>{{ $name }}</a>
        @else
            {{ $name }}
        @endif
    </figcaption>
    @if(isset($keepField))
        <label class="edit-image-action" data-admin-keep>
            <input type="checkbox" form="project-edit-main" name="{{ $keepField }}[]" value="{{ $keepValue }}" checked aria-label="Giữ lại {{ $name }}">
            <span class="admin-delete-icon" title="Xóa khi lưu"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></span>
            <span class="admin-restore-icon" title="Giữ lại"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></span>
        </label>
        <figcaption class="edit-image-removal">Sẽ xóa khi lưu</figcaption>
    @elseif(isset($deleteForm))
        <button class="edit-image-action" type="submit" form="{{ $deleteForm }}" title="Xóa công văn" aria-label="Xóa công văn">
            <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
        </button>
    @endif
</figure>
