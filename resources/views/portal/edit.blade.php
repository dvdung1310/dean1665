@extends('layouts.app')
@section('title', 'Sửa dự án')
@section('content')
<style>.portal-fixed-audience{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:6px 18px;align-items:baseline;padding:10px 12px;border:1px solid #dbe3ed!important;border-radius:8px!important;background:#f8fafc;font-size:12px;color:#344054}.portal-fixed-audience small{flex-basis:100%;color:#667085}
/* Số trang thuyết minh: nhãn và ô nhập nhỏ trong cùng một khung. */
.submission-page .page-count-box{box-sizing:border-box;display:flex;flex-flow:row wrap;align-items:center;gap:6px 12px;margin-top:10px;padding:8px 12px;border:1px solid #cfd9e6!important;border-radius:7px!important;background:#f8fafc}
.submission-page .page-count-box input{flex:0 0 96px;width:96px;height:36px;min-height:0;margin:0;padding:0 8px;text-align:center}
.submission-page .page-count-box .field-error{flex:1 0 100%;margin:0}
</style>
<section class="submission-page">
    <div class="submission-container">
        <header>
            <h1>Sửa dự án</h1>
            <p>{{ $competition->name }} · {{ $p->code }} · Hạn sửa {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p>
            <p>Trạng thái hiện tại: <strong>{{ ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định – đang bổ sung hồ sơ'][$p->status] ?? 'Đã lưu' }}</strong></p>
        </header>
        <a class="portal-back" href="{{ route('portal.projects') }}">Quay lại danh sách dự án</a>
        @include('portal.review-status', ['canEdit' => false])
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('portal.update', [$competition, $p->id]) }}" data-submission-form data-edit-submission data-upload-url="{{ route('submissions.upload') }}" novalidate>
            @csrf
            @method('put')
            <input type="hidden" name="status" value="submitted">
            @foreach([
                'leader' => ['Trưởng nhóm dự thi', ['name'=>'Họ và tên', 'birth_date'=>'Ngày sinh', 'school'=>'Trường học', 'class'=>'Sinh viên năm thứ/lớp', 'task'=>'Phần việc trực tiếp thực hiện']],
            ] as $role => [$heading, $labels])
                <fieldset>
                    <legend>{{ $heading }}</legend>
                    <div class="submission-grid">
                        @foreach($labels as $key => $label)
                            @if($key === 'task')
                                <label class="wide">{{ $label }}
                                    <textarea name="{{ $role }}[{{ $key }}]" rows="2" maxlength="1000" placeholder="Mô tả phần việc trưởng nhóm trực tiếp thực hiện" @if($p->status!=='draft') required @endif>{{ old($role.'.'.$key, $p->data[$role][$key] ?? '') }}</textarea>
                                </label>
                            @else
                            <label>{{ $label }}
                                <input name="{{ $role }}[{{ $key }}]" value="{{ old($role.'.'.$key, $p->data[$role][$key] ?? '') }}"
                                    type="{{ ['phone'=>'tel','email'=>'email','birth_date'=>'date'][$key] ?? 'text' }}" @if($key === 'phone') pattern="0[0-9]{9}" inputmode="numeric" maxlength="10" @endif @if($key === 'birth_date') max="{{ now()->subDay()->format('Y-m-d') }}" @endif @if($p->status!=='draft') required @endif>
                            </label>
                            @endif
                        @endforeach
                    </div>
                    @if($role === 'leader')
                        <h3>Thành viên trong nhóm</h3>
                        <input type="hidden" name="edit_members" value="1">
                        @include('competitions.member-fields', ['members' => $members, 'required' => $p->status !== 'draft'])
                        @include('competitions.minor-confirmation', ['checked' => (bool) old(\App\Support\MinorConfirmation::FIELD, $p->data[\App\Support\MinorConfirmation::FIELD] ?? false)])
                        @include('portal.edit-upload', ['kind'=>'team_image', 'heading'=>'Ảnh đội thi', 'max'=>1, 'accept'=>'.jpg,.jpeg,.png,.webp,.gif', 'paths'=>array_filter([$p->data['team_image'] ?? null])])
                    @endif
                </fieldset>
            @endforeach
            <fieldset>
                <legend>Thông tin người hướng dẫn</legend>
                @include('competitions.mentor-fields', ['mentors' => $p->data['mentors'] ?? [], 'required' => $p->status !== 'draft'])
            </fieldset>
            <fieldset>
                <legend>Thông tin dự án</legend>
                <div class="submission-grid">
                    <label class="wide">Tên dự án
                        <input name="title" value="{{ old('title', $p->title) }}" maxlength="250" required>
                    </label>
                    @if($p->audience_id)
                        <div class="wide portal-fixed-audience">
                            <span>Đối tượng dự thi: <b>{{ optional($competition->audiences->find($p->audience_id))->name ?? '—' }}</b></span>
                            @if(!empty($p->data['institution']['name']))<span>Đơn vị: <b>{{ $p->data['institution']['name'] }}</b></span>@endif
                            <small>Đối tượng và đơn vị được giữ theo lúc nộp bài.</small>
                        </div>
                    @elseif($audienceChoices->count() > 1)
                        <label>Đối tượng dự thi của dự án *
                            <select name="audience_id" @required($p->status!=='draft')><option value="">Chọn đối tượng</option>@foreach($audienceChoices as $audience)<option value="{{ $audience->id }}" @selected(old('audience_id')==$audience->id)>{{ $audience->name }}</option>@endforeach</select>
                        </label>
                    @elseif($audienceChoices->isEmpty())
                        <p class="submission-error" style="grid-column:1/-1">Dự án chưa có đối tượng dự thi. Vui lòng cập nhật <a href="{{ route('portal.profile') }}">Thông tin cán bộ</a> trước khi nộp chính thức.</p>
                    @endif
                    <label>Lĩnh vực
                        <select name="category_id" @if($p->status!=='draft') required @endif>
                            <option value="">Chọn lĩnh vực</option>
                            @foreach($competition->categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $p->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="wide">Ý tưởng dự án
                        <textarea data-autogrow name="idea" rows="2" maxlength="10000" placeholder="Trình bày ngắn gọn ý tưởng của dự án (1-2 dòng)" @if($p->status!=='draft') required @endif>{{ old('idea', $p->data['idea'] ?? '') }}</textarea>
                    </label>
                    <label class="wide">Mô tả dự án
                        <textarea data-autogrow name="description" rows="3" maxlength="30000" placeholder="Mục tiêu, giải pháp, kết quả đạt được… (3-5 dòng)" @if($p->status!=='draft') required @endif>{{ old('description', $p->data['description'] ?? '') }}</textarea>
                    </label>
                </div>
            </fieldset>
            <fieldset class="additional-info-section"><legend>Thông tin bổ sung</legend><div class="submission-grid">@include('competitions.additional-info-fields', ['additionalInfo'=>$p->data['additional_info'] ?? []])</div></fieldset>
            <fieldset>
                <legend>Ảnh và tài liệu dự thi</legend>
                @php($groupedFiles = $documents->groupBy(fn ($doc) => \App\Support\SubmissionFiles::type($doc)))
                <div class="submission-grid submission-file-pair">
                    @include('portal.edit-upload', ['kind'=>'explanation', 'heading'=>'Thuyết minh', 'max'=>1, 'accept'=>'.pdf', 'files'=>$groupedFiles->get('explanation', collect())])
                    @include('portal.edit-upload', ['kind'=>'registration_letter', 'heading'=>'Công văn cử dự thi', 'max'=>1, 'accept'=>'.pdf', 'files'=>$groupedFiles->get('registration_letter', collect())])
                </div>
                <div class="submission-grid"><label class="page-count-box"><span>Số trang nội dung thuyết minh *</span><input type="number" name="explanation_content_pages" min="1" max="1000" value="{{ old('explanation_content_pages', $p->data['explanation_content_pages'] ?? '') }}" @required($p->status!=='draft')></label></div>
                @include('portal.edit-upload', ['kind'=>'video', 'heading'=>'Video thuyết minh', 'max'=>1, 'accept'=>'.mp4,video/mp4', 'files'=>$groupedFiles->get('video', collect())])
                @include('portal.edit-upload', ['kind'=>'evidence', 'heading'=>'Minh chứng bổ sung', 'max'=>\App\Support\SubmissionFiles::evidenceMax($competition), 'maxTotal'=>\App\Support\SubmissionFiles::evidenceBytes($competition), 'accept'=>'.pdf,.jpg,.jpeg,.png,.mp4', 'files'=>$groupedFiles->get('evidence', collect())])
            </fieldset>
            <div class="step-actions right">@if($p->status !== 'reviewed')<button type="submit" name="status" value="draft" data-save-draft>Lưu nháp</button>@endif<button type="submit" name="status" value="submitted" data-submit-project>{{ $p->status==='draft'?'Nộp chính thức':($p->status==='reviewed'?'Lưu & gửi bổ sung':'Lưu & nộp chính thức') }}</button></div>
        </form>
    </div>
</section>
<script src="{{ asset('js/submission-upload.js').'?v='.filemtime(public_path('js/submission-upload.js')) }}"></script>
<script src="{{ asset('js/textarea-autogrow.js').'?v='.filemtime(public_path('js/textarea-autogrow.js')) }}"></script>
@endsection
