{{-- Header sidebar: logo + nama perusahaan + toggle tema. Param: $homeUrl --}}
<div class="sidebar-header position-relative">
    <div class="d-flex justify-content-between align-items-start">
        <a href="{{ $homeUrl ?? '/' }}" class="itm-brand">
            <img src="{{ asset('logo/IntiMandiri.png') }}" alt="Inti Mandiri">
            <span class="itm-brand-text">
                <span class="itm-brand-name">INTI MANDIRI</span>
                <span class="itm-brand-tag">Utama Trans</span>
            </span>
        </a>
        <div class="sidebar-toggler x">
            <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
        </div>
    </div>

    <div class="itm-sidebar-tools">
        <span><i class="bi bi-moon-stars me-1"></i> Mode gelap</span>
        <div class="theme-toggle d-flex align-items-center">
            <div class="form-check form-switch fs-6 mb-0">
                <input class="form-check-input me-0" type="checkbox" id="toggle-dark" aria-label="Mode gelap">
                <label class="form-check-label"></label>
            </div>
        </div>
    </div>
</div>
