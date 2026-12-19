@extends('layouts.admin')
@section('title','Thẩm định hồ sơ')
@section('content')
@include('admin.competitions.reviews.styles')
<style>
.review-layout{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start}
.review-layout>div{display:grid;gap:16px;min-width:0}
.review-layout>div>*{min-width:0;max-width:100%}
.review-card{box-sizing:border-box;min-width:0;padding:16px 18px;border:1px solid #b8c8df!important;border-radius:9px!important;background:#fff}
.review-card h2{margin:0 0 12px;padding-bottom:8px;border-bottom:2px solid #0b3d91;color:#172b4d;font-size:16px}
.review-card dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 18px;margin:0}
.review-card dl div{display:flex;flex-direction:column;gap:2px;min-width:0}
.review-card dl .wide{grid-column:1/-1}
.review-card dt{color:#667085;font-size:11px;font-weight:600}
.review-card dd{margin:0;color:#101828;font-size:13px;overflow-wrap:anywhere;white-space:pre-line}
.review-docs{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;min-width:0}
.review-docs>button,.review-docs>a{box-sizing:border-box;display:flex;align-items:center;gap:12px;width:100%;min-width:0;max-width:100%;overflow:hidden;padding:10px 12px;border:1px solid #e4e7ec!important;border-radius:10px!important;background:#fff;color:#101828;text-align:left;line-height:1.35;cursor:pointer;font:inherit}
.review-docs>button:hover,.review-docs>a:hover{border-color:#0b3d91!important;background:#f5f8ff}
.review-docs i{display:inline-grid;place-items:center;flex:0 0 34px;height:34px;border-radius:9px!important;background:#fef3f2;color:#d92d20;font-size:15px}
.review-docs i.video{background:#f4f3ff;color:#6941c6}.review-docs i.image{background:#ecfdf3;color:#027a48}.review-docs i.other{background:#f2f4f7;color:#475467}
.review-docs span{flex:1;min-width:0}
.review-docs b{display:block;overflow:hidden;font-size:13px;text-overflow:ellipsis;white-space:nowrap}
.review-docs small{display:block;margin-top:2px;color:#667085;font-size:11px}
.review-docs em{flex:none;color:#0b3d91;font-size:12px;font-style:normal;font-weight:700}
.review-form{position:sticky;top:12px}
.review-choices{display:grid;gap:8px;margin:0 0 12px}
.review-choices label{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #d0d5dd!important;border-radius:8px!important;cursor:pointer;font-size:14px;font-weight:700}
.review-choices input{appearance:auto!important;width:18px!important;height:18px!important;margin:0!important;accent-color:#0b3d91}
.review-choices label:has(input:checked){border-color:#0b3d91!important;background:#f2f6fc}
.review-choices .valid{color:#027a48}.review-choices .supplement{color:#b54708}.review-choices .invalid{color:#b42318}
.review-field{display:flex;flex-direction:column;gap:5px;margin:0 0 12px;color:#344054;font-size:12px;font-weight:700}
.review-field input,.review-field select,.review-field textarea{width:100%;box-sizing:border-box;padding:9px 10px;border:1px solid #9eabbc!important;border-radius:6px!important;font:13px Manrope,sans-serif;background:#fff}
.review-field small{color:#667085;font-weight:500}
.review-move{margin:4px 0 12px;padding:12px;border:1px dashed #a4bcfd!important;border-radius:8px!important;background:#f5f8ff}
.review-move>b{display:block;margin-bottom:8px;color:#3538cd;font-size:13px}
.review-check{display:flex;align-items:center;gap:8px;margin:0 0 12px;color:#475467;font-size:12px}
.review-check input{appearance:auto!important;width:16px!important;height:16px!important;margin:0!important}
.review-buttons{display:flex;flex-wrap:wrap;gap:8px}
.review-buttons button{padding:10px 16px;border:0;border-radius:7px!important;background:#0b3d91;color:#fff;font-size:13px;font-weight:700;cursor:pointer}
.review-buttons button.secondary{border:1px solid #0b3d91!important;background:#fff;color:#0b3d91}
.review-history{display:grid;gap:8px;margin:0;padding:0;list-style:none}
.review-history li{padding:9px 11px;border-left:3px solid #d0d5dd;background:#f9fafb;font-size:12px;color:#344054;line-height:1.55}
.review-history li.valid{border-left-color:#12b76a}.review-history li.supplement{border-left-color:#f79009}.review-history li.invalid{border-left-color:#d92d20}.review-history li.category{border-left-color:#6172f3}
.review-history time{color:#98a2b3}
.review-history .note{display:block;margin-top:3px;white-space:pre-line}
.review-history .mail{display:block;margin-top:3px;color:#667085}
.review-history .mail.error{color:#b42318}
.review-nav{display:flex;gap:8px}
@media(max-width:1100px){.review-layout{grid-template-columns:1fr}.review-form{position:static}}
</style>
@php
    $officer = $item->data['officer'] ?? [];
    $leader = $item->data['leader'] ?? [];
    $decision = old('decision', $review?->decision);
@endphp
<div class="project-detail-head">
    <div><span>{{ $item->code }}</span><h1>{{ $item->title }}</h1><p>Nộp lúc {{ $item->submitted_at ? \Carbon\Carbon::parse($item->submitted_at)->format('d/m/Y H:i') : '—' }} · <span class="review-badge {{ $review?->decision }}">{{ $review?->decisionLabel() ?? 'Chưa thẩm định' }}</span></p></div>
    <div class="review-nav">
        <a href="{{ route('admin.competitions.reviews.index', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Danh sách thẩm định</a>
        @if($previous)<a href="{{ route('admin.competitions.reviews.show', [$competition, $previous]) }}" title="Hồ sơ trước"><i class="fa-solid fa-chevron-left"></i></a>@endif
        @if($next)<a href="{{ route('admin.competitions.reviews.show', [$competition, $next]) }}" title="Hồ sơ tiếp theo"><i class="fa-solid fa-chevron-right"></i></a>@endif
    </div>
</div>

<div class="review-layout">
<div>
    <section class="review-card">
        <h2>Hồ sơ dự án</h2>
        <dl>
            <div><dt>Lĩnh vực</dt><dd>{{ $categories[$item->category_id] ?? '—' }}@if($review?->categoryChanged()) <small style="color:#3538cd">(ban đầu: {{ $review->original_category_name ?: 'chưa chọn' }})</small>@endif</dd></div>
            <div><dt>Đối tượng</dt><dd>{{ $audience?->name ?? '—' }}</dd></div>
            <div><dt>Đơn vị</dt><dd>{{ $item->data['institution']['name'] ?? '—' }}</dd></div>
            <div><dt>Cán bộ nộp bài</dt><dd>{{ $officer['name'] ?? '—' }}{{ !empty($officer['email']) ? ' · '.$officer['email'] : '' }}</dd></div>
            <div><dt>Số trang nội dung thuyết minh</dt><dd>{{ $item->data['explanation_content_pages'] ?? '—' }}</dd></div>
            <div><dt>Xác nhận người chưa thành niên</dt><dd>{{ !empty($item->data[\App\Support\MinorConfirmation::FIELD]) ? 'Đơn vị đã xác nhận' : 'Chưa xác nhận' }}</dd></div>
            <div class="wide"><dt>Ý tưởng</dt><dd>{{ $item->data['idea'] ?? '—' }}</dd></div>
            <div class="wide"><dt>Mô tả</dt><dd>{{ \Illuminate\Support\Str::limit($item->data['description'] ?? '—', 1500) }}</dd></div>
        </dl>
        <p style="margin:12px 0 0"><a href="{{ route('admin.competitions.projects.show', [$competition, $item->id]) }}" target="_blank" rel="noopener" style="color:#0b3d91;font-weight:700">Xem đầy đủ hồ sơ <i class="fa-solid fa-arrow-up-right-from-square"></i></a></p>
    </section>
    <section class="review-card">
        <h2>Tệp hồ sơ ({{ $documents->count() }})</h2>
        <div class="review-docs">
            @forelse($documents as $document)
                @php
                    $url = \App\Support\ProjectAttachment::url($document->path, $document->disk);
                    $mime = (string) $document->mime_type;
                    $type = $mime === 'application/pdf' ? 'pdf' : (\App\Support\SubmissionFiles::isVideo($document) ? 'video' : (str_starts_with($mime, 'image/') ? 'image' : null));
                    $icon = ['pdf' => 'fa-regular fa-file-pdf', 'video' => 'fa-solid fa-film video', 'image' => 'fa-regular fa-file-image image'][$type] ?? 'fa-regular fa-file other';
                    $kind = \Illuminate\Support\Str::contains($document->name, ' - ') ? \Illuminate\Support\Str::before($document->name, ' - ') : 'Tệp';
                    $fileName = \Illuminate\Support\Str::contains($document->name, ' - ') ? \Illuminate\Support\Str::after($document->name, ' - ') : $document->name;
                @endphp
                @if($type)
                    <button type="button" data-project-preview data-preview-type="{{ $type }}" data-preview-url="{{ $url }}" data-preview-name="{{ $document->name }}" title="{{ $document->name }}"><i class="{{ $icon }}"></i><span><b>{{ $fileName }}</b><small>{{ $kind }}</small></span><em>Xem</em></button>
                @else
                    <a href="{{ $url }}" @if($document->disk === 'external') target="_blank" rel="noopener" @else download @endif title="{{ $document->name }}"><i class="{{ $icon }}"></i><span><b>{{ $fileName }}</b><small>{{ $kind }}</small></span><em>{{ $document->disk === 'external' ? 'Mở' : 'Tải xuống' }}</em></a>
                @endif
            @empty
                <p style="margin:0;color:#667085">Chưa có tệp.</p>
            @endforelse
        </div>
    </section>
    <section class="review-card">
        <h2>Đội thi ({{ $members->count() }})</h2>
        @include('competitions.member-table', ['members' => $members])
    </section>
    <section class="review-card">
        <h2>Thông tin bổ sung</h2>
        <dl>@include('competitions.additional-info-details', ['additionalInfo' => $item->data['additional_info'] ?? []])</dl>
    </section>
</div>

<div>
    @if($canEdit)
    <form class="review-card review-form" method="post" action="{{ route('admin.competitions.reviews.update', [$competition, $item->id]) }}" novalidate>
        @csrf @method('PUT')
        <h2>Kết quả thẩm định</h2>
        <div class="review-choices" role="radiogroup" aria-label="Kết quả thẩm định">
            @foreach(\App\Models\ProjectReview::DECISIONS as $value => $label)
                <label class="{{ $value }}"><input type="radio" name="decision" value="{{ $value }}" @checked($decision === $value) data-review-decision> {{ $label }}</label>
            @endforeach
        </div>
        <label class="review-field">Lý do / nội dung cần bổ sung <span data-reason-required>{{ in_array($decision, ['supplement', 'invalid'], true) ? '*' : '' }}</span>
            <textarea name="reason" rows="4" maxlength="5000" placeholder="VD: Thiếu công văn có chữ ký, dấu; thuyết minh vượt quá 10 trang…">{{ old('reason', $review?->reason) }}</textarea>
            <small>Bắt buộc khi Yêu cầu bổ sung hoặc Không hợp lệ. Nội dung này được gửi cho đơn vị.</small>
        </label>
        <label class="review-field" data-deadline @if($decision !== 'supplement') hidden @endif>Thời hạn bổ sung *
            <input type="datetime-local" name="supplement_deadline" value="{{ old('supplement_deadline', $review?->supplement_deadline?->format('Y-m-d\TH:i')) }}" min="{{ now()->format('Y-m-d\TH:i') }}">
            <small>Đơn vị được sửa hồ sơ đến hết thời hạn này, kể cả khi đã hết hạn nộp bài.</small>
        </label>
        <div class="review-move">
            <b><i class="fa-solid fa-right-left"></i> Chuyển lĩnh vực (nếu cần)</b>
            <label class="review-field">Lĩnh vực
                <select name="category_id" data-category data-original="{{ $item->category_id }}">
                    @foreach($categories as $id => $name)<option value="{{ $id }}" @selected((int) old('category_id', $item->category_id) === (int) $id)>{{ $name }}{{ (int) $id === (int) $item->category_id ? ' (hiện tại)' : '' }}</option>@endforeach
                </select>
            </label>
            <label class="review-field" data-category-reason @if((int) old('category_id', $item->category_id) === (int) $item->category_id) hidden @endif>Lý do chuyển lĩnh vực *
                <textarea name="category_reason" rows="2" maxlength="2000">{{ old('category_reason') }}</textarea>
                <small>Lĩnh vực ban đầu{{ $review?->categoryChanged() ? ' ('.($review->original_category_name ?: 'chưa chọn').')' : '' }} và lý do được lưu lại.</small>
            </label>
        </div>
        <label class="review-check"><input type="checkbox" name="skip_notify" value="1" @checked(old('skip_notify'))> Không gửi email thông báo cho đơn vị lần này</label>
        <p style="margin:-6px 0 12px;color:#667085;font-size:11px">Email gửi theo <a href="{{ route('admin.competitions.edit', $competition) }}#review-settings" style="color:#0b3d91">cấu hình thông báo của cuộc thi</a>: chỉ gửi khi yêu cầu bổ sung, không hợp lệ hoặc chuyển lĩnh vực. Lưu kết quả <b>Hợp lệ</b> không gửi email.</p>
        <div class="review-buttons">
            <button type="submit"><i class="fa-regular fa-floppy-disk"></i> Lưu kết quả</button>
            @if($next)<button type="submit" class="secondary" name="next" value="{{ $next }}">Lưu và sang hồ sơ tiếp</button>@endif
        </div>
    </form>
    @endif

    <section class="review-card">
        <h2>Lịch sử thẩm định</h2>
        @if($review && $review->events->isNotEmpty())
            <ol class="review-history">
                @foreach($review->events as $event)
                    <li class="{{ $event->action === 'category' ? 'category' : $event->decision }}">
                        <time>{{ $event->created_at?->format('d/m/Y H:i') }}</time> · {{ $event->user?->name ?? ($event->action === 'supplemented' ? 'Đơn vị' : 'Hệ thống') }}<br>
                        @if($event->action === 'category')
                            <b>Chuyển lĩnh vực:</b> {{ $event->from_category_name ?: 'chưa chọn' }} → {{ $event->to_category_name }}
                        @elseif($event->action === 'supplemented')
                            <b>Đơn vị đã bổ sung hồ sơ</b>
                        @else
                            <b>{{ \App\Models\ProjectReview::DECISIONS[$event->decision] ?? $event->decision }}</b>@if($event->supplement_deadline) · hạn bổ sung {{ $event->supplement_deadline->format('d/m/Y H:i') }}@endif
                        @endif
                        @if($event->reason && $event->action !== 'supplemented')<span class="note">{{ $event->reason }}</span>@endif
                        @if($event->notified_at)<span class="mail"><i class="fa-regular fa-envelope"></i> Đã gửi thông báo tới {{ $event->notified_to }}</span>@elseif($event->notify_error)<span class="mail error"><i class="fa-solid fa-triangle-exclamation"></i> Chưa gửi được thông báo: {{ $event->notify_error }}</span>@endif
                    </li>
                @endforeach
            </ol>
        @else
            <p style="margin:0;color:#667085;font-size:13px">Hồ sơ chưa được thẩm định.</p>
        @endif
    </section>
</div>
</div>
<script>
(() => {
    const deadline = document.querySelector('[data-deadline]');
    const required = document.querySelector('[data-reason-required]');
    document.querySelectorAll('[data-review-decision]').forEach(radio => radio.addEventListener('change', () => {
        deadline.hidden = radio.value !== 'supplement';
        required.textContent = ['supplement', 'invalid'].includes(radio.value) ? '*' : '';
    }));
    const category = document.querySelector('[data-category]');
    category?.addEventListener('change', () => {
        document.querySelector('[data-category-reason]').hidden = category.value === category.dataset.original;
    });
})();
</script>
@include('admin.competitions.projects.preview-modal')
@endsection
