{{-- Giao diện chung cho form danh mục tin tức và bài viết. Dùng !important cho viền vì reset toàn cục của admin. --}}
<style>
.nf-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin:0 0 18px}
.nf-head h1{margin:4px 0 4px;color:#101828;font-size:24px;font-weight:800}
.nf-head p{margin:0;color:#667085;font-size:14px}
.nf-back{display:inline-flex;align-items:center;gap:6px;color:#0b3d91;font-size:13px;font-weight:700;text-decoration:none}
.nf-alert{display:flex;align-items:center;gap:8px;margin:0 0 16px;padding:12px 14px;border:1px solid #fecdca!important;border-radius:10px!important;background:#fef3f2;color:#b42318;font-size:14px;font-weight:600}
.nf-layout{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px;align-items:start}
.nf-main,.nf-side{display:grid;gap:16px;min-width:0}
.nf-card{padding:20px;border:1px solid #e4e7ec!important;border-radius:14px!important;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.04);display:grid;gap:16px;min-width:0}
.nf-card>header{display:flex;align-items:flex-start;gap:12px}
.nf-card>header>span{flex:none;display:grid;place-items:center;width:36px;height:36px;border-radius:10px!important;background:#eef4ff;color:#0b3d91;font-size:15px}
.nf-card>header h2{margin:0;color:#101828;font-size:15.5px;font-weight:800}
.nf-card>header p{margin:2px 0 0;color:#667085;font-size:12.5px}
.nf-field{display:grid;gap:6px;min-width:0;color:#344054;font-size:13.5px;font-weight:700}
.nf-field>span b{color:#d92d20}
.nf-field>span .nf-count{float:right;color:#98a2b3;font-weight:600;font-size:12px}
.nf-field>span .nf-count.warn{color:#dc6803}
.nf-field input:not([type=checkbox]):not([type=radio]),.nf-field select,.nf-field textarea{width:100%;min-height:42px;padding:9px 12px;border:1px solid #d0d5dd!important;border-radius:10px!important;background:#fff;color:#101828;font:inherit;font-weight:500;font-size:14px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.nf-field textarea{min-height:90px;resize:vertical;line-height:1.55}
.nf-field input:focus,.nf-field select:focus,.nf-field textarea:focus{outline:none;border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7}
.nf-field.nf-title input{min-height:50px;font-size:18px;font-weight:700}
.nf-field>small{color:#667085;font-size:12px;font-weight:500;line-height:1.45}
.nf-field>em{color:#d92d20;font-size:12.5px;font-style:normal;font-weight:600}
.nf-field.invalid input,.nf-field.invalid select,.nf-field.invalid textarea,.nf-field.invalid .nf-slug{border-color:#f04438!important}
.nf-slug{display:flex;align-items:stretch;min-width:0;border:1px solid #d0d5dd!important;border-radius:10px!important;overflow:hidden;background:#f9fafb}
.nf-slug>small{display:flex;align-items:center;padding:0 10px;color:#667085;font-size:12.5px;font-weight:600;white-space:nowrap}
.nf-slug input{flex:1;min-width:0;border:0!important;border-left:1px solid #e4e7ec!important;border-radius:0!important;box-shadow:none!important}
.nf-slug button{flex:none;width:42px;border:0!important;border-left:1px solid #e4e7ec!important;background:#fff;color:#475467;cursor:pointer}
.nf-slug button:hover{background:#f4f7fc;color:#0b3d91}
.nf-slug:focus-within{border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7}
.nf-switch{display:flex;align-items:flex-start;gap:12px;padding:12px;border:1px solid #e4e7ec!important;border-radius:10px!important;background:#f9fafb;cursor:pointer}
.nf-switch input{position:absolute;opacity:0;pointer-events:none}
.nf-switch>i{flex:none;position:relative;width:40px;height:22px;margin-top:1px;border-radius:999px!important;background:#d0d5dd;transition:background .15s}
.nf-switch>i:after{content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%!important;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.2);transition:transform .15s}
.nf-switch input:checked+i{background:#12b76a}
.nf-switch input:checked+i:after{transform:translateX(18px)}
.nf-switch input:focus-visible+i{box-shadow:0 0 0 3px #dbe6f7}
.nf-switch>span{display:grid;gap:2px;color:#101828;font-size:13.5px}
.nf-switch>span small{color:#667085;font-size:12px;font-weight:500}
.nf-checks{display:grid;gap:8px}
.nf-checks label{display:flex;align-items:center;gap:10px;color:#344054;font-size:13.5px;font-weight:600;cursor:pointer}
.nf-checks input{width:17px;height:17px;accent-color:#0b3d91}
.nf-segment{display:flex;gap:4px;padding:4px;border-radius:10px!important;background:#f2f4f7}
.nf-segment label{flex:1;cursor:pointer}
.nf-segment input{position:absolute;opacity:0;pointer-events:none}
.nf-segment span{display:block;padding:7px 6px;border-radius:8px!important;color:#475467;font-size:12.5px;font-weight:700;text-align:center}
.nf-segment input:checked+span{background:#fff;color:#0b3d91;box-shadow:0 1px 3px rgba(16,24,40,.12)}
.nf-stats{grid-template-columns:1fr 1fr;gap:0;padding:0;overflow:hidden}
.nf-stats div{display:grid;gap:2px;padding:16px;text-align:center}
.nf-stats div+div{border-left:1px solid #eaecf0}
.nf-stats b{color:#0b3d91;font-size:22px}
.nf-stats span{color:#667085;font-size:12.5px}
.nf-actions{display:flex;gap:10px}
.nf-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 18px;border-radius:10px!important;font-size:14px!important;font-weight:700!important;line-height:1.2;text-decoration:none;cursor:pointer;white-space:nowrap}
.nf-actions .nf-btn{flex:1}
/* Thắng rule chung ".admin-body button:not(...)" (font 10px, độ ưu tiên 0,5,1). */
.admin-body .nf-btn.nf-btn.nf-btn.nf-btn.nf-btn{min-height:42px!important;padding:0 18px!important;font:700 14px Manrope,sans-serif!important;line-height:1.2!important}
.admin-body .nf-actions .nf-btn.nf-btn.nf-btn.nf-btn.nf-btn{padding:0 12px!important}
.nf-btn.primary{border:1px solid #0b3d91!important;background:#0b3d91;color:#fff}
.nf-btn.primary:hover{background:#08306f}
.nf-btn.ghost{border:1px solid #d0d5dd!important;background:#fff;color:#344054}
.nf-btn.ghost:hover{background:#f9fafb}
.nf-btn.draft{border:1px solid #fdb022!important;background:#fffaeb;color:#b54708}
.nf-btn.draft:hover{background:#fef0c7}
.nf-btn.danger{border:1px solid #fecdca!important;background:#fff;color:#d92d20}
.nf-status{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px!important;font-size:13px;font-weight:600}
.nf-status i{font-size:14px}
.nf-status.draft{background:#f2f4f7;color:#475467}
.nf-status.published{background:#ecfdf3;color:#027a48}
.nf-status.scheduled{background:#eff8ff;color:#175cd3}
.nf-status.expired{background:#fef3f2;color:#b42318}
.nf-status small{display:block;font-weight:500;opacity:.85}
.nf-image{position:relative;display:grid;place-items:center;aspect-ratio:16/9;border:1.5px dashed #d0d5dd!important;border-radius:12px!important;background:#f9fafb;color:#98a2b3;overflow:hidden;cursor:pointer;font-size:13px;font-weight:600;text-align:center}
.nf-image:hover{border-color:#0b3d91!important;color:#0b3d91}
.nf-image img{width:100%;height:100%;object-fit:cover}
.nf-image span i{display:block;margin-bottom:6px;font-size:26px}
.nf-image.has-image{border-style:solid!important}
.nf-image-actions{display:flex;gap:8px}
.nf-image-actions button{flex:1;min-height:36px;font-size:13px}
.nf-details{border:1px solid #e4e7ec!important;border-radius:14px!important;background:#fff}
.nf-details>summary{display:flex;align-items:center;gap:10px;padding:16px 20px;color:#101828;font-size:15px;font-weight:800;cursor:pointer;list-style:none}
.nf-details>summary::-webkit-details-marker{display:none}
.nf-details>summary:after{content:"\f078";margin-left:auto;font-family:"Font Awesome 6 Free";font-weight:900;font-size:12px;color:#98a2b3;transition:transform .15s}
.nf-details[open]>summary:after{transform:rotate(180deg)}
.nf-details>summary small{color:#667085;font-size:12.5px;font-weight:500}
.nf-details>div{display:grid;gap:16px;padding:0 20px 20px}
.nf-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.nf-editor .ck-editor__editable{min-height:420px}
.nf-preview-link{display:flex;align-items:center;gap:8px;color:#0b3d91;font-size:13px;font-weight:700;text-decoration:none;overflow-wrap:anywhere}
@media(max-width:1100px){.nf-layout{grid-template-columns:1fr}}
@media(max-width:640px){.nf-head{flex-direction:column;align-items:flex-start}.nf-grid-2{grid-template-columns:1fr}}
</style>
