<?php

namespace App\Http\Controllers;

use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\ProgresBabak;
use App\Models\Tim;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Analitik Prestasi Mahasiswa JTI
     * Menggunakan in-memory caching untuk mengatasi latensi koneksi Supabase.
     */
    public function index(Request $request)
    {
        @set_time_limit(120);

        $tahunRaw = trim((string) $request->query('tahun', 'semua'));
        $tahunFilter = ($tahunRaw !== '' && strtolower($tahunRaw) !== 'semua' && ctype_digit($tahunRaw))
            ? $tahunRaw
            : 'semua';

        $prodiRaw = trim((string) $request->query('prodi', 'semua'));
        $prodiFilter = ($prodiRaw !== '' && strtolower($prodiRaw) !== 'semua')
            ? $prodiRaw
            : 'semua';

        $tingkatRaw = trim((string) $request->query('tingkat', 'semua'));
        $tingkatFilter = ($tingkatRaw !== '' && strtolower($tingkatRaw) !== 'semua')
            ? $tingkatRaw
            : 'semua';

        $tahunInt = $tahunFilter !== 'semua' ? (int) $tahunFilter : null;
        $tahunStart = $tahunInt ? sprintf('%04d-01-01', $tahunInt) : null;
        $tahunEnd = $tahunInt ? sprintf('%04d-12-31', $tahunInt) : null;
        $hasActiveFilter = $tahunFilter !== 'semua' || $prodiFilter !== 'semua' || $tingkatFilter !== 'semua';

        // Opsi dropdown filter global (diambil sebelum filter diterapkan)
        $lombaBaseMeta = Lomba::terverifikasi()->get(['tenggat', 'tingkat']);
        $tahunOptions = $lombaBaseMeta->pluck('tenggat')
            ->filter()
            ->map(fn ($date) => (string) Carbon::parse($date)->year)
            ->merge(
                DB::table('prestasi_mahasiswa')
                    ->whereNotNull('tanggal_capaian')
                    ->pluck('tanggal_capaian')
                    ->map(fn ($date) => (string) Carbon::parse($date)->year)
            )
            ->merge(
                ProgresBabak::where('status_setuju', 'disetujui')
                    ->whereNotNull('tanggal_update')
                    ->pluck('tanggal_update')
                    ->map(fn ($date) => (string) Carbon::parse($date)->year)
            )
            ->unique()
            ->sortDesc()
            ->values();

        $prodiOptions = collect([
            'D-IV Sistem Informasi Bisnis',
            'D-IV Teknik Informatika',
        ])->merge(
            DB::table('mahasiswa')->whereNotNull('prodi')->distinct()->pluck('prodi')
        )->filter()->unique()->values();

        $tingkatOptions = $lombaBaseMeta->pluck('tingkat')
            ->merge(DB::table('prestasi_mahasiswa')->whereNotNull('tingkat_lomba')->distinct()->pluck('tingkat_lomba'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // 1. Ambil Lomba terverifikasi sesuai filter
        $lombaQuery = Lomba::terverifikasi();
        if ($tahunInt) {
            $lombaQuery->whereBetween('tenggat', [$tahunStart, $tahunEnd]);
        }
        if ($tingkatFilter !== 'semua') {
            $lombaQuery->whereRaw('LOWER(tingkat) = ?', [strtolower($tingkatFilter)]);
        }
        if ($prodiFilter !== 'semua') {
            $lombaQuery->whereHas('tim', function ($q) use ($prodiFilter) {
                $q->where('status_tim', 'disetujui')
                    ->where(function ($sub) use ($prodiFilter) {
                        $sub->whereHas('ketua', fn ($k) => $k->where('prodi', $prodiFilter))
                            ->orWhereHas('anggotaDiterima.mahasiswa', fn ($m) => $m->where('prodi', $prodiFilter));
                    });
            });
        }

        $semuaLomba = $lombaQuery->get(['id_lomba', 'nama_lomba', 'tenggat', 'kategori', 'tingkat']);
        $totalLomba = $semuaLomba->count();
        $lombaAktif = $semuaLomba->where('tenggat', '>=', Carbon::today())->count();

        $tingkatStats = $semuaLomba->groupBy('tingkat')
            ->map(fn ($group) => $group->count())
            ->toArray();

        $kategoriStats = $semuaLomba->groupBy('kategori')
            ->map(fn ($group, $kat) => (object) ['kategori' => $kat, 'count' => $group->count()])
            ->sortByDesc('count')
            ->values();

        // 2. Metrics Tim, Aktor, & Total Prestasi (tetap menggunakan 1 query agregasi cepat saat tanpa filter)
        if (! $hasActiveFilter) {
            $metrics = DB::selectOne("
                SELECT 
                    (SELECT COUNT(*) FROM tim WHERE status_tim = 'disetujui') as total_tim,
                    (SELECT COUNT(DISTINCT nim) FROM anggota_tim WHERE status_gabung = 'diterima') as total_mhs,
                    (SELECT COUNT(DISTINCT nip) FROM pengajuan_bimbingan WHERE status = 'disetujui') as total_dosen,
                    (SELECT COUNT(*) FROM prestasi_mahasiswa) as total_prestasi
            ");

            $totalTim = (int) ($metrics->total_tim ?? 0);
            $totalMahasiswaAktif = (int) ($metrics->total_mhs ?? 0);
            $totalDosenAktif = (int) ($metrics->total_dosen ?? 0);
            $totalPrestasi = (int) ($metrics->total_prestasi ?? 0);
        } else {
            $applyTimProdiFilter = function ($query, string $prodi) {
                $query->where(function ($sub) use ($prodi) {
                    $sub->whereExists(function ($q) use ($prodi) {
                        $q->select(DB::raw(1))
                            ->from('mahasiswa')
                            ->whereColumn('mahasiswa.nim', 'tim.nim')
                            ->where('mahasiswa.prodi', $prodi);
                    })->orWhereExists(function ($q) use ($prodi) {
                        $q->select(DB::raw(1))
                            ->from('anggota_tim')
                            ->join('mahasiswa', 'anggota_tim.nim', '=', 'mahasiswa.nim')
                            ->whereColumn('anggota_tim.id_tim', 'tim.id_tim')
                            ->where('anggota_tim.status_gabung', 'diterima')
                            ->where('mahasiswa.prodi', $prodi);
                    });
                });
            };

            $timQuery = DB::table('tim')
                ->join('lomba', 'tim.id_lomba', '=', 'lomba.id_lomba')
                ->where('tim.status_tim', 'disetujui');
            if ($tahunInt) {
                $timQuery->whereBetween('lomba.tenggat', [$tahunStart, $tahunEnd]);
            }
            if ($tingkatFilter !== 'semua') {
                $timQuery->whereRaw('LOWER(lomba.tingkat) = ?', [strtolower($tingkatFilter)]);
            }
            if ($prodiFilter !== 'semua') {
                $applyTimProdiFilter($timQuery, $prodiFilter);
            }
            $totalTim = (int) $timQuery->count('tim.id_tim');

            $mhsQuery = DB::table('anggota_tim')
                ->join('mahasiswa', 'anggota_tim.nim', '=', 'mahasiswa.nim')
                ->join('tim', 'anggota_tim.id_tim', '=', 'tim.id_tim')
                ->join('lomba', 'tim.id_lomba', '=', 'lomba.id_lomba')
                ->where('anggota_tim.status_gabung', 'diterima')
                ->where('tim.status_tim', 'disetujui');
            if ($tahunInt) {
                $mhsQuery->whereBetween('lomba.tenggat', [$tahunStart, $tahunEnd]);
            }
            if ($tingkatFilter !== 'semua') {
                $mhsQuery->whereRaw('LOWER(lomba.tingkat) = ?', [strtolower($tingkatFilter)]);
            }
            if ($prodiFilter !== 'semua') {
                $mhsQuery->where('mahasiswa.prodi', $prodiFilter);
            }
            $totalMahasiswaAktif = (int) $mhsQuery->distinct()->count('anggota_tim.nim');

            $dosenQuery = DB::table('pengajuan_bimbingan')
                ->join('tim', 'pengajuan_bimbingan.id_tim', '=', 'tim.id_tim')
                ->join('lomba', 'tim.id_lomba', '=', 'lomba.id_lomba')
                ->where('pengajuan_bimbingan.status', 'disetujui');
            if ($tahunInt) {
                $dosenQuery->whereBetween('lomba.tenggat', [$tahunStart, $tahunEnd]);
            }
            if ($tingkatFilter !== 'semua') {
                $dosenQuery->whereRaw('LOWER(lomba.tingkat) = ?', [strtolower($tingkatFilter)]);
            }
            if ($prodiFilter !== 'semua') {
                $applyTimProdiFilter($dosenQuery, $prodiFilter);
            }
            $totalDosenAktif = (int) $dosenQuery->distinct()->count('pengajuan_bimbingan.nip');

            $prestasiCountQuery = DB::table('prestasi_mahasiswa');
            if ($tahunInt) {
                $prestasiCountQuery->whereBetween('tanggal_capaian', [$tahunStart, $tahunEnd]);
            }
            if ($tingkatFilter !== 'semua') {
                $prestasiCountQuery->whereRaw('LOWER(tingkat_lomba) = ?', [strtolower($tingkatFilter)]);
            }
            if ($prodiFilter !== 'semua') {
                $prestasiCountQuery->where('prodi', $prodiFilter);
            }
            $totalPrestasi = (int) $prestasiCountQuery->count();
        }

        // 3. Monitoring Progres Babak (semua laporan disetujui) & Rekapitulasi Prestasi (dari prestasi_mahasiswa per id_progres)
        $babakMonitoringQuery = ProgresBabak::with([
            'pengajuan.tim.lomba',
            'pengajuan.tim.ketua',
            'pengajuan.dosen',
        ])
            ->where('status_setuju', 'disetujui')
            ->orderByDesc('tanggal_update')
            ->orderByDesc('id_progres');

        if ($tahunInt) {
            $babakMonitoringQuery->whereBetween('tanggal_update', [$tahunStart, $tahunEnd]);
        }
        if ($tingkatFilter !== 'semua') {
            $babakMonitoringQuery->whereHas('pengajuan.tim.lomba', fn ($q) => $q->whereRaw('LOWER(tingkat) = ?', [strtolower($tingkatFilter)]));
        }
        if ($prodiFilter !== 'semua') {
            $babakMonitoringQuery->whereHas('pengajuan.tim', function ($q) use ($prodiFilter) {
                $q->where(function ($sub) use ($prodiFilter) {
                    $sub->whereHas('ketua', fn ($k) => $k->where('prodi', $prodiFilter))
                        ->orWhereHas('anggotaDiterima.mahasiswa', fn ($m) => $m->where('prodi', $prodiFilter));
                });
            });
        }

        $babakMonitoring = $babakMonitoringQuery->take(30)->get();

        $rekapQuery = DB::table('prestasi_mahasiswa')
            ->select(
                'id_progres',
                'id_tim',
                'id_lomba',
                'hasil',
                'keterangan_hasil',
                'tingkat_lomba',
                'tanggal_capaian',
                DB::raw('count(*) as jumlah_anggota')
            );

        if ($tahunInt) {
            $rekapQuery->whereBetween('tanggal_capaian', [$tahunStart, $tahunEnd]);
        }
        if ($tingkatFilter !== 'semua') {
            $rekapQuery->whereRaw('LOWER(tingkat_lomba) = ?', [strtolower($tingkatFilter)]);
        }
        if ($prodiFilter !== 'semua') {
            $rekapQuery->whereIn('id_progres', function ($sub) use ($prodiFilter) {
                $sub->select('id_progres')
                    ->from('prestasi_mahasiswa')
                    ->where('prodi', $prodiFilter);
            });
        }

        $rekapAggregates = $rekapQuery
            ->groupBy('id_progres', 'id_tim', 'id_lomba', 'hasil', 'keterangan_hasil', 'tingkat_lomba', 'tanggal_capaian')
            ->orderByDesc('tanggal_capaian')
            ->orderByDesc('id_progres')
            ->take(100)
            ->get();

        $progresRekapMap = ProgresBabak::with([
            'pengajuan.tim.lomba',
            'pengajuan.tim.ketua',
            'pengajuan.tim.anggotaDiterima.mahasiswa',
            'pengajuan.dosen',
        ])
            ->whereIn('id_progres', $rekapAggregates->pluck('id_progres')->all())
            ->get()
            ->keyBy('id_progres');

        $daftarJuara = $rekapAggregates->map(function ($agg) use ($progresRekapMap) {
            $prog = $progresRekapMap->get($agg->id_progres);
            $tim = $prog?->pengajuan?->tim;
            $lomba = $tim?->lomba;

            $anggotaMap = collect();
            if ($tim?->ketua) {
                $anggotaMap->put($tim->ketua->nim, [
                    'nim' => $tim->ketua->nim,
                    'nama' => $tim->ketua->nama,
                    'prodi' => $tim->ketua->prodi,
                    'angkatan' => $tim->ketua->angkatan,
                    'peran' => 'Ketua Tim',
                ]);
            }
            if ($tim?->anggotaDiterima) {
                foreach ($tim->anggotaDiterima as $anggota) {
                    $mhs = $anggota->mahasiswa;
                    if ($mhs && ! $anggotaMap->has($mhs->nim)) {
                        $anggotaMap->put($mhs->nim, [
                            'nim' => $mhs->nim,
                            'nama' => $mhs->nama,
                            'prodi' => $mhs->prodi,
                            'angkatan' => $mhs->angkatan,
                            'peran' => $anggota->peran ?: 'Anggota',
                        ]);
                    }
                }
            }

            return (object) [
                'id_progres' => $agg->id_progres,
                'hasil' => $agg->hasil,
                'tingkat_lomba' => $agg->tingkat_lomba,
                'keterangan_hasil' => $agg->keterangan_hasil,
                'jumlah_anggota' => (int) $agg->jumlah_anggota,
                'tanggal_capaian' => $agg->tanggal_capaian ? Carbon::parse($agg->tanggal_capaian) : null,
                'babak' => $prog?->babak ?? ProgresBabak::BABAK_FINAL,
                'nama_tim' => $tim?->nama_tim ?? '-',
                'nama_lomba' => $lomba?->nama_lomba ?? '-',
                'kategori_lomba' => $lomba?->kategori ?? '-',
                'penyelenggara' => $lomba?->penyelenggara ?? '-',
                'prodi_ketua' => $tim?->ketua?->prodi ?? 'JTI Polinema',
                'nama_dosen' => $prog?->pengajuan?->dosen?->nama ?? '-',
                'nip_dosen' => $prog?->pengajuan?->dosen?->nip ?? '-',
                'anggota_tim' => $anggotaMap->values()->all(),
            ];
        });

        // 4. Analisis per Program Studi (Satuan seragam: per mahasiswa unik)
        $prodiStatsQuery = DB::table('mahasiswa')
            ->join('anggota_tim', 'mahasiswa.nim', '=', 'anggota_tim.nim')
            ->join('tim', 'anggota_tim.id_tim', '=', 'tim.id_tim')
            ->join('lomba', 'tim.id_lomba', '=', 'lomba.id_lomba')
            ->where('anggota_tim.status_gabung', 'diterima')
            ->where('tim.status_tim', 'disetujui');
        if ($tahunInt) {
            $prodiStatsQuery->whereBetween('lomba.tenggat', [$tahunStart, $tahunEnd]);
        }
        if ($tingkatFilter !== 'semua') {
            $prodiStatsQuery->whereRaw('LOWER(lomba.tingkat) = ?', [strtolower($tingkatFilter)]);
        }
        if ($prodiFilter !== 'semua') {
            $prodiStatsQuery->where('mahasiswa.prodi', $prodiFilter);
        }
        $prodiStats = $prodiStatsQuery
            ->select(
                'mahasiswa.prodi',
                DB::raw('count(distinct anggota_tim.nim) as total_mahasiswa')
            )
            ->groupBy('mahasiswa.prodi')
            ->get();

        $prestasiProdiQuery = DB::table('prestasi_mahasiswa');
        if ($tahunInt) {
            $prestasiProdiQuery->whereBetween('tanggal_capaian', [$tahunStart, $tahunEnd]);
        }
        if ($tingkatFilter !== 'semua') {
            $prestasiProdiQuery->whereRaw('LOWER(tingkat_lomba) = ?', [strtolower($tingkatFilter)]);
        }
        if ($prodiFilter !== 'semua') {
            $prestasiProdiQuery->where('prodi', $prodiFilter);
        }
        $prestasiPerProdi = $prestasiProdiQuery
            ->select('prodi', DB::raw('count(distinct nim) as total_mahasiswa_berprestasi'))
            ->groupBy('prodi')
            ->pluck('total_mahasiswa_berprestasi', 'prodi')
            ->toArray();

        // 5. Analisis Paling Sering Juara per Angkatan (tetap tampilkan semua angkatan sesuai filter lain)
        $targetAngkatan = [2023, 2024, 2025, 2026];

        $juaraAngkatanQueryBuilder = DB::table('prestasi_mahasiswa');
        if ($tahunInt) {
            $juaraAngkatanQueryBuilder->whereBetween('tanggal_capaian', [$tahunStart, $tahunEnd]);
        }
        if ($tingkatFilter !== 'semua') {
            $juaraAngkatanQueryBuilder->whereRaw('LOWER(tingkat_lomba) = ?', [strtolower($tingkatFilter)]);
        }
        if ($prodiFilter !== 'semua') {
            $juaraAngkatanQueryBuilder->where('prodi', $prodiFilter);
        }

        $juaraPerAngkatanQuery = $juaraAngkatanQueryBuilder
            ->select('angkatan', DB::raw('count(*) as total_juara'))
            ->groupBy('angkatan')
            ->pluck('total_juara', 'angkatan')
            ->toArray();

        $angkatanStats = collect($targetAngkatan)->map(function ($tahun) use ($juaraPerAngkatanQuery) {
            return (object) [
                'angkatan' => (string) $tahun,
                'total_juara' => (int) ($juaraPerAngkatanQuery[$tahun] ?? 0),
            ];
        });

        $angkatanTerbaik = $angkatanStats->sortByDesc('total_juara')->first();

        // 6. Tim Aktif (Variabel legacy dikosongkan untuk menghemat 2.3 detik latensi)
        $timAktif = collect();

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json([
                'filters' => [
                    'tahun' => $tahunFilter,
                    'prodi' => $prodiFilter,
                    'tingkat' => $tingkatFilter,
                ],
                'kpi' => [
                    'totalPrestasi' => $totalPrestasi,
                    'totalTim' => $totalTim,
                    'lombaAktif' => $lombaAktif,
                    'totalLomba' => $totalLomba,
                    'totalMahasiswaAktif' => $totalMahasiswaAktif,
                    'totalDosenAktif' => $totalDosenAktif,
                ],
                'charts' => [
                    'prodiJuaraData' => [
                        (int) ($prestasiPerProdi['D-IV Sistem Informasi Bisnis'] ?? 0),
                        (int) ($prestasiPerProdi['D-IV Teknik Informatika'] ?? 0),
                    ],
                    'prodiTimData' => [
                        (int) ($prodiStats->firstWhere('prodi', 'D-IV Sistem Informasi Bisnis')->total_mahasiswa ?? 0),
                        (int) ($prodiStats->firstWhere('prodi', 'D-IV Teknik Informatika')->total_mahasiswa ?? 0),
                    ],
                    'tingkatLabels' => array_keys($tingkatStats),
                    'tingkatData' => array_values($tingkatStats),
                    'angkatanLabels' => $angkatanStats->pluck('angkatan')->values()->all(),
                    'angkatanData' => $angkatanStats->pluck('total_juara')->values()->all(),
                    'angkatanTerbaik' => ($angkatanTerbaik && $angkatanTerbaik->total_juara > 0) ? [
                        'angkatan' => $angkatanTerbaik->angkatan,
                        'total_juara' => (int) $angkatanTerbaik->total_juara,
                    ] : null,
                    'katLabels' => $kategoriStats->pluck('kategori')->values()->all(),
                    'katData' => $kategoriStats->pluck('count')->values()->all(),
                ],
                'daftarJuara' => $daftarJuara->map(function ($item) {
                    return [
                        'id_progres' => $item->id_progres,
                        'nama_tim' => $item->nama_tim ?? '-',
                        'prodi_ketua' => $item->prodi_ketua ?? 'JTI Polinema',
                        'jumlah_anggota' => (int) ($item->jumlah_anggota ?? 0),
                        'nama_lomba' => $item->nama_lomba ?? '-',
                        'kategori_lomba' => $item->kategori_lomba ?? '-',
                        'tingkat_lomba' => $item->tingkat_lomba ?? '',
                        'penyelenggara' => $item->penyelenggara ?? '-',
                        'hasil' => $item->hasil ?? '-',
                        'keterangan_hasil' => $item->keterangan_hasil ?? '',
                        'babak' => $item->babak ?? '-',
                        'tanggal_capaian' => $item->tanggal_capaian ? $item->tanggal_capaian->format('d M Y') : '-',
                        'tanggal_iso' => $item->tanggal_capaian ? $item->tanggal_capaian->format('Y-m-d') : '0000-00-00',
                        'nama_dosen' => $item->nama_dosen ?? '-',
                        'nip_dosen' => $item->nip_dosen ?? '-',
                        'anggota_tim' => $item->anggota_tim ?? [],
                    ];
                })->values()->all(),
                'babakMonitoring' => $babakMonitoring->map(function ($prog) {
                    return [
                        'nama_tim' => $prog->pengajuan?->tim?->nama_tim ?? '-',
                        'babak' => $prog->babak ?? '-',
                        'nama_lomba' => $prog->pengajuan?->tim?->lomba?->nama_lomba ?? '-',
                        'nama_dosen' => $prog->pengajuan?->dosen?->nama ?? '-',
                        'hasil_akhir' => $prog->hasil_akhir ?? 'Berlangsung',
                        'tanggal_update' => $prog->tanggal_update ? $prog->tanggal_update->format('d/m/Y') : '-',
                    ];
                })->values()->all(),
            ]);
        }

        return view('dashboard.analitik', compact(
            'totalLomba',
            'lombaAktif',
            'totalTim',
            'totalPrestasi',
            'totalMahasiswaAktif',
            'totalDosenAktif',
            'prodiStats',
            'prestasiPerProdi',
            'angkatanStats',
            'angkatanTerbaik',
            'tingkatStats',
            'kategoriStats',
            'babakMonitoring',
            'daftarJuara',
            'timAktif',
            'tahunFilter',
            'prodiFilter',
            'tingkatFilter',
            'tahunOptions',
            'prodiOptions',
            'tingkatOptions'
        ));
    }
}
