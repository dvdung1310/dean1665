{{-- Xác nhận điện tử của đơn vị về người chưa thành niên. Biến: $checked (bool). --}}
<label class="minor-confirmation" style="display:flex;align-items:flex-start;gap:10px;margin:14px 0 0;padding:12px 14px;border:1px solid #fedf89;border-radius:8px;background:#fffcf5;color:#344054;font-size:13px;font-weight:600;line-height:1.5;cursor:pointer">
    <input type="hidden" name="{{ \App\Support\MinorConfirmation::FIELD }}" value="0">
    <input type="checkbox" name="{{ \App\Support\MinorConfirmation::FIELD }}" value="1" @checked($checked) style="appearance:auto!important;-webkit-appearance:checkbox!important;width:18px!important;height:18px!important;min-width:18px;margin:2px 0 0!important;accent-color:#0b3d91">
    <span>{{ \App\Support\MinorConfirmation::LABEL }}<small style="display:block;margin-top:3px;color:#667085;font-weight:500">Bắt buộc khi đội thi có thành viên (kể cả trưởng nhóm) chưa đủ {{ \App\Support\MinorConfirmation::AGE }} tuổi.</small></span>
</label>
