@extends('layouts.admin')
@section('title',$role->exists ? 'Sửa vai trò' : 'Thêm vai trò')
@section('content')
<div class="admin-title"><div><h1>{{ $role->exists ? 'Sửa vai trò' : 'Thêm vai trò' }}</h1><p>Chọn chính xác những mục mà tài khoản thuộc vai trò này được sử dụng.</p></div></div>
<form class="role-permission-form" method="post" action="{{ $role->exists ? route('admin.roles.update',$role) : route('admin.roles.store') }}">@csrf @if($role->exists) @method('put') @endif
<section class="panel"><div class="form-grid"><label>Tên vai trò<input name="name" value="{{ old('name',$role->name) }}" required placeholder="Ví dụ: Biên tập viên"></label><label>Mã vai trò<input name="slug" value="{{ old('slug',$role->slug) }}" placeholder="Tự sinh nếu để trống"></label></div></section>
<div class="permission-toolbar"><label><input type="checkbox" data-check-all> Chọn tất cả quyền</label></div>
<div class="permission-grid">@foreach($groups as $group => $permissions)<section class="panel permission-card"><div class="permission-card-head"><h2>{{ $group }}</h2><label><input type="checkbox" data-check-group> Chọn nhóm</label></div>@foreach($permissions as $key => $label)<label class="permission-option"><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key,old('permissions',$role->permissions ?? []),true))><span><b>{{ $label }}</b><small>{{ $key }}</small></span></label>@endforeach</section>@endforeach</div>
<div class="form-actions"><a href="{{ route('admin.roles.index') }}">Hủy</a><button class="btn" type="submit">Lưu vai trò</button></div></form>
<script>document.querySelectorAll('[data-check-group]').forEach(function(c){c.addEventListener('change',function(){c.closest('.permission-card').querySelectorAll('input[name="permissions[]"]').forEach(function(i){i.checked=c.checked})})});document.querySelector('[data-check-all]').addEventListener('change',function(e){document.querySelectorAll('input[name="permissions[]"], [data-check-group]').forEach(function(i){i.checked=e.target.checked})});</script>
@endsection
