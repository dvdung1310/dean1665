@extends('layouts.admin')
@section('title','Liên hệ khách hàng')
@section('content')

<section class="user-filter-card">
    <div class="user-filter-head">
        <div>
            <h1>Liên hệ khách hàng</h1>
            <p>Lời nhắn gửi từ biểu mẫu liên hệ trên website.</p>
        </div>
    </div>
    <form class="user-filters" method="GET">
        <label class="user-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="{{ request('q') }}" placeholder="Tìm theo tên, số điện thoại hoặc email...">
        </label>
        <label class="user-select">
            <i class="fa-solid fa-filter"></i>
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="new" @selected(request('status')==='new')>Mới</option>
                <option value="read" @selected(request('status')==='read')>Đã xem</option>
                <option value="replied" @selected(request('status')==='replied')>Đã phản hồi</option>
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <button class="user-filter-submit" type="submit">
            <i class="fa-solid fa-sliders"></i> Lọc
        </button>
        @if(request()->hasAny(['q','status']))
            <a class="user-filter-reset" href="{{ route('admin.contact-messages.index') }}">
                <i class="fa-solid fa-rotate-left"></i> Đặt lại
            </a>
        @endif
    </form>
</section>

<section class="user-table-card">
    <div class="user-result-bar">
        <span>Hiển thị <b>{{ $messages->firstItem() ?? 0 }}–{{ $messages->lastItem() ?? 0 }}</b> trong <b>{{ $messages->total() }}</b> liên hệ</span>
        @if(request()->hasAny(['q','status']))<small>Kết quả đã được lọc</small>@endif
    </div>
    <div class="table-wrap">
        <table class="user-table">
            <thead>
                <tr>
                    <th class="user-index">STT</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>Chủ đề</th>
                    <th>Tiêu đề</th>
                    <th>Nội dung</th>
                    <th>Trạng thái</th>
                    <th class="user-actions-head">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @forelse($messages as $msg)
            <tr>
                <td class="user-index">{{ ($messages->firstItem() ?? 1) + $loop->index }}</td>
                <td>
                    <div class="user-identity">
                        <div>
                            <b>{{ $msg->name }}</b>
                            <small>{{ $msg->created_at->format('d/m/Y H:i') }}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="user-email"><i class="fa-solid fa-phone"></i>{{ $msg->phone }}</span>
                    @if($msg->email)<span class="user-email"><i class="fa-regular fa-envelope"></i>{{ $msg->email }}</span>@endif
                    @if($msg->address)<span class="user-date"><small>{{ $msg->address }}</small></span>@endif
                </td>
                <td>
                    @if($msg->subject)
                        <span class="user-role" style="width:fit-content;">{{ $msg->subject }}</span>
                    @else
                        <span style="color:#aaa;">—</span>
                    @endif
                </td>
                <td>
                    @if($msg->title)
                        <span style="font-size:13px;color:#374151;font-weight:500;">{{ Str::limit($msg->title, 40) }}</span>
                    @else
                        <span style="color:#aaa;">—</span>
                    @endif
                </td>
                <td>
                    <span style="font-size:13px;color:#1f2937;line-height:1.4;">
                        {{ Str::limit($msg->message, 50) }}
                    </span>
                </td>
                <td>
                    @if($msg->status === 'new')
                        <span class="user-status" style="color:#f59e0b;background:#fef3c7;border:1px solid #fcd34d;">
                            <i style="background:#f59e0b;"></i> Mới
                        </span>
                    @elseif($msg->status === 'replied')
                        <span class="user-status" style="color:#10b981;background:#d1fae5;border:1px solid #6ee7b7;">
                            <i style="background:#10b981;"></i> Đã phản hồi
                        </span>
                    @else
                        <span class="user-status" style="color:#6b7280;background:#f3f4f6;border:1px solid #d1d5db;">
                            <i style="background:#6b7280;"></i> Đã xem
                        </span>
                    @endif
                </td>
                <td>
                    <div class="user-actions">
                        <a href="{{ route('admin.contact-messages.show',$msg) }}" title="Xem chi tiết">
                            <i class="fa-regular fa-eye"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.contact-messages.destroy',$msg) }}"
                              onsubmit="return confirm('Xóa liên hệ này?')">
                            @csrf @method('DELETE')
                            <button type="submit" title="Xóa">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8">
                    <div class="user-empty">
                        <i class="fa-solid fa-envelope-open"></i>
                        <b>Không có liên hệ nào</b>
                        <span>Chưa có lời nhắn liên hệ từ khách hàng.</span>
                    </div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($messages->hasPages())
        <div class="user-pagination">{{ $messages->links() }}</div>
    @endif
</section>
@endsection
