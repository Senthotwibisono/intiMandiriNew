@php
    $__segments = collect(request()->segments())
        ->reject(fn ($s) => is_numeric($s) || strlen($s) > 40)
        ->take(3)
        ->map(function ($s) {
            $s = str_replace(['-', '_'], ' ', $s);
            $upper = ['lcl', 'fcl', 'bc', 'npct', 'plp', 'spjm', 'sppb', 'cfs', 'qr', 'p2', 'wms', 'mt', 'ppjk', 'cesa'];
            return in_array(strtolower($s), $upper) ? strtoupper($s) : ucwords($s);
        });
@endphp
<div class="page-heading itm-page-heading">
    <div>
        <div class="itm-crumb">
            <i class="bi bi-house-door"></i>
            <span>Beranda</span>
            @foreach ($__segments as $__seg)
                <i class="bi bi-chevron-right"></i><span>{{ $__seg }}</span>
            @endforeach
        </div>
        <h3>{{ $title ?? '' }}</h3>
    </div>
    @hasSection('page_actions')
        <div class="d-flex gap-2 flex-wrap">@yield('page_actions')</div>
    @endif
</div>
