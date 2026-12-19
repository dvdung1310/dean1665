<style>
.panel-role{display:inline-block;max-width:100%;margin:1px 4px 1px 0;overflow:hidden;text-overflow:ellipsis;vertical-align:top;padding:1px 9px;border-radius:999px!important;font-size:12px;font-weight:600;white-space:nowrap;background:#f2f4f7;color:#344054}
.panel-role.leader{background:#0b3d91;color:#fff}.panel-role.deputy{background:#dbe7fb;color:#0b3d91}
.panel-cats{display:flex;flex-wrap:wrap;gap:4px}
.panel-cat{max-width:100%;padding:2px 9px;border-radius:12px!important;background:#eef3fb;color:#0b3d91;font-size:12px;line-height:1.45;white-space:normal;overflow-wrap:anywhere}
.panel-cat.all{background:#f2f4f7;color:#667085}
.panel-muted{color:#98a2b3}
.panel-add-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:6px!important;background:#0b3d91;color:#fff!important;font-size:13px;font-weight:700}
.panel-head-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.panel-head-actions>a{white-space:nowrap}
.panel-head-actions>a:not(.panel-add-btn){display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border:1px solid #d0d9e6!important;border-radius:6px!important;background:#fff;color:#344054;font-size:13px;font-weight:600}
.panel-checks+small{display:block;margin-top:5px;font-size:12px}
.panel-form-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);gap:16px;align-items:start}
.panel-box{min-width:0;padding:18px;border:1px solid #dbe3ed!important;border-radius:10px!important;background:#fff}
.panel-box h2{margin:0 0 4px;font-size:16px;color:#101828}
.panel-box>p{margin:0 0 14px;color:#667085;font-size:12.5px}
.panel-field{display:block;margin-bottom:14px}
.panel-field>span{display:block;margin-bottom:5px;font-size:12.5px;font-weight:700;color:#344054}
.panel-field>span b{color:#d92d20}
.panel-field input[type=text],.panel-field textarea,.panel-search{width:100%;padding:9px 11px;border:1px solid #cfd9e6!important;border-radius:6px!important;font-size:13.5px;background:#fff}
.panel-checks{display:grid;gap:2px;max-height:320px;overflow:auto;padding:8px 10px;border:1px solid #e4e7ec!important;border-radius:8px!important}
.panel-checks label{display:flex;align-items:flex-start;gap:8px;padding:5px 2px;font-size:13.5px;color:#344054;cursor:pointer}
.panel-checks input{appearance:auto!important;-webkit-appearance:checkbox!important;width:16px!important;height:16px!important;min-width:16px;margin:2px 0 0!important;accent-color:#0b3d91}
.panel-members{width:100%;border-collapse:collapse;margin-top:10px}
.panel-members th{padding:8px 10px;background:#f6f8fb;border-bottom:1px solid #dbe3ed;color:#475467;font-size:12px;text-align:left}
.panel-members td{padding:8px 10px;border-bottom:1px solid #eef1f5;font-size:13.5px;vertical-align:middle}
.panel-members td small{display:block;color:#667085;font-size:12px}
.panel-members td small.other{color:#b54708}
.panel-members select{min-width:150px;padding:7px 9px;border:1px solid #cfd9e6!important;border-radius:6px!important;font-size:13px;background:#fff}
.panel-members tr.active td{background:#f5f8fd}
.panel-members tr.active select{border-color:#0b3d91!important;font-weight:700;color:#0b3d91}
.panel-summary{display:flex;gap:14px;margin-top:10px;font-size:12.5px;color:#475467}
.panel-summary b{color:#0b3d91}
.panel-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.panel-actions a,.panel-actions button{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:6px!important;font-size:13px;font-weight:700;cursor:pointer}
.panel-actions a{border:1px solid #d0d9e6!important;color:#344054;background:#fff}
.panel-actions button{border:0;background:#0b3d91;color:#fff}
.panel-errors{margin:0 0 14px;padding:12px 16px;border:1px solid #fecdca!important;border-radius:8px!important;background:#fef3f2;color:#b42318;font-size:13px}
.panel-errors ul{margin:4px 0 0;padding-left:18px}
@media(max-width:1000px){.panel-form-grid{grid-template-columns:minmax(0,1fr)}}
.competition-project-table .project-row-actions{align-items:center;flex-wrap:nowrap;gap:14px}
.competition-project-table .project-row-actions form{display:inline-flex;margin:0}
.competition-project-table .project-row-actions a,.competition-project-table .project-row-actions button{height:22px;margin:0;padding:0!important;line-height:22px;font-size:12px!important;white-space:nowrap;vertical-align:middle}
.competition-project-table .project-row-actions i{width:14px;text-align:center}
.panel-count{font-weight:700;color:#344054;white-space:nowrap}
.competition-project-table.compact.panel-table{min-width:1000px!important;table-layout:fixed!important}
.competition-project-table.compact.panel-table th,.competition-project-table.compact.panel-table td{vertical-align:top}
.competition-project-table.compact.panel-table th:nth-child(1),.competition-project-table.compact.panel-table td:nth-child(1){width:56px!important}
.competition-project-table.compact.panel-table th:nth-child(2),.competition-project-table.compact.panel-table td:nth-child(2){width:15%!important}
.competition-project-table.compact.panel-table th:nth-child(3),.competition-project-table.compact.panel-table td:nth-child(3){width:15%!important}
.competition-project-table.compact.panel-table th:nth-child(4),.competition-project-table.compact.panel-table td:nth-child(4){width:24%!important}
.competition-project-table.compact.panel-table th:nth-child(5),.competition-project-table.compact.panel-table td:nth-child(5),
.competition-project-table.compact.panel-table th:nth-child(6),.competition-project-table.compact.panel-table td:nth-child(6){width:13%!important}
.competition-project-table.compact.panel-table th:nth-child(7),.competition-project-table.compact.panel-table td:nth-child(7){width:118px!important}
.competition-project-table.compact.panel-table th{white-space:nowrap}
.competition-project-table.compact.panel-table th:nth-child(8),.competition-project-table.compact.panel-table td:nth-child(8){width:120px!important}
.panel-table td{overflow-wrap:anywhere}
</style>
