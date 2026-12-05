@extends('layouts.admin')
@section('title',$judge->exists?'Sửa cán bộ chấm thi':'Thêm cán bộ chấm thi')
@section('content')
<div class="judge-page-head"><div><h1>{{ $judge->exists?'Sửa tài khoản':'Thêm tài khoản cán bộ chấm thi' }}</h1><p>Tài khoản này có thể được phân công chấm nhiều dự án.</p></div><a class="secondary" href="{{ route('admin.judge-accounts.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách</a></div>
<form class="judge-account-form" method="post" action="{{ $judge->exists?route('admin.judge-accounts.update',$judge):route('admin.judge-accounts.store') }}" @if($judge->exists) data-judge-password-edit @endif>@csrf @if($judge->exists)@method('put')@endif
 <label>Họ và tên *<input name="name" value="{{ old('name',$judge->name) }}" required></label>
 <label>Email đăng nhập *<input type="email" name="email" value="{{ old('email',$judge->email) }}" required></label>
 <label>Mật khẩu {{ $judge->exists?'(để trống nếu không đổi)':'*' }}<input type="password" name="password" @required(!$judge->exists) minlength="12" autocomplete="new-password"><small>Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</small></label>
 <label>Xác nhận mật khẩu {{ $judge->exists?'':'*' }}<input type="password" name="password_confirmation" @required(!$judge->exists) minlength="6"></label>
 @foreach($competitions as $competition)
     @php($leadership = $leaderships->get($competition->id))
     @php($key = 'leaderships.'.$competition->id)
     <fieldset class="judge-leadership">
         <legend>{{ $competition->name }}</legend>
         <label>Vai trò
             <select name="leaderships[{{ $competition->id }}][role]">
                 <option value="">Giám khảo thường</option>
                 @foreach($roles as $value => $label)
                     <option value="{{ $value }}" @selected(old($key.'.role', $leadership?->role) === $value)>{{ $label }}</option>
                 @endforeach
             </select>
         </label>
         <label>Lĩnh vực
             <select name="leaderships[{{ $competition->id }}][category_id]">
                 <option value="">Mọi lĩnh vực</option>
                 @foreach($competition->categories as $category)
                     <option value="{{ $category->id }}" @selected((string) old($key.'.category_id', $leadership?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                 @endforeach
             </select>
             @error($key.'.category_id')<small>{{ $message }}</small>@enderror
         </label>
         <label>Đối tượng dự thi
             <select name="leaderships[{{ $competition->id }}][audience_id]">
                 <option value="">Mọi đối tượng</option>
                 @foreach($competition->audiences as $audience)
                     <option value="{{ $audience->id }}" @selected((string) old($key.'.audience_id', $leadership?->audience_id) === (string) $audience->id)>{{ $audience->name }}</option>
                 @endforeach
             </select>
             @error($key.'.audience_id')<small>{{ $message }}</small>@enderror
         </label>
     </fieldset>
 @endforeach
 <div class="judge-form-actions"><a href="{{ route('admin.judge-accounts.index') }}">Hủy</a><button type="submit">Lưu tài khoản</button></div>
</form>
@endsection
