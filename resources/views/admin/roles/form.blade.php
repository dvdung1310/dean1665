@extends('layouts.admin')
@section('title',$role->exists ? 'Sửa nhóm tính năng' : 'Thêm nhóm tính năng')
@section('content')
<div class="admin-title"><div><h1>{{ $role->exists ? 'Sửa nhóm tính năng' : 'Thêm nhóm tính năng' }}</h1><p>Chọn chính xác những mục mà tài khoản thuộc nhóm tính năng này được sử dụng.</p></div></div>
<form class="role-permission-form" method="post" action="{{ $role->exists ? route('admin.roles.update',$role) : route('admin.roles.store') }}">@csrf @if($role->exists) @method('put') @endif
<section class="panel"><div class="form-grid"><label>Tên nhóm tính năng<input name="name" value="{{ old('name',$role->name) }}" required placeholder="Ví dụ: Tin tức &amp; Sự kiện"></label><label>Mã nhóm tính năng<input name="slug" value="{{ old('slug',$role->slug) }}" placeholder="Tự sinh nếu để trống"></label></div></section>
<div class="permission-toolbar"><label><input type="checkbox" data-check-all> Chọn tất cả tính năng</label></div>
@if(collect($groups)->contains(fn ($group) => $group['competition'] ?? false))
    <p>Chọn riêng các mục được sử dụng trong từng cuộc thi. Cuộc thi mới cần được cấp quyền sau khi tạo.</p>
@endif
<input type="hidden" name="permissions_present" value="1">
@php($selected = session()->hasOldInput('permissions_present') ? old('permissions', []) : ($role->permissions ?? []))
<div class="permission-grid">
    @foreach($groups as $group)
        <section class="panel permission-card">
            <div class="permission-card-head">
                <h2>{{ $group['label'] }}</h2>
                <label><input type="checkbox" data-check-group> Chọn nhóm</label>
            </div>
            @if($group['competition'] ?? false)
                <p>Quyền áp dụng riêng cho cuộc thi này.</p>
            @endif
            @foreach($group['items'] as $key => $label)
                <label class="permission-option">
                    <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, (array) $selected, true))>
                    <span><b>{{ $label }}</b></span>
                </label>
            @endforeach
        </section>
    @endforeach
</div>
<div class="form-actions"><a href="{{ route('admin.roles.index') }}">Hủy</a><button class="btn" type="submit">Lưu nhóm tính năng</button></div></form>
<script>document.querySelectorAll('[data-check-group]').forEach(function(c){c.addEventListener('change',function(){c.closest('.permission-card').querySelectorAll('input[name="permissions[]"]').forEach(function(i){i.checked=c.checked})})});document.querySelector('[data-check-all]').addEventListener('change',function(e){document.querySelectorAll('input[name="permissions[]"], [data-check-group]').forEach(function(i){i.checked=e.target.checked})});</script>
@endsection
