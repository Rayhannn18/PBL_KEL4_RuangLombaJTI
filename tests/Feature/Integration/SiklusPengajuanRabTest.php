<?php

namespace Tests\Feature\Integration;

use App\Enums\UserRole;
use App\Models\AnggotaTim;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\ProgresBabak;
use App\Models\RabPengajuan;
use App\Models\RabRiwayat;
use App\Models\SbmTarif;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiklusPengajuanRabTest extends TestCase
{
    use RefreshDatabase;

    private function loginMahasiswa(Mahasiswa $mhs): void
    {
        $user = User::firstOrCreate(
            ['email' => $mhs->email_kampus],
            [
                'name' => $mhs->nama,
                'nim_nip' => $mhs->nim,
                'role' => UserRole::Mahasiswa,
                'prodi' => $mhs->prodi,
                'angkatan' => $mhs->angkatan,
                'password' => Hash::make('password123'),
            ]
        );
        $this->actingAs($user);
        session([
            'auth_user' => [
                'id' => $mhs->nim,
                'nama' => $mhs->nama,
                'email' => $mhs->email_kampus,
                'role' => 'mahasiswa',
                'prodi' => $mhs->prodi,
                'angkatan' => $mhs->angkatan,
                'extra' => $mhs->prodi.' ('.$mhs->angkatan.')',
            ],
        ]);
    }

    private function loginDosen(Dosen $dosen): void
    {
        $user = User::firstOrCreate(
            ['email' => $dosen->email_kampus],
            [
                'name' => $dosen->nama,
                'nim_nip' => $dosen->nip,
                'role' => UserRole::Dosen,
                'password' => Hash::make('password123'),
            ]
        );
        $this->actingAs($user);
        session([
            'auth_user' => [
                'id' => $dosen->nip,
                'nama' => $dosen->nama,
                'email' => $dosen->email_kampus,
                'role' => 'dosen',
                'extra' => $dosen->bidang_keahlian,
            ],
        ]);
    }

    /**
     * TC_INT_004: Lapor Semi Final -> Dosen setujui -> Anggota ajukan RAB -> Dosen revisi -> Ketua kirim ulang -> Dosen setujui.
     */
    public function test_e2e_progres_semifinal_disetujui_dosen_membuka_rab_hingga_revisi_dan_persetujuan(): void
    {
        SbmTarif::create([
            'kode' => 'uang_harian_luar_kota',
            'uraian' => 'Uang Harian Jawa Timur',
            'provinsi' => 'Jawa Timur',
            'satuan' => 'OH',
            'tarif' => 410000,
            'sifat' => 'batas_tertinggi',
            'tahun_anggaran' => 2026,
            'sumber' => 'PMK 32/2025',
        ]);

        $ketua = Mahasiswa::create([
            'nim' => '244107069911',
            'nama' => 'Ketua E2E RAB',
            'email_kampus' => '244107069911@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);
        $anggota = Mahasiswa::create([
            'nim' => '244107069912',
            'nama' => 'Anggota E2E RAB',
            'email_kampus' => '244107069912@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $dosen = Dosen::create([
            'nip' => '198501012010121911',
            'nama' => 'Dosen E2E RAB',
            'email_kampus' => 'dosen.e2e.rab@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Software Development',
            'kuota_bimbingan' => 5,
        ]);
        $lomba = Lomba::create([
            'nama_lomba' => 'Lomba E2E RAB',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'ITS',
            'tenggat' => now()->addDays(30)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/e2e-rab',
            'status_verifikasi' => 'terverifikasi',
        ]);
        $tim = Tim::create([
            'nama_tim' => 'Tim E2E RAB',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $anggota->nim, 'status_gabung' => 'diterima', 'peran' => 'Developer']);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->subDays(5)->toDateString(),
            'status' => 'disetujui',
        ]);

        // 1. Ketua lapor progres Semi Final
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.progres.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_SEMIFINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Lolos ke babak berikutnya',
        ])->assertSessionHas('success');

        $progres = ProgresBabak::where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

        // 2. Dosen menyetujui progres Semi Final -> membuka pengajuan RAB
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.progres.respon', $progres->id_progres), [
            'status_setuju' => 'disetujui',
        ])->assertSessionHas('success');

        // 3. Anggota mengajukan RAB (kirim)
        $this->loginMahasiswa($anggota);
        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'Uang Harian Semi Final',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 2,
                    'tarif_satuan' => 410000,
                ],
            ],
        ])->assertRedirect(route('bimbingan.index', ['tim_id' => $tim->id_tim]));

        $rab = RabPengajuan::where('tim_id', $tim->id_tim)->firstOrFail();

        // 4. Dosen meminta revisi RAB
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.rab.respon', $rab->id), [
            'status' => 'perlu_revisi',
            'catatan_dosen' => 'Sesuaikan frekuensi menjadi 1 hari.',
        ])->assertSessionHas('success');

        // 5. Ketua memperbaiki & mengirim ulang RAB
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'Uang Harian Semi Final Revisi',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 1,
                    'tarif_satuan' => 410000,
                ],
            ],
        ])->assertRedirect(route('bimbingan.index', ['tim_id' => $tim->id_tim]));

        // 6. Dosen menyetujui RAB
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.rab.respon', $rab->id), [
            'status' => 'disetujui',
            'catatan_dosen' => 'Disetujui sesuai revisi.',
        ])->assertSessionHas('success');

        $rab->refresh();
        $this->assertSame('disetujui', $rab->status);
        $this->assertSame(820000.0, (float) $rab->total_anggaran);

        $aksiUrut = RabRiwayat::where('rab_pengajuan_id', $rab->id)
            ->orderBy('id')
            ->pluck('aksi')
            ->all();

        $this->assertSame(['dikirim', 'direvisi_dosen', 'dikirim_ulang', 'disetujui'], $aksiUrut);
    }

    /**
     * TC_INT_005: Isolasi akses lintas tim dan lintas dosen pada CV, bukti progres, dan profil pelamar.
     */
    public function test_e2e_isolasi_keamanan_lintas_aktor_pada_cv_bukti_progres_dan_profil_pelamar(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $ketuaA = Mahasiswa::create([
            'nim' => '244107069921',
            'nama' => 'Ketua Tim A',
            'email_kampus' => '244107069921@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $pelamarA = Mahasiswa::create([
            'nim' => '244107069922',
            'nama' => 'Pelamar Tim A',
            'email_kampus' => '244107069922@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);
        $ketuaB = Mahasiswa::create([
            'nim' => '244107069923',
            'nama' => 'Ketua Tim B',
            'email_kampus' => '244107069923@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $dosenA = Dosen::create([
            'nip' => '198501012010121921',
            'nama' => 'Dosen Tim A',
            'email_kampus' => 'dosen.a.iso@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Web',
            'kuota_bimbingan' => 5,
        ]);
        $dosenB = Dosen::create([
            'nip' => '198501012010121922',
            'nama' => 'Dosen Tim B',
            'email_kampus' => 'dosen.b.iso@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Mobile',
            'kuota_bimbingan' => 5,
        ]);

        $lomba = Lomba::create([
            'nama_lomba' => 'Lomba Isolasi',
            'kategori' => 'Web Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/iso',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $cvKetuaA = UploadedFile::fake()->create('cv_ketua_a.pdf', 50, 'application/pdf')->store('cv', 'public');
        $cvPelamarA = UploadedFile::fake()->create('cv_pelamar_a.pdf', 50, 'application/pdf')->store('cv', 'public');
        $buktiA = UploadedFile::fake()->create('bukti_a.pdf', 50, 'application/pdf')->store('progres_bukti', 'local');

        $timA = Tim::create([
            'nama_tim' => 'Tim Isolasi A',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketuaA->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
            'file_cv' => $cvKetuaA,
        ]);

        $anggotaReqA = AnggotaTim::create([
            'id_tim' => $timA->id_tim,
            'nim' => $pelamarA->nim,
            'status_gabung' => 'menunggu',
            'peran' => 'UI/UX',
            'file_cv' => $cvPelamarA,
        ]);

        $pengajuanA = PengajuanBimbingan::create([
            'id_tim' => $timA->id_tim,
            'nip' => $dosenA->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'disetujui',
        ]);

        $progresA = ProgresBabak::create([
            'id_pengajuan' => $pengajuanA->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 1',
            'file_bukti' => $buktiA,
            'status_setuju' => 'disetujui',
        ]);

        // Ketua Tim B mencoba akses seluruh resource sensitif Tim A -> semua 403
        $this->loginMahasiswa($ketuaB);
        $this->get(route('tim.cv', ['type' => 'ketua', 'id' => $timA->id_tim]))->assertStatus(403);
        $this->get(route('tim.cv', ['type' => 'anggota', 'id' => $anggotaReqA->id_anggota]))->assertStatus(403);
        $this->get(route('bimbingan.progres.bukti', $progresA->id_progres))->assertStatus(403);
        $this->get(route('tim.permintaan.profil', $anggotaReqA->id_anggota))->assertStatus(403);

        // Dosen B mencoba akses seluruh resource sensitif Tim A -> semua 403
        $this->loginDosen($dosenB);
        $this->get(route('tim.cv', ['type' => 'ketua', 'id' => $timA->id_tim]))->assertStatus(403);
        $this->get(route('tim.cv', ['type' => 'anggota', 'id' => $anggotaReqA->id_anggota]))->assertStatus(403);
        $this->get(route('bimbingan.progres.bukti', $progresA->id_progres))->assertStatus(403);
        $this->get(route('tim.permintaan.profil', $anggotaReqA->id_anggota))->assertStatus(403);
    }

    /**
     * TC_INT_006: Rate limiter throttle:5,1 memblokir percobaan POST /login gagal berulang.
     */
    public function test_e2e_login_throttle_rate_limiting_melindungi_brute_force(): void
    {
        Cache::flush();

        Mahasiswa::create([
            'nim' => '244107069930',
            'nama' => 'Mahasiswa Brute Force',
            'email_kampus' => '244107069930@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->from(route('login'))->post('/login', [
                'role' => 'mahasiswa',
                'login' => '244107069930',
                'password' => 'SandiSalah'.$i,
            ]);
            $res->assertStatus(302);
        }

        $resBlocked = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => '244107069930',
            'password' => 'SandiSalah6',
        ]);

        $resBlocked->assertStatus(429);
    }
}
