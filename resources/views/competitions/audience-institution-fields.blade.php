{{-- Đối tượng dự thi (chọn nhiều, cùng khối) + Tỉnh/Thành phố hoặc tỉnh/trường. Biến: $competition, $chosenAudienceIds, $institutionId, $provinceId. Cần public/css/audience-institution.css và public/js/audience-institution.js. --}}
  @php($chosenAudiences=collect(old('officer_audience_ids',$chosenAudienceIds??[]))->map(fn($id)=>(int)$id))
  <div class="audience-picker" data-officer-audiences>
   <span class="audience-picker__label">Đối tượng dự thi * <small>(có thể chọn nhiều)</small></span>
   <div class="audience-picker__options">
    @foreach($competition->audiences as $item)
     <label class="audience-chip"><input type="checkbox" name="officer_audience_ids[]" value="{{ $item->id }}" data-institution-group="{{ $item->institutionGroup() }}" @checked($chosenAudiences->contains($item->id))><span>{{ $item->name }}</span></label>
    @endforeach
   </div>
  </div>
  <label data-province-field hidden>Tỉnh thành *
   <select name="province_id" disabled><option value="">Chọn tỉnh thành</option>@foreach($competition->provincesByName() as $province)<option value="{{ $province->id }}" @selected(old('province_id',$provinceId??null)==$province->id)>{{ $province->name }}</option>@endforeach</select>
  </label>
  <div class="wide" style="grid-column:1/-1;position:relative" data-institution-field hidden>
   <label for="institution-search"><span data-institution-label>Tỉnh thành *</span>
    <span style="position:relative;display:block">
     <input id="institution-search" type="text" autocomplete="off" placeholder="Tìm và chọn tỉnh thành" aria-controls="institution-options" aria-expanded="false" style="box-sizing:border-box;width:100%;padding-inline-end:36px;border:1px solid #8297b1!important;border-radius:6px!important;background:#fff" disabled>
     <i class="fa-solid fa-chevron-down" aria-hidden="true" style="position:absolute;inset-inline-end:13px;top:50%;transform:translateY(-50%);pointer-events:none;color:#344054"></i>
    </span>
   </label>
   <small class="institution-new-note" data-institution-new-note role="status" hidden></small>
   <input type="hidden" name="new_institution_name" value="{{ old('new_institution_name') }}" disabled>
   <input type="hidden" name="institution_id" value="{{ old('institution_id',$institutionId??'') }}" disabled>
   <div id="institution-options" aria-label="Danh sách tỉnh thành, trường" class="institution-options" hidden>
    @foreach($competition->institutionsByName() as $institution)
     @if($institution->isProvince() || $institution->parent_id)<button type="button" data-institution-id="{{ $institution->id }}" data-institution-group="{{ $institution->institutionGroup() }}" data-institution-parent="{{ $institution->parent_id }}">{{ $institution->name }}</button>@endif
    @endforeach
    <p data-institution-empty role="status" hidden></p>
    <div class="institution-add" data-institution-add hidden>
     <span>Không thấy trường của mình? Tự thêm vào <b data-institution-add-province></b></span>
     <div><input type="text" maxlength="150" placeholder="Nhập tên trường" aria-label="Tên trường cần thêm" autocomplete="off"><button type="button">Thêm</button></div>
    </div>
   </div>
  </div>
