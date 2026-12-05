@extends('layouts.app')
@section('title',$p->title)
@section('content')
<section class="portal-page"><div class="container">
<a class="portal-back" href="{{ route('portal.projects') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách dự án</a>
<div class="portal-detail">
 @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
 @if(session('error'))<p class="submission-error" role="alert">{{ session('error') }}</p>@endif
 <div class="portal-project-head"><div><small>{{ $competition->name }} · {{ $p->code }}</small><h1>{{ $p->title }}</h1></div><span>{{ ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định'][$p->status]??'Đã lưu' }}</span></div>
 @if(filled($p->data['team_image']??null))@php($teamImageUrl=\App\Support\ProjectAttachment::url($p->data['team_image']))<button class="portal-team-preview" type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $teamImageUrl }}" data-preview-name="Hình ảnh đội thi"><img class="portal-team-image" src="{{ $teamImageUrl }}" alt="Hình ảnh đội thi"></button>@endif
 <div class="portal-info-grid">
  <section><h3>Người đại diện nộp bài</h3><dl><div><dt>Họ và tên</dt><dd>{{ $p->data['officer']['name']??'—' }}</dd></div><div><dt>Chức vụ</dt><dd>{{ $p->data['officer']['position']??'—' }}</dd></div><div><dt>Đơn vị</dt><dd>{{ $p->data['officer']['unit']??'—' }}</dd></div><div><dt>Điện thoại</dt><dd>{{ $p->data['officer']['phone']??'—' }}</dd></div><div><dt>Email</dt><dd>{{ $p->data['officer']['email']??'—' }}</dd></div></dl></section>
  <section><h3>Trưởng nhóm dự thi</h3><dl><div><dt>Họ và tên</dt><dd>{{ $p->data['leader']['name']??'—' }}</dd></div><div><dt>Trường học</dt><dd>{{ $p->data['leader']['school']??'—' }}</dd></div><div><dt>Lớp</dt><dd>{{ $p->data['leader']['class']??'—' }}</dd></div><div><dt>Điện thoại</dt><dd>{{ $p->data['leader']['phone']??'—' }}</dd></div><div><dt>Email</dt><dd>{{ $p->data['leader']['email']??'—' }}</dd></div></dl></section>
 </div>
 <h3>Thành viên đội thi</h3><div class="portal-member-table"><table><thead><tr><th>STT</th><th>Họ và tên</th><th>SĐT</th><th>Email</th><th>Lớp/Năm học</th></tr></thead><tbody>@foreach($members as $member)<tr><td>{{ $loop->iteration }}</td><td>{{ $member->name }} @if($member->role==='leader')<small>Trưởng nhóm</small>@endif</td><td>{{ $member->phone?:'—' }}</td><td>{{ $member->email?:'—' }}</td><td>{{ $member->data['class']??'—' }}</td></tr>@endforeach</tbody></table></div>
 <section>
     <h3>Thông tin người hướng dẫn</h3>
     @include('competitions.mentor-details', ['mentors' => $p->data['mentors'] ?? []])
 </section>
 <div class="portal-project-meta"><div><span>Lĩnh vực</span><b>{{ $category?->name??'—' }}</b></div><div><span>Đối tượng</span><b>{{ $audience?->name??'—' }}</b></div><div><span>Sở GD&ĐT / tỉnh thành</span><b>{{ $p->data['province']['name']??($audience?->institutionGroup()==='school'?($p->data['institution']['name']??'—'):'—') }}</b></div>@if(($audience?->institutionGroup())!=='school')<div><span>Trường GDĐH/GDNN</span><b>{{ $p->data['institution']['name']??'—' }}</b></div>@endif<div><span>Ngày nộp</span><b>{{ $p->submitted_at?date('d/m/Y H:i',strtotime($p->submitted_at)):'—' }}</b></div></div>
 @if(!empty($p->data['project_images']))<h3>Ảnh dự án đã nộp trước đây</h3><div class="portal-project-gallery">@foreach($p->data['project_images'] as $image)@php($projectImageUrl=\App\Support\ProjectAttachment::url($image))<button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $projectImageUrl }}" data-preview-name="Hình ảnh dự án {{ $loop->iteration }}"><img src="{{ $projectImageUrl }}" alt="Hình ảnh dự án"></button>@endforeach</div>@endif
 <h3>Ý tưởng dự án</h3><p>{!! nl2br(e($p->data['idea']??'')) !!}</p><h3>Mô tả dự án</h3><p>{!! nl2br(e($p->data['description']??'')) !!}</p>
 <section><h3>Thông tin bổ sung</h3><dl>@include('competitions.additional-info-details', ['additionalInfo'=>$p->data['additional_info'] ?? []])</dl></section>
<?php
    [$letters, $docs] = $docs->partition(fn ($document) => Str::startsWith($document->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX));
    $letter = $letters->last();
?>
<h3>Công văn cử dự thi</h3>
<div class="portal-docs">
    @if($letter)
        @php($letterName = Str::after($letter->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX))
        @php($letterUrl = route('portal.registration-letter.show', [$competition, $p->id]))
        @php($letterSize = number_format($letter->size / 1024, 1).' KB')
        @if($letter->disk === 'external')
            <a class="portal-doc-file" href="{{ $letterUrl }}" target="_blank" rel="noopener">
                <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                <span>{{ $letterName }}</span><small>Mở liên kết</small>
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
            </a>
        @elseif(\App\Http\Controllers\RegistrationLetterController::isPdf($letter))
            <button class="portal-doc-file" type="button" data-project-preview data-preview-type="pdf" data-preview-url="{{ $letterUrl }}" data-preview-name="{{ $letterName }}">
                <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>
                <span>{{ $letterName }}</span><small>{{ $letterSize }}</small>
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
        @else
            <a class="portal-doc-file" href="{{ route('portal.registration-letter.show', [$competition, $p->id, 'download' => 1]) }}" download="{{ $letterName }}">
                <i class="fa-regular fa-file-word" aria-hidden="true"></i>
                <span>{{ $letterName }}</span><small>{{ $letterSize }}</small>
                <i class="fa-solid fa-download" aria-hidden="true"></i>
            </a>
        @endif
    @else
        <p>Chưa có công văn.</p>
    @endif
</div>
 @if(!empty($p->data['explanation_content_pages']))<p>Số trang nội dung thuyết minh khai báo: <b>{{ $p->data['explanation_content_pages'] }}</b> (không tính bìa và minh chứng).</p>@endif
@foreach(['explanation'=>'Thuyết minh','video'=>'Video thuyết minh','evidence'=>'Minh chứng bổ sung'] as $fileType=>$fileHeading)
<h3>{{ $fileHeading }}</h3><div class="portal-docs">@forelse($docs->filter(fn($document)=>\App\Support\SubmissionFiles::type($document)===$fileType) as $doc)@php($fileUrl=\App\Support\ProjectAttachment::url($doc->path, $doc->disk)) @php($extension=Str::lower(pathinfo($doc->name,PATHINFO_EXTENSION))) @php($isPdf=$doc->mime_type==='application/pdf'||($doc->disk !== 'external' && $extension==='pdf')) @php($isWord=Str::contains((string)$doc->mime_type,['word','officedocument.wordprocessingml'])||in_array($extension,['doc','docx'])) @if(str_starts_with((string)$doc->mime_type,'image/'))<figure class="portal-doc image"><button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $fileUrl }}" data-preview-name="{{ $doc->name }}"><img src="{{ $fileUrl }}" alt="{{ $doc->name }}"></button><figcaption><span>{{ $doc->name }}</span><small>{{ number_format($doc->size/1024,1) }} KB</small></figcaption></figure>@elseif(\App\Support\SubmissionFiles::type($doc)==='video')<figure class="portal-doc video"><video controls preload="metadata"><source src="{{ $fileUrl }}" type="video/mp4">Trình duyệt không hỗ trợ video này.</video><figcaption><span>{{ $doc->name }}</span><small>{{ number_format($doc->size/1024/1024,1) }} MB</small></figcaption></figure>@elseif($isPdf)<button class="portal-doc-file" type="button" data-project-preview data-preview-type="pdf" data-preview-url="{{ $fileUrl }}" data-preview-name="{{ $doc->name }}"><i class="fa-regular fa-file-pdf"></i><span>{{ $doc->name }}</span><small>{{ number_format($doc->size/1024,1) }} KB</small><i class="fa-regular fa-eye"></i></button>@else<a class="portal-doc-file" href="{{ $fileUrl }}" @if($isWord && $doc->disk !== 'external') download @else target="_blank" rel="noopener" @endif><i class="{{ $isWord?'fa-regular fa-file-word':'fa-regular fa-file-lines' }}"></i><span>{{ $doc->name }}</span><small>{{ number_format($doc->size/1024,1) }} KB</small><i class="{{ $isWord?'fa-solid fa-download':'fa-solid fa-arrow-up-right-from-square' }}"></i></a>@endif @empty<p>Không có tài liệu.</p>@endforelse</div>
@endforeach
</div></div></section>

<div class="project-preview-modal" data-project-preview-modal aria-hidden="true"><button class="project-preview-backdrop" type="button" data-close-project-preview aria-label="Đóng"></button><section role="dialog" aria-modal="true"><header><h2 data-project-preview-title>Xem tài liệu</h2><button type="button" data-close-project-preview aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></header><div data-project-preview-content></div></section></div>
<script>document.addEventListener('DOMContentLoaded',()=>{const modal=document.querySelector('[data-project-preview-modal]');if(!modal)return;const content=modal.querySelector('[data-project-preview-content]'),title=modal.querySelector('[data-project-preview-title]');const close=()=>{modal.classList.remove('open','image-preview','pdf-preview');modal.setAttribute('aria-hidden','true');content.replaceChildren();document.body.classList.remove('project-preview-open')};document.querySelectorAll('[data-project-preview]').forEach(button=>button.addEventListener('click',()=>{const type=button.dataset.previewType;title.textContent=button.dataset.previewName;modal.classList.remove('image-preview','pdf-preview');modal.classList.add(type==='pdf'?'pdf-preview':'image-preview');const viewer=document.createElement(type==='pdf'?'iframe':'img');viewer.src=button.dataset.previewUrl;if(type==='pdf')viewer.title='Tài liệu PDF';else viewer.alt=button.dataset.previewName;content.replaceChildren(viewer);modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.classList.add('project-preview-open')}));modal.querySelectorAll('[data-close-project-preview]').forEach(button=>button.addEventListener('click',close));document.addEventListener('keydown',event=>{if(event.key==='Escape'&&modal.classList.contains('open'))close()})});</script>
@endsection
