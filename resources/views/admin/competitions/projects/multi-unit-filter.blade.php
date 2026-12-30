{{-- Chọn nhiều sở / nhiều trường đại học trong "Bộ lọc +"; giá trị gửi đi là "all" hoặc "1,2,3" --}}
@php
    $unitPickers = [
        ['province_ids', 'Sở (Tỉnh/Thành phố)', 'Tất cả sở', 'Tìm sở…', $provinces],
        ['institution_ids', 'Trường đại học', 'Tất cả trường đại học', 'Tìm trường…', $institutions->where('quota_group', 'university')],
    ];
@endphp
@foreach($unitPickers as [$name, $label, $allLabel, $placeholder, $units])
    @php
        $value = $filters[$name] ?? '';
        $picked = array_flip(explode(',', $value));
    @endphp
    <div class="multi-unit-filter" data-multi-unit="{{ $name }}">
        <span>{{ $label }}</span>
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" autocomplete="off">
        <details>
            <summary aria-label="{{ $label }}"><span data-unit-label>Chưa chọn</span><i class="fa-solid fa-chevron-down"></i></summary>
            <div>
                <input type="search" data-unit-search placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off">
                <label class="is-all"><input type="checkbox" data-unit-all autocomplete="off"> <span>{{ $allLabel }}</span></label>
                <div class="multi-unit-options">
                    @foreach($units as $unit)
                        <label data-unit><input type="checkbox" value="{{ $unit->id }}" data-parent="{{ $unit->parent_id }}" autocomplete="off" @checked($value === 'all' || isset($picked[$unit->id]))> <span>{{ $unit->name }}</span></label>
                    @endforeach
                    <small data-unit-empty hidden>Không có đơn vị phù hợp.</small>
                </div>
            </div>
        </details>
    </div>
@endforeach
<style>
.multi-unit-filter{display:flex;flex-direction:column;gap:5px;min-width:0}
.multi-unit-filter>span{color:#667085;font-size:10px;font-weight:800}
.multi-unit-filter>details{position:relative}
.multi-unit-filter summary{display:flex;align-items:center;justify-content:space-between;gap:6px;box-sizing:border-box;height:38px;padding:0 10px;border:1px solid #cfd9e6!important;border-radius:7px!important;background:#fff;color:#344054;font-size:12px;cursor:pointer;list-style:none}
.multi-unit-filter summary::-webkit-details-marker{display:none}
.multi-unit-filter summary>span{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.multi-unit-filter summary>i{font-size:9px}
.multi-unit-filter.is-active summary{border-color:#0b3d91!important;color:#0b3d91;font-weight:700}
.multi-unit-filter details>div{position:absolute;z-index:20;top:calc(100% + 4px);left:0;box-sizing:border-box;width:min(330px,calc(100vw - 48px));padding:8px;border:1px solid #cfd9e6!important;border-radius:8px!important;background:#fff;box-shadow:0 12px 30px #1018282e}
.competition-project-filters .multi-unit-filter input[type=search]{box-sizing:border-box;width:100%;height:36px;margin:0 0 6px;padding:0 10px;border:1px solid #cfd9e6!important;border-radius:7px!important;font-size:12px}
.competition-project-filters .multi-unit-filter label{display:flex;flex-direction:row;align-items:center;gap:9px;padding:7px 8px;border-radius:6px;color:#172b4d;font-size:12px;font-weight:600;cursor:pointer}
.competition-project-filters .multi-unit-filter label>span{color:inherit;font-size:inherit;font-weight:inherit;line-height:1.35}
.competition-project-filters .multi-unit-filter label:hover{background:#f0f5fc}
.competition-project-filters .multi-unit-filter label.is-all{border-bottom:1px solid #e5eaf0!important;border-radius:6px 6px 0 0;color:#0b3d91;font-weight:800}
.competition-project-filters .multi-unit-filter input[type=checkbox]{flex:none;width:16px;height:16px;min-height:0;margin:0;padding:0;accent-color:#0b3d91}
.multi-unit-options{max-height:260px;overflow-y:auto}
.multi-unit-options>small{display:block;padding:10px 8px;color:#667085;font-size:11px}
.competition-project-filters .multi-unit-filter [hidden]{display:none!important}
</style>
