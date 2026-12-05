@extends('layouts.admin')
@section('title','Tài khoản cán bộ chấm thi')
@section('content')
<div class="judge-page-head"><div><h1>Tài khoản cán bộ chấm thi</h1><p>Tạo tài khoản đăng nhập và sử dụng lại cán bộ ở nhiều cuộc thi.</p></div><a href="{{ route('admin.judge-accounts.create') }}"><i class="fa-solid fa-plus"></i> Thêm tài khoản</a></div>
<section class="judge-account-panel">
 <form class="judge-account-search" method="get"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="{{ request('q') }}" placeholder="Tìm theo họ tên hoặc email"><button>Lọc</button>@if(request('q'))<a href="{{ route('admin.judge-accounts.index') }}">Đặt lại</a>@endif</form>
 <div class="judge-account-result">Có <b>{{ $judges->total() }}</b> tài khoản cán bộ chấm thi</div>
 <div class="judge-account-table"><table><thead><tr><th>STT</th><th>Họ và tên</th><th>Email đăng nhập</th><th>Vai trò và phạm vi</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>@forelse($judges as $judge)<tr><td>{{ ($judges->firstItem()??1)+$loop->index }}</td><td><b>{{ $judge->name }}</b></td><td>{{ $judge->email }}</td><td>
    @forelse($leaderships->get($judge->id, []) as $leadership)
        <div><b>{{ $roles[$leadership->role] }}</b> · {{ $leadership->competition }}</div>
        <small>{{ implode(' · ', array_filter([$leadership->category, $leadership->audience])) }}</small>
    @empty
        Giám khảo thường
    @endforelse
</td><td>{{ $judge->created_at?->format('d/m/Y H:i') }}</td><td><div class="judge-actions"><a href="{{ route('admin.judge-accounts.edit',$judge) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a><form method="post" action="{{ route('admin.judge-accounts.destroy',$judge) }}" onsubmit="return confirm('Xóa tài khoản {{ addslashes($judge->name) }}?')">@csrf @method('delete')<button><i class="fa-regular fa-trash-can"></i> Xóa</button></form></div></td></tr>@empty<tr><td colspan="6" class="judge-empty">Chưa có tài khoản cán bộ chấm thi.</td></tr>@endforelse</tbody></table></div>
 @if($judges->hasPages())<div class="judge-pagination">{{ $judges->links() }}</div>@endif
</section>
@endsection
