{{-- Popup xem ảnh, PDF, video cho các nút [data-project-preview]. --}}
<style>
    .admin-media-preview {
        --preview-gutter: clamp(8px, 2.5vw, 24px);
        --preview-header: 46px;
        padding:var(--preview-gutter);
    }
    .admin-media-preview.project-preview-modal > section {
        width:fit-content !important;
        min-width:min(260px, 100%);
        max-width:min(960px, 100%) !important;
        height:auto !important;
        max-height:calc(100dvh - 2 * var(--preview-gutter));
    }
    .admin-media-preview.project-preview-modal header {
        flex:0 0 var(--preview-header);
        height:var(--preview-header);
        padding:0 10px 0 14px;
        gap:10px;
        min-width:0;
    }
    .admin-media-preview header h2 {
        flex:1;
        min-width:0;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        font-size:14px;
    }
    .admin-media-preview header button { flex:0 0 32px; width:32px; height:32px; cursor:pointer; }
    .admin-media-preview [data-preview-navigation]:not([hidden]) {
        display:flex;
        flex:none;
        align-items:center;
        gap:4px;
    }
    .admin-media-preview [data-preview-navigation] button {
        display:grid;
        place-items:center;
        border-radius:5px;
        background:#edf4ff;
        color:#0b3d91;
    }
    .admin-media-preview [data-preview-navigation] button:hover { background:#dceaff; }
    .admin-media-preview [data-preview-position] {
        min-width:38px;
        color:#475569;
        font-size:12px;
        text-align:center;
        white-space:nowrap;
    }
    .admin-media-preview.project-preview-modal [data-project-preview-content] {
        display:flex;
        justify-content:center;
    }
    .admin-media-preview.project-preview-modal [data-project-preview-content] > :is(img, video) {
        position:static !important;
        display:block;
        width:auto !important;
        height:auto !important;
        max-width:min(960px, calc(100vw - 2 * var(--preview-gutter))) !important;
        max-height:calc(100dvh - 2 * var(--preview-gutter) - var(--preview-header) - 2px) !important;
        object-fit:contain;
    }
    .admin-media-preview[data-media-type="pdf"].project-preview-modal > section {
        width:min(920px, 100%) !important;
        height:min(800px, calc(100dvh - 2 * var(--preview-gutter))) !important;
    }
    .admin-media-preview iframe { display:block; }
</style>
<div class="project-preview-modal admin-media-preview" data-project-preview-modal aria-hidden="true">
    <button class="project-preview-backdrop" type="button" data-close-project-preview aria-label="Đóng"></button>
    <section role="dialog" aria-modal="true" aria-labelledby="admin-preview-title">
        <header>
            <h2 id="admin-preview-title" data-project-preview-title>Xem tài liệu</h2>
            <div data-preview-navigation hidden>
                <button type="button" data-preview-previous aria-label="Tệp trước" title="Tệp trước"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                <span data-preview-position role="status"></span>
                <button type="button" data-preview-next aria-label="Tệp tiếp theo" title="Tệp tiếp theo"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
            </div>
            <button type="button" data-close-project-preview aria-label="Đóng"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </header>
        <div data-project-preview-content></div>
    </section>
</div>
<script src="{{ asset('js/admin-project-media-preview.js').'?v='.filemtime(public_path('js/admin-project-media-preview.js')) }}" defer></script>
