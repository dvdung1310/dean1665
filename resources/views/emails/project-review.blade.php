<!doctype html>
<html lang="vi"><body style="font-family:Arial,sans-serif;color:#172b4d;line-height:1.6">
<h2 style="color:#0b3d91">{{ $competition->name }}</h2>
<p>Kính gửi đơn vị/cán bộ nộp bài,</p>
<p>Ban Tổ chức thông báo về hồ sơ dự án <b>{{ $project->code }} — {{ $project->title }}</b>:</p>
@if($event->action === 'category')
    <p>Dự án được <b>chuyển lĩnh vực</b> từ <b>{{ $event->from_category_name ?: '—' }}</b> sang <b>{{ $event->to_category_name ?: '—' }}</b>.</p>
    <p><b>Lý do:</b></p>
@else
    <p>Kết quả thẩm định: <b style="color:{{ ['valid'=>'#027a48','supplement'=>'#b54708','invalid'=>'#b42318'][$event->decision] ?? '#172b4d' }}">{{ \App\Models\ProjectReview::DECISIONS[$event->decision] ?? '' }}</b></p>
    @if($event->supplement_deadline)<p><b>Hạn bổ sung hồ sơ:</b> {{ $event->supplement_deadline->format('H:i d/m/Y') }}</p>@endif
    @if($event->reason)<p><b>{{ $event->decision === 'supplement' ? 'Nội dung cần bổ sung' : 'Lý do' }}:</b></p>@endif
@endif
@if($event->reason)<div style="padding:12px 16px;background:#f2f6fc;border-left:4px solid #0b3d91">{!! nl2br(e($event->reason)) !!}</div>@endif
<p>Vui lòng đăng nhập <a href="{{ route('portal.show', [$competition, $project->id]) }}">tài khoản dự thi</a> để xem chi tiết{{ $event->decision === 'supplement' ? ' và bổ sung hồ sơ' : '' }}.</p>
<p style="color:#667085;font-size:12px">Email được gửi tự động từ hệ thống nộp bài, vui lòng không trả lời email này.</p>
</body></html>
