<?php

namespace App\Http\Controllers\CFS;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Manifest;
use App\Models\Container as Cont;
use App\Models\Item;

use Auth;
use DataTables;

/**
 * Halaman & kirim ulang data CFS Center — pengiriman versi JSON (PIA CFS Pengiriman JSON NEW)
 *
 * Endpoint:
 *  - /apijson/container       : Coarri Container
 *  - /apijson/kemasan         : Coarri / Codeco Kemasan
 *  - /apijson/kemasan_detail  : Detail HBL Kemasan
 */
class CfsDefaultController extends Controller
{
    private string $baseUrl;
    private string $user;
    private string $password;
    private string $kodeTps;
    private string $kodeGudang;
    private string $kodeKantor;

    // Forwarder yang memakai consolidator CV. DAUN MAS MULIA
    private const DAUN_MAS_FORWARDING_IDS = [9273, 9269, 9214];

    public function __construct()
    {
        $this->middleware('auth');

        $this->baseUrl    = rtrim(config('services.cfs_center.base_url', 'https://pelindo-cfscenter.com/index.php/apijson'), '/');
        $this->user       = config('services.cfs_center.username', '1MUT');
        $this->password   = config('services.cfs_center.password', '1MUT');
        $this->kodeTps    = config('services.cfs_center.kode_tps', '1MUT');
        $this->kodeGudang = config('services.cfs_center.kode_gudang', '1MUT');
        $this->kodeKantor = config('services.cfs_center.kode_kantor', '040300');
    }

    /* =====================================================================
     *  CONTAINER
     * ===================================================================== */

    public function indexContainer()
    {
        $data['title'] = 'Container LCL - CFS Center';

        return view('cfs.data.container', $data);
    }

    public function dataContainer()
    {
        $containers = Cont::with(['job'])->where('coari_cfs_flag', 'Y');

        return DataTables::of($containers)
        ->addColumn('action', function($containers){
            return '<button class="btn btn-info resend" id="resend" data-id="'.$containers->id.'">Kirim Ulang</button>';
        })
        ->addColumn('kd_tps_asal', function($containers){
            return $containers->job->sandar->kd_tps_asal ?? '-';
        })
        ->addColumn('kapal', function($containers){
            return $containers->job->Kapal->name ?? '-';
        })
        ->rawColumns(['action', 'checkBox'])
        ->make(true);
    }

    public function resendContainer(Request $request)
    {
        if (!$request->has('ids')) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih Container dahulu!'
            ]);
        }

        $containers = Cont::whereIn('id', $request->ids)->get();

        try {
            $gagal = [];

            foreach ($containers as $cont) {
                $result = $this->send('container', $this->buildContainerPayload($cont));

                $cont->update([
                    'coari_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'coari_cfs_response' => $result['body'],
                    'coari_cfs_at'       => Carbon::now(),
                ]);

                if (! $result['success']) {
                    $gagal[] = $cont->nocontainer;
                }
            }

            return $this->hasilKirim($gagal, 'Container');

        } catch (\Throwable $th) {
            $this->logError('RESEND CONT ERROR', $th, ['ids' => $request->ids]);

            return response()->json([
                'success' => false,
                'message' => 'Opss Something Wrong : ' . $th->getMessage(),
            ]);
        }
    }

    /* =====================================================================
     *  MANIFEST
     * ===================================================================== */

    public function indexManifest()
    {
        $data['title'] = 'Manifest LCL - CFS Center';

        return view('cfs.data.manifest', $data);
    }

    public function dataManifest(Request $request)
    {
        set_time_limit(0);
        ini_set('max_execution_time', 0);

        // Perbesar memory
        ini_set('memory_limit', '-1');
        $manifest = Manifest::with(['job', 'cont'])->where('coari_cfs_flag' ,'Y')->orWhere('codeco_cfs_flag', 'Y')->orWhere('detil_hbl_cfs_flag', 'Y')->whereNull('tglrelease')->get();

        return DataTables::of($manifest)
        ->addColumn('coari', function($manifest){
            return '<button class="btn btn-success coariResend" id="coariResend" data-id="'.$manifest->id.'">Resend Coari</button>';
        })
        ->addColumn('codeco', function($manifest){
            return '<button class="btn btn-warning" id="codecoResend" data-id="'.$manifest->id.'">Resend Codeco</button>';
        })
        ->addColumn('detail', function($manifest){
            return '<button class="btn btn-danger" id="detailResend" data-id="'.$manifest->id.'">Resend Detail HBL</button>';
        })
        ->addColumn('kapal', function($manifest){
            return $manifest->job->Kapal->name ?? '-';
        })
        ->addColumn('kd_tps_asal', function($manifest){
            return $manifest->job->sandar->kd_tps_asal ?? '-';
        })
        ->rawColumns(['coari', 'codeco', 'detail'])
        ->make(true);
    }

    public function coariManifest(Request $request)
    {
        if (!$request->has('ids')) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih Manifest terlebih dahulu'
            ]);
        }

        $manifestes = Manifest::whereIn('id', $request->ids)->get();
        $notAllowed = $manifestes->filter(function ($item) {
            return optional($item->cont)->tglmasuk === null;
        });
        if ($notAllowed->isNotEmpty()) {
            $noHbl = $notAllowed->pluck('nohbl')->implode(', ');

            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat mengirimkan pilihan karena ada No HBL yang belum gate-in : ' . $noHbl . ', Hubungi admin atau petugas gate',
            ]);
        }

        $gagal = [];

        foreach ($manifestes as $manifest) {
            try {
                $job = $manifest->job;

                $payload = $this->buildKemasanPayload($manifest, [
                    'kodeDokumen'         => '5',
                    'kodeDokumenInOut'    => '3', // PLP
                    'nomorDokumenInOut'   => $job->noplp ?? '',
                    'tanggalDokumenInOut' => $this->fmtDate($job->ttgl_plp ?? null),
                    'waktuInOut'          => $this->fmtDateTime($manifest->cont->tglmasuk ?? null, $manifest->cont->jammasuk ?? null),
                    'refNumber'           => $manifest->notally ?? '-',
                ]);

                $result = $this->send('kemasan', $payload);

                $manifest->update([
                    'coari_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'coari_cfs_response' => $result['body'],
                    'coari_cfs_at'       => Carbon::now(),
                ]);

                if (! $result['success']) {
                    $gagal[] = $manifest->nohbl;
                }
            } catch (\Throwable $e) {
                $this->logError('RESEND COARI KMS ERROR', $e, [
                    'manifest_id' => $manifest->id,
                    'no_hbl'      => $manifest->nohbl,
                ]);
                $gagal[] = $manifest->nohbl;
            }
        }

        return $this->hasilKirim($gagal, 'HBL');
    }

    public function codecoManifest(Request $request)
    {
        if (!$request->has('ids')) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih Manifest terlebih dahulu'
            ]);
        }

        $manifestes = Manifest::whereIn('id', $request->ids)->get();
        $notAllowed = $manifestes->whereNull('tglrelease');
        if ($notAllowed->isNotEmpty()) {
            $noHbl = $notAllowed->pluck('nohbl')->implode(', ');
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat mengirimkan pilihan karena ada No HBL yang belum gate-out : ' . $noHbl . ', Hubungi admin atau petugas gate',
            ]);
        }

        $gagal = [];

        foreach ($manifestes as $manifest) {
            try {
                $payload = $this->buildKemasanPayload($manifest, [
                    'kodeDokumen'         => '6',
                    'kodeDokumenInOut'    => (string) ($manifest->kd_dok_inout ?? ''),
                    'nomorDokumenInOut'   => $manifest->no_dok ?? '',
                    'tanggalDokumenInOut' => $this->fmtDate($manifest->tgl_dok ?? null),
                    'waktuInOut'          => $this->fmtDateTime($manifest->tglrelease, $manifest->jamrelease),
                    'refNumber'           => $manifest->notally ?? '-',
                ]);

                $result = $this->send('kemasan', $payload);

                $manifest->update([
                    'codeco_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'codeco_cfs_response' => $result['body'],
                    'codeco_cfs_at'       => Carbon::now(),
                ]);

                if (! $result['success']) {
                    $gagal[] = $manifest->nohbl;
                }
            } catch (\Throwable $e) {
                $this->logError('RESEND CODECO KMS ERROR', $e, [
                    'manifest_id' => $manifest->id,
                    'no_hbl'      => $manifest->nohbl,
                ]);
                $gagal[] = $manifest->nohbl;
            }
        }

        return $this->hasilKirim($gagal, 'HBL');
    }

    public function detilManifest(Request $request)
    {
        if (!$request->has('ids')) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih Manifest terlebih dahulu'
            ]);
        }

        $manifestes = Manifest::whereIn('id', $request->ids)->get();
        $notAllowed = $manifestes->whereNull('tglstripping');
        if ($notAllowed->isNotEmpty()) {
            $noHbl = $notAllowed->pluck('nohbl')->implode(', ');
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat mengirimkan pilihan karena ada No HBL yang belum Stripping : ' . $noHbl . ', Hubungi admin atau petugas gudang',
            ]);
        }

        $gagal = [];

        foreach ($manifestes as $manifest) {
            try {
                $job    = $manifest->job;
                $weight = (float) ($manifest->weight ?? 0);

                $type = 'NORMAL';
                if ($weight >= 2500) {
                    $type = 'OH';
                }
                if ($manifest->dg_label == 'Y') {
                    $type = 'BB'; // sama seperti versi lama controller ini
                }

                $consolidator = $this->consolidator($job);

                $payload = [
                    'DETAIL_HBL' => [
                        'NO_BL_AWB'           => $manifest->nohbl,
                        'TGL_BL_AWB'          => $this->fmtDate($manifest->tgl_hbl, 'Y-m-d'),
                        'NO_MASTER_BL_AWB'    => $job->nombl ?? null,
                        'TGL_MASTER_BL_AWB'   => $this->fmtDate($job->tgl_master_bl ?? null, 'Y-m-d'),
                        'WEIGHT'              => $weight,
                        'MEASURE'             => (float) ($manifest->meas ?? 0),
                        'KD_GUDANG'           => $this->kodeGudang,
                        'NO_PLP'              => $job->noplp ?? null,
                        'TGL_PLP'             => $this->fmtDate($job->ttgl_plp ?? null, 'Ymd'), // sesuai contoh PIA: 20260812
                        'NO_BC11'             => $job->tno_bc11 ?? null,
                        'TGL_BC11'            => $this->fmtDate($job->ttgl_bc11 ?? null, 'Y-m-d'),
                        'TGL_STRIPPING'       => $this->fmtDateTime($manifest->tglstripping, $manifest->jamstripping, 'Y-m-d H:i:s'),
                        'TYPE_CARGO'          => $type,
                        'RAK'                 => $this->buildRak($manifest->id),
                        'DESCRIPTION'         => $manifest->descofgoods ?? '-',
                        'TGL_BEHANDLE'        => $this->fmtDateTime($manifest->tglbehandle, $manifest->jambehandle, 'Y-m-d H:i:s'),
                        'FL_SEGEL_MERAH'      => $manifest->flag_segel_merah ?? 'N',
                        'TGL_SEGEL_MERAH'     => $this->fmtDate($manifest->tanggal_segel_merah, 'Y-m-d H:i:s'),
                        'NAMA_CONSOLIDATOR'   => $consolidator['nama'],
                        'NPWP_CONSOLIDATOR'   => $consolidator['npwp'],
                        'ALAMAT_CONSOLIDATOR' => $consolidator['alamat'],
                        'OVERWEIGHT'          => $weight >= 2500 ? 'Y' : 'N',
                    ],
                ];

                $result = $this->send('kemasan_detail', $payload);

                $manifest->update([
                    'detil_hbl_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'detil_hbl_cfs_response' => $result['body'],
                    'detil_hbl_cfs_at'       => Carbon::now(),
                ]);

                if (! $result['success']) {
                    $gagal[] = $manifest->nohbl;
                }
            } catch (\Throwable $e) {
                $this->logError('RESEND DETAIL HBL ERROR', $e, [
                    'manifest_id' => $manifest->id,
                    'no_hbl'      => $manifest->nohbl,
                ]);
                $gagal[] = $manifest->nohbl;
            }
        }

        return $this->hasilKirim($gagal, 'HBL');
    }

    /* =====================================================================
     *  HELPERS
     * ===================================================================== */

    /**
     * Payload Coarri Container.
     */
    private function buildContainerPayload(Cont $cont): array
    {
        $job = $cont->job;

        return [
            'header' => [
                'kodeDokumen'          => '5', // 5 = Coarri (gate-in gudang), sama dengan versi XML
                'noBc11'               => $job->tno_bc11 ?? '',
                'tanggalBc11'          => $this->fmtDate($job->ttgl_bc11 ?? null),
                'nomorVoyFlight'       => $job->voy ?? '-',
                'tanggalBerangkat'     => '',
                'namaAngkut'           => $job->PLP->nm_angkut ?? '-',
                'refNumber'            => $job->nojoborder ?? '-',
                'kodeSaranaPengangkut' => '',
                'kodeTps'              => $this->kodeTps,
                'tanggalTiba'          => $this->fmtDate($job->eta ?? null),
                'kodeGudang'           => $this->kodeGudang,
                'callSign'             => $job->PLP->call_sign ?? '-',
            ],
            'kontainer' => [
                [
                    'tanggalSegelBc'      => '',
                    'tanggalDokumenInOut' => $this->fmtDate($job->ttgl_plp ?? null),
                    'tanggalBlAwb'        => $this->fmtDate($cont->tgl_bl_awb ?? null),
                    'flagKontainerKosong' => false,
                    'waktuInOut'          => $this->fmtDateTime($cont->tglmasuk, $cont->jammasuk),
                    'gudangTujuan'        => $this->kodeGudang,
                    'kodeDokumenInOut'    => '3', // 3 = PLP
                    'ukuranKontainer'     => (string) ($cont->size ?? ''),
                    'flagKontainer'       => false,
                    'kodeTimbun'          => '',
                    'noMasterBlAwb'       => $job->nombl ?? '',
                    'pelabuhanBongkar'    => $job->bongkar->kode ?? '',
                    'nomorDokumenInOut'   => $job->noplp ?? $job->PLP->no_plp ?? '-',
                    'nomorPolisi'         => $cont->nopol ?? '',
                    'nomorIjinTps'        => '',
                    'nomorPosBc11'        => '',
                    'tanggalMasterBlAwb'  => $this->fmtDate($job->tgl_master_bl ?? null),
                    'nomorSegelBc'        => '-',
                    'consignee'           => '',
                    'pelabuhanMuat'       => $job->muat->kode ?? '',
                    'nomorDaftarPabean'   => '-',
                    'noBlAwb'             => $cont->nobl ?? '',
                    'kodeKantor'          => $this->kodeKantor,
                    'nomorKontainer'      => $cont->nocontainer,
                    'idConsignee'         => '-',
                    'jenisKontainer'      => 'LCL', // versi XML: 'L'
                    'nomorSegel'          => '-',
                    'isoCode'             => '',
                    'tanggalDaftarPabean' => '',
                    'pelabuhanTransit'    => $job->transit->kode ?? '',
                    'bruto'               => (float) ($cont->weight ?? 0),
                    'tanggalIjinTps'      => '',
                ],
            ],
        ];
    }

    /**
     * Payload Coarri/Codeco Kemasan.
     */
    private function buildKemasanPayload(Manifest $manifest, array $opt): array
    {
        $job  = $manifest->job;
        $cont = $manifest->cont;

        return [
            'header' => [
                'nomorPosBc11'              => $manifest->no_pos_bc11 ?? '',
                'tanggalBc11'               => $this->fmtDate($job->ttgl_bc11 ?? null),
                'nomorVoyFlight'            => $job->voy ?? '-',
                'tanggalBerangkat'          => '',
                'kodeTps'                   => $this->kodeTps,
                'callSign'                  => $job->PLP->call_sign ?? '-',
                'tanggalPerkiraanBerangkat' => '',
                'kodeDokumen'               => $opt['kodeDokumen'],
                'nomorBc11'                 => $job->tno_bc11 ?? '',
                'namaAngkut'                => $job->PLP->nm_angkut ?? '-',
                'refNumber'                 => $opt['refNumber'],
                'tanggalTiba'               => $this->fmtDate($job->eta ?? null),
                'kodeSaranaAngkutInOut'     => '1',
                'kodeGudang'                => $this->kodeGudang,
            ],
            'detil' => [
                [
                    'tanggalDokumenInOut'   => $opt['tanggalDokumenInOut'],
                    'tanggalSegelBc'        => '',
                    'tanggalBc11'           => $this->fmtDate($job->ttgl_bc11 ?? null),
                    'tanggalBlAwb'          => $this->fmtDate($manifest->tgl_hbl),
                    'waktuInOut'            => $opt['waktuInOut'],
                    'gudangTujuan'          => $this->kodeGudang,
                    'kodeDokumenInOut'      => $opt['kodeDokumenInOut'],
                    'kontainerAsal'         => $cont->nocontainer ?? '',
                    'nomorMasterBlAwb'      => $job->nombl ?? '',
                    'nomorBc11'             => $job->tno_bc11 ?? '',
                    'jumlahKemasan'         => (string) ($manifest->quantity ?? 0),
                    'kodeTimbun'            => $manifest->kd_timbun ?? '',
                    'nomorDokumenInOut'     => $opt['nomorDokumenInOut'],
                    'pelabuhanBongkar'      => $cont->job->bongkar->kode ?? '',
                    'nomorBlAwb'            => $manifest->nohbl,
                    'nomorPolisi'           => $cont->nopol ?? '',
                    'nomorIjinTps'          => '',
                    'nomorPosBc11'          => $manifest->no_pos_bc11 ?? '',
                    'tanggalMasterBlAwb'    => $this->fmtDate($job->tgl_master_bl ?? null),
                    'nomorSegelBc'          => '',
                    'consignee'             => $manifest->customer->name ?? '',
                    'pelabuhanMuat'         => $cont->job->muat->kode ?? '',
                    'nomorDaftarPabean'     => '',
                    'kodeKantor'            => $this->kodeKantor,
                    'seriKemasan'           => '1',
                    'idConsignee'           => (string) ($manifest->customer->id ?? ''),
                    'kodeKemasan'           => $manifest->packing->code ?? '',
                    'kodeSaranaAngkutInOut' => '1',
                    'tanggalDaftarPabean'   => '',
                    'pelabuhanTransit'      => $cont->job->transit->kode ?? '',
                    'bruto'                 => (string) ($manifest->weight ?? 0),
                    'tanggalIjinTps'        => '',
                ],
            ],
        ];
    }

    /**
     * Kirim JSON ke CFS Center. Auth: username & password per gudang (Basic Auth).
     */
    private function send(string $endpoint, array $payload): array
    {
        $response = Http::withBasicAuth($this->user, $this->password)
            ->withOptions(['verify' => false]) // setara verify_peer=false di versi SOAP
            ->acceptJson()
            ->timeout(60)
            ->post($this->baseUrl . '/' . $endpoint, $payload);

        $body = $response->body();

        Log::channel('cfs')->info('CFS JSON (MANUAL) ' . strtoupper($endpoint), [
            'user'     => optional(Auth::user())->id,
            'payload'  => $payload,
            'status'   => $response->status(),
            'response' => $body,
        ]);

        return [
            'success' => $this->isSuccess($response),
            'body'    => $body,
        ];
    }

    /**
     * Format respon sukses belum tertulis di PIA — cek beberapa pola umum.
     * Sesuaikan setelah melihat respon asli dari server.
     */
    private function isSuccess($response): bool
    {
        if (! $response->successful()) {
            return false;
        }

        $json = $response->json();
        if (is_array($json)) {
            foreach (['status', 'success', 'result'] as $key) {
                if (array_key_exists($key, $json)) {
                    $v = $json[$key];
                    if ($v === true || $v === 1 || in_array(strtolower((string) $v), ['true', 'success', 'sukses', 'ok', '1', '200'], true)) {
                        return true;
                    }
                }
            }
        }

        return stripos($response->body(), 'berhasil') !== false;
    }

    /**
     * Respon ke frontend: sukses semua, atau sebutkan yang ditolak server CFS.
     */
    private function hasilKirim(array $gagal, string $label)
    {
        if (empty($gagal)) {
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dikirim',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Sebagian data gagal diterima CFS Center. ' . $label . ': ' . implode(', ', $gagal) . '. Cek kolom response untuk detailnya.',
        ]);
    }

    private function fmtDate($value, string $format = 'd-m-Y'): ?string
    {
        if (empty($value)) {
            return $format === 'd-m-Y' ? '' : null;
        }
        return Carbon::parse($value)->format($format);
    }

    /**
     * Gabungkan kolom tanggal + jam terpisah menjadi satu waktu.
     */
    private function fmtDateTime($tgl, $jam = null, string $format = 'd-m-Y H:i:s'): ?string
    {
        if (empty($tgl)) {
            return $format === 'd-m-Y H:i:s' ? '' : null;
        }
        $date = Carbon::parse($tgl)->format('Y-m-d');
        $time = $jam ? Carbon::parse($jam)->format('H:i:s') : '00:00:00';

        return Carbon::parse($date . ' ' . $time)->format($format);
    }

    private function buildRak(int $manifestId): string
    {
        $items = Item::where('manifest_id', $manifestId)->with('tier')->whereNotNull('tier')->get();

        $rak = $items->map(function ($i) {
            if ($i->Tier && $i->Tier->Rack) {
                return $i->Tier->Rack->name . '-' . $i->Tier->tier;
            }
            return null;
        })->filter()->unique();

        // Format contoh PIA: "G2.C2051;G2.C2052;"
        return $rak->isNotEmpty() ? $rak->implode(';') . ';' : '-';
    }

    private function consolidator($job): array
    {
        $isDaunMas = in_array($job->forwarding_id ?? null, self::DAUN_MAS_FORWARDING_IDS);

        return $isDaunMas
            ? [
                'nama'   => 'CV. DAUN MAS MULIA',
                'npwp'   => '0270758527042000',
                'alamat' => 'JLN. YOS SUDARSO KEBON BAWANG FORT BARAT NO. 16 KEBON BAWANG TANJUNG PRIOK',
            ]
            : [
                'nama'   => 'PT. LOGISTIK KARYA BERMITRA',
                'npwp'   => '0924302722427000',
                'alamat' => 'JL. BINTARA 9 NO. 158 RT. 001 RW. 005 BINTARA BEKASI BARAT KOTA BEKASI JAWA BARAT 97134',
            ];
    }

    private function logError(string $title, \Throwable $e, array $context = []): void
    {
        Log::channel('cfs')->error($title, array_merge($context, [
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
            'trace'   => $e->getTraceAsString(),
            'time'    => now()->toDateTimeString(),
        ]));
    }
}