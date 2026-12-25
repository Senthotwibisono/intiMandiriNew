<?php

namespace App\Http\Controllers\CFS;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Manifest;
use App\Models\Container as Cont;
use App\Models\Item;

/**
 * Pengiriman data CFS ke Pelindo CFS Center — versi JSON (PIA CFS Pengiriman JSON NEW)
 *
 * Endpoint:
 *  - /apijson/container       : Coarri Container
 *  - /apijson/kemasan         : Coarri / Codeco Kemasan
 *  - /apijson/kemasan_detail  : Detail HBL Kemasan
 */
class PengirimanDataCFSController extends Controller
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
        $this->baseUrl    = rtrim(config('services.cfs_center.base_url', 'https://pelindo-cfscenter.com/index.php/apijson'), '/');
        $this->user       = config('services.cfs_center.username', '1MUT');
        $this->password   = config('services.cfs_center.password', '1MUT');
        $this->kodeTps    = config('services.cfs_center.kode_tps', '1MUT');
        $this->kodeGudang = config('services.cfs_center.kode_gudang', '1MUT');
        $this->kodeKantor = config('services.cfs_center.kode_kantor', '040300');
    }

    /* =====================================================================
     *  COARRI CONTAINER  →  POST /apijson/container
     * ===================================================================== */
    public function CoariCont(?array $ids = null)
    {
        // $ids diisi dari menu Monitoring CFS (kirim ulang data tertentu); scheduler memanggil tanpa argumen
        $conts = Cont::whereNotNull('tglmasuk')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('coari_cfs_flag', 'N'))
            ->get();

        foreach ($conts as $cont) {
            try {
                $job = $cont->job;

                $payload = [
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

                $result = $this->send('container', $payload);

                $cont->update([
                    'coari_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'coari_cfs_response' => $result['body'],
                    'coari_cfs_at'       => Carbon::now(),
                ]);
            } catch (\Throwable $e) {
                $this->logError('COARI CONT ERROR', $e, [
                    'container_id' => $cont->id,
                    'container'    => $cont->nocontainer,
                ]);
                continue;
            }
        }

        return true;
    }

    /* =====================================================================
     *  COARRI KEMASAN  →  POST /apijson/kemasan  (kodeDokumen 5)
     * ===================================================================== */
    public function CoariKMS(?array $ids = null)
    {
        $manifestes = Manifest::whereNotNull('tglstripping')
            ->whereNotNull('tgl_hbl')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('coari_cfs_flag', 'N'))
            ->take(50)
            ->get();

        foreach ($manifestes as $manifest) {
            try {
                $job = $manifest->job;

                $payload = $this->buildKemasanPayload($manifest, [
                    'kodeDokumen'       => '5',
                    'kodeDokumenInOut'  => '3', // PLP
                    'nomorDokumenInOut' => $job->noplp ?? '',
                    'tanggalDokumenInOut' => $this->fmtDate($job->ttgl_plp ?? null),
                    'waktuInOut'        => $this->fmtDateTime($manifest->cont->tglmasuk ?? null, $manifest->cont->jammasuk ?? null),
                    'refNumber'         => $manifest->notally ?? '-',
                ]);

                $result = $this->send('kemasan', $payload);

                $manifest->update([
                    'coari_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'coari_cfs_response' => $result['body'],
                    'coari_cfs_at'       => Carbon::now(),
                ]);
            } catch (\Throwable $e) {
                $this->logError('COARI KMS ERROR', $e, [
                    'manifest_id' => $manifest->id,
                    'no_hbl'      => $manifest->nohbl,
                    'container'   => $manifest->cont->nocontainer ?? null,
                ]);
                continue;
            }
        }

        return true;
    }

    /* =====================================================================
     *  CODECO KEMASAN  →  POST /apijson/kemasan  (kodeDokumen 6)
     * ===================================================================== */
    public function CodecoKMS(?array $ids = null)
    {
        $manifestes = Manifest::whereNotNull('tglstripping')
            ->whereNotNull('tglrelease')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('codeco_cfs_flag', 'N'))
            ->get();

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
            } catch (\Throwable $e) {
                $this->logError('CODECO KMS ERROR', $e, [
                    'manifest_id' => $manifest->id,
                    'no_hbl'      => $manifest->nohbl,
                ]);
                continue;
            }
        }

        return true;
    }

    /* =====================================================================
     *  DETAIL HBL  →  POST /apijson/kemasan_detail
     * ===================================================================== */
    public function detilHouseBl(?array $ids = null)
    {
        $manifestes = Manifest::whereNotNull('tglstripping')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('detil_hbl_cfs_flag', 'N'))
            ->take(100)
            ->get();

        foreach ($manifestes as $manifest) {
            try {
                $job    = $manifest->job;
                $weight = (float) ($manifest->weight ?? 0);

                $type = 'NORMAL';
                if ($weight >= 2500) {
                    $type = 'OH';
                }
                if ($manifest->dg_label == 'Y') {
                    $type = 'DG';
                }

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
                        'NAMA_CONSOLIDATOR'   => $this->consolidator($job)['nama'],
                        'NPWP_CONSOLIDATOR'   => $this->consolidator($job)['npwp'],
                        'ALAMAT_CONSOLIDATOR' => $this->consolidator($job)['alamat'],
                        'OVERWEIGHT'          => $weight >= 2500 ? 'Y' : 'N',
                    ],
                ];

                $result = $this->send('kemasan_detail', $payload);

                $manifest->update([
                    'detil_hbl_cfs_flag'     => $result['success'] ? 'Y' : 'N',
                    'detil_hbl_cfs_response' => $result['body'],
                    'detil_hbl_cfs_at'       => Carbon::now(),
                ]);
            } catch (\Throwable $e) {
                $this->logError('DETAIL HBL ERROR', $e, [
                    'manifest_id' => $manifest->id,
                    'no_hbl'      => $manifest->nohbl,
                ]);
                continue;
            }
        }

        return true;
    }

    /* =====================================================================
     *  HELPERS
     * ===================================================================== */

    /**
     * Payload Coarri/Codeco Kemasan (dipakai CoariKMS & CodecoKMS).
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

        Log::channel('cfs')->info('CFS JSON ' . strtoupper($endpoint), [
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

/*
|--------------------------------------------------------------------------
| config/services.php  — tambahkan:
|--------------------------------------------------------------------------
| 'cfs_center' => [
|     'base_url'    => env('CFS_CENTER_URL', 'https://pelindo-cfscenter.com/index.php/apijson'),
|     'username'    => env('CFS_CENTER_USER', '1MUT'),
|     'password'    => env('CFS_CENTER_PASS', '1MUT'),
|     'kode_tps'    => env('CFS_CENTER_KODE_TPS', '1MUT'),
|     'kode_gudang' => env('CFS_CENTER_KODE_GUDANG', '1MUT'),
|     'kode_kantor' => env('CFS_CENTER_KODE_KANTOR', '040300'),
| ],
*/