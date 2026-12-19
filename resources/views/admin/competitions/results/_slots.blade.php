{{-- Số suất Chung kết theo khối và theo lĩnh vực (đặt trong một form gửi tới admin.competitions.results.settings). Cần $competition, $audiences, $categories. --}}
<style>
.slot-matrix-wrap{overflow-x:auto;margin:6px 0 4px}
.slot-matrix{border-collapse:collapse;min-width:100%;font-size:13px}
.slot-matrix th,.slot-matrix td{padding:6px 8px;border:1px solid #e4e7ec!important;text-align:center;vertical-align:middle}
.slot-matrix thead th{background:#f4f7fc;color:#344054;font-weight:700;font-size:12px;line-height:1.3;min-width:96px}
.slot-matrix tbody th{text-align:left;white-space:nowrap;color:#101828}
.slot-matrix input{width:76px;padding:5px 6px;border:1px solid #d0d5dd!important;border-radius:6px!important;text-align:center}
.slot-matrix .slot-total input{border-color:#0b3d91!important;font-weight:700}
.slot-matrix-hint{margin:6px 0 10px;color:#667085;font-size:12px;line-height:1.5}
</style>
<div class="slot-matrix-wrap"><table class="slot-matrix">
    <thead><tr><th>Khối</th><th>Tổng suất của khối</th>@foreach($categories as $category)<th>{{ $category->name }}</th>@endforeach</tr></thead>
    <tbody>@foreach($audiences as $audience)@php($categorySlots = $competition->categorySlots($audience->id))
        <tr>
            <th>{{ $audience->name }}</th>
            <td class="slot-total"><input type="number" min="0" name="final_slots[{{ $audience->id }}]" value="{{ $competition->finalSlots($audience->id) }}" aria-label="Tổng suất {{ $audience->name }}"></td>
            @foreach($categories as $category)<td><input type="number" min="0" name="category_slots[{{ $audience->id }}][{{ $category->id }}]" value="{{ $categorySlots[$category->id] ?? '' }}" placeholder="—" aria-label="Suất {{ $audience->name }} · {{ $category->name }}"></td>@endforeach
        </tr>
    @endforeach</tbody>
</table></div>
<p class="slot-matrix-hint">Mặc định theo Thể lệ: GDĐH 50, GDNN 40, THPT 30, THCS 30 (tối đa 150 dự án). Ô lĩnh vực để trống: lĩnh vực đó không có suất riêng, được xét theo điểm trong phần suất còn lại của khối. Tổng suất các lĩnh vực không được vượt tổng suất của khối.</p>
