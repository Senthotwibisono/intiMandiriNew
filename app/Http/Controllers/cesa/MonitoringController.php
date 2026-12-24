<?php

namespace App\Http\Controllers\cesa;

use App\Http\Controllers\Controller;
use App\Models\Container as Cont;
use App\Models\ContainerFCL as ContF;
use App\Models\Manifest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Monitoring pengiriman Coari / Codeco (kontainer & kemasan) ke CESA.
 * Pengirimannya sendiri tetap dilakukan BackController, di sini hanya memantau
 * flag *_cesa_* dan memicu kirim ulang untuk data tertentu.
 */
class MonitoringController extends Controller
{
    /** Samakan dengan $startDate di BackController. */
    private const MULAI = '2025-07-01';

    /** Batas "kirim ulang semua gagal" sekali jalan. */
    private const MAKS_MASSAL = 500;

    private const PROSES = [
        'coari-cont'  => ['label' => 'Coari Container',  'prefix' => 'coarri', 'method' => 'coariCont',  'src' => ['fcl', 'lcl'], 'tgl' => 'tglmasuk',     'jam' => 'jammasuk',     'mulai' => 'tglmasuk'],
        'codeco-cont' => ['label' => 'Codeco Container', 'prefix' => 'codeco', 'method' => 'codecoCont', 'src' => ['fcl', 'lcl'], 'tgl' => 'tglkeluar',    'jam' => 'jamkeluar',    'mulai' => 'tglmasuk'],
        'coari-kms'   => ['label' => 'Coari KMS',        'prefix' => 'coarri', 'method' => 'coariKms',   'src' => ['kms'],        'tgl' => 'tglstripping', 'jam' => 'jamstripping', 'mulai' => 'tglstripping'],
        'codeco-kms'  => ['label' => 'Codeco KMS',       'prefix' => 'codeco', 'method' => 'codecoKms',  'src' => ['kms'],        'tgl' => 'tglrelease',   'jam' => 'jamrelease',   'mulai' => 'tglstripping'],
    ];

    private const MODEL = ['fcl' => ContF::class, 'lcl' => Cont::class, 'kms' => Manifest::class];
    private const JOB   = ['fcl' => 'tjoborder_fcl', 'lcl' => 'tjoborder', 'kms' => 'tjoborder'];

    private const STATUS = ['sent', 'process', 'stuck', 'failed', 'queue'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $proses = [];
        foreach (self::PROSES as $key => $p) {
            if ($src = $this->srcBoleh($key)) {
                $proses[$key] = ['label' => $p['label'], 'src' => $src];
            }
        }
        abort_if(!$proses, 403);

        return view('cesa.monitoring.index', [
            'title'      => 'Monitoring CESA',
            'proses'     => $proses,
            'menitMacet' => BackController::MENIT_MACET,
        ]);
    }

    /** Jumlah per status untuk semua proses. */
    public function stats(Request $request)
    {
        $f = $this->filter($request);
        $hasil = [];

        foreach (array_keys(self::PROSES) as $key) {
            $src = $this->srcDipilih($key, $f['src']);
            if (!$src) continue;

            $hitung = array_fill_keys(self::STATUS, 0);
            foreach ($src as $s) {
                $rows = $this->dasar($key, $s, $f)
                    ->selectRaw($this->kasusStatus($key) . ' as status, count(*) as jml')
                    ->groupBy('status')->toBase()->get();
                foreach ($rows as $r) $hitung[$r->status] += (int) $r->jml;
            }
            $hasil[$key] = $hitung;
        }

        return response()->json(['stats' => $hasil, 'jam' => Carbon::now()->format('H:i:s')]);
    }

    /** Isi tabel (paging, cari, urut di server). */
    public function data(Request $request)
    {
        $f = $this->filter($request, true);
        $q = $this->gabungan($f['proses'], $f);

        $urut  = ['waktu' => 'waktu', 'tgl' => 'tgl', 'nocontainer' => 'nocontainer', 'nojob' => 'nojob', 'status' => 'status'];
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

    /** Daftar data gagal + macet sesuai filter, untuk "Kirim ulang semua gagal". */
    public function gagal(Request $request)
    {
        $f = $this->filter($request, true);
        $f['status'] = null;

        $q = $this->gabungan($f['proses'], $f)->whereIn('status', ['failed', 'stuck']);
        $total = (clone $q)->count();
        $items = $q->orderBy('waktu')->limit(self::MAKS_MASSAL)->get()
            ->map(fn ($r) => $this->baris($f['proses'], $r))
            ->filter(fn ($r) => $r['bisa'])
            ->map(fn ($r) => ['src' => $r['src'], 'id' => $r['id'], 'nama' => $r['nama']])
            ->values();

        return response()->json(['total' => $total, 'items' => $items]);
    }

    /** Kirim (ulang) satu data. Dipanggil berurutan oleh halaman saat kirim massal. */
    public function kirim(Request $request)
    {
        $v = $request->validate([
            'proses' => ['required', Rule::in(array_keys(self::PROSES))],
            'src'    => ['required', Rule::in(['fcl', 'lcl', 'kms'])],
            'id'     => ['required', 'integer'],
        ]);
        abort_unless(in_array($v['src'], $this->srcBoleh($v['proses']), true), 403);

        $p   = self::PROSES[$v['proses']];
        $row = $this->ambil($v);
        if (!$row) {
            return response()->json(['ok' => false, 'pesan' => 'Data tidak ditemukan.'], 404);
        }
        if (!$row['bisa']) {
            return response()->json(['ok' => false, 'pesan' => $row['alasan'], 'row' => $row], 409);
        }

        @set_time_limit(180);
        $user = Auth::user();

        try {
            app(BackController::class)->{$p['method']}([$v['src'] => [(int) $v['id']]]);
        } catch (\Throwable $e) {
            Log::error("Monitoring CESA {$v['proses']} {$v['src']}#{$v['id']}: " . $e->getMessage());

            // jangan biarkan menggantung di status P
            $pesan = $e instanceof \Illuminate\Http\Client\ConnectionException
                ? 'SISTEM: koneksi ke CESA terputus atau timeout. Cek dulu di CESA sebelum kirim ulang.'
                : 'SISTEM: ' . $e->getMessage();
            $model = self::MODEL[$v['src']];
            $model::query()->whereKey($v['id'])->where($p['prefix'] . '_cesa_flag', 'P')->update([
                $p['prefix'] . '_cesa_flag'   => 'C',
                $p['prefix'] . '_cesa_time'   => Carbon::now()->format('Y-m-d H:i:s'),
                $p['prefix'] . '_cesa_status' => mb_substr($pesan, 0, 250),
            ]);
        }

        $row = $this->ambil($v);
        if ($row['status'] === 'process') {
            // kalah cepat dengan scheduler / user lain
            return response()->json(['ok' => false, 'pesan' => $row['alasan'], 'row' => $row], 409);
        }
        Log::info("Monitoring CESA: user {$user->id} kirim {$v['proses']} {$v['src']}#{$v['id']} => {$row['status']}");

        return response()->json([
            'ok'    => $row['status'] === 'sent',
            'pesan' => $row['pesan'] ?: '-',
            'row'   => $row,
        ]);
    }

    /* ------------------------------------------------------------------ */

    /** Sumber data yang boleh dilihat user (mengikuti pembagian menu LCL / FCL). */
    private function srcBoleh(string $proses): array
    {
        $u    = Auth::user();
        $fcl  = $u->hasRole(['admin', 'adminFCL', 'tpsFCL']);
        $lcl  = $u->hasRole(['admin', 'adminLCL', 'tpsLCL']);
        $izin = ['fcl' => $fcl, 'lcl' => $lcl, 'kms' => $lcl];

        return array_values(array_filter(self::PROSES[$proses]['src'], fn ($s) => $izin[$s]));
    }

    private function srcDipilih(string $proses, ?string $pilih): array
    {
        $boleh = $this->srcBoleh($proses);

        // filter FCL/LCL hanya berlaku untuk kontainer; manifest selalu LCL
        return ($pilih && $boleh !== ['kms']) ? array_values(array_intersect($boleh, [$pilih])) : $boleh;
    }

    private function filter(Request $request, bool $wajibProses = false): array
    {
        $v = $request->validate([
            'proses' => [$wajibProses ? 'required' : 'nullable', Rule::in(array_keys(self::PROSES))],
            'src'    => ['nullable', Rule::in(['fcl', 'lcl'])],
            'status' => ['nullable', Rule::in(self::STATUS)],
            'dari'   => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cari'   => ['nullable', 'string', 'max:100'],
        ]);
        $v += ['proses' => null, 'src' => null, 'status' => null, 'dari' => null, 'sampai' => null, 'cari' => null];

        if ($wajibProses) abort_unless($this->srcBoleh($v['proses']), 403);

        return $v;
    }

    /** Data yang memang harus dikirim untuk proses ini. */
    private function dasar(string $proses, string $src, array $f)
    {
        $p     = self::PROSES[$proses];
        $model = new (self::MODEL[$src]);
        $t     = $model->getTable();

        return $model->newQuery()
            ->whereNotNull("$t.{$p['tgl']}")
            ->whereDate("$t.{$p['mulai']}", '>=', self::MULAI)
            ->when($f['dari'] ?? null, fn ($q, $d) => $q->whereDate("$t.{$p['tgl']}", '>=', $d))
            ->when($f['sampai'] ?? null, fn ($q, $d) => $q->whereDate("$t.{$p['tgl']}", '<=', $d));
    }

    private function kasusStatus(string $proses, string $t = ''): string
    {
        $k     = ($t ? "$t." : '') . self::PROSES[$proses]['prefix'] . '_cesa_';
        $batas = Carbon::now()->subMinutes(BackController::MENIT_MACET)->format('Y-m-d H:i:s');

        return "CASE WHEN {$k}flag = 'Y' THEN 'sent' WHEN {$k}flag = 'C' THEN 'failed' "
            . "WHEN {$k}flag = 'P' AND {$k}time >= '$batas' THEN 'process' "
            . "WHEN {$k}flag = 'P' THEN 'stuck' ELSE 'queue' END";
    }

    /** Gabungan FCL + LCL (atau manifest) lengkap dengan data job, siap difilter & dipaging. */
    private function gabungan(string $proses, array $f)
    {
        $p     = self::PROSES[$proses];
        $union = null;

        foreach ($this->srcDipilih($proses, $f['src']) as $s) {
            $t   = (new (self::MODEL[$s]))->getTable();
            $kms = $s === 'kms';
            $q   = $this->dasar($proses, $s, $f)->toBase()
                ->leftJoin(self::JOB[$s] . ' as j', 'j.id', '=', "$t.joborder_id")
                ->when($f['id'] ?? null, fn ($q, $id) => $q->where("$t.id", $id));

            if ($s !== 'lcl') {
                $q->leftJoin('customer as c', 'c.id', '=', "$t." . ($kms ? 'customer_id' : 'cust_id'));
            }

            if ($kms) {
                $q->leftJoin('tcontainer as k', 'k.id', '=', "$t.container_id");
            }

            $q->selectRaw(implode(', ', [
                "'$s' as src", "$t.id as id",
                $kms ? "COALESCE(NULLIF($t.nocontainer, ''), k.nocontainer) as nocontainer" : "$t.nocontainer as nocontainer",
                $kms ? 'NULL as size' : "$t.size as size",
                $kms ? "$t.nohbl as nobl" : "$t.nobl as nobl",
                "$t.{$p['tgl']} as tgl", "$t.{$p['jam']} as jam",
                'j.id as job_id', 'j.nojoborder as nojob', 'j.nospk as nospk', 'j.noplp as noplp', 'j.nombl as nombl',
                $s === 'lcl' ? 'NULL as consignee' : 'c.name as consignee',
                $s === 'lcl' ? "'N' as segel" : "$t.flag_segel_merah as segel",
                $kms ? "'Y' as coari" : "$t.coarri_cesa_flag as coari",
                "$t.{$p['prefix']}_cesa_time as waktu", "$t.{$p['prefix']}_cesa_status as pesan",
                $this->kasusStatus($proses, $t) . ' as status',
            ]));

            $union = $union ? $union->unionAll($q) : $q;
        }
        if (!$union) abort(403);

        $luar = DB::query()->fromSub($union, 'x');
        if ($f['status']) $luar->where('status', $f['status']);
        if ($cari = trim((string) ($f['cari'] ?? ''))) {
            $like = '%' . addcslashes($cari, '%_\\') . '%';
            $luar->where(function ($q) use ($like) {
                foreach (['nocontainer', 'nobl', 'nojob', 'nospk', 'noplp', 'nombl', 'consignee', 'pesan'] as $k) {
                    $q->orWhere($k, 'like', $like);
                }
            });
        }

        return $luar;
    }

    private function ambil(array $v): ?array
    {
        $r = $this->gabungan($v['proses'], [
            'src' => $v['src'] === 'kms' ? null : $v['src'], 'status' => null, 'cari' => null, 'id' => (int) $v['id'],
        ])->first();

        return $r ? $this->baris($v['proses'], $r) : null;
    }

    private function baris(string $proses, object $r): array
    {
        $alasan = null;
        if ($r->status === 'process') {
            $alasan = 'Sedang dikirim, tunggu sampai selesai.';
        } elseif (!$r->job_id) {
            $alasan = 'Job order data ini tidak ditemukan, perbaiki dulu datanya.';
        } elseif ($proses === 'codeco-cont' && $r->coari !== 'Y') {
            $alasan = 'Menunggu Coari container ini terkirim dulu.';
        } elseif ($r->segel === 'Y' && !(Auth::user()->hasRole('bcP2') || Auth::id() == 1)) {
            $alasan = 'Sedang segel merah, tidak bisa dikirim manual.';
        }

        return [
            'src' => $r->src, 'id' => (int) $r->id,
            'nama' => $r->src === 'kms' ? ($r->nobl ?: $r->nocontainer) : $r->nocontainer,
            'nocontainer' => $r->nocontainer, 'size' => $r->size, 'nobl' => $r->nobl, 'nombl' => $r->nombl,
            'nojob' => $r->nojob, 'nospk' => $r->nospk, 'noplp' => $r->noplp, 'consignee' => $r->consignee,
            'tgl' => $this->waktu($r->tgl, $r->jam), 'waktu' => $this->waktu($r->waktu),
            'status' => $r->status, 'pesan' => $r->status === 'queue' ? null : $r->pesan,
            'bisa' => $alasan === null, 'alasan' => $alasan,
        ];
    }

    private function waktu($tgl, $jam = null): ?string
    {
        if (!$tgl) return null;
        try {
            $d = Carbon::parse($tgl);
            if ($jam) $d->setTimeFromTimeString($jam);

            return $d->format('d-m-Y H:i');
        } catch (\Throwable $e) {
            return trim("$tgl $jam");
        }
    }
}
