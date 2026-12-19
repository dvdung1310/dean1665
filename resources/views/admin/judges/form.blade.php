@extends('layouts.admin')
@section('title',$judge->exists?'Sửa cán bộ chấm thi':'Thêm cán bộ chấm thi')
@section('content')
<div class="judge-page-head"><div><h1>{{ $judge->exists?'Sửa tài khoản':'Thêm tài khoản cán bộ chấm thi' }}</h1><p>Tài khoản này có thể được phân công chấm nhiều dự án.</p></div><a class="secondary" href="{{ route('admin.judge-accounts.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách</a></div>
<form class="judge-account-form" method="post" action="{{ $judge->exists?route('admin.judge-accounts.update',$judge):route('admin.judge-accounts.store') }}" @if($judge->exists) data-judge-password-edit @endif>@csrf @if($judge->exists)@method('put')@endif
 <label>Họ và tên *<input name="name" value="{{ old('name',$judge->name) }}" required></label>
 <label>Email đăng nhập *<input type="email" name="email" value="{{ old('email',$judge->email) }}" required></label>
 <label>Đơn vị công tác<input name="work_unit" value="{{ old('work_unit',$judge->work_unit) }}" maxlength="255" placeholder="VD: Trường Đại học Bách khoa Hà Nội"><small>In trong danh sách phân công và dùng để cảnh báo xung đột lợi ích.</small></label>
 <label>Mật khẩu {{ $judge->exists?'(để trống nếu không đổi)':'*' }}<input type="password" name="password" @required(!$judge->exists) minlength="12" autocomplete="new-password"><small>Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</small></label>
 <label>Xác nhận mật khẩu {{ $judge->exists?'':'*' }}<input type="password" name="password_confirmation" @required(!$judge->exists) minlength="6"></label>
 <section class="judge-panel-sync">
  <h2>Tổ chấm thi</h2>
  <p>Đồng bộ với mục <b>Tổ chấm thi</b> của từng cuộc thi. Một cán bộ có thể ở nhiều tổ; xếp vào tổ sẽ tự thêm cán bộ vào cuộc thi đó.</p>
  @php
   $hasPanels = $competitions->contains(fn ($competition) => $competition->judgePanels->isNotEmpty());
  @endphp
  @if(!$hasPanels)
   <p class="judge-panel-empty">Chưa có tổ chấm thi nào. Hãy tạo tổ trong mục <b>Tổ chấm thi</b> của cuộc thi.</p>
  @endif
  @foreach($competitions as $competition)
   @continue($competition->judgePanels->isEmpty())
   <div class="judge-panel-competition">
    <h3>{{ $competition->name }}</h3>
    <table>
     <thead><tr><th>Tổ</th><th>Đối tượng / lĩnh vực</th><th>Tổ trưởng hiện tại</th><th>Vai trò của cán bộ này</th></tr></thead>
     <tbody>
     @foreach($competition->judgePanels as $panel)
      @php
       $audienceText = collect($panel->audienceIds())->map(fn ($id) => $competition->audiences->firstWhere('id', $id)?->name)->filter()->implode(', ') ?: 'Tất cả đối tượng';
       $categoryText = collect($panel->categoryIds())->map(fn ($id) => $competition->categories->firstWhere('id', $id)?->name)->filter()->implode(', ') ?: 'Tất cả lĩnh vực';
       $leader = $panel->members->firstWhere('role', 'leader');
       $selected = old('panels.'.$panel->id, $panelRoles[$panel->id] ?? '');
      @endphp
      <tr @class(['active' => $selected])>
       <td><b>{{ $panel->name }}</b></td>
       <td><small>{{ $audienceText }}</small><small>{{ $categoryText }}</small></td>
       <td>{{ $leader ? ($judgeNames[$competition->id][$leader->judge_id] ?? '—') : '—' }}</td>
       <td>
        <select name="panels[{{ $panel->id }}]">
         <option value="">— Không tham gia —</option>
         @foreach($roles as $value => $label)<option value="{{ $value }}" @selected($selected === $value)>{{ $label }}</option>@endforeach
        </select>
        @error('panels.'.$panel->id)<small class="error">{{ $message }}</small>@enderror
       </td>
      </tr>
     @endforeach
     </tbody>
    </table>
   </div>
  @endforeach
 </section>
 <style>
 .judge-panel-sync{grid-column:1/-1;margin-top:6px;padding-top:14px;border-top:1px solid #e4e7ec}
 .judge-panel-sync h2{margin:0 0 4px;font-size:16px;color:#101828}
 .judge-panel-sync>p{margin:0 0 12px;color:#667085;font-size:12.5px}
 .judge-panel-empty{padding:12px 14px;border:1px dashed #d0d9e6;border-radius:8px;color:#475467!important}
 .judge-panel-competition{margin-bottom:14px}
 .judge-panel-competition h3{margin:0 0 6px;font-size:14px;color:#0b3d91}
 .judge-panel-competition table{width:100%;border-collapse:collapse;border:1px solid #e4e7ec;border-radius:8px}
 .judge-panel-competition th{padding:8px 10px;background:#f6f8fb;border-bottom:1px solid #e4e7ec;color:#475467;font-size:12px;text-align:left}
 .judge-panel-competition td{padding:8px 10px;border-bottom:1px solid #eef1f5;font-size:13px;vertical-align:middle}
 .judge-panel-competition td small{display:block;color:#667085;font-size:12px}
 .judge-panel-competition td small.error{color:#b42318}
 .judge-panel-competition select{min-width:160px;padding:7px 9px;border:1px solid #cfd9e6;border-radius:6px;font-size:13px;background:#fff}
 .judge-panel-competition tr.active td{background:#f5f8fd}
 </style>
 <div class="judge-form-actions"><a href="{{ route('admin.judge-accounts.index') }}">Hủy</a><button type="submit">Lưu tài khoản</button></div>
</form>
@endsection
