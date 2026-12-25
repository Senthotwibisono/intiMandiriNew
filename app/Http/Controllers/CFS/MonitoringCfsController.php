<?php

namespace App\Http\Controllers\CFS;

use App\Http\Controllers\Controller;
use App\Models\Container as Cont;
use App\Models\Manifest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Monitoring pengiriman data ke Pelindo CFS Center (JSON).
 * Pengirimannya tetap oleh PengirimanDataCFSController (scheduler functions:cfsScheduler),
 * di sini hanya memantau flag *_cfs_* dan memicu kirim (ulang) untuk data tertentu.
 *
 * Status:
 *   Terkirim = flag 'Y'
 *   Gagal    = flag bukan 'Y' dan sudah pernah dicoba (ada *_cfs_at)  -> scheduler tetap mencoba ulang tiap 3 menit
 *   Antri    = flag bukan 'Y' dan belum pernah dicoba
 */
class MonitoringCfsController extends Controller
{
    /** Data mulai tanggal ini yang dipantau. */
    private const MULAI = '2025-07-01';

    /** Batas "kirim ulang semua gagal" sekali jalan. */
    private const MAKS_MASSAL = 300;

    private const PROSES = [
        'coari-cont' => ['label' => 'Coari Container', 'src' => 'cont', 'kol' => 'coari_cfs',     'method' => 'CoariCont',    'tgl' => 'tglmasuk',     'jam' => 'jammasuk'],
        'coari-kms'  => ['label' => 'Coari Kemasan',   'src' => 'kms',  'kol' => 'coari_cfs',     'method' => 'CoariKMS',     'tgl' => 'tglstripping', 'jam' => 'jamstripping'],
        'codeco-kms' => ['label' => 'Codeco Kemasan',  'src' => 'kms',  'kol' => 'codeco_cfs',    'method' => 'CodecoKMS',    'tgl' => 'tglrelease',   'jam' => 'jamrelease'],
        'detil-hbl'  => ['label' => 'Detail HBL',      'src' => 'kms',  'kol' => 'detil_hbl_cfs', 'method' => 'detilHouseBl', 'tgl' => 'tglstripping', 'jam' => 'jamstripping'],
    ];

    private const MODEL = ['cont' => Cont::class, 'kms' => Manifest::class];

    private const STATUS = ['sent', 'failed', 'queue'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $proses = [];
        foreach (self::PROSES as $key => $p) {
            $proses[$key] = ['label' => $p['label'], 'src' => $p['src']];
        }

        return view('cfs.monitoring.index', [
            'title'  => 'Monitoring CFS Center',
            'proses' => $proses,
            'mulai'  => Carbon::parse(self::MULAI)->format('d-m-Y'),
        ]);
    }

    /** Jumlah per status untuk semua proses. */
    public function stats(Request $request)
    {
        $f = $this->filter($request);
        $hasil = [];

        foreach (array_keys(self::PROSES) as $key) {
            $hitung = array_fill_keys(self::STATUS, 0);
            $rows = $this->dasar($key, $f)
                ->selectRaw($this->kasusStatus($key) . ' as status, count(*) as jml')
                ->groupBy('status')->toBase()->get();
            foreach ($rows as $r) {
                $hitung[$r->status] += (int) $r->jml;
            }
            $hasil[$key] = $hitung;
        }

        return response()->json(['stats' => $hasil, 'jam' => Carbon::now()->format('H:i:s')]);
    }

    /** Isi tabel (paging, cari, urut di server). */
    public function data(Request $request)
    {
        $f = $this->filter($request, true);
        $q = $this->daftar($f['proses'], $f);

        $urut  = ['waktu' => 'waktu', 'tgl' => 'tgl', 'nama' => 'nama', 'nojob' => 'nojob', 'status' => 'status'];
        $kolom = $urut[$request->input('urut')] ?? 'waktu';
        $arah  = $request->input('arah') === 'asc' ? 'asc' : 'desc';

        $total = (clone $q)->count();
        $rows  = $q->orderBy($kolom, $arah)->orderBy('id', 'desc')
            ->offset(max(0, (int) $request->input('start')))
            ->limit(min(100, max(1, (int) $request->input('length', 25))))
            ->get();

        return response()->json([
            'total' => $total,
            'rows'  => $rows->map(fn ($r) => $this->baris($f['proses'], $r))->values(),
        ]);
    }

    /** Daftar data gagal sesuai filter, untuk "Kirim ulang semua gagal". */
    public function gagal(Request $request)
    {
        $f = $this->filter($request, true);
        $f['status'] = 'failed';

        $q = $this->daftar($f['proses'], $f);
        $total = (clone $q)->count();
        $items = $q->orderBy('waktu')->limit(self::MAKS_MASSAL)->get()
            ->map(fn ($r) => $this->baris($f['proses'], $r))
            ->filter(fn ($r) => $r['bisa'])
            ->map(fn ($r) => ['id' => $r['id'], 'nama' => $r['nama']])
            ->values();

        return response()->json(['total' => $total, 'items' => $items]);
    }

    /** Kirim (ulang) satu data sekarang. Dipanggil berurutan oleh halaman saat kirim massal. */
    public function kirim(Request $request)
    {
        $v = $request->validate([
            'proses' => ['required', Rule::in(array_keys(self::PROSES))],
            'id'     => ['required', 'integer'],
        ]);
        $p = self::PROSES[$v['proses']];

        $row = $this->ambil($v['proses'], (int) $v['id']);
        if (!$row) {
            return response()->json(['ok' => false, 'pesan' => 'Data tidak ditemukan.'], 404);
        }
        if (!$row['bisa']) {
            return response()->json(['ok' => false, 'pesan' => $row['alasan'], 'row' => $row], 409);
        }

        @set_time_limit(120);
        $model  = self::MODEL[$p['src']];
        $kolAt  = $p['kol'] . '_at';
        $sebelum = $model::query()->whereKey($v['id'])->value($kolAt);

        try {
            app(PengirimanDataCFSController::class)->{$p['method']}([(int) $v['id']]);
        } catch (\Throwable $e) {
            Log::channel('cfs')->error("Monitoring CFS {$v['proses']} #{$v['id']}: " . $e->getMessage());
        }

        $sesudah = $model::query()->whereKey($v['id'])->value($kolAt);
        $row = $this->ambil($v['proses'], (int) $v['id']);
        Log::channel('cfs')->info('Monitoring CFS: user ' . Auth::id() . " kirim {$v['proses']} #{$v['id']} => {$row['status']}");

        if ((string) $sebelum === (string) $sesudah) {
            // pengirim berhenti sebelum sempat menyimpan hasil (error data / koneksi) -> lihat storage/logs cfs
            return response()->json([
                'ok'    => false,
                'pesan' => 'Data tidak terkirim: terjadi error sebelum sampai ke CFS Center. Cek kelengkapan data (job order, container) atau log CFS.',
                'row'   => $row,
            ]);
        }

        return response()->json([
            'ok'    => $row['status'] === 'sent',
            'pesan' => $row['pesan'] ?: '-',
            'row'   => $row,
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function filter(Request $request, bool $wajibProses = false): array
    {
        $v = $request->validate([
            'proses' => [$wajibProses ? 'required' : 'nullable', Rule::in(array_keys(self::PROSES))],
            'status' => ['nullable', Rule::in(self::STATUS)],
            'dari'   => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cari'   => ['nullable', 'string', 'max:100'],
        ]);

        return $v + ['proses' => null, 'status' => null, 'dari' => null, 'sampai' => null, 'cari' => null];
    }

    /** Data yang memang harus dikirim untuk proses ini (syarat sama dengan PengirimanDataCFSController). */
    private function dasar(string $proses, array $f)
    {
        $p     = self::PROSES[$proses];
        $model = new (self::MODEL[$p['src']]);
        $t     = $model->getTable();

        $q = $model->newQuery()
            ->whereNotNull("$t.{$p['tgl']}")
            ->whereDate("$t.{$p['tgl']}", '>=', self::MULAI)
            ->when($f['dari'] ?? null, fn ($q, $d) => $q->whereDate("$t.{$p['tgl']}", '>=', $d))
            ->when($f['sampai'] ?? null, fn ($q, $d) => $q->whereDate("$t.{$p['tgl']}", '<=', $d));

        if ($proses === 'coari-kms') {
            $q->whereNotNull("$t.tgl_hbl");
        }
        if ($proses === 'codeco-kms') {
            $q->whereNotNull("$t.tglstripping");
        }

        return $q;
    }

    private function kasusStatus(string $proses, string $t = ''): string
    {
        $k = ($t ? "$t." : '') . self::PROSES[$proses]['kol'];

        return "CASE WHEN {$k}_flag = 'Y' THEN 'sent' WHEN {$k}_at IS NOT NULL THEN 'failed' ELSE 'queue' END";
    }

    /** Daftar data lengkap dengan job order, siap difilter & dipaging. */
    private function daftar(string $proses, array $f)
    {
        $p   = self::PROSES[$proses];
        $t   = (new (self::MODEL[$p['src']]))->getTable();
        $kms = $p['src'] === 'kms';

        $q = $this->dasar($proses, $f)->toBase()
            ->leftJoin('tjoborder as j', 'j.id', '=', "$t.joborder_id")
            ->when($f['id'] ?? null, fn ($q, $id) => $q->where("$t.id", $id));

        if ($kms) {
            $q->leftJoin('tcontainer as k', 'k.id', '=', "$t.container_id");
        }

        $q->selectRaw(implode(', ', [
            "$t.id as id",
            $kms ? "$t.nohbl as nama" : "$t.nocontainer as nama",
            $kms ? "COALESCE(NULLIF($t.nocontainer, ''), k.nocontainer) as nocontainer" : "$t.nocontainer as nocontainer",
            $kms ? 'NULL as size' : "$t.size as size",
            $kms ? "$t.notally as notally" : 'NULL as notally',
            "$t.{$p['tgl']} as tgl", "$t.{$p['jam']} as jam",
            'j.id as job_id', 'j.nojoborder as nojob', 'j.nospk as nospk', 'j.nombl as nombl',
            "$t.{$p['kol']}_at as waktu", "$t.{$p['kol']}_response as pesan",
            $this->kasusStatus($proses, $t) . ' as status',
        ]));

        $luar = DB::query()->fromSub($q, 'x');
        if ($f['status']) {
            $luar->where('status', $f['status']);
        }
        if ($cari = trim((string) ($f['cari'] ?? ''))) {
            $like = '%' . addcslashes($cari, '%_\\') . '%';
            $luar->where(function ($q) use ($like) {
                foreach (['nama', 'nocontainer', 'notally', 'nojob', 'nospk', 'nombl', 'pesan'] as $k) {
                    $q->orWhere($k, 'like', $like);
                }
            });
        }

        return $luar;
    }

    private function ambil(string $proses, int $id): ?array
    {
        $r = $this->daftar($proses, ['status' => null, 'cari' => null, 'id' => $id])->first();

        return $r ? $this->baris($proses, $r) : null;
    }

    private function baris(string $proses, object $r): array
    {
        $alasan = $r->job_id ? null : 'Job order data ini tidak ditemukan, perbaiki dulu datanya.';

        return [
            'id' => (int) $r->id,
            'nama' => $r->nama ?: ($r->nocontainer ?: '#' . $r->id),
            'nocontainer' => $r->nocontainer, 'size' => $r->size, 'notally' => $r->notally,
            'nojob' => $r->nojob, 'nospk' => $r->nospk, 'nombl' => $r->nombl,
            'tgl' => $this->waktu($r->tgl, $r->jam), 'waktu' => $this->waktu($r->waktu),
            'status' => $r->status,
            'pesan' => $r->status === 'queue' ? null : $this->ringkas($r->pesan),
            'bisa' => $alasan === null, 'alasan' => $alasan,
        ];
    }

    /** Respon CFS Center biasanya JSON; ambil pesannya supaya mudah dibaca. */
    private function ringkas(?string $body): ?string
    {
        if ($body === null || $body === '') {
            return null;
        }
        $json = json_decode($body, true);
        if (is_array($json)) {
            foreach (['message', 'pesan', 'msg', 'keterangan', 'error', 'status'] as $k) {
                if (!empty($json[$k]) && is_scalar($json[$k])) {
                    return mb_substr((string) $json[$k], 0, 1000);
                }
            }
        }

        return mb_substr(trim(strip_tags($body)), 0, 1000);
    }

    private function waktu($tgl, $jam = null): ?string
    {
        if (!$tgl) {
            return null;
        }
        try {
            $d = Carbon::parse($tgl);
            if ($jam) {
                $d->setTimeFromTimeString($jam);
            }

            return $d->format('d-m-Y H:i');
        } catch (\Throwable $e) {
            return trim("$tgl $jam");
        }
    }
}
