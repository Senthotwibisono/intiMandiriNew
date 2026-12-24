@extends('partial.main')

@section('custom_styles')
<style>
    #mc .mc-top { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; margin-bottom: 1rem; }
    #mc .mc-live { display: inline-flex; align-items: center; gap: .5rem; font-size: .8rem; color: var(--itm-ink-soft); }
    #mc .mc-live i.dot { width: 8px; height: 8px; border-radius: 50%; background: var(--itm-success); }
    #mc .mc-live.off i.dot { background: var(--itm-muted); }
    #mc .mc-live.err i.dot { background: var(--itm-danger); }

    /* kartu proses */
    #mc .mc-proses { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: .85rem; margin-bottom: 1.1rem; }
    #mc .mc-kartu { text-align: left; background: var(--itm-surface); border: 1px solid var(--itm-border); border-radius: 14px !important; padding: .95rem 1.1rem; color: var(--itm-ink); transition: border-color .15s, box-shadow .15s; }
    #mc .mc-kartu:hover { border-color: var(--itm-brand-200); }
    #mc .mc-kartu.active { border-color: var(--itm-brand); box-shadow: 0 0 0 3px rgba(var(--itm-brand-rgb), .12); }
    #mc .mc-kartu .nm { display: flex; justify-content: space-between; font-weight: 700; font-size: .92rem; }
    #mc .mc-kartu .gagal { font-size: 1.6rem; font-weight: 800; line-height: 1.2; margin-top: .35rem; }
    #mc .mc-kartu .gagal small { font-size: .78rem; font-weight: 600; color: var(--itm-ink-soft); }
    #mc .mc-kartu .gagal.ada { color: var(--itm-danger); }
    #mc .mc-bar { display: flex; height: 6px; border-radius: 99px; overflow: hidden; background: var(--itm-border); margin-top: .55rem; }
    #mc .mc-bar span { transition: width .4s; }
    #mc .mc-kartu .kt { font-size: .76rem; color: var(--itm-ink-soft); margin-top: .4rem; }

    /* chip status + toolbar */
    #mc .mc-chips { display: flex; gap: .4rem; flex-wrap: wrap; }
    #mc .mc-chip { border: 1px solid var(--itm-border-strong); background: var(--itm-surface); color: var(--itm-ink-soft); border-radius: 99px !important; padding: .35rem .85rem; font-size: .82rem; font-weight: 600; }
    #mc .mc-chip b { margin-left: .3rem; color: var(--itm-ink); }
    #mc .mc-chip.active { background: var(--itm-ink); border-color: var(--itm-ink); color: var(--itm-surface); }
    #mc .mc-chip.active b { color: inherit; }
    #mc .mc-tools { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin: .9rem 0; }
    #mc .mc-tools .form-control, #mc .mc-tools .form-select { width: auto; }
    #mcTabel .form-check-input { position: static; margin: 0; float: none; display: block; }
    #mc .mc-tools .form-select, #mc .dt-length select { padding-right: 2.2rem !important; }
    #mc .mc-tools .cari { flex: 1 1 220px; min-width: 180px; }

    #mc .mc-aksi { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; min-height: 38px; margin-bottom: .7rem; }
    #mc .mc-aksi .ket { font-size: .84rem; color: var(--itm-ink-soft); margin-right: auto; }

    /* tabel */
    #mc .dt-layout-table { display: block; overflow-x: auto; }
    #mcTabel td { white-space: nowrap; }
    #mcTabel td .sub { display: block; font-size: .76rem; color: var(--itm-ink-soft); font-weight: 400; }
    #mcTabel td .pesan { display: block; max-width: 340px; overflow: hidden; text-overflow: ellipsis; }
    #mcTabel tbody tr { cursor: pointer; }
    #mc .mc-st { display: inline-flex; align-items: center; gap: .35rem; border-radius: 99px; padding: .22rem .65rem; font-size: .76rem; font-weight: 700; }
    #mc .mc-st i::before { display: block; line-height: 1; }
    #mc .mc-st.sent { background: var(--itm-success-bg); color: var(--itm-success); }
    #mc .mc-st.failed { background: var(--itm-danger-bg);  color: var(--itm-danger); }
    #mc .mc-st.process { background: var(--itm-info-bg);    color: var(--itm-info); }
    #mc .mc-st.stuck { background: var(--itm-warning-bg); color: var(--itm-warning); }
    #mc .mc-st.queue { background: var(--itm-secondary-bg); color: var(--itm-ink-soft); }
    #mc .mc-putar { display: inline-block; animation: mcPutar 1s linear infinite; }
    @keyframes mcPutar { to { transform: rotate(360deg); } }

    @media (max-width: 575.98px) { #mc .mc-proses { grid-template-columns: 1fr 1fr; } #mc .mc-kartu { padding: .75rem .8rem; } #mc .mc-tools .cari, #mc .mc-tools .form-select { flex: 1 1 100%; } #mc .mc-tools input[type=date] { flex: 1 1 130px; min-width: 0; } }

    /* panel detail */
    #mc .mc-tirai { position: fixed; inset: 0; background: rgba(0,0,0,.35); z-index: 1040; display: none; }
    #mc .mc-panel { position: fixed; top: 0; right: 0; bottom: 0; width: min(460px, 100vw); background: var(--itm-surface); color: var(--itm-ink); z-index: 1045; box-shadow: var(--itm-shadow-lg); visibility: hidden; transform: translateX(100%); transition: transform .22s ease, visibility .22s; display: flex; flex-direction: column; }
    #mc.mc-buka .mc-tirai { display: block; }
    #mc.mc-buka .mc-panel { transform: none; visibility: visible; }
    #mc .mc-panel header, #mc .mc-panel .kaki { padding: 1rem 1.25rem; border-bottom: 1px solid var(--itm-border); }
    #mc .mc-panel header { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; }
    #mc .mc-panel header h5 { margin: 0 0 .35rem; font-size: 1.1rem; overflow-wrap: anywhere; }
    #mc .mc-panel .isi { flex: 1; overflow-y: auto; padding: 1.1rem 1.25rem; }
    #mc .mc-panel .kaki { border-bottom: 0; border-top: 1px solid var(--itm-border); }
    #mc .mc-panel dl { display: grid; grid-template-columns: 120px 1fr; gap: .45rem .75rem; font-size: .88rem; margin: 0 0 1.2rem; }
    #mc .mc-panel dt { color: var(--itm-ink-soft); font-weight: 500; }
    #mc .mc-panel dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
    #mc .mc-err { border: 1px solid var(--itm-border); border-radius: 10px; padding: .6rem .8rem; margin-bottom: .5rem; font-size: .86rem; overflow-wrap: anywhere; }
    #mc .mc-err b { display: block; }

    /* progres kirim massal */
    #mc .mc-dok { position: fixed; right: 1.25rem; bottom: 1.25rem; width: min(360px, calc(100vw - 2.5rem)); background: var(--itm-surface); color: var(--itm-ink); border: 1px solid var(--itm-border-strong); border-radius: 14px; box-shadow: var(--itm-shadow-lg); padding: 1rem 1.1rem; z-index: 1035; display: none; font-size: .86rem; }
    #mc .mc-dok .jdl { display: flex; justify-content: space-between; align-items: center; font-weight: 700; }
    #mc .mc-dok .now { color: var(--itm-ink-soft); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>
@endsection

@section('content')
<div id="mc">
    <div class="mc-top">
        <div class="mc-live" id="mcLive"><i class="dot"></i><span>Memuat…</span></div>
        <div class="d-flex align-items-center gap-3">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="mcAuto" checked>
                <label class="form-check-label mb-0" for="mcAuto">Perbarui otomatis</label>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="mcRefresh"><i class="bi bi-arrow-clockwise"></i> Perbarui</button>
        </div>
    </div>

    <div class="mc-proses">
        @foreach($proses as $key => $p)
        <button type="button" class="mc-kartu" data-proses="{{ $key }}">
            <span class="nm">{{ $p['label'] }}</span>
            <div class="gagal"><span class="n">–</span> <small>perlu dikirim ulang</small></div>
            <div class="mc-bar"></div>
            <div class="kt">&nbsp;</div>
        </button>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <div class="mc-chips" id="mcChips"></div>

            <div class="mc-tools">
                <input type="search" class="form-control cari" id="mcCari" maxlength="100" placeholder="Cari container, BL, job, PLP, atau isi error" aria-label="Cari">
                <select class="form-select" id="mcSrc" aria-label="Jenis container">
                    <option value="">FCL &amp; LCL</option>
                    <option value="fcl">FCL</option>
                    <option value="lcl">LCL</option>
                </select>
                <input type="date" class="form-control" id="mcDari" aria-label="Dari tanggal">
                <span class="text-muted">s/d</span>
                <input type="date" class="form-control" id="mcSampai" aria-label="Sampai tanggal">
                <button type="button" class="btn btn-light-secondary btn-sm" id="mcReset">Reset</button>
            </div>

            <div class="mc-aksi">
                <span class="ket" id="mcKet"></span>
                <button type="button" class="btn btn-light-secondary btn-sm" id="mcBatalPilih" style="display:none">Batal pilih</button>
                <button type="button" class="btn btn-primary btn-sm" id="mcKirimPilih" style="display:none"></button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="mcKirimGagal" style="display:none"></button>
            </div>

            <table class="table table-hover align-middle" id="mcTabel" style="width:100%">
                <thead>
                    <tr>
                        <th><input type="checkbox" class="form-check-input" id="mcSemua" aria-label="Pilih semua di halaman ini"></th>
                        <th id="mcKolNama">Container</th>
                        <th>Job Order</th>
                        <th id="mcKolTgl">Tanggal</th>
                        <th>Status</th>
                        <th>Respon CESA</th>
                        <th>Waktu Kirim</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="mc-tirai" id="mcTirai"></div>
    <aside class="mc-panel" id="mcPanel" role="dialog" aria-label="Detail pengiriman">
        <header><div id="mcPJudul"></div><button type="button" class="btn-close" id="mcTutup" aria-label="Tutup"></button></header>
        <div class="isi" id="mcPIsi"></div>
        <div class="kaki" id="mcPKaki"></div>
    </aside>

    <div class="mc-dok" id="mcDok" role="status">
        <div class="jdl"><span id="mcDJudul"></span><button type="button" class="btn btn-light-secondary btn-sm" id="mcDStop">Hentikan</button></div>
        <div class="mc-bar"><span id="mcDOk" style="background:var(--itm-success)"></span><span id="mcDGagal" style="background:var(--itm-danger)"></span></div>
        <div class="mt-2" id="mcDHasil"></div>
        <div class="now" id="mcDNow"></div>
    </div>
</div>
@endsection

@section('custom_js')
<script>
$(function () {
    const URL_ = {
        stats: @json(route('cesa.monitoring.stats')), data: @json(route('cesa.monitoring.data')),
        gagal: @json(route('cesa.monitoring.gagal')), kirim: @json(route('cesa.monitoring.kirim'))
    };
    const PROSES = @json($proses), MACET = @json($menitMacet), JEDA = 15000;
    const ST = {
        failed:  ['Gagal', 'bi-x-circle'],       stuck: ['Macet', 'bi-exclamation-triangle'],
        process: ['Diproses', 'bi-arrow-repeat'], queue: ['Antri', 'bi-hourglass'],
        sent:    ['Terkirim', 'bi-check2-circle']
    };
    const WARNA = { sent: 'success', process: 'info', stuck: 'warning', failed: 'danger' };
    const TGL = { 'coari-cont': 'Gate In', 'codeco-cont': 'Gate Out', 'coari-kms': 'Stripping', 'codeco-kms': 'Release' };

    const awal = new URLSearchParams(location.search);
    const S = {
        proses: PROSES[awal.get('proses')] ? awal.get('proses') : Object.keys(PROSES)[0],
        status: ST[awal.get('status')] ? awal.get('status') : ''
    };
    let stats = {}, baris = new Map(), pilih = new Map(), sedang = new Set(), jalan = false, stop = false, detail = null;

    const esc = v => $('<i>').text(v ?? '').html().replace(/"/g, '&quot;');
    const angka = n => Number(n || 0).toLocaleString('id-ID');
    const kunci = r => r.src + ':' + r.id;
    const badge = s => `<span class="mc-st ${s}"><i class="bi ${ST[s][1]} ${s === 'process' ? 'mc-putar' : ''}"></i>${ST[s][0]}</span>`;
    const filter = () => ({ proses: S.proses, src: $('#mcSrc').val(), dari: $('#mcDari').val(), sampai: $('#mcSampai').val() });
    const pesanHttp = x => x.status === 419 || x.status === 401 ? 'Sesi login habis. Muat ulang halaman lalu login lagi.'
        : (x.responseJSON && (x.responseJSON.pesan || x.responseJSON.message)) || 'Server tidak merespons (' + (x.status || 'koneksi putus') + ').';

    /* ---------- tabel ---------- */
    let seq = 0;
    const tabel = $('#mcTabel').DataTable({
        serverSide: true, searching: false, pageLength: 25, lengthMenu: [10, 25, 50, 100], order: [[6, 'desc']], autoWidth: false,
        layout: { topStart: null, topEnd: null, bottomStart: ['pageLength', 'info'], bottomEnd: 'paging' },
        ajax: function (d, cb) {
            const no = ++seq, o = d.order[0] || {};
            const kol = { 1: 'nocontainer', 2: 'nojob', 3: 'tgl', 4: 'status', 6: 'waktu' };
            $.getJSON(URL_.data, { ...filter(), status: S.status, cari: $('#mcCari').val().trim(), start: d.start, length: d.length, urut: kol[o.column] || 'waktu', arah: o.dir || 'desc' })
                .done(r => {
                    if (no !== seq) return;               // jawaban lama, abaikan
                    baris = new Map(r.rows.map(x => [kunci(x), x]));
                    baris.forEach((v, k) => { if (pilih.has(k)) v.bisa ? pilih.set(k, v) : pilih.delete(k); });
                    cb({ draw: d.draw, recordsTotal: r.total, recordsFiltered: r.total, data: r.rows });
                    if (detail && baris.has(detail)) isiPanel(baris.get(detail));
                    aksi();
                })
                .fail(x => {
                    if (no !== seq) return;
                    baris.clear();
                    cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                    live(pesanHttp(x), 'err');
                });
        },
        columns: [
            { data: null, orderable: false, render: r => `<input type="checkbox" class="form-check-input mc-cek" aria-label="Pilih ${esc(r.nama)}" ${pilih.has(kunci(r)) ? 'checked' : ''} ${r.bisa ? '' : 'disabled'}>` },
            { data: null, render: r => r.src === 'kms'
                ? `<b>${esc(r.nobl || '-')}</b><span class="sub">${esc(r.nocontainer || '-')}</span>`
                : `<b>${esc(r.nocontainer)}</b><span class="sub">${r.src.toUpperCase()}${r.size ? ' · ' + esc(r.size) + "'" : ''}</span>` },
            { data: null, render: r => `${esc(r.nojob || '-')}<span class="sub">${esc(r.nospk || '')}</span>` },
            { data: null, render: r => esc(r.tgl || '-') },
            { data: null, render: r => badge(sedang.has(kunci(r)) ? 'process' : r.status) },
            { data: null, orderable: false, render: r => `<span class="pesan">${esc((r.pesan || (r.status !== 'process' && r.alasan) || '-').split('\n')[0])}</span>` },
            { data: null, render: r => esc(r.waktu || '-') },
            { data: null, orderable: false, render: r => `<button type="button" class="btn btn-sm ${r.status === 'failed' || r.status === 'stuck' ? 'btn-primary' : 'btn-outline-secondary'} mc-kirim" ${r.bisa && !sedang.has(kunci(r)) ? '' : 'disabled'} title="${esc(r.alasan || '')}">${r.status === 'queue' ? 'Kirim' : 'Kirim ulang'}</button>` }
        ],
        createdRow: (tr, r) => $(tr).attr('data-k', kunci(r)),
        drawCallback: cekSemua
    });
    const muatTabel = tetap => tabel.ajax.reload(null, !tetap);

    function gambarUlang(k) {                              // perbarui satu baris tanpa request
        const tr = $('#mcTabel tbody tr').filter((_, e) => e.dataset.k === k);
        if (tr.length && baris.has(k)) tabel.row(tr[0]).data(baris.get(k));
    }

    /* ---------- statistik ---------- */
    function live(teks, kelas) { $('#mcLive').attr('class', 'mc-live ' + (kelas || '')).find('span').text(teks); }

    function muatStats() {
        return $.getJSON(URL_.stats, filter()).done(r => {
            stats = r.stats; gambarStats();
            live('Diperbarui ' + r.jam, $('#mcAuto').prop('checked') ? '' : 'off');
        }).fail(x => live(pesanHttp(x), 'err'));
    }
    function gambarStats() {
        $('.mc-kartu').each(function () {
            const k = this.dataset.proses, s = stats[k] || {}, total = Object.values(s).reduce((a, b) => a + b, 0), g = (s.failed || 0) + (s.stuck || 0);
            $(this).toggleClass('active', k === S.proses).attr('aria-pressed', k === S.proses);
            $(this).find('.gagal').toggleClass('ada', g > 0).find('.n').text(angka(g));
            $(this).find('.mc-bar').html(Object.keys(WARNA).map(w => `<span style="width:${total ? (s[w] || 0) / total * 100 : 0}%;background:var(--itm-${WARNA[w]})"></span>`).join(''));
            $(this).find('.kt').text(`${angka(s.sent)} dari ${angka(total)} terkirim` + (s.queue ? ` · ${angka(s.queue)} antri` : ''));
        });
        const s = stats[S.proses] || {}, total = Object.values(s).reduce((a, b) => a + b, 0);
        $('#mcChips').html([['', 'Semua', total], ...Object.keys(ST).map(k => [k, ST[k][0], s[k] || 0])]
            .map(([k, l, n]) => `<button type="button" class="mc-chip ${k === S.status ? 'active' : ''}" data-st="${k}" ${k === 'stuck' ? `title="Berstatus proses lebih dari ${MACET} menit"` : ''}>${l}<b>${angka(n)}</b></button>`).join(''));
        aksi();
    }
    function aksi() {
        const n = pilih.size, s = stats[S.proses] || {}, g = (s.failed || 0) + (s.stuck || 0);
        $('#mcKet').text(n ? `${angka(n)} data dipilih` : 'Klik baris untuk melihat detail dan isi error.');
        $('#mcBatalPilih').toggle(n > 0);
        $('#mcKirimPilih').toggle(n > 0).prop('disabled', jalan).text(`Kirim ulang ${angka(n)} terpilih`);
        $('#mcKirimGagal').toggle(!n && g > 0).prop('disabled', jalan).text('Kirim ulang semua gagal');
    }
    function cekSemua() {
        const c = $('#mcTabel tbody .mc-cek:not(:disabled)');
        $('#mcSemua').prop('checked', c.length > 0 && c.length === c.filter(':checked').length).prop('disabled', !c.length);
    }
    const segarkan = tetap => { muatTabel(tetap); return muatStats(); };

    /* ---------- kirim ---------- */
    function kirimSatu(p, r) {
        const k = kunci(r);
        sedang.add(k); if (p === S.proses) gambarUlang(k);
        return $.ajax({ url: URL_.kirim, method: 'POST', dataType: 'json', timeout: 190000, headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }, data: { proses: p, src: r.src, id: r.id } })
            .then(j => j, x => $.Deferred().resolve({ ok: false, pesan: pesanHttp(x), row: x.responseJSON && x.responseJSON.row, putus: [0, 401, 419].includes(x.status) }))
            .then(j => {
                sedang.delete(k); pilih.delete(k);
                if (p === S.proses) {
                    if (j.row && baris.has(k)) baris.set(k, j.row);
                    gambarUlang(k); aksi(); cekSemua();
                    if (detail === k) isiPanel(baris.get(k) || j.row || r);
                }
                return j;
            });
    }

    async function yakin(judul, html) {
        const h = await Swal.fire({ title: judul, html, icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, kirim', cancelButtonText: 'Batal' });
        return h.isConfirmed;
    }

    async function satuan(k) {
        const r = baris.get(k), p = S.proses;
        if (!r || !r.bisa || sedang.has(k)) return;
        if (r.status === 'sent' && !await yakin('Sudah terkirim, kirim lagi?', `<b>${esc(r.nama)}</b> sudah diterima CESA. Kirim lagi hanya kalau datanya memang berubah.`)) return;
        const j = await kirimSatu(p, r);
        if (detail !== k) Swal.fire({ toast: true, position: 'top-end', icon: j.ok ? 'success' : 'error', title: r.nama + (j.ok ? ' terkirim' : ' gagal'), text: j.ok ? '' : String(j.pesan).split('\n')[0], timer: j.ok ? 2500 : 6000, showConfirmButton: false });
        segarkan(true);
    }

    async function massal(items) {
        const p = S.proses; let ok = 0, gagal = 0, putus = '';
        jalan = true; stop = false; aksi();
        $('#mcDok').show(); $('#mcDStop').text('Hentikan').prop('disabled', false);
        const lukis = now => {
            const n = ok + gagal;
            $('#mcDJudul').text(`${PROSES[p].label}: ${angka(n)}/${angka(items.length)}`);
            $('#mcDOk').css('width', ok / items.length * 100 + '%'); $('#mcDGagal').css('width', gagal / items.length * 100 + '%');
            $('#mcDHasil').text(`${angka(ok)} terkirim, ${angka(gagal)} gagal`); $('#mcDNow').text(now);
        };
        for (const r of items) {
            if (stop) break;
            lukis('Mengirim ' + r.nama + '…');
            const j = await kirimSatu(p, r);
            j.ok ? ok++ : gagal++;
            if (j.putus) { putus = j.pesan; break; }
            if ((ok + gagal) % 5 === 0) muatStats();
        }
        jalan = false;
        lukis(putus || (stop ? 'Dihentikan. Sisanya belum dikirim.' : 'Selesai.'));
        $('#mcDStop').text('Tutup').prop('disabled', false);
        segarkan(true);
    }

    /* ---------- panel detail ---------- */
    function isiPanel(r) {
        const k = kunci(r), kirim = sedang.has(k), gagal = r.status === 'failed' || r.status === 'stuck';
        const info = [['Container', (r.nocontainer || '-') + (r.size ? ` (${r.size}')` : '')], ['Jenis', r.src === 'kms' ? 'Manifest LCL' : r.src.toUpperCase()], [r.src === 'kms' ? 'No HBL' : 'No BL', r.nobl], ['No MBL', r.nombl],
            ['Job Order', r.nojob], ['No SPK', r.nospk], ['No PLP', r.noplp], ['Consignee', r.consignee], [TGL[S.proses], r.tgl], ['Waktu kirim', r.waktu]].filter(x => x[1]);
        const err = String(r.pesan || '').split('\n').filter(Boolean).map(b => {
            const m = b.match(/^(HEADER|CONTAINER|DETIL): (.*?) = (.*)$/);
            return `<div class="mc-err">${m ? `<b>${esc(m[2])}</b>${esc(m[3])}` : esc(b)}</div>`;
        }).join('');
        $('#mcPJudul').html(`<h5>${esc(r.nama)}</h5>${badge(kirim ? 'process' : r.status)}`);
        $('#mcPIsi').html(`<dl>${info.map(x => `<dt>${esc(x[0])}</dt><dd>${esc(x[1])}</dd>`).join('')}</dl>` + (err ? `<h6>${gagal ? 'Alasan gagal' : 'Respon CESA'}</h6>${err}` : ''));
        $('#mcPKaki').html((r.alasan ? `<div class="text-muted mb-2" style="font-size:.84rem">${esc(r.alasan)}</div>` : '') +
            `<button type="button" class="btn btn-primary w-100" id="mcPKirim" ${r.bisa && !kirim ? '' : 'disabled'}>${kirim ? 'Mengirim…' : r.status === 'queue' ? 'Kirim sekarang' : 'Kirim ulang'}</button>`);
    }
    function buka(k) { Swal.close(); detail = k; isiPanel(baris.get(k)); $('#mc').addClass('mc-buka'); $('#mcTutup').trigger('focus'); }
    function tutup() { detail = null; $('#mc').removeClass('mc-buka'); }

    /* ---------- event ---------- */
    function simpanUrl() {
        const q = new URLSearchParams({ proses: S.proses }); if (S.status) q.set('status', S.status);
        history.replaceState(null, '', '?' + q);
    }
    function gantiProses() {
        const kms = S.proses.endsWith('kms');
        $('#mcSrc').toggle(!kms && PROSES[S.proses].src.length > 1);
        $('#mcKolNama .dt-column-title, #mcKolNama:not(:has(.dt-column-title))').text(kms ? 'HBL' : 'Container');
        $('#mcKolTgl .dt-column-title, #mcKolTgl:not(:has(.dt-column-title))').text(TGL[S.proses]);
    }
    $('.mc-kartu').on('click', function () {
        if (S.proses === this.dataset.proses) return;
        S.proses = this.dataset.proses; pilih.clear(); tutup(); gantiProses(); simpanUrl(); gambarStats(); muatTabel();
    });
    $('#mcChips').on('click', '.mc-chip', function () { S.status = this.dataset.st; pilih.clear(); simpanUrl(); gambarStats(); muatTabel(); });
    let tCari; $('#mcCari').on('input', () => { clearTimeout(tCari); tCari = setTimeout(() => { pilih.clear(); muatTabel(); }, 350); });
    $('#mcSrc, #mcDari, #mcSampai').on('change', () => { pilih.clear(); segarkan(); });
    $('#mcReset').on('click', () => { $('#mcCari, #mcSrc, #mcDari, #mcSampai').val(''); S.status = ''; pilih.clear(); simpanUrl(); segarkan(); });
    $('#mcRefresh').on('click', () => segarkan(true));
    $('#mcAuto').on('change', function () { this.checked ? segarkan(true) : $('#mcLive').addClass('off'); });

    $('#mcTabel tbody').on('click', 'tr[data-k]', function (e) {
        const k = this.dataset.k, r = baris.get(k); if (!r) return;
        if ($(e.target).is('.mc-cek')) { e.target.checked ? pilih.set(k, r) : pilih.delete(k); aksi(); cekSemua(); return; }
        if ($(e.target).closest('.mc-kirim').length) { satuan(k); return; }
        if (!$(e.target).closest('button').length) buka(k);
    });
    $('#mcSemua').on('click', function (e) {
        e.stopPropagation();
        baris.forEach((r, k) => { if (r.bisa) this.checked ? pilih.set(k, r) : pilih.delete(k); });
        $('#mcTabel tbody .mc-cek:not(:disabled)').prop('checked', this.checked); aksi();
    });
    $('#mcBatalPilih').on('click', () => { pilih.clear(); $('.mc-cek').prop('checked', false); aksi(); cekSemua(); });
    $('#mcKirimPilih').on('click', async () => {
        const items = [...pilih.values()], sudah = items.filter(r => r.status === 'sent').length;
        if (await yakin(`Kirim ulang ${angka(items.length)} data?`, sudah ? `<b>${angka(sudah)} di antaranya sudah terkirim</b> dan akan dikirim lagi ke CESA.` : 'Data dikirim satu per satu. Jangan tutup halaman sampai selesai.')) massal(items);
    });
    $('#mcKirimGagal').on('click', async () => {
        const r = await $.getJSON(URL_.gagal, { ...filter(), cari: $('#mcCari').val().trim() }).catch(x => { Swal.fire('Gagal memuat', pesanHttp(x), 'error'); });
        if (!r) return;
        if (!r.items.length) return Swal.fire('Tidak ada yang bisa dikirim', 'Data gagal sesuai filter ini belum memenuhi syarat kirim. Klik barisnya untuk melihat alasannya.', 'info');
        const sisa = r.total - r.items.length;
        if (await yakin(`Kirim ulang ${angka(r.items.length)} data gagal?`, 'Data dikirim satu per satu sesuai filter yang aktif. Jangan tutup halaman sampai selesai.' + (sisa > 0 ? `<br><br>${angka(sisa)} data lain dilewati (belum memenuhi syarat atau melebihi batas sekali kirim).` : ''))) massal(r.items);
    });
    $('#mcDStop').on('click', function () { if (jalan) { stop = true; $(this).text('Menghentikan…').prop('disabled', true); } else $('#mcDok').hide(); });
    $('#mcPanel').on('click', '#mcPKirim', () => detail && satuan(detail));
    $('#mcTutup, #mcTirai').on('click', tutup);
    $(document).on('keydown', e => { if (e.key === 'Escape' && detail && !$('.swal2-popup.swal2-modal').length) tutup(); });
    $(window).on('beforeunload', e => { if (jalan) { e.preventDefault(); return ''; } });

    setInterval(() => { if ($('#mcAuto').prop('checked') && !document.hidden && !jalan && !sedang.size) segarkan(true); }, JEDA);
    document.addEventListener('visibilitychange', () => { if (!document.hidden && $('#mcAuto').prop('checked') && !jalan) segarkan(true); });

    gantiProses(); gambarStats(); muatStats();
});
</script>
@endsection
