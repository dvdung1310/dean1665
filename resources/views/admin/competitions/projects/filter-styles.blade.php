{{-- Bố cục bộ lọc dùng chung cho trang Quản lý dự án và Thẩm định hồ sơ --}}
<style>
/* Khung không cắt menu Xuất Excel; bo góc chuyển sang phần tử con. */
.competition-project-list.has-export-menu{overflow:visible}
.has-export-menu>.competition-project-filters{border-radius:10px 10px 0 0!important}
.has-export-menu>:last-child{border-radius:0 0 10px 10px!important}
/* Bộ lọc tự xuống hàng theo bề rộng, mỗi ô một cột riêng. */
.has-export-menu>.competition-project-filters{display:flex;flex-wrap:wrap;align-items:flex-end}
.competition-project-filters>.project-filter-unit{display:contents}
.has-export-menu>.competition-project-filters>label,.project-filter-unit>label{flex:1 1 150px}
.has-export-menu>.competition-project-filters>.competition-project-search{flex:2 1 230px}
.has-export-menu>.competition-project-filters>.competition-project-per-page{flex:0 1 120px}
.project-filter-unit>[data-project-filter-institution]{flex:1 1 220px;min-width:0}
.project-filter-unit>[data-project-filter-institution][hidden]{display:none}
.has-export-menu>.competition-project-filters>.filter-extra-row{flex:1 0 100%}
.project-filter-actions{display:flex;flex:none;align-items:center;gap:9px;margin-left:auto}
/* Ô chọn trường có khung như các ô lọc khác. */
.project-filter-unit [data-institution-picker]{margin-top:0!important}
.project-filter-unit [data-institution-picker]>summary{box-sizing:border-box;height:38px;padding:0 12px;overflow:hidden;border:1px solid #cfd9e6!important;border-radius:7px!important;background:#fff;color:#344054;font-size:12px;line-height:36px;white-space:nowrap;text-overflow:ellipsis}
.project-filter-unit [data-institution-picker]>div{box-sizing:border-box;top:calc(100% + 4px);border:1px solid #cfd9e6!important;border-radius:7px!important;box-shadow:0 8px 20px #1018281f}
.project-filter-actions>.competition-export-excel{white-space:nowrap}
@media(max-width:700px){.project-filter-actions{flex:1 1 100%;flex-wrap:wrap;margin-left:0}.project-filter-actions>.filter-toggle,.project-filter-actions>.competition-filter-submit{flex:1}.project-filter-actions>.competition-filter-reset{flex:0 0 38px;width:38px}.project-filter-actions>.competition-export-excel{flex:1 1 100%;justify-content:center}}
</style>
