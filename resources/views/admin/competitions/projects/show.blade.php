@extends('layouts.admin')
@section('title','Chi tiết dự án')
@section('content')
<style>
    .admin-project-details { gap:10px; }
    .admin-project-details > .project-detail-compact {
        align-self:start;
        min-width:0;
        padding:12px 14px;
    }
    .admin-project-details .project-detail-compact h2 {
        margin-bottom:6px;
        font-size:16px !important;
        font-weight:800;
    }
    .admin-project-details .project-detail-compact dl > div {
        grid-template-columns:minmax(76px, 108px) minmax(0, 1fr) !important;
        gap:8px;
        padding:5px 0 !important;
    }
    .admin-project-details .project-detail-compact dl > div:last-child {
        border-bottom:0 !important;
        padding-bottom:0 !important;
    }
    .admin-project-details .project-detail-compact :is(dt, dd) {
        font-size:13px !important;
        line-height:1.45 !important;
        overflow-wrap:anywhere;
    }
    .admin-member-list { list-style:none; margin:0; padding:0; }
    .admin-member-list > li { padding:7px 0; border-bottom:1px solid #edf0f4 !important; }
    .admin-member-list > li:last-child { border-bottom:0 !important; padding-bottom:0; }
    .admin-member-heading { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 8px; }
    .admin-member-heading small { color:#0b3d91; font-weight:700; }
    .admin-member-meta { display:flex; flex-wrap:wrap; gap:2px 12px; margin-top:3px; color:#475467; font-size:13px; overflow-wrap:anywhere; }
    .admin-media-preview {
        --preview-gutter: clamp(8px, 2.5vw, 24px);
        --preview-header: 46px;
        padding:var(--preview-gutter);
    }
    .admin-media-preview.project-preview-modal > section {
        width:fit-content !important;
        min-width:min(260px, 100%);
        max-width:min(960px, 100%) !important;
        height:auto !important;
        max-height:calc(100dvh - 2 * var(--preview-gutter));
    }
    .admin-media-preview.project-preview-modal header {
        flex:0 0 var(--preview-header);
        height:var(--preview-header);
        padding:0 10px 0 14px;
        gap:10px;
        min-width:0;
    }
    .admin-media-preview header h2 {
        flex:1;
        min-width:0;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        font-size:14px;
    }
    .admin-media-preview header button { flex:0 0 32px; width:32px; height:32px; cursor:pointer; }
    .admin-media-preview [data-preview-navigation]:not([hidden]) {
        display:flex;
        flex:none;
        align-items:center;
        gap:4px;
    }
    .admin-media-preview [data-preview-navigation] button {
        display:grid;
        place-items:center;
        border-radius:5px;
        background:#edf4ff;
        color:#0b3d91;
    }
    .admin-media-preview [data-preview-navigation] button:hover { background:#dceaff; }
    .admin-media-preview [data-preview-position] {
        min-width:38px;
        color:#475569;
        font-size:12px;
        text-align:center;
        white-space:nowrap;
    }
    .admin-media-preview.project-preview-modal [data-project-preview-content] {
        display:flex;
        justify-content:center;
    }
    .admin-media-preview.project-preview-modal [data-project-preview-content] > :is(img, video) {
        position:static !important;
        display:block;
        width:auto !important;
        height:auto !important;
        max-width:min(960px, calc(100vw - 2 * var(--preview-gutter))) !important;
        max-height:calc(100dvh - 2 * var(--preview-gutter) - var(--preview-header) - 2px) !important;
        object-fit:contain;
    }
    .admin-media-preview[data-media-type="pdf"].project-preview-modal > section {
        width:min(920px, 100%) !important;
        height:min(800px, calc(100dvh - 2 * var(--preview-gutter))) !important;
    }
    .admin-media-preview iframe { display:block; }
</style>
<div class="project-detail-head"><div><span>{{ $item->code }}</span><h1>{{ $item->title }}</h1><p>Nộp lúc {{ $item->submitted_at?\Carbon\Carbon::parse($item->submitted_at)->format('d/m/Y H:i'):'—' }}</p></div><div><a href="{{ route('admin.competitions.projects.index',$competition) }}"><i class="fa-solid fa-arrow-left"></i> Danh sách</a><a class="primary" href="{{ route('admin.competitions.projects.edit',[$competition,$item->id]) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a></div></div>
<div class="project-detail-grid admin-project-details">
<section class="project-detail-compact"><h2>Thông tin dự án</h2><dl><div><dt>Lĩnh vực</dt><dd>{{ $category?->name??'—' }}</dd></div><div><dt>Đối tượng</dt><dd>{{ $audience?->name??'—' }}</dd></div>@if(!empty($item->data['province']['name'])||($audience?->institutionGroup()==='school'&&!empty($item->data['institution']['name'])))<div><dt>Sở GD&ĐT / tỉnh thành</dt><dd>{{ $item->data['province']['name']??$item->data['institution']['name'] }}</dd></div>@endif @if(!empty($item->data['institution']['name'])&&$audience?->institutionGroup()!=='school')<div><dt>Trường GDĐH/GDNN</dt><dd>{{ $item->data['institution']['name'] }}</dd></div>@endif <div><dt>Trạng thái</dt><dd>{{ ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định','hidden'=>'Ẩn (cũ)'][$item->status]??'—' }}</dd></div><div><dt>Tóm tắt</dt><dd>{{ $item->summary?:'—' }}</dd></div><div><dt>Ý tưởng</dt><dd>{{ $item->data['idea']??'—' }}</dd></div><div><dt>Mô tả</dt><dd>{{ $item->data['description']??'—' }}</dd></div></dl></section>
<section class="project-detail-compact"><h2>Người đại diện</h2>@php($officer=$item->data['officer']??[])<dl><div><dt>Họ tên</dt><dd>{{ $officer['name']??'—' }}</dd></div><div><dt>Chức vụ</dt><dd>{{ $officer['position']??'—' }}</dd></div><div><dt>Đơn vị</dt><dd>{{ $officer['unit']??'—' }}</dd></div><div><dt>Email</dt><dd>{{ $officer['email']??'—' }}</dd></div><div><dt>Điện thoại</dt><dd>{{ $officer['phone']??'—' }}</dd></div></dl></section>
<section class="project-detail-compact"><h2>Thông tin bổ sung</h2><dl>@include('competitions.additional-info-details', ['additionalInfo'=>$item->data['additional_info'] ?? []])</dl></section>
<section class="project-detail-compact">
    <h2>Thành viên ({{ $members->count() }})</h2>
    @if($members->isEmpty())
        <p>Không có thành viên.</p>
    @else
        <ul class="admin-member-list">
            @foreach($members as $member)
                @php($memberData = json_decode($member->data ?? '{}', true) ?? [])
                <li>
                    <div class="admin-member-heading">
                        <strong>{{ $member->name }}</strong>
                        <small>{{ $member->role === 'leader' ? 'Trưởng nhóm' : 'Thành viên' }}</small>
                    </div>
                    <div class="admin-member-meta">
                        <span>SĐT {{ $member->phone ?: '—' }}</span>
                        <span>Email {{ $member->email ?: '—' }}</span>
                        <span>Lớp/Năm học {{ ($memberData['class'] ?? null) ?: '—' }}</span>
                        @if(filled($memberData['school'] ?? null))
                            <span>Trường {{ $memberData['school'] }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
<section>
    <h2>Thông tin người hướng dẫn</h2>
    @include('competitions.mentor-details', ['mentors' => $item->data['mentors'] ?? []])
</section>
<section><h2>{{ !empty($item->data['project_images']) ? 'Ảnh đội thi và ảnh dự án đã lưu' : 'Ảnh đội thi' }}</h2><div class="project-detail-gallery">@if(filled($item->data['team_image']??null))@php($teamImage=\App\Support\ProjectAttachment::url($item->data['team_image']))<button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $teamImage }}" data-preview-name="Ảnh đội thi"><img src="{{ $teamImage }}" alt="Ảnh đội thi"><span>Ảnh đội thi</span></button>@endif @foreach($item->data['project_images']??[] as $image)@php($projectImage=\App\Support\ProjectAttachment::url($image))<button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $projectImage }}" data-preview-name="Ảnh dự án {{ $loop->iteration }}"><img src="{{ $projectImage }}" alt="Ảnh dự án"><span>Ảnh dự án {{ $loop->iteration }}</span></button>@endforeach @if(blank($item->data['team_image']??null)&&empty($item->data['project_images']??[]))<p>Không có hình ảnh.</p>@endif</div></section>
@php([$letters, $documents] = $documents->partition(fn ($document) => Str::startsWith($document->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX)))
@include('submissions.registration-letter', [
    'letter' => $letters->last(),
])
<section><h2>Thuyết minh, video và minh chứng ({{ $documents->count() }})</h2>@php($imageDocuments=$documents->filter(fn($document)=>Str::startsWith($document->mime_type,'image/'))) @php($fileDocuments=$documents->reject(fn($document)=>Str::startsWith($document->mime_type,'image/'))) <div class="project-document-list">@if(!empty($item->data['explanation_content_pages']))<p>Số trang nội dung thuyết minh khai báo: <b>{{ $item->data['explanation_content_pages'] }}</b> (không tính bìa và minh chứng).</p>@endif <div class="project-document-list-head">Loại tài liệu</div>@if($imageDocuments->isNotEmpty())<div class="project-document-image-grid">@foreach($imageDocuments as $document)@php($url=\App\Support\ProjectAttachment::url($document->path, $document->disk))<button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $url }}" data-preview-name="{{ $document->name }}"><img src="{{ $url }}" alt="{{ $document->name }}"><span>{{ $document->name }}</span></button>@endforeach</div>@endif <div class="project-document-file-rows">@foreach($fileDocuments as $document)@php($url=\App\Support\ProjectAttachment::url($document->path, $document->disk)) @php($isPdf=$document->mime_type==='application/pdf') @php($isVideo=\App\Support\SubmissionFiles::type($document)==='video') @php($isWord=Str::contains($document->mime_type,['word','officedocument.wordprocessingml'])||in_array(Str::lower(pathinfo($document->name,PATHINFO_EXTENSION)),['doc','docx'])) @if($isPdf||$isVideo)<button type="button" data-project-preview data-preview-type="{{ $isPdf?'pdf':'video' }}" data-preview-url="{{ $url }}" data-preview-name="{{ $document->name }}"><i class="{{ $isPdf?'fa-regular fa-file-pdf':'fa-solid fa-film' }}"></i><span>{{ $document->name }}</span><small>{{ $isPdf?'Xem PDF':'Xem video' }}</small></button>@else<a href="{{ $url }}" @if($document->disk === 'external') target="_blank" rel="noopener" @else download @endif><i class="{{ $isWord?'fa-regular fa-file-word':'fa-regular fa-file' }}"></i><span>{{ $document->name }}</span><small>{{ $document->disk === 'external' ? 'Mở liên kết' : 'Tải xuống' }}</small></a>@endif @endforeach</div>@if($documents->isEmpty())<p>Không có tài liệu.</p>@endif</div></section>
</div>

<div class="project-preview-modal admin-media-preview" data-project-preview-modal aria-hidden="true">
    <button class="project-preview-backdrop" type="button" data-close-project-preview aria-label="Đóng"></button>
    <section role="dialog" aria-modal="true" aria-labelledby="admin-preview-title">
        <header>
            <h2 id="admin-preview-title" data-project-preview-title>Xem tài liệu</h2>
            <div data-preview-navigation hidden>
                <button type="button" data-preview-previous aria-label="Tệp trước" title="Tệp trước"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                <span data-preview-position role="status"></span>
                <button type="button" data-preview-next aria-label="Tệp tiếp theo" title="Tệp tiếp theo"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
            </div>
            <button type="button" data-close-project-preview aria-label="Đóng"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </header>
        <div data-project-preview-content></div>
    </section>
</div>
<script src="{{ asset('js/admin-project-media-preview.js').'?v='.filemtime(public_path('js/admin-project-media-preview.js')) }}" defer></script>
@endsection
