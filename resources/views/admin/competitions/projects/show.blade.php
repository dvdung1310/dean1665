@extends('layouts.admin')
@section('title','Chi tiết dự án')
@section('content')
<style>
.pd-head{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:14px;margin:0 0 18px}
.pd-head small{color:#0b3d91;font-size:12px;font-weight:800;letter-spacing:.06em}
.pd-head h1{margin:4px 0 10px;color:#101828;font-size:26px;line-height:1.25}
.pd-meta{display:flex;flex-wrap:wrap;align-items:center;gap:8px;color:#667085;font-size:12px}
.pd-chip{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px!important;background:#f2f4f7;color:#344054;font-size:12px;font-weight:700}
.pd-chip.submitted{background:#e0eaff;color:#3538cd}.pd-chip.reviewed,.pd-chip.valid{background:#d1fadf;color:#027a48}.pd-chip.draft{background:#f2f4f7;color:#475467}
.pd-chip.supplement{background:#fef0c7;color:#b54708}.pd-chip.invalid{background:#fee4e2;color:#b42318}
.pd-actions{display:flex;flex-wrap:wrap;gap:8px}
.pd-actions a{display:inline-flex;align-items:center;gap:7px;padding:9px 14px;border:1px solid #cfd9e6!important;border-radius:8px!important;background:#fff;color:#344054;font-size:13px;font-weight:700}
.pd-actions a.primary{border-color:#0b3d91!important;background:#0b3d91;color:#fff}
.pd-layout{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(320px,1fr);gap:16px;align-items:start}
.pd-col{display:grid;gap:16px;min-width:0}
.pd-col>*{min-width:0}
.pd-card{box-sizing:border-box;padding:18px 20px;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.pd-card>h2{display:flex;align-items:center;gap:9px;margin:0 0 14px;padding:0;border:0;color:#101828;font-size:15px;font-weight:800}
.pd-card>h2 i{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:8px!important;background:#eef4ff;color:#0b3d91;font-size:13px}
.pd-card>h2 span{margin-left:auto;color:#667085;font-size:12px;font-weight:600}
.pd-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 20px;margin:0}
.pd-facts div{min-width:0}
.pd-facts dt,.pd-list dt{margin:0 0 3px;color:#667085;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.03em}
.pd-facts dd,.pd-list dd{margin:0;color:#101828;font-size:14px;font-weight:600;overflow-wrap:anywhere}
.pd-facts dd small{display:block;margin-top:2px;color:#3538cd;font-size:12px;font-weight:600}
.pd-text{margin:16px 0 0;padding:14px 16px;border-radius:10px!important;background:#f8fafc}
.pd-text h3{margin:0 0 6px;color:#344054;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.03em}
.pd-text p{margin:0;color:#101828;font-size:14px;line-height:1.65;white-space:pre-line;overflow-wrap:anywhere}
.pd-list{display:grid;gap:0;margin:0}
.pd-list>div{padding:10px 0;border-bottom:1px solid #eef2f6}
.pd-list>div:first-child{padding-top:0}.pd-list>div:last-child{padding-bottom:0;border-bottom:0}
.pd-list dd{white-space:pre-line;font-weight:500}
.pd-note{display:flex;align-items:center;gap:8px;margin:12px 0 0;padding:9px 12px;border-radius:8px!important;font-size:12px;font-weight:600}
.pd-note.ok{background:#ecfdf3;color:#027a48}.pd-note.warn{background:#fffaeb;color:#b54708}
.pd-review p{margin:8px 0 0;color:#344054;font-size:13px;line-height:1.6;white-space:pre-line}
.pd-review a{display:flex;width:max-content;align-items:center;gap:6px;margin-top:12px;color:#0b3d91;font-size:13px;font-weight:700}
.pd-files{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;min-width:0}
.pd-files>button,.pd-files>a{box-sizing:border-box;min-width:0;max-width:100%;overflow:hidden;line-height:1.35;display:flex;align-items:center;gap:12px;width:100%;padding:11px 12px;border:1px solid #e4e7ec!important;border-radius:10px!important;background:#fff;color:#101828;text-align:left;cursor:pointer;font:inherit}
.pd-files>button:hover,.pd-files>a:hover{border-color:#0b3d91!important;background:#f5f8ff}
.pd-files i{display:inline-grid;place-items:center;flex:0 0 36px;height:36px;border-radius:9px!important;background:#fef3f2;color:#d92d20;font-size:16px}
.pd-files i.video{background:#f4f3ff;color:#6941c6}.pd-files i.other{background:#f2f4f7;color:#475467}
.pd-files span{flex:1;min-width:0}
.pd-files b{display:block;overflow:hidden;color:#101828;font-size:13px;text-overflow:ellipsis;white-space:nowrap}
.pd-files small{display:block;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#667085;font-size:11px}
.pd-files em{flex:none;color:#0b3d91;font-size:12px;font-style:normal;font-weight:700}
.pd-files-label{margin:14px 0 8px;color:#667085;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.03em}
.pd-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:10px}
.pd-gallery button{position:relative;aspect-ratio:4/3;padding:0;overflow:hidden;border:1px solid #e4e7ec!important;border-radius:10px!important;background:#f2f4f7;cursor:pointer}
.pd-gallery img{width:100%;height:100%;object-fit:cover}
.pd-gallery span{position:absolute;left:0;right:0;bottom:0;padding:4px 8px;background:linear-gradient(transparent,rgba(16,24,40,.7));color:#fff;font-size:11px;font-weight:600;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pd-gallery.team{grid-template-columns:1fr}
.pd-gallery.team button{aspect-ratio:16/9}
.pd-empty{margin:0;color:#98a2b3;font-size:13px}
@media(max-width:1100px){.pd-layout{grid-template-columns:minmax(0,1fr)}}
@media(max-width:640px){.pd-facts{grid-template-columns:1fr}}
</style>
@php
    $officer = $item->data['officer'] ?? [];
    $statusLabel = ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định','hidden'=>'Ẩn (cũ)'][$item->status] ?? '—';
    [$letters, $documents] = $documents->partition(fn ($document) => Str::startsWith($document->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX));
    $letter = $letters->last();
    [$imageDocuments, $fileDocuments] = $documents->partition(fn ($document) => Str::startsWith((string) $document->mime_type, 'image/'));
    $schoolGroup = $audience?->institutionGroup() === 'school';
    $canReview = auth()->user()->canOpenCompetitionSection($competition, 'reviews');
@endphp
<div class="pd-head">
    <div>
        <small>{{ $item->code }}</small>
        <h1>{{ $item->title }}</h1>
        <div class="pd-meta">
            <span class="pd-chip {{ $item->status }}">{{ $statusLabel }}</span>
            <span class="pd-chip {{ $review?->decision }}"><i class="fa-solid fa-clipboard-check"></i> {{ $review?->decisionLabel() ?? 'Chưa thẩm định' }}</span>
            @if($roundName)<span class="pd-chip"><i class="fa-solid fa-flag-checkered"></i> {{ $roundName }}</span>@endif
            <span><i class="fa-regular fa-clock"></i> Nộp lúc {{ $item->submitted_at ? \Carbon\Carbon::parse($item->submitted_at)->format('d/m/Y H:i') : '—' }}</span>
        </div>
    </div>
    <div class="pd-actions">
        <a href="{{ route('admin.competitions.projects.index', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Danh sách</a>
        @if($canReview && $item->status === 'reviewed')<a href="{{ route('admin.competitions.reviews.show', [$competition, $item->id]) }}"><i class="fa-solid fa-clipboard-check"></i> Thẩm định</a>@endif
        <a class="primary" href="{{ route('admin.competitions.projects.edit', [$competition, $item->id]) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a>
    </div>
</div>

<div class="pd-layout">
<div class="pd-col">
    <section class="pd-card">
        <h2><i class="fa-solid fa-lightbulb"></i> Thông tin dự án</h2>
        <dl class="pd-facts">
            <div><dt>Lĩnh vực</dt><dd>{{ $category?->name ?? '—' }}@if($review?->categoryChanged())<small>Ban đầu: {{ $review->original_category_name ?: 'chưa chọn' }}</small>@endif</dd></div>
            <div><dt>Đối tượng</dt><dd>{{ $audience?->name ?? '—' }}</dd></div>
            @if(!empty($item->data['province']['name']) || ($schoolGroup && !empty($item->data['institution']['name'])))
                <div><dt>Tỉnh/Thành phố</dt><dd>{{ $item->data['province']['name'] ?? $item->data['institution']['name'] }}</dd></div>
            @endif
            @if(!empty($item->data['institution']['name']) && !$schoolGroup)
                <div><dt>Trường GDĐH/GDNN</dt><dd>{{ $item->data['institution']['name'] }}</dd></div>
            @endif
            <div><dt>Số trang nội dung thuyết minh</dt><dd>{{ $item->data['explanation_content_pages'] ?? '—' }}</dd></div>
        </dl>
        <div class="pd-text"><h3>Ý tưởng dự án</h3><p>{{ $item->data['idea'] ?? '—' }}</p></div>
        <div class="pd-text"><h3>Mô tả dự án</h3><p>{{ $item->data['description'] ?? '—' }}</p></div>
    </section>

    <section class="pd-card">
        <h2><i class="fa-solid fa-users"></i> Thành viên đội thi <span>{{ $members->count() }}/{{ \App\Support\ProjectMembers::TEAM_MAX }} người</span></h2>
        @include('competitions.member-table', ['members' => $members])
    </section>

    <section class="pd-card">
        <h2><i class="fa-solid fa-chalkboard-user"></i> Người hướng dẫn</h2>
        @include('competitions.mentor-details', ['mentors' => $item->data['mentors'] ?? []])
    </section>

    <section class="pd-card">
        <h2><i class="fa-solid fa-circle-info"></i> Thông tin bổ sung</h2>
        <dl class="pd-list">@include('competitions.additional-info-details', ['additionalInfo' => $item->data['additional_info'] ?? []])</dl>
    </section>
</div>

<div class="pd-col">
    <section class="pd-card pd-review">
        <h2><i class="fa-solid fa-clipboard-check"></i> Thẩm định</h2>
        <span class="pd-chip {{ $review?->decision }}">{{ $review?->decisionLabel() ?? 'Chưa thẩm định' }}</span>
        @if($review?->decision === 'supplement')<p>Hạn bổ sung: <b>{{ $review->supplement_deadline?->format('d/m/Y H:i') ?? '—' }}</b>{{ $review->supplemented_at ? ' · Đơn vị đã bổ sung '.$review->supplemented_at->format('d/m/Y H:i') : '' }}</p>@endif
        @if($review?->reason)<p>{{ $review->reason }}</p>@endif
        @if($canReview && $item->status === 'reviewed')<a href="{{ route('admin.competitions.reviews.show', [$competition, $item->id]) }}">Mở màn hình thẩm định <i class="fa-solid fa-arrow-right"></i></a>@endif
    </section>

    <section class="pd-card">
        <h2><i class="fa-solid fa-user-tie"></i> Cán bộ nộp bài</h2>
        <dl class="pd-list">
            <div><dt>Họ và tên</dt><dd>{{ $officer['name'] ?? '—' }}{{ !empty($officer['position']) ? ' · '.$officer['position'] : '' }}</dd></div>
            <div><dt>Đơn vị</dt><dd>{{ $officer['unit'] ?? '—' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $officer['email'] ?? '—' }}</dd></div>
            <div><dt>Điện thoại</dt><dd>{{ $officer['phone'] ?? '—' }}</dd></div>
        </dl>
        <p class="pd-files-label">Công văn cử dự thi</p>
        <div class="pd-files">
            @if($letter)
                @php $letterUrl = \App\Support\ProjectAttachment::url($letter->path, $letter->disk); @endphp
                <button type="button" data-project-preview data-preview-type="pdf" data-preview-url="{{ $letterUrl }}" data-preview-name="{{ $letter->name }}"><i class="fa-regular fa-file-pdf"></i><span><b>{{ Str::after($letter->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX) }}</b><small>Công văn cử dự thi</small></span><em>Xem</em></button>
            @else
                <p class="pd-empty">Chưa có công văn.</p>
            @endif
        </div>
    </section>

    <section class="pd-card">
        <h2><i class="fa-regular fa-image"></i> Ảnh đội thi</h2>
        @if(filled($item->data['team_image'] ?? null) || !empty($item->data['project_images']))
            <div class="pd-gallery {{ empty($item->data['project_images']) ? 'team' : '' }}">
                @if(filled($item->data['team_image'] ?? null))
                    @php $teamImage = \App\Support\ProjectAttachment::url($item->data['team_image']); @endphp
                    <button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $teamImage }}" data-preview-name="Ảnh đội thi"><img src="{{ $teamImage }}" alt="Ảnh đội thi"><span>Ảnh đội thi</span></button>
                @endif
                @foreach($item->data['project_images'] ?? [] as $image)
                    @php $projectImage = \App\Support\ProjectAttachment::url($image); @endphp
                    <button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $projectImage }}" data-preview-name="Ảnh dự án {{ $loop->iteration }}"><img src="{{ $projectImage }}" alt="Ảnh dự án"><span>Ảnh dự án {{ $loop->iteration }}</span></button>
                @endforeach
            </div>
        @else
            <p class="pd-empty">Không có hình ảnh.</p>
        @endif
    </section>

    <section class="pd-card">
        <h2><i class="fa-regular fa-folder-open"></i> Thuyết minh, video và minh chứng <span>{{ $documents->count() }} tệp</span></h2>
        <div class="pd-files">
            @foreach($fileDocuments as $document)
                @php
                    $url = \App\Support\ProjectAttachment::url($document->path, $document->disk);
                    $isPdf = $document->mime_type === 'application/pdf';
                    $isVideo = \App\Support\SubmissionFiles::isVideo($document);
                    $kind = Str::before($document->name, ' - ');
                    $fileName = Str::contains($document->name, ' - ') ? Str::after($document->name, ' - ') : $document->name;
                    $size = $document->size ? number_format($document->size / 1048576, 1, ',', '.').' MB' : null;
                @endphp
                @if($isPdf || $isVideo)
                    <button type="button" data-project-preview data-preview-type="{{ $isPdf ? 'pdf' : 'video' }}" data-preview-url="{{ $url }}" data-preview-name="{{ $document->name }}" title="{{ $document->name }}"><i class="{{ $isPdf ? 'fa-regular fa-file-pdf' : 'fa-solid fa-film video' }}"></i><span><b>{{ $fileName }}</b><small>{{ $kind }}{{ $size ? ' · '.$size : '' }}</small></span><em>{{ $isPdf ? 'Xem PDF' : 'Xem video' }}</em></button>
                @else
                    <a href="{{ $url }}" @if($document->disk === 'external') target="_blank" rel="noopener" @else download @endif title="{{ $document->name }}"><i class="fa-regular fa-file other"></i><span><b>{{ $fileName }}</b><small>{{ $kind }}{{ $size ? ' · '.$size : '' }}</small></span><em>{{ $document->disk === 'external' ? 'Mở' : 'Tải xuống' }}</em></a>
                @endif
            @endforeach
        </div>
        @if($imageDocuments->isNotEmpty())
            <p class="pd-files-label">Minh chứng dạng ảnh</p>
            <div class="pd-gallery">
                @foreach($imageDocuments as $document)
                    @php $url = \App\Support\ProjectAttachment::url($document->path, $document->disk); @endphp
                    <button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $url }}" data-preview-name="{{ $document->name }}" title="{{ $document->name }}"><img src="{{ $url }}" alt="{{ $document->name }}"><span>{{ Str::after($document->name, ' - ') }}</span></button>
                @endforeach
            </div>
        @endif
        @if($documents->isEmpty())<p class="pd-empty">Không có tài liệu.</p>@endif
    </section>
</div>
</div>

@include('admin.competitions.projects.preview-modal')
@endsection
