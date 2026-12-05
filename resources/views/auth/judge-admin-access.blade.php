@extends('auth.admin-layout', ['title' => 'Đang ở phiên chấm thi'])

@section('content')
    <span class="auth-form-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
    <h2>Bạn đang đăng nhập ở cổng chấm thi</h2>

    @if ($canAccessAdmin)
        <p>Để mở trang quản trị, hãy đăng xuất khỏi cổng chấm thi rồi đăng nhập lại tại trang quản trị.</p>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="auth-submit" type="submit">Đăng xuất</button>
        </form>
    @else
        <p>Tài khoản này chỉ có quyền chấm thi. Bạn có thể quay lại cổng chấm thi để tiếp tục.</p>
    @endif

    <a class="auth-back" href="{{ route('judge.projects') }}">Quay lại cổng chấm thi</a>
@endsection
