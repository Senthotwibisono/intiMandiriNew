@extends('partial.main')

@section('custom_styles')
<meta http-equiv="refresh" content="300">
@php
    /* ------------------------------------------------------------------
       Data ringkas untuk Yard & Gudang (dihitung sekali di view)
       ------------------------------------------------------------------ */
    // Yard
    $yardBlocks   = $yard->filter(fn ($y) => !empty($y->yard_block));
    $yardTotal    = $yardBlocks->count();
    $yardAvg      = $yardTotal ? round($yardBlocks->avg(fn ($y) => (float) $y->percentage_filled), 1) : 0;
    $yardFull     = $yardBlocks->filter(fn ($y) => (float) $y->percentage_filled >= 90)->count();
    $yardEmpty    = $yardBlocks->filter(fn ($y) => (float) $y->percentage_filled <= 0)->count();

    // Gudang
    $barangByLokasi = $barangs->groupBy('lokasi_id');
    $rackCategory = function ($name) {
        $l = strtoupper(substr(trim((string) $name), 0, 1));
        return match ($l) {
            'Q'      => ['key' => 'danger',   'label' => 'Barang Berbahaya'],
            'I', 'H' => ['key' => 'behandle', 'label' => 'Behandle'],
            'G'      => ['key' => 'longstay', 'label' => 'Long Stay'],
            default  => ['key' => 'regular',  'label' => 'Reguler'],
        };
    };

    $rackData = [];
    foreach ($gudang as $g) {
        if ($g->name === null || $g->name === '') continue;
        $listRak  = $barangByLokasi->get($g->id, collect());
        $tierRows = $tiers->where('rack_id', $g->id)->sortByDesc('tier')->map(function ($t) use ($barangs) {
            $lb = $barangs->where('tier', $t->id);
            return [
                'tier'   => $t->tier,
                'jumlah' => (float) $lb->sum('jumlah_barang'),
                'hbl'    => $lb->map(fn ($b) => optional($b->manifest)->nohbl)->filter()->unique()->values(),
            ];
        })->values();
        $cat = $rackCategory($g->name);
        $rackData[$g->id] = [
            'name'     => $g->name,
            'cat'      => $cat['key'],
            'catLabel' => $cat['label'],
            'total'    => (float) $listRak->sum('jumlah_barang'),
            'tiers'    => $tierRows,
        ];
    }
    $rackCollection = collect($rackData);
    $rackTotal   = $rackCollection->count();
    $rackFilled  = $rackCollection->filter(fn ($r) => $r['total'] > 0)->count();
    $rackBarang  = $rackCollection->sum('total');
    $rackPercent = $rackTotal ? round($rackFilled / $rackTotal * 100) : 0;
    $rackMax     = max(1, $rackCollection->max('total') ?? 1);
@endphp
<style>
    /* ---------- kartu atas (tetap) ---------- */
    .text-center p { margin: 0; }
    #myDonutChart { max-width: 300px; max-height: 300px; margin: 0 auto; }

    /* ================================================================
       KOMPONEN BERSAMA: header seksi, statistik, legenda
       ================================================================ */
    .viz-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .viz-head h4 { margin: 0; display: flex; align-items: center; gap: .55rem; }
    .viz-head h4 .viz-ico { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; background: var(--itm-brand-50); color: var(--itm-brand); font-size: 1rem; }
    .viz-head .viz-sub { color: var(--itm-muted); font-size: .82rem; margin-top: .2rem; }
    .viz-live { display: inline-flex; align-items: center; gap: .4rem; font-size: .75rem; font-weight: 700; color: var(--itm-success); background: var(--itm-success-bg); padding: .3rem .7rem; border-radius: 999px; }
    .viz-live::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; animation: vizPulseDot 1.6s infinite; }

    .viz-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .6rem; margin: .9rem 0 .8rem; }
    .viz-stat { background: var(--itm-surface-2); border: 1px solid var(--itm-border); border-radius: 12px; padding: .55rem .8rem; animation: vizRise .5s ease both; }
    .viz-stat:nth-child(2) { animation-delay: .06s; } .viz-stat:nth-child(3) { animation-delay: .12s; } .viz-stat:nth-child(4) { animation-delay: .18s; }
    .viz-stat .k { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--itm-muted); }
    .viz-stat .v { font-size: 1.25rem; font-weight: 800; color: var(--itm-ink); line-height: 1.2; margin-top: .15rem; }
    .viz-stat .v small { font-size: .8rem; font-weight: 600; color: var(--itm-muted); }
    .viz-stat .bar { height: 5px; background: var(--itm-border); border-radius: 99px; margin-top: .45rem; overflow: hidden; }
    .viz-stat .bar span { display: block; height: 100%; width: 0; background: var(--itm-brand); border-radius: 99px; animation: vizGrow 1.1s .3s cubic-bezier(.2,.8,.2,1) forwards; }

    .viz-toolbar { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; margin-bottom: .75rem; }
    .viz-legend { display: flex; flex-wrap: wrap; gap: .45rem; }
    .viz-legend button { all: unset; cursor: pointer; display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; color: var(--itm-ink-soft); padding: .3rem .65rem; border-radius: 999px; border: 1px solid var(--itm-border); background: var(--itm-surface); transition: all .15s; }
    .viz-legend button:hover { border-color: var(--itm-border-strong); }
    .viz-legend button { border-radius: 999px !important; font-size: .78rem !important; padding: .3rem .65rem !important; background: var(--itm-surface) !important; color: var(--itm-ink-soft) !important; border: 1px solid var(--itm-border) !important; line-height: 1.3; }
    .viz-legend button.off { opacity: .4; }
    .viz-legend i.sw { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }

    .viz-scroll { overflow-x: auto; padding: .35rem .25rem .6rem; border-radius: 12px; background:
        radial-gradient(circle, var(--itm-border) 1px, transparent 1.2px) 0 0 / 16px 16px, var(--itm-surface-2);
        border: 1px solid var(--itm-border); }

    /* ================================================================
       YARD CONDITION
       ================================================================ */
    .yard-grid { display: grid; grid-template-columns: repeat(22, minmax(0, 1fr)); gap: 4px; padding: .4rem; }
    .yard-cell { height: 56px; border-radius: 8px; }
    @media (max-width: 1199.98px) { .yard-grid { min-width: 1020px; } }
    .yard-cell.void { background: transparent; }
    .yard-block {
        --p: 0; --c: var(--yard-low);
        position: relative; overflow: hidden; cursor: pointer;
        background: var(--itm-surface);
        border: 1px solid color-mix(in srgb, var(--c) 45%, var(--itm-border));
        box-shadow: 0 1px 2px rgba(0,0,0,.04);
        display: flex; flex-direction: column; justify-content: space-between; padding: .3rem .35rem;
        transition: transform .18s ease, box-shadow .18s ease;
        animation: vizPop .45s cubic-bezier(.2,.8,.2,1) both; animation-delay: calc(var(--i, 0) * 12ms);
    }
    .yard-block:hover, .yard-block:focus-visible { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,.12); z-index: 2; outline: none; }
    /* isi naik dari bawah sesuai % */
    .yard-block::before {
        content: ""; position: absolute; left: 0; right: 0; bottom: 0;
        height: calc(var(--p) * 1%); background: color-mix(in srgb, var(--c) 22%, transparent);
        transform-origin: bottom; animation: vizFill 1.1s .25s cubic-bezier(.2,.8,.2,1) both;
    }
    .yard-block > * { position: relative; }
    .yard-block .yb-name { font-weight: 800; font-size: .8rem; color: var(--itm-ink); line-height: 1; }
    .yard-block .yb-pct { font-size: .66rem; font-weight: 700; color: var(--c); }
    .yard-block .yb-bar { height: 4px; border-radius: 99px; background: color-mix(in srgb, var(--c) 18%, transparent); overflow: hidden; }
    .yard-block .yb-bar i { display: block; height: 100%; width: calc(var(--p) * 1%); background: var(--c); border-radius: 99px; }
    .yard-block.lvl-full { animation: vizPop .45s cubic-bezier(.2,.8,.2,1) both, vizAlert 2.2s 1.2s ease-in-out infinite; animation-delay: calc(var(--i, 0) * 12ms), 1.2s; }
    .yard-block.dim { opacity: .18; filter: grayscale(1); pointer-events: none; }

    :root, body.theme-light { --yard-empty: #9aa0a8; --yard-low: #2f9e5f; --yard-mid: #d99a1e; --yard-high: #e06a1b; --yard-full: #c8303b; }
    body.theme-dark { --yard-empty: #8b9099; --yard-low: #4cc283; --yard-mid: #f0c43a; --yard-high: #f5a142; --yard-full: #ef5a66; }

    /* ================================================================
       LAYOUT GUDANG
       ================================================================ */
    .wh-search { position: relative; min-width: 260px; }
    .wh-search i { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); color: var(--itm-muted); }
    .wh-search input { padding-left: 2.2rem !important; }
    .wh-search .wh-hit { position: absolute; right: .7rem; top: 50%; transform: translateY(-50%); font-size: .72rem; font-weight: 700; color: var(--itm-brand); }

    .wh-grid { position: relative; display: grid; grid-template-columns: repeat(22, minmax(0, 1fr)); gap: 0; }
    .wh-cell { height: var(--wh-cell-h, 38px); transition: height .25s ease; }
    /* mode padat: tinggi baris kecil → sembunyikan qty, kecilkan nama */
    .wh-grid.compact .wr-qty { display: none; }
    .wh-grid.compact .wh-rack .wr-name { font-size: .62rem; }
    .wh-grid.tiny .wh-rack .wr-name { font-size: .56rem; }
    .wh-grid.compact .wh-rack .wr-cat { border-width: 7px 7px 0 0; }
    .wh-grid.compact .wh-rack[data-cat="danger"].filled::after { top: 0; right: 3px; font-size: .55rem; }
    .wh-grid.compact .wh-rack.filled .wr-name { color: var(--itm-ink); }
    .wh-grid.compact .wh-road-label { font-size: .62rem; }
    .wh-tools { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
    .wh-tools .btn { white-space: nowrap; }
    /* layar penuh */
    .wh-card:fullscreen { background: var(--itm-surface) !important; overflow: auto; padding: 1rem 1.5rem; border-radius: 0 !important; }
    .wh-card:-webkit-full-screen { background: var(--itm-surface) !important; overflow: auto; padding: 1rem 1.5rem; }
    .wh-card:fullscreen .card-body { padding: 0 !important; }
    .wh-rack { margin: 1px; border-radius: 5px; gap: 0 !important; }

    /* ---- KPI ringkas ---- */
    .wh-kpis { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin: .8rem 0 .7rem; }
    .wh-kpis > span { font-size: .8rem; color: var(--itm-ink-soft); background: var(--itm-surface-2); border: 1px solid var(--itm-border); border-radius: 999px; padding: .28rem .7rem; }
    .wh-kpis > span b { color: var(--itm-ink); font-weight: 800; }
    .wh-kpis > span.ok b { color: var(--itm-brand); }
    .wh-kpi-bar { display: inline-flex !important; align-items: center; gap: .45rem; }
    .wh-kpi-bar i { display: inline-block; width: 110px; height: 6px; border-radius: 99px; background: var(--itm-border); position: relative; overflow: hidden; }
    .wh-kpi-bar i::after { content: ""; position: absolute; inset: 0 auto 0 0; width: 0; background: var(--itm-brand); border-radius: 99px; animation: vizGrow 1.1s .3s cubic-bezier(.2,.8,.2,1) forwards; }
    .wh-kpi-bar i::after { --w: inherit; }
    .wh-kpi-bar em { font-style: normal; font-weight: 800; color: var(--itm-ink); }

    /* ---- denah: halaman luar + gedung ---- */
    :root, body.theme-light { --wh-wall: #2a2c30; --wh-floor: #f3f0ee; --wh-road: #dcd6d2; --wh-road-edge: #cfc8c3; --wh-line: #e0a800; --wh-outside: #e9e5e2; }
    body.theme-dark { --wh-wall: #6a6e75; --wh-floor: #1a1c1f; --wh-road: #2c2f34; --wh-road-edge: #34373d; --wh-line: #f0c43a; --wh-outside: #141517; }
    .wh-site { overflow-x: auto; padding: 34px 10px 46px; border-radius: 12px; border: 1px solid var(--itm-border);
        background: repeating-linear-gradient(45deg, var(--wh-outside) 0 10px, color-mix(in srgb, var(--wh-outside) 70%, var(--itm-surface)) 10px 20px); }
    .wh-building { position: relative; border: 5px solid var(--wh-wall); border-radius: 6px; padding: 4px; background-color: var(--wh-floor);
        background-image: linear-gradient(var(--itm-border) 1px, transparent 1px), linear-gradient(90deg, var(--itm-border) 1px, transparent 1px);
        background-size: 24px 24px; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
    @media (max-width: 1199.98px) { .wh-building { min-width: calc(var(--wh-cols, 22) * 48px); } }

    /* ---- jalan (celah antar rak) ---- */
    .wh-cell.aisle { background: transparent; }
    .wh-cell.road { background-color: var(--wh-road); background-repeat: no-repeat; }
    .wh-cell.road-h { box-shadow: inset 0 2px 0 var(--wh-road-edge), inset 0 -2px 0 var(--wh-road-edge);
        background-image: repeating-linear-gradient(90deg, var(--wh-line) 0 9px, transparent 9px 18px);
        background-size: 100% 2px; background-position: 0 50%; background-repeat: no-repeat; }
    .wh-cell.road-v { box-shadow: inset 2px 0 0 var(--wh-road-edge), inset -2px 0 0 var(--wh-road-edge);
        background-image: repeating-linear-gradient(180deg, var(--wh-line) 0 9px, transparent 9px 18px);
        background-size: 2px 100%; background-position: 50% 0; background-repeat: no-repeat; }
    .wh-cell.road-x { background-image: radial-gradient(circle, color-mix(in srgb, var(--wh-line) 55%, transparent) 2px, transparent 2.5px); background-size: 100% 100%; }
    .wh-cell.road-h.flow { animation: whDashH 1.2s linear infinite; background-size: calc(100% + 18px) 2px; }
    .wh-cell.road-v.flow { animation: whDashV 1.2s linear infinite; background-size: 2px calc(100% + 18px); }
    .wh-cell.spot { background: transparent; }
    .wh-cell.open { background: transparent; }
    .wh-labels { position: absolute; inset: 0; pointer-events: none; z-index: 1; }
    .wh-road-label { position: absolute; transform: translate(-50%, -50%); font-size: .74rem; font-weight: 900; letter-spacing: .38em;
        color: color-mix(in srgb, var(--itm-ink) 55%, transparent); background: var(--wh-road); padding: .35rem .15rem; border-radius: 4px; }
    .wh-road-label.v { writing-mode: vertical-rl; transform: translate(-50%, -50%) rotate(180deg); }
    .wh-road-label.h { padding: .1rem .45rem; }

    /* ---- pintu ---- */
    .wh-door { position: absolute; height: 5px; z-index: 3; }
    .wh-door.back  { top: -5px; }
    .wh-door.front { bottom: -5px; }
    .wh-door::before { content: ""; position: absolute; inset: 0; background: var(--wh-floor); }
    .wh-door .wd-leaf { position: absolute; top: -2px; height: 9px; width: 50%; background: repeating-linear-gradient(90deg, #8a8f97 0 3px, #a9aeb5 3px 6px); border-radius: 2px; animation: whDoorL 6s ease-in-out infinite; }
    .wh-door .wd-leaf.l { left: 0; transform-origin: left; }
    .wh-door .wd-leaf.r { right: 0; transform-origin: right; animation-name: whDoorR; }
    .wh-door .wd-label { position: absolute; left: 50%; transform: translateX(-50%); white-space: nowrap; font-size: .7rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase;
        color: #fff; background: var(--itm-brand); padding: .22rem .6rem; border-radius: 999px; box-shadow: 0 4px 12px rgba(var(--itm-brand-rgb), .35); }
    .wh-door.back .wd-label  { bottom: 14px; background: var(--itm-charcoal); box-shadow: 0 4px 12px rgba(0,0,0,.25); }
    .wh-door.front .wd-label { top: 30px; }
    .wh-door .wd-flow { position: absolute; left: 50%; top: 8px; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; }
    .wh-door .wd-flow i { width: 8px; height: 8px; border-left: 2px solid var(--itm-brand); border-top: 2px solid var(--itm-brand); transform: rotate(45deg); margin-top: -2px; animation: whChevron 1.4s infinite; opacity: 0; }
    .wh-door .wd-flow i:nth-child(2) { animation-delay: .2s; } .wh-door .wd-flow i:nth-child(3) { animation-delay: .4s; }
    .wh-door::after { content: ""; position: absolute; left: 50%; top: 50%; width: 140%; height: 60px; transform: translate(-50%, -50%); background: radial-gradient(ellipse at center, rgba(var(--itm-brand-rgb), .18), transparent 65%); animation: whGlow 3s ease-in-out infinite; pointer-events: none; }
    .wh-door.back::after { background: radial-gradient(ellipse at center, rgba(0,0,0,.12), transparent 65%); }

    /* ---- forklift / truk di jalan terpanjang ---- */
    .wh-truck { position: absolute; z-index: 2; width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 6px; background: var(--itm-brand); color: #fff;
        display: flex; align-items: center; justify-content: center; font-size: .72rem; box-shadow: 0 4px 10px rgba(var(--itm-brand-rgb), .4); pointer-events: none;
        animation: whDrive var(--dur, 8s) ease-in-out infinite alternate; }
    .wh-truck.v { animation-name: whDriveV; }
    .wh-rack {
        --t: 0; --cat: transparent;
        position: relative; cursor: pointer; overflow: hidden;
        border: 1px dashed var(--itm-border-strong);
        background: var(--itm-surface);
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px;
        transition: transform .18s ease, box-shadow .18s ease, opacity .2s;
        animation: vizPop .45s cubic-bezier(.2,.8,.2,1) both; animation-delay: calc(var(--i, 0) * 8ms);
    }
    .wh-rack.filled {
        border: 1px solid color-mix(in srgb, var(--itm-brand) 35%, transparent);
        background: color-mix(in srgb, var(--itm-brand) calc(10% + var(--t) * 45%), var(--itm-surface));
    }
    .wh-rack .wr-name { font-weight: 800; font-size: .7rem; color: var(--itm-ink); line-height: 1; }
    .wh-rack.filled.heavy .wr-name, .wh-rack.filled.heavy .wr-qty { color: #fff; }
    .wh-rack .wr-qty { font-size: .6rem; font-weight: 700; color: var(--itm-muted); }
    .wh-rack.filled .wr-qty { color: var(--itm-brand); }
    .wh-rack .wr-cat { position: absolute; top: 0; left: 0; width: 0; height: 0; border-style: solid; border-width: 10px 10px 0 0; border-color: var(--cat) transparent transparent transparent; }
    .wh-rack[data-cat="danger"]   { --cat: #d02f3c; }
    .wh-rack[data-cat="behandle"] { --cat: #2f9e5f; }
    .wh-rack[data-cat="longstay"] { --cat: #e0a800; }
    .wh-rack[data-cat="danger"].filled::after { content: "!"; position: absolute; top: 3px; right: 5px; font-size: .65rem; font-weight: 900; color: #d02f3c; }
    .wh-rack:hover, .wh-rack:focus-visible { transform: translateY(-3px); box-shadow: 0 8px 18px rgba(0,0,0,.12); z-index: 2; outline: none; }
    .wh-rack.active { box-shadow: 0 0 0 3px var(--itm-brand), 0 8px 18px rgba(0,0,0,.12); transform: translateY(-3px); }
    .wh-rack.dim { opacity: .18; }
    .wh-rack.hit { box-shadow: 0 0 0 3px #e0a800; animation: vizHit 1s ease-in-out infinite; }

    /* tooltip cepat */
    .viz-tip { position: fixed; z-index: 1080; pointer-events: none; background: var(--itm-charcoal); color: #fff; font-size: .76rem; font-weight: 600; padding: .45rem .65rem; border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.25); opacity: 0; transform: translateY(4px); transition: opacity .12s, transform .12s; white-space: nowrap; }
    .viz-tip.show { opacity: 1; transform: none; }
    .viz-tip b { color: #ffd9dc; }

    /* panel detail rak (slide dari kanan) */
    .wh-panel-backdrop { position: fixed; inset: 0; background: rgba(27,28,31,.35); backdrop-filter: blur(2px); z-index: 1060; opacity: 0; pointer-events: none; transition: opacity .25s; }
    .wh-panel { position: fixed; top: 0; right: 0; height: 100vh; width: min(420px, 92vw); z-index: 1070; background: var(--itm-surface); box-shadow: -12px 0 40px rgba(0,0,0,.18); transform: translateX(105%); transition: transform .35s cubic-bezier(.2,.8,.2,1); display: flex; flex-direction: column; }
    .wh-panel.open { transform: none; }
    .wh-panel.open + .wh-panel-backdrop, .wh-panel-backdrop.open { opacity: 1; pointer-events: auto; }
    .wh-panel-head { padding: 1.2rem 1.3rem 1rem; border-bottom: 1px solid var(--itm-border); display: flex; align-items: flex-start; justify-content: space-between; gap: .8rem; }
    .wh-panel-head .wp-rack { width: 52px; height: 52px; border-radius: 14px; background: var(--itm-brand); color: #fff; font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; justify-content: center; flex: none; }
    .wh-panel-head .wp-title { font-weight: 800; font-size: 1.1rem; color: var(--itm-ink); }
    .wh-panel-head .wp-meta { font-size: .8rem; color: var(--itm-muted); margin-top: .15rem; }
    .wh-panel-close { all: unset; cursor: pointer; width: 34px; height: 34px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; background: var(--itm-surface-2); color: var(--itm-muted); font-size: 1.2rem; }
    .wh-panel-close:hover { background: var(--itm-brand-50); color: var(--itm-brand); }
    .wh-panel-body { padding: 1.1rem 1.3rem 1.5rem; overflow-y: auto; flex: 1; }
    .wp-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-bottom: 1.1rem; }
    .wp-summary > div { background: var(--itm-surface-2); border: 1px solid var(--itm-border); border-radius: 10px; padding: .55rem .65rem; }
    .wp-summary .k { font-size: .66rem; font-weight: 700; color: var(--itm-muted); text-transform: uppercase; letter-spacing: .05em; }
    .wp-summary .v { font-size: 1.1rem; font-weight: 800; color: var(--itm-ink); }
    .wp-section { font-size: .72rem; font-weight: 800; color: var(--itm-muted); text-transform: uppercase; letter-spacing: .08em; margin: .2rem 0 .6rem; }
    /* tier: digambar sebagai rak bertingkat (tier atas di atas) */
    .wp-rackviz { border-left: 4px solid var(--itm-charcoal); border-right: 4px solid var(--itm-charcoal); border-radius: 4px; padding: 0 .5rem; background: var(--itm-surface-2); }
    .wp-tier { border-bottom: 4px solid var(--itm-charcoal); padding: .6rem .2rem .55rem; animation: vizRise .35s ease both; }
    .wp-tier:nth-child(2) { animation-delay: .05s; } .wp-tier:nth-child(3) { animation-delay: .1s; } .wp-tier:nth-child(4) { animation-delay: .15s; } .wp-tier:nth-child(5) { animation-delay: .2s; }
    .wp-tier-head { display: flex; justify-content: space-between; align-items: center; font-size: .8rem; font-weight: 700; color: var(--itm-ink); }
    .wp-tier-head .q { font-size: .74rem; padding: .15rem .55rem; border-radius: 999px; background: var(--itm-secondary-bg); color: var(--itm-ink-soft); }
    .wp-tier.filled .wp-tier-head .q { background: var(--itm-brand); color: #fff; }
    .wp-boxes { display: flex; gap: 3px; margin: .45rem 0 .35rem; min-height: 16px; flex-wrap: wrap; }
    .wp-boxes i { width: 16px; height: 14px; border-radius: 3px; background: linear-gradient(180deg, #c98b4b, #a86d34); box-shadow: inset 0 -2px 0 rgba(0,0,0,.18); animation: vizPop .3s ease both; }
    .wp-boxes .more { font-size: .7rem; font-weight: 700; color: var(--itm-muted); align-self: center; margin-left: .2rem; }
    .wp-empty { font-size: .75rem; color: var(--itm-muted); font-style: italic; }
    .wp-hbl { display: flex; flex-wrap: wrap; gap: .3rem; }
    .wp-hbl span { font-size: .72rem; font-weight: 600; padding: .2rem .5rem; border-radius: 6px; background: var(--itm-surface); border: 1px solid var(--itm-border); color: var(--itm-ink-soft); cursor: copy; }
    .wp-hbl span:hover { border-color: var(--itm-brand-200); color: var(--itm-brand); }
    .wp-hbl span.match { background: #fff3c4; border-color: #e0a800; color: #5e4500; }

    /* ---------- modal yard ---------- */
    .yard-modal-hero { display: flex; align-items: center; gap: 1.1rem; margin-bottom: 1rem; }
    .yard-ring { --p: 0; --c: var(--yard-low); width: 92px; height: 92px; border-radius: 50%; flex: none; display: grid; place-items: center;
        background: conic-gradient(var(--c) calc(var(--p) * 1%), var(--itm-border) 0); transition: --p 1s; }
    .yard-ring div { width: 72px; height: 72px; border-radius: 50%; background: var(--itm-surface); display: grid; place-items: center; font-weight: 800; font-size: 1.05rem; color: var(--itm-ink); }
    .yard-modal-hero .ym-name { font-size: 1.35rem; font-weight: 800; color: var(--itm-ink); }
    .yard-modal-hero .ym-status { display: inline-block; margin-top: .3rem; font-size: .74rem; font-weight: 700; padding: .2rem .6rem; border-radius: 999px; }
    .ym-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: .6rem; }
    .ym-grid .form-group { margin: 0 !important; background: var(--itm-surface-2); border: 1px solid var(--itm-border); border-radius: 10px; padding: .55rem .7rem; }
    .ym-grid label { font-size: .68rem !important; text-transform: uppercase; letter-spacing: .05em; color: var(--itm-muted) !important; margin: 0 !important; }
    .ym-grid input { all: unset; display: block; width: 100%; font-size: 1.15rem; font-weight: 800; color: var(--itm-ink); }

    /* ---------- animasi ---------- */
    @keyframes vizPop   { from { opacity: 0; transform: scale(.85); } to { opacity: 1; transform: none; } }
    @keyframes vizRise  { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    @keyframes vizFill  { from { transform: scaleY(0); } to { transform: scaleY(1); } }
    @keyframes vizGrow  { to { width: var(--w); } }
    @keyframes vizAlert { 0%, 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--yard-full) 45%, transparent); } 50% { box-shadow: 0 0 0 6px color-mix(in srgb, var(--yard-full) 0%, transparent); } }
    @keyframes vizHit   { 0%, 100% { box-shadow: 0 0 0 3px #e0a800; } 50% { box-shadow: 0 0 0 6px rgba(224,168,0,.35); } }
    @keyframes whDashH  { from { background-position: -18px 50%; } to { background-position: 0 50%; } }
    @keyframes whDashV  { from { background-position: 50% -18px; } to { background-position: 50% 0; } }
    @keyframes whDoorL  { 0%, 15%, 85%, 100% { transform: scaleX(1); } 35%, 65% { transform: scaleX(.12); } }
    @keyframes whDoorR  { 0%, 15%, 85%, 100% { transform: scaleX(1); } 35%, 65% { transform: scaleX(.12); } }
    @keyframes whChevron { 0% { opacity: 0; transform: translateY(6px) rotate(45deg); } 50% { opacity: 1; } 100% { opacity: 0; transform: translateY(-4px) rotate(45deg); } }
    @keyframes whGlow   { 0%, 100% { opacity: .4; } 50% { opacity: 1; } }
    @keyframes whDrive  { from { transform: translateX(0); } to { transform: translateX(var(--dist, 0px)); } }
    @keyframes whDriveV { from { transform: translateY(0); } to { transform: translateY(var(--dist, 0px)); } }
    @keyframes vizPulseDot { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
    @media (prefers-reduced-motion: reduce) { .yard-block, .wh-rack, .viz-stat, .wp-tier, .yard-block::before, .wh-cell.road, .wh-door *, .wh-door::after, .wh-truck { animation: none !important; } }
    @media (max-width: 767.98px) { .viz-stats { grid-template-columns: repeat(2, 1fr); } .wh-search { min-width: 100%; } }
</style>
@endsection

@section('content')

<section>
    <div class="row mt-0 d-flex align-items-stretch">
        <div class="col-sm-4">
            <div class="card h-100 justify-content-center align-items-center mt-0">
                <div class="card-header text-center w-100">
                    <p><strong>Inti Mandiri || Depo Information System</strong></p>
                </div>
                <div class="card-body text-center">
                    <img src="{{ asset('logo/IntiMandiri.png') }}" style="width: 80%; max-width: 100%; height: auto;" alt="Logo">
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card h-100 mt-0">
                <div class="card-header text-center">
                    <p><strong>Daily Recap</strong></p>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-2">{{$now}}</p>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>Tonase</th>
                                    <th>Volume</th>
                                    <th>Masuk</th>
                                    <th>Keluar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th>Container</th>
                                    <td>-</td>
                                    <td>-</td>
                                    <td>{{$masukCont}}</td>
                                    <td>{{$keluarCont}}</td>
                                </tr>
                                <tr>
                                    <th>Manifest</th>
                                    <td>{{$tonase}}</td>
                                    <td>{{$volume}}</td>
                                    <td>{{$masukManifest}}</td>
                                    <td>{{$keluarManifest}}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <a href="/lcl/report/daily" class="d-inline-block mt-2 fw-bold">Lihat selengkapnya <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card h-100 mt-0">
                <div class="card-header text-center">
                    <p><strong>Kapasitas Gudang</strong></p>
                </div>
                <div class="card-body">
                    <canvas id="myDonutChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     YARD CONDITION
     ============================================================ --}}
<section class="mt-4">
    <div class="card">
        <div class="card-body">
            <div class="viz-head">
                <div>
                    <h4><span class="viz-ico"><i class="bi bi-grid-3x3-gap-fill"></i></span> Yard Condition</h4>
                    <div class="viz-sub">Klik blok untuk melihat kapasitas slot, row, dan tier.</div>
                </div>
                <span class="viz-live">Live · refresh tiap 5 menit</span>
            </div>

            <div class="viz-stats">
                <div class="viz-stat"><div class="k">Total Blok</div><div class="v">{{ $yardTotal }}</div></div>
                <div class="viz-stat">
                    <div class="k">Rata-rata Terisi</div><div class="v">{{ $yardAvg }}<small>%</small></div>
                    <div class="bar"><span style="--w: {{ min(100, $yardAvg) }}%"></span></div>
                </div>
                <div class="viz-stat"><div class="k">Hampir Penuh (≥90%)</div><div class="v" style="color: var(--yard-full)">{{ $yardFull }}</div></div>
                <div class="viz-stat"><div class="k">Blok Kosong</div><div class="v" style="color: var(--yard-low)">{{ $yardEmpty }}</div></div>
            </div>

            <div class="viz-toolbar">
                <div class="viz-legend" id="yardLegend">
                    <button type="button" data-lvl="empty"><i class="sw" style="background: var(--yard-empty)"></i> Kosong</button>
                    <button type="button" data-lvl="low"><i class="sw" style="background: var(--yard-low)"></i> &lt; 50%</button>
                    <button type="button" data-lvl="mid"><i class="sw" style="background: var(--yard-mid)"></i> 50–74%</button>
                    <button type="button" data-lvl="high"><i class="sw" style="background: var(--yard-high)"></i> 75–89%</button>
                    <button type="button" data-lvl="full"><i class="sw" style="background: var(--yard-full)"></i> ≥ 90%</button>
                </div>
                <small class="text-muted"><i class="bi bi-hand-index"></i> Klik legenda untuk menyaring</small>
            </div>

            <div class="viz-scroll">
                <div class="yard-grid">
                    @foreach($yard as $i => $item)
                        @if($item->yard_block)
                            @php
                                $p = max(0, min(100, (float) $item->percentage_filled));
                                $lvl = $p <= 0 ? 'empty' : ($p < 50 ? 'low' : ($p < 75 ? 'mid' : ($p < 90 ? 'high' : 'full')));
                            @endphp
                            <div class="yard-cell yard-block formEdit lvl-{{ $lvl }}" tabindex="0" role="button"
                                 data-id="{{ $item->id }}" data-lvl="{{ $lvl }}" data-pct="{{ $p }}" data-name="{{ $item->yard_block }}"
                                 style="--p: {{ $p }}; --c: var(--yard-{{ $lvl }}); --i: {{ $loop->index }};">
                                <span class="yb-name">{{ $item->yard_block }}</span>
                                <span class="yb-pct">{{ rtrim(rtrim(number_format($p, 1, '.', ''), '0'), '.') }}%</span>
                                <span class="yb-bar"><i></i></span>
                            </div>
                        @else
                            <div class="yard-cell void"></div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     LAYOUT GUDANG
     ============================================================ --}}
<section>
    <div class="card wh-card" id="whCard">
        <div class="card-body">
            <div class="viz-head">
                <div>
                    <h4><span class="viz-ico"><i class="bi bi-box-seam-fill"></i></span> Layout Gudang</h4>
                    <div class="viz-sub">Arahkan kursor untuk ringkasan, klik rak untuk melihat isi per tier dan daftar HBL.</div>
                </div>
                <div class="wh-tools">
                <button type="button" class="btn btn-light-primary btn-sm" id="whFitBtn" title="Pas satu layar / ukuran normal"><i class="bi bi-arrows-angle-contract"></i> <span>Pas 1 layar</span></button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="whFullBtn" title="Layar penuh"><i class="bi bi-fullscreen"></i> <span>Layar penuh</span></button>
                <div class="wh-search">
                    <i class="bi bi-search"></i>
                    <input type="text" class="form-control" id="whSearch" placeholder="Cari No HBL atau nama rak…" autocomplete="off">
                    <span class="wh-hit" id="whHit"></span>
                </div>
                </div>
            </div>

            <div class="wh-kpis">
                <span><b>{{ $rackTotal }}</b> rak</span>
                <span class="ok"><b>{{ $rackFilled }}</b> terisi</span>
                <span><b>{{ $rackTotal - $rackFilled }}</b> kosong</span>
                <span><b>{{ number_format($rackBarang, 0, ',', '.') }}</b> qty barang</span>
                <span class="wh-kpi-bar" title="Rak terisi {{ $rackPercent }}%"><i style="--w: {{ $rackPercent }}%"></i><em>{{ $rackPercent }}%</em></span>
            </div>

            <div class="viz-toolbar">
                <div class="viz-legend" id="whLegend">
                    <button type="button" data-cat="regular"><i class="sw" style="background: var(--itm-border-strong)"></i> Reguler</button>
                    <button type="button" data-cat="danger"><i class="sw" style="background: #d02f3c"></i> Barang Berbahaya (Q)</button>
                    <button type="button" data-cat="behandle"><i class="sw" style="background: #2f9e5f"></i> Behandle (I, H)</button>
                    <button type="button" data-cat="longstay"><i class="sw" style="background: #e0a800"></i> Long Stay (G)</button>
                </div>
                <div class="d-flex align-items-center gap-2" style="font-size: .76rem; color: var(--itm-muted); font-weight: 600;">
                    Kosong
                    <span style="display:inline-block;width:90px;height:8px;border-radius:99px;background:linear-gradient(90deg,var(--itm-surface),var(--itm-brand));border:1px solid var(--itm-border)"></span>
                    Penuh
                </div>
            </div>

            <div class="wh-site">
              <div class="wh-building" id="whBuilding">
                {{-- pintu diposisikan otomatis oleh JS (lihat WH_DOORS di bawah) --}}
                <div class="wh-door back" id="doorBack" hidden>
                    <span class="wd-label"><i class="bi bi-arrow-up"></i> Pintu Belakang</span>
                    <span class="wd-leaf l"></span><span class="wd-leaf r"></span>
                </div>
                <div class="wh-door front" id="doorFront" hidden>
                    <span class="wd-leaf l"></span><span class="wd-leaf r"></span>
                    <span class="wd-label"><i class="bi bi-arrow-down-up"></i> Pintu Depan</span>
                    <span class="wd-flow"><i></i><i></i><i></i></span>
                </div>
                <div class="wh-grid" id="whGrid">
                    @foreach($gudang as $item)
                        @if($item->name === null || $item->name === '')
                            <div class="wh-cell aisle" data-idx="{{ $loop->index }}"></div>
                        @else
                            @php
                                $r = $rackData[$item->id];
                                $t = $r['total'] > 0 ? round(min(1, $r['total'] / $rackMax), 3) : 0;
                            @endphp
                            <div class="wh-cell wh-rack {{ $r['total'] > 0 ? 'filled' : '' }} {{ $t > .6 ? 'heavy' : '' }}" tabindex="0" role="button"
                                 data-id="{{ $item->id }}" data-cat="{{ $r['cat'] }}" data-idx="{{ $loop->index }}" data-name="{{ $item->name }}"
                                 style="--t: {{ $t }}; --i: {{ $loop->index }};">
                                <span class="wr-cat"></span>
                                <span class="wr-name">{{ $item->name }}</span>
                                <span class="wr-qty">{{ $r['total'] > 0 ? number_format($r['total'], 0, ',', '.') : '–' }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
                <div class="wh-truck" id="whTruck" hidden><i class="bi bi-truck-front-fill"></i></div>
              </div>
            </div>
        </div>
    </div>
</section>

{{-- Panel detail rak --}}
<aside class="wh-panel" id="whPanel" aria-hidden="true">
    <div class="wh-panel-head">
        <div class="d-flex gap-3 align-items-center">
            <div class="wp-rack" id="wpRack">-</div>
            <div>
                <div class="wp-title" id="wpTitle">Rak</div>
                <div class="wp-meta" id="wpMeta"></div>
            </div>
        </div>
        <button type="button" class="wh-panel-close" id="wpClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="wh-panel-body">
        <div class="wp-summary">
            <div><div class="k">Total Qty</div><div class="v" id="wpQty">0</div></div>
            <div><div class="k">Tier Terisi</div><div class="v" id="wpTier">0/0</div></div>
            <div><div class="k">Jumlah HBL</div><div class="v" id="wpHbl">0</div></div>
        </div>
        <div class="wp-section">Susunan Tier (atas → bawah)</div>
        <div class="wp-rackviz" id="wpTiers"></div>
        <p class="text-muted mt-3 mb-0" style="font-size: .74rem"><i class="bi bi-clipboard"></i> Klik No HBL untuk menyalin.</p>
    </div>
</aside>
<div class="wh-panel-backdrop" id="whBackdrop"></div>
<div class="viz-tip" id="vizTip"></div>

{{-- Modal detail yard (ID input tetap sama dengan versi lama) --}}
<div class="modal fade" id="editCust" tabindex="-1" role="dialog" aria-labelledby="yardModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="yardModalTitle">Detail Blok Yard</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="yard-modal-hero">
                    <div class="yard-ring" id="ymRing"><div id="ymRingText">0%</div></div>
                    <div>
                        <div class="text-muted" style="font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em">Yard Block</div>
                        <div class="ym-name" id="ymName">-</div>
                        <span class="ym-status" id="ymStatus">-</span>
                    </div>
                </div>
                <div class="ym-grid">
                    <div class="form-group d-none">
                        <label for="yard_block_edit">Yard Block</label>
                        <input readonly type="text" name="yard_block" id="yard_block_edit">
                        <input readonly type="hidden" name="id" id="id_edit">
                    </div>
                    <div class="form-group">
                        <label>Kapasitas (slot × row × tier)</label>
                        <input readonly type="text" id="capacity_edit" value="-">
                    </div>
                    <div class="form-group">
                        <label for="max_slot_edit">Max Slot</label>
                        <input readonly type="text" name="max_slot" id="max_slot_edit">
                    </div>
                    <div class="form-group">
                        <label for="max_row_edit">Max Row</label>
                        <input readonly type="text" name="max_row" id="max_row_edit">
                    </div>
                    <div class="form-group">
                        <label for="max_tier_edit">Max Tier</label>
                        <input readonly type="text" name="max_tier" id="max_tier_edit">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Tutup</button>
                <a href="" class="btn btn-primary detilYard" id="detilYardLink"><i class="bi bi-diagram-3"></i> Lihat Detail Slot</a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('custom_js')
<script>
    /* ================= YARD ================= */
    (function () {
        var lvlLabel = { empty: ['Kosong', 'var(--itm-secondary-bg)', 'var(--itm-ink-soft)'], low: ['Longgar', 'var(--itm-success-bg)', 'var(--itm-success)'], mid: ['Sedang', 'var(--itm-warning-bg)', 'var(--itm-warning)'], high: ['Padat', '#ffe2c2', '#7e3d00'], full: ['Hampir Penuh', 'var(--itm-danger-bg)', 'var(--itm-danger)'] };
        var lastBlock = null;

        // filter legenda
        var activeLvl = {};
        $('#yardLegend').on('click', 'button', function () {
            var lvl = $(this).data('lvl');
            activeLvl[lvl] = !activeLvl[lvl];
            $(this).toggleClass('off', false);
            var anyOn = Object.keys(activeLvl).some(function (k) { return activeLvl[k]; });
            $('#yardLegend button').each(function () { $(this).toggleClass('off', anyOn && !activeLvl[$(this).data('lvl')]); });
            $('.yard-block').each(function () { $(this).toggleClass('dim', anyOn && !activeLvl[$(this).data('lvl')]); });
        });

        // klik / enter pada blok → ambil detail (endpoint lama)
        $(document).on('click keydown', '.formEdit', function (e) {
            if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            lastBlock = this;
            var id = $(this).data('id');
            $.ajax({
                type: 'GET',
                url: '/master/yard-detail-' + id,
                cache: false,
                data: { id: id },
                dataType: 'json',
                success: function (response) {
                    var d = response.data || {};
                    var pct = parseFloat($(lastBlock).data('pct')) || 0;
                    var lvl = $(lastBlock).data('lvl');
                    var cap = (parseInt(d.max_slot) || 0) * (parseInt(d.max_row) || 0) * (parseInt(d.max_tier) || 0);
                    $('#yard_block_edit').val(d.yard_block);
                    $('#id_edit').val(d.id);
                    $('#max_slot_edit').val(d.max_slot);
                    $('#max_row_edit').val(d.max_row);
                    $('#max_tier_edit').val(d.max_tier);
                    $('#capacity_edit').val(cap ? cap.toLocaleString('id-ID') + ' box' : '-');
                    $('#detilYardLink').attr('href', response.route);
                    $('#ymName').text(d.yard_block || $(lastBlock).data('name'));
                    $('#ymRingText').text((Math.round(pct * 10) / 10) + '%');
                    var lb = lvlLabel[lvl] || lvlLabel.low;
                    $('#ymStatus').text(lb[0]).css({ background: lb[1], color: lb[2] });
                    var ring = document.getElementById('ymRing');
                    ring.style.setProperty('--c', 'var(--yard-' + lvl + ')');
                    ring.style.setProperty('--p', 0);
                    $('#editCust').modal('show');
                    // animasi ring
                    var start = null;
                    requestAnimationFrame(function step(ts) {
                        if (!start) start = ts;
                        var k = Math.min(1, (ts - start) / 700);
                        ring.style.setProperty('--p', (pct * (1 - Math.pow(1 - k, 3))).toFixed(1));
                        if (k < 1) requestAnimationFrame(step);
                    });
                },
                error: function (data) { console.log('error:', data); }
            });
        });
    })();

    /* ================= DENAH GUDANG: jalan, pintu, truk =================
       Semua dihitung otomatis dari posisi rak:
       - baris/kolom kosong di pinggir denah dibuang (tanpa spasi sisa)
       - celah sempit di antara barisan rak = JALAN
       - semua ruas jalan + kedua pintu disambung otomatis lewat rute terpendek
         yang paling lurus (sedikit belokan)
       Ubah WH_DOORS kalau posisi pintu berubah:
       - near : huruf awal nama rak acuan
       - wall : 'top' / 'bottom'
       - place: 'left-of' (tepat di kiri rak acuan) atau 'center' (di tengah kelompok rak acuan)
       - cells: lebar pintu dalam jumlah kolom */
    var WH_COLS = 22;
    var WH_DOORS = {
        doorFront: { near: ['G'],      wall: 'bottom', place: 'left-of', cells: 2 },
        doorBack:  { near: ['Q', 'R'], wall: 'top',    place: 'center',  cells: 2 }
    };

    (function () {
        var grid = document.getElementById('whGrid');
        var building = document.getElementById('whBuilding');
        if (!grid || !building) return;
        var all = Array.prototype.slice.call(grid.children).filter(function (c) { return c.classList.contains('wh-cell'); });
        var R0 = Math.ceil(all.length / WH_COLS);
        var isRackEl = function (e) { return !!(e && e.classList.contains('wh-rack')); };

        // 0) buang baris/kolom kosong di pinggir (bounding box rak)
        var minR = R0, maxR = -1, minC = WH_COLS, maxC = -1;
        all.forEach(function (e, i) {
            if (!isRackEl(e)) return;
            var r = Math.floor(i / WH_COLS), c = i % WH_COLS;
            minR = Math.min(minR, r); maxR = Math.max(maxR, r); minC = Math.min(minC, c); maxC = Math.max(maxC, c);
        });
        if (maxR < 0) return;
        var rows = maxR - minR + 1, cols = maxC - minC + 1;
        var M = [];                                   // matriks logis [r][c] → elemen
        all.forEach(function (e, i) {
            var r = Math.floor(i / WH_COLS) - minR, c = i % WH_COLS - minC;
            if (r < 0 || c < 0 || r >= rows || c >= cols) { e.style.display = 'none'; return; }
            (M[r] = M[r] || [])[c] = e;
        });
        grid.style.gridTemplateColumns = 'repeat(' + cols + ', minmax(0, 1fr))';
        building.style.setProperty('--wh-cols', cols);
        var at = function (r, c) { return (r < 0 || c < 0 || r >= rows || c >= cols) ? null : (M[r] && M[r][c]) || null; };
        var isRack = function (r, c) { return isRackEl(at(r, c)); };
        var isFree = function (r, c) { var e = at(r, c); return !!(e && e.classList.contains('aisle')); };
        var key = function (r, c) { return r * cols + c; };
        var free = function (r, c) { return isFree(r, c); };

        // 1) jalan dasar: celah sempit yang diapit rak di kedua sisi
        var road = {}, rdir = {};
        for (var r = 0; r < rows; r++) for (var c = 0; c < cols; c++) {
            if (!isFree(r, c)) continue;
            var x, hRun = 1, vRun = 1, L = false, Rr = false, U = false, D = false;
            for (x = c - 1; isFree(r, x); x--) hRun++; for (x = c + 1; isFree(r, x); x++) hRun++;
            for (x = r - 1; isFree(x, c); x--) vRun++; for (x = r + 1; isFree(x, c); x++) vRun++;
            for (x = c - 1; x >= 0; x--) if (isRack(r, x)) { L = true; break; }
            for (x = c + 1; x < cols; x++) if (isRack(r, x)) { Rr = true; break; }
            for (x = r - 1; x >= 0; x--) if (isRack(x, c)) { U = true; break; }
            for (x = r + 1; x < rows; x++) if (isRack(x, c)) { D = true; break; }
            if (hRun <= 2 && vRun >= 2 && L && Rr) { road[key(r, c)] = true; rdir[key(r, c)] = 'v'; }
            else if (vRun <= 2 && hRun >= 2 && U && D) { road[key(r, c)] = true; rdir[key(r, c)] = 'h'; }
        }

        // 1b) ujung jalan buntu diperpanjang lurus: per ruas maks 3 sel, boleh menembus
        //     jalan yang dipotong lalu lanjut lagi (membentuk jalur utama yang lurus)
        var N4 = [[-1,0],[1,0],[0,-1],[0,1]];
        var isRoad = function (r, c) { return r >= 0 && c >= 0 && r < rows && c < cols && !!road[key(r, c)]; };
        for (var pass = 0; pass < 4; pass++) {
            var changed = false;
            Object.keys(road).forEach(function (k) {
                k = +k; var r = Math.floor(k / cols), c = k % cols;
                var nb = N4.filter(function (d) { return isRoad(r + d[0], c + d[1]); });
                if (nb.length !== 1) return;
                var dr = -nb[0][0], dc = -nb[0][1], rr = r + dr, cc = c + dc, segs = [];
                while (true) {
                    var cur = [];
                    while (cur.length < 3 && isFree(rr, cc) && !isRoad(rr, cc)) { cur.push(key(rr, cc)); rr += dr; cc += dc; }
                    if (cur.length && isRoad(rr, cc)) {                     // bertemu jalan → simpan, tembus, lanjut
                        segs.push(cur);
                        while (isRoad(rr, cc)) { rr += dr; cc += dc; }
                        continue;
                    }
                    if (cur.length && !segs.length && !isFree(rr, cc)) segs.push(cur);   // ruas pertama mentok rak/dinding
                    break;
                }
                segs.forEach(function (sg) { sg.forEach(function (pk) { road[pk] = true; rdir[pk] = dr ? 'v' : 'h'; }); });
                if (segs.length) changed = true;
            });
            if (!changed) break;
        }

        // 2) pintu (dalam koordinat kolom) + sel masuknya
        var doors = {};
        Object.keys(WH_DOORS).forEach(function (id) {
            var cfg = WH_DOORS[id], refs = [];
            for (var r = 0; r < rows; r++) for (var c = 0; c < cols; c++) {
                var n = ((at(r, c) || {}).dataset || {}).name;
                n = (n || '').trim().toUpperCase();
                if (n && isRack(r, c) && cfg.near.indexOf(n.charAt(0)) > -1) refs.push({ r: r, c: c });
            }
            if (!refs.length) return;
            var w = cfg.cells || 2, c0;
            if (cfg.place === 'left-of') {
                var edgeRow = cfg.wall === 'bottom' ? Math.max.apply(null, refs.map(function (p) { return p.r; })) : Math.min.apply(null, refs.map(function (p) { return p.r; }));
                var near = refs.filter(function (p) { return p.r === edgeRow; });
                c0 = Math.min.apply(null, near.map(function (p) { return p.c; })) - w;
            } else {
                var lo = Math.min.apply(null, refs.map(function (p) { return p.c; })), hi = Math.max.apply(null, refs.map(function (p) { return p.c; }));
                c0 = Math.round((lo + hi + 1) / 2 - w / 2);
            }
            c0 = Math.max(0, Math.min(cols - w, c0));
            var wr = cfg.wall === 'bottom' ? rows - 1 : 0;
            var entry = [];
            for (var k = 0; k < w; k++) if (isFree(wr, c0 + k)) entry.push({ r: wr, c: c0 + k });
            doors[id] = { c0: c0, w: w, wall: cfg.wall, entry: entry, branch: cfg.wall === 'top' };
        });

        // 3) sambungkan semua ruas jalan & pintu (Prim + Dijkstra dengan biaya belok)
        var DIRS = [[1,0],[-1,0],[0,1],[0,-1],[1,1],[1,-1],[-1,1],[-1,-1]];
        function shortest(sources, isTarget, canUse) {
            var dist = {}, prev = {}, heap = [];
            sources.forEach(function (k) { for (var d = 0; d < 4; d++) { dist[k * 8 + d] = 0; heap.push([0, k * 8 + d]); } });
            var srcSet = {}; sources.forEach(function (k) { srcSet[k] = true; });
            while (heap.length) {
                var bi = 0; for (var h = 1; h < heap.length; h++) if (heap[h][0] < heap[bi][0]) bi = h;
                var cur = heap[bi]; heap[bi] = heap[heap.length - 1]; heap.pop();
                var st = cur[1], cost = cur[0];
                if (cost > dist[st]) continue;
                var k = Math.floor(st / 8), dir = st % 8;
                if (!srcSet[k] && isTarget(k)) {
                    var out = [], s2 = st;
                    while (s2 !== undefined) { out.push({ k: Math.floor(s2 / 8), d: s2 % 8 }); s2 = prev[s2]; }
                    return out.reverse();
                }
                var rr = Math.floor(k / cols), cc = k % cols;
                for (var d2 = 0; d2 < 8; d2++) {
                    var nr = rr + DIRS[d2][0], nc = cc + DIRS[d2][1];
                    if (!free(nr, nc)) continue;
                    if (canUse && !canUse(key(nr, nc))) continue;
                    var diag = d2 >= 4;
                    // diagonal hanya untuk lewat sudut sempit (kedua sisi tertutup)
                    if (diag && (free(rr + DIRS[d2][0], cc) || free(rr, cc + DIRS[d2][1]))) continue;
                    var nk = key(nr, nc);
                    var step = (road[nk] ? 0.6 : 1) * (diag ? 1.5 : 1) + ((d2 !== dir && !srcSet[k]) ? 0.7 : 0);
                    var ns = nk * 8 + d2, nd = cost + step;
                    if (dist[ns] === undefined || nd < dist[ns]) { dist[ns] = nd; prev[ns] = st; heap.push([nd, ns]); }
                }
            }
            return null;
        }
        function paint(path) {
            path.forEach(function (p, i) {
                if (road[p.k]) return;
                road[p.k] = true;
                var d = p.d < 4 ? p.d : (path[i + 1] ? path[i + 1].d : p.d);
                rdir[p.k] = (d === 0 || d === 1) ? 'v' : 'h';
            });
        }
        (function connect() {
            var comp = {}, groups = [];
            Object.keys(road).forEach(function (k0) {
                k0 = +k0; if (comp[k0] !== undefined) return;
                var stack = [k0], list = []; comp[k0] = groups.length;
                while (stack.length) {
                    var k = stack.pop(); list.push(k);
                    var rr = Math.floor(k / cols), cc = k % cols;
                    N4.forEach(function (d) {
                        var nr = rr + d[0], nc = cc + d[1];
                        if (!isRoad(nr, nc)) return;
                        var nk = key(nr, nc);
                        if (comp[nk] === undefined) { comp[nk] = groups.length; stack.push(nk); }
                    });
                }
                groups.push(list);
            });
            Object.keys(doors).forEach(function (id) {
                var ks = doors[id].entry.map(function (p) { return key(p.r, p.c); });
                if (ks.length) groups.push(ks);
            });
            if (groups.length < 2) return;
            groups.sort(function (a, b) { return b.length - a.length; });
            var inNet = {}; groups[0].forEach(function (k) { inNet[k] = true; });
            var pending = groups.slice(1), guard = 0;
            while (pending.length && guard++ < 200) {
                var target = {}; pending.forEach(function (g, gi) { g.forEach(function (k) { target[k] = gi; }); });
                var path = shortest(Object.keys(inNet).map(Number), function (k) { return target[k] !== undefined && !inNet[k]; });
                if (!path) break;
                paint(path); path.forEach(function (p) { inNet[p.k] = true; });
                var gi2 = target[path[path.length - 1].k];
                pending[gi2].forEach(function (k) { inNet[k] = true; road[k] = true; if (!rdir[k]) rdir[k] = 'v'; });
                pending.splice(gi2, 1);
            }
        })();
        // pintu belakang: cabang ke kiri & kanan (bentuk T) kalau ada jalan di kedua sisi
        Object.keys(doors).forEach(function (id) {
            var d = doors[id]; if (!d.branch || !d.entry.length) return;
            var src = d.entry.map(function (p) { return key(p.r, p.c); });
            var onLeft  = function (k) { return road[k] && (k % cols) < d.c0 - 1 && Math.floor(k / cols) > 0; };
            var onRight = function (k) { return road[k] && (k % cols) > d.c0 + d.w && Math.floor(k / cols) > 0; };
            var pl = shortest(src, onLeft,  function (k) { return (k % cols) < d.c0 + d.w; });
            var pr = shortest(src, onRight, function (k) { return (k % cols) >= d.c0; });
            if (pl) paint(pl);
            if (pr) paint(pr);
        });

        // 4) beri kelas tampilan
        for (var r2 = 0; r2 < rows; r2++) for (var c2 = 0; c2 < cols; c2++) {
            var e = at(r2, c2); if (!e || !e.classList.contains('aisle')) continue;
            e.classList.remove('road', 'road-h', 'road-v', 'road-x', 'flow', 'open', 'spot');
            if (!road[key(r2, c2)]) { e.classList.add('spot'); continue; }
            var k2 = key(r2, c2), own = rdir[k2] || 'v';
            var hN = [c2 - 1, c2 + 1].some(function (cc) { return isRoad(r2, cc) && rdir[key(r2, cc)] === 'h'; });
            var vN = [r2 - 1, r2 + 1].some(function (rr) { return isRoad(rr, c2) && rdir[key(rr, c2)] === 'v'; });
            var t = (own === 'h' ? vN : hN) ? 'x' : own;
            if (t === 'h') e.classList.add('road', 'road-h', 'flow');
            else if (t === 'v') e.classList.add('road', 'road-v', 'flow');
            else e.classList.add('road', 'road-x');
        }

        // ruas jalan lurus (untuk label & truk)
        function runs() {
            var out = [], r, c, cur;
            for (c = 0; c < cols; c++) {
                cur = [];
                for (r = 0; r <= rows; r++) {
                    var e = at(r, c);
                    if (e && (e.classList.contains('road-v') || (e.classList.contains('road-x') && cur.length))) cur.push(e);
                    else { if (cur.length) out.push({ dir: 'v', list: cur }); cur = []; }
                }
            }
            for (r = 0; r < rows; r++) {
                cur = [];
                for (c = 0; c <= cols; c++) {
                    var e2 = at(r, c);
                    if (e2 && (e2.classList.contains('road-h') || (e2.classList.contains('road-x') && cur.length))) cur.push(e2);
                    else { if (cur.length) out.push({ dir: 'h', list: cur }); cur = []; }
                }
            }
            return out;
        }
        var labelLayer = document.createElement('div');
        labelLayer.className = 'wh-labels';
        building.appendChild(labelLayer);

        function rel(el) {
            var b = building.getBoundingClientRect(), r = el.getBoundingClientRect();
            return { left: r.left - b.left - building.clientLeft, right: r.right - b.left - building.clientLeft, top: r.top - b.top - building.clientTop, bottom: r.bottom - b.top - building.clientTop, w: r.width, h: r.height };
        }

        function placeDoors() {
            Object.keys(WH_DOORS).forEach(function (id) {
                var door = document.getElementById(id), d = doors[id];
                if (!door) return;
                if (!d) { door.hidden = true; return; }
                var row = d.wall === 'bottom' ? rows - 1 : 0;
                var a = at(row, d.c0), z = at(row, d.c0 + d.w - 1);
                if (!a || !z) { door.hidden = true; return; }
                var ra = rel(a), rz = rel(z);
                door.style.left = ra.left + 'px';
                door.style.width = Math.max(40, rz.right - ra.left) + 'px';
                door.hidden = false;
            });
        }

        function placeTruck() {
            var truck = document.getElementById('whTruck');
            if (!truck) return;
            var best = runs().filter(function (x) { return x.list.length > 2; }).sort(function (p, q) { return q.list.length - p.list.length; })[0];
            if (!best) { truck.hidden = true; return; }
            var a = rel(best.list[0]), z = rel(best.list[best.list.length - 1]);
            truck.classList.toggle('v', best.dir === 'v');
            truck.style.left = (a.left + a.w / 2) + 'px';
            truck.style.top  = (a.top + a.h / 2) + 'px';
            truck.style.setProperty('--dist', (best.dir === 'h' ? (z.left - a.left) : (z.top - a.top)) + 'px');
            truck.style.setProperty('--dur', Math.max(4, best.list.length * 0.6) + 's');
            truck.innerHTML = best.dir === 'h' ? '<i class="bi bi-truck"></i>' : '<i class="bi bi-truck-front-fill"></i>';
            truck.hidden = false;
        }

        function placeLabels() {
            labelLayer.innerHTML = '';
            runs().forEach(function (run) {
                if (run.list.length < 4) return;
                var a = rel(run.list[0]), z = rel(run.list[run.list.length - 1]);
                var lb = document.createElement('span');
                lb.className = 'wh-road-label ' + run.dir;
                lb.textContent = 'JALAN';
                lb.style.left = ((a.left + z.right) / 2) + 'px';
                lb.style.top  = ((a.top + z.bottom) / 2) + 'px';
                labelLayer.appendChild(lb);
            });
        }

        // 4) pas satu layar: hitung tinggi baris dari ruang yang tersedia
        var card = document.getElementById('whCard');
        var site = building.parentElement;
        var fitOn = true;
        try { fitOn = localStorage.getItem('whFit') !== '0'; } catch (e) {}
        function fit() {
            var h = 38;
            if (fitOn) {
                var full = document.fullscreenElement === card;
                var topbar = full ? 0 : (document.querySelector('.itm-topbar') ? document.querySelector('.itm-topbar').offsetHeight : 64);
                var cardTop = card.getBoundingClientRect().top, gridTop = grid.getBoundingClientRect().top;
                var above = gridTop - cardTop;                         // judul, chip, legenda, dinding atas
                var below = (site.getBoundingClientRect().bottom - grid.getBoundingClientRect().bottom) + (full ? 16 : 40);
                var avail = window.innerHeight - topbar - above - below - (full ? 16 : 24);
                h = Math.max(18, Math.min(38, Math.floor(avail / rows)));
            }
            grid.style.setProperty('--wh-cell-h', h + 'px');
            grid.classList.toggle('compact', h < 30);
            grid.classList.toggle('tiny', h < 22);
            building.classList.toggle('compact', h < 30);
            var fb = document.getElementById('whFitBtn');
            if (fb) {
                fb.classList.toggle('btn-light-primary', fitOn);
                fb.classList.toggle('btn-outline-secondary', !fitOn);
                fb.querySelector('span').textContent = fitOn ? 'Pas 1 layar' : 'Ukuran normal';
                fb.querySelector('i').className = fitOn ? 'bi bi-arrows-angle-contract' : 'bi bi-arrows-angle-expand';
            }
        }
        $('#whFitBtn').on('click', function () {
            fitOn = !fitOn;
            try { localStorage.setItem('whFit', fitOn ? '1' : '0'); } catch (e) {}
            layout();
        });
        $('#whFullBtn').on('click', function () {
            if (document.fullscreenElement) document.exitFullscreen();
            else if (card.requestFullscreen) card.requestFullscreen();
        });
        document.addEventListener('fullscreenchange', function () {
            var on = document.fullscreenElement === card;
            $('#whFullBtn span').text(on ? 'Keluar' : 'Layar penuh');
            $('#whFullBtn i').attr('class', on ? 'bi bi-fullscreen-exit' : 'bi bi-fullscreen');
            setTimeout(layout, 120);
        });

        function layout() { fit(); setTimeout(function () { placeDoors(); placeTruck(); placeLabels(); }, 280); }
        layout();
        var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(layout, 150); });
        document.querySelectorAll('.burger-btn, .sidebar-hide').forEach(function (b) { b.addEventListener('click', function () { setTimeout(layout, 450); }); });
    })();

    /* ================= GUDANG ================= */
    (function () {
        var racks = @json($rackData);
        var tip = document.getElementById('vizTip');
        var panel = document.getElementById('whPanel');
        var backdrop = document.getElementById('whBackdrop');
        var currentQuery = '';

        function fmt(n) { return Number(n || 0).toLocaleString('id-ID'); }
        function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }

        // tooltip
        $(document).on('mouseenter', '.wh-rack', function () {
            var r = racks[$(this).data('id')]; if (!r) return;
            var hbl = r.tiers.reduce(function (a, t) { return a + t.hbl.length; }, 0);
            tip.innerHTML = 'Rak <b>' + esc(r.name) + '</b> · ' + esc(r.catLabel) + '<br>' +
                (r.total > 0 ? fmt(r.total) + ' qty · ' + hbl + ' HBL · ' + r.tiers.length + ' tier' : 'Kosong · ' + r.tiers.length + ' tier');
            tip.classList.add('show');
        }).on('mousemove', '.wh-rack', function (e) {
            var x = Math.min(e.clientX + 14, window.innerWidth - tip.offsetWidth - 8);
            tip.style.left = x + 'px'; tip.style.top = (e.clientY + 16) + 'px';
        }).on('mouseleave', '.wh-rack', function () { tip.classList.remove('show'); });

        // panel detail
        function openRack(id, el) {
            var r = racks[id]; if (!r) return;
            $('.wh-rack.active').removeClass('active'); $(el).addClass('active');
            var filledTier = r.tiers.filter(function (t) { return t.jumlah > 0; }).length;
            var allHbl = r.tiers.reduce(function (a, t) { return a.concat(t.hbl); }, []);
            var catColor = { danger: '#d02f3c', behandle: '#2f9e5f', longstay: '#c99200', regular: 'var(--itm-brand)' }[r.cat];
            $('#wpRack').text(r.name).css('background', catColor);
            $('#wpTitle').text('Rak ' + r.name);
            $('#wpMeta').text(r.catLabel + ' · ' + r.tiers.length + ' tier');
            $('#wpQty').text(fmt(r.total));
            $('#wpTier').text(filledTier + '/' + r.tiers.length);
            $('#wpHbl').text(allHbl.length);
            var q = currentQuery.toLowerCase();
            var html = r.tiers.length ? '' : '<div class="wp-empty p-3">Belum ada data tier untuk rak ini.</div>';
            r.tiers.forEach(function (t) {
                var boxes = Math.min(14, Math.ceil(t.jumlah > 0 ? Math.max(1, t.jumlah / Math.max(1, r.total) * 14) : 0));
                var bx = ''; for (var i = 0; i < boxes; i++) bx += '<i style="animation-delay:' + (i * 30) + 'ms"></i>';
                html += '<div class="wp-tier ' + (t.jumlah > 0 ? 'filled' : '') + '">' +
                    '<div class="wp-tier-head"><span>Tier ' + esc(t.tier) + '</span><span class="q">' + (t.jumlah > 0 ? fmt(t.jumlah) + ' qty' : 'kosong') + '</span></div>' +
                    '<div class="wp-boxes">' + (bx || '<span class="wp-empty">— rak kosong —</span>') + '</div>' +
                    (t.hbl.length ? '<div class="wp-hbl">' + t.hbl.map(function (h) {
                        var m = q && String(h).toLowerCase().indexOf(q) > -1;
                        return '<span class="' + (m ? 'match' : '') + '" data-hbl="' + esc(h) + '" title="Salin">' + esc(h) + '</span>';
                    }).join('') + '</div>' : '') +
                    '</div>';
            });
            $('#wpTiers').html(html);
            panel.classList.add('open'); backdrop.classList.add('open'); panel.setAttribute('aria-hidden', 'false');
            tip.classList.remove('show');
        }
        function closeRack() {
            panel.classList.remove('open'); backdrop.classList.remove('open'); panel.setAttribute('aria-hidden', 'true');
            $('.wh-rack.active').removeClass('active');
        }
        $(document).on('click keydown', '.wh-rack', function (e) {
            if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault(); openRack($(this).data('id'), this);
        });
        $('#wpClose, #whBackdrop').on('click', closeRack);
        $(document).on('keydown', function (e) { if (e.key === 'Escape') closeRack(); });

        // salin HBL
        $(document).on('click', '.wp-hbl span', function () {
            var h = $(this).data('hbl'), el = this;
            if (navigator.clipboard) navigator.clipboard.writeText(h);
            var old = el.textContent; el.textContent = 'Tersalin ✓';
            setTimeout(function () { el.textContent = old; }, 900);
        });

        // filter kategori
        var activeCat = {};
        $('#whLegend').on('click', 'button', function () {
            var c = $(this).data('cat');
            activeCat[c] = !activeCat[c];
            var anyOn = Object.keys(activeCat).some(function (k) { return activeCat[k]; });
            $('#whLegend button').each(function () { $(this).toggleClass('off', anyOn && !activeCat[$(this).data('cat')]); });
            applyFilters();
        });

        // pencarian HBL / rak
        var t;
        $('#whSearch').on('input', function () {
            clearTimeout(t); var v = this.value.trim();
            t = setTimeout(function () { currentQuery = v; applyFilters(); }, 150);
        });

        function applyFilters() {
            var anyCat = Object.keys(activeCat).some(function (k) { return activeCat[k]; });
            var q = currentQuery.toLowerCase(), hits = 0, first = null;
            $('.wh-rack').each(function () {
                var r = racks[$(this).data('id')]; if (!r) return;
                var catOk = !anyCat || activeCat[r.cat];
                var hit = false;
                if (q) {
                    hit = String(r.name).toLowerCase() === q || String(r.name).toLowerCase().indexOf(q) === 0 ||
                          r.tiers.some(function (tr) { return tr.hbl.some(function (h) { return String(h).toLowerCase().indexOf(q) > -1; }); });
                }
                $(this).toggleClass('hit', !!(q && hit && catOk));
                $(this).toggleClass('dim', !catOk || (q && !hit));
                if (q && hit && catOk) { hits++; if (!first) first = this; }
            });
            $('#whHit').text(q ? (hits ? hits + ' rak' : 'tidak ada') : '');
            if (first) first.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }
    })();
</script>

<script>
    var ctx = document.getElementById('myDonutChart').getContext('2d');
    var donutChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Terisi', 'Tidak Terisi'],
            datasets: [{
                label: 'Kapasitas',
                data: [{{ $persentaseTerisi }}, {{ $persentaseTidakTerisi }}],
                backgroundColor: ['#94101d', '#e4dedb'],
                borderWidth: 0,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            cutout: '68%',
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function (tooltipItem) { return tooltipItem.label + ': ' + tooltipItem.raw + '%'; }
                    }
                },
                datalabels: {
                    color: '#fff',
                    font: { weight: 'bold', size: 16 },
                    formatter: function (value, context) {
                        return context.dataIndex === 0 ? context.chart.data.datasets[0].data[0] + '%' : null;
                    },
                    anchor: 'center',
                    align: 'center'
                }
            }
        }
    });
</script>
@endsection
