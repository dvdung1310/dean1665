@extends('layouts.admin')
@section('title', 'Báo cáo & xuất file')
@section('content')
@include('admin.competitions.results.styles')
<style>
.rp-item{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:14px 0;border-top:1px solid #e4e7ec}
.rp-item:first-of-type{border-top:0}
.rp-number{flex:0 0 38px;color:#0b3d91;font-size:20px;font-weight:800}
.rp-text{flex:1 1 320px;min-width:0}
.rp-text b{display:block;color:#172b4d;font-size:14px}
.rp-text span{color:#667085;font-size:13px;line-height:1.45}
.rp-item select{width:auto!important;max-width:210px}
.rp-check{display:inline-flex;align-items:center;gap:6px;color:#344054;font-size:13px}
.rp-check input{appearance:auto!important;width:16px!important;height:16px!important;margin:0!important}
</style>
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Chọn báo cáo và định dạng cần tải. Bản <b>nội bộ</b> có điểm hoặc thông tin riêng tư, không gửi ra ngoài.</p>
    </div>
</div>
<section class="rs-card">
    @if($canRegistrations)
        <div class="rp-item"><span class="rp-number">01</span><div class="rp-text"><b>Danh sách hồ sơ đăng ký / tiếp nhận</b><span>Muốn lọc trước khi xuất, dùng nút Xuất Excel ở Quản lý dự án.</span></div>
            <a class="rs-btn excel" href="{{ route('admin.competitions.reports.registrations', $competition) }}"><i class="fa-regular fa-file-excel"></i> Excel</a></div>
    @endif
    @if($canEligibility)
        <div class="rp-item"><span class="rp-number">02</span><div class="rp-text"><b>Bảng thẩm định tính hợp lệ</b><span>Muốn lọc trước khi xuất, dùng nút Xuất ở Thẩm định hồ sơ.</span></div>
            <a class="rs-btn excel" href="{{ route('admin.competitions.reports.eligibility', $competition) }}"><i class="fa-regular fa-file-excel"></i> Excel</a></div>
    @endif
    @foreach($reports as $key => [$number, $label, $description, $formats, $permissions, $internal])
        <form class="rp-item" method="get" action="{{ route('admin.competitions.reports.download', [$competition, $key]) }}">
            <span class="rp-number">{{ $number }}</span>
            <div class="rp-text"><b>{{ $label }} @if($internal)<span class="rs-badge internal">Nội bộ</span>@endif</b><span>{{ $description }}</span></div>
            @if(in_array($key, ['phieu-cham', 'tong-hop-diem'], true))
                <select name="vong" aria-label="Vòng thi">@foreach($stages as $stage => $config)<option value="{{ $stage }}">{{ $config['round'] }}</option>@endforeach</select>
            @endif
            @if($key === 'phieu-cham')
                <select name="audience_id" aria-label="Khối"><option value="">Tất cả khối</option>@foreach($audiences as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                <select name="judge_id" aria-label="Giám khảo"><option value="">Tất cả giám khảo</option>@foreach($judges as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
            @endif
            @if($key === 'nguoi-huong-dan')
                <select name="pham-vi" aria-label="Phạm vi dự án"><option value="tat-ca">Mọi dự án Hợp lệ</option><option value="chung-ket">Dự án vào Chung kết</option><option value="dat-giai">Dự án đạt giải</option></select>
                @if($canResult)<label class="rp-check"><input type="checkbox" name="ket-qua" value="1"> Kèm kết quả</label>@endif
            @endif
            <div class="rs-actions">
                @foreach($formats as $format)
                    <button @class(['rs-btn', 'excel' => $format === 'xlsx']) type="submit" name="dinh-dang" value="{{ $format }}"><i class="fa-regular {{ $format === 'xlsx' ? 'fa-file-excel' : 'fa-file-word' }}"></i> {{ $format === 'xlsx' ? 'Excel' : 'Word' }}</button>
                @endforeach
            </div>
        </form>
    @endforeach
</section>
@endsection
