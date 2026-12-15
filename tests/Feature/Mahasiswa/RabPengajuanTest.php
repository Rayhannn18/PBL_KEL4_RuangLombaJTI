<?php

namespace Tests\Feature\Mahasiswa;

use App\Enums\UserRole;
use App\Models\Admin;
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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RabPengajuanTest extends TestCase
{
    use RefreshDatabase;

    private function seedSbmJawaTimur(): void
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

        SbmTarif::create([
            'kode' => 'penginapan',
            'uraian' => 'Penginapan Jawa Timur',
            'provinsi' => 'Jawa Timur',
            'satuan' => 'OH',
            'tarif' => 814000,
            'sifat' => 'batas_tertinggi',
            'tahun_anggaran' => 2026,
            'sumber' => 'PMK 32/2025',
        ]);

        SbmTarif::create([
            'kode' => 'transport_terminal',
            'uraian' => 'Transport Terminal Jawa Timur',
            'provinsi' => 'Jawa Timur',
            'satuan' => 'Orang/Kali',
            'tarif' => 225000,
            'sifat' => 'dapat_dilampaui',
            'tahun_anggaran' => 2026,
            'sumber' => 'PMK 32/2025',
        ]);

        SbmTarif::create([
            'kode' => 'transport_lokal',
            'uraian' => 'Transportasi Lokal Nasional',
            'provinsi' => null,
            'satuan' => 'Orang/Kali',
            'tarif' => 170000,
            'sifat' => 'dapat_dilampaui',
            'tahun_anggaran' => 2026,
            'sumber' => 'PMK 32/2025',
        ]);
    }

    private function loginAsMahasiswa(Mahasiswa $mhs): User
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

        return $user;
    }

    private function setupTimMemenuhiSyaratRab(bool $denganSemiFinal = true, bool $denganFinalPenghargaan = false): array
    {
        $this->seedSbmJawaTimur();

        $ketua = Mahasiswa::create([
            'nim' => '244107069501',
            'nama' => 'Ketua RAB',
            'email_kampus' => '244107069501@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);

        $anggota = Mahasiswa::create([
            'nim' => '244107069502',
            'nama' => 'Anggota RAB',
            'email_kampus' => '244107069502@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $dosen = Dosen::create([
            'nip' => '198501012010121501',
            'nama' => 'Dosen Pembimbing RAB',
            'email_kampus' => 'dosen.rab@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Software Development',
            'kuota_bimbingan' => 5,
        ]);

        $lomba = Lomba::create([
            'nama_lomba' => 'GEMASTIK Surabaya 2026',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'ITS Surabaya',
            'tenggat' => now()->addDays(30)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/gemastik-sby',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $tim = Tim::create([
            'nama_tim' => 'Tim RAB Delegasi',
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

        if ($denganSemiFinal) {
            ProgresBabak::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'babak' => ProgresBabak::BABAK_SEMIFINAL,
                'tanggal_update' => now()->subDays(1)->toDateString(),
                'hasil_akhir' => 'Lolos ke babak berikutnya',
                'status_setuju' => 'disetujui',
            ]);
        }

        if ($denganFinalPenghargaan) {
            ProgresBabak::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'babak' => ProgresBabak::BABAK_FINAL,
                'tanggal_update' => now()->toDateString(),
                'hasil_akhir' => 'Penghargaan Khusus',
                'keterangan_hasil' => 'Best Prototype',
                'status_setuju' => 'disetujui',
            ]);
        }

        return compact('ketua', 'anggota', 'dosen', 'lomba', 'tim', 'pengajuan');
    }

    private function validRabPayload(Tim $tim, array $overrides = []): array
    {
        return array_merge([
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(7)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'link_dokumen' => 'https://drive.google.com/drive/folders/rab-demo',
            'aksi' => 'draft',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'Uang Harian Peserta 3 Hari',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 3,
                    'tarif_satuan' => 410000,
                ],
                [
                    'kategori' => 'biaya_pendaftaran',
                    'uraian' => 'Biaya Registrasi Finalis',
                    'satuan' => 'Paket',
                    'jumlah_orang' => 1,
                    'frekuensi' => 1,
                    'tarif_satuan' => 150000,
                    'bukti_link' => 'https://drive.google.com/file/d/invoice-registrasi',
                ],
            ],
        ], $overrides);
    }

    /**
     * TC_MHS_RAB_001: Ketua Tim menyimpan draft RAB babak Semi Final sesuai tarif SBM 2026.
     */
    public function test_ketua_tim_dapat_menyimpan_draft_rab_setelah_progres_semifinal_disetujui(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);
        $this->loginAsMahasiswa($ctx['ketua']);

        $response = $this->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim']));

        $response->assertRedirect(route('bimbingan.index', ['tim_id' => $ctx['tim']->id_tim]));
        $response->assertSessionHas('success');

        $rab = RabPengajuan::where('tim_id', $ctx['tim']->id_tim)->where('babak', 'semi_final')->firstOrFail();
        $this->assertSame('draft', $rab->status);
        $this->assertSame(2, $rab->jumlah_peserta);
        $this->assertSame(2610000.0, (float) $rab->total_anggaran);
        $this->assertCount(2, $rab->items);
        $this->assertCount(0, RabRiwayat::where('rab_pengajuan_id', $rab->id)->get());
    }

    /**
     * TC_MHS_RAB_002: Anggota Tim resmi dapat mengirim RAB ke Dosen dan mencatat log rab_riwayat.
     */
    public function test_anggota_tim_resmi_dapat_mengirim_rab_dan_mencatat_riwayat(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(false, true);
        $this->loginAsMahasiswa($ctx['anggota']);

        $response = $this->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim'], [
            'babak' => 'final',
            'aksi' => 'kirim',
        ]));

        $response->assertRedirect(route('bimbingan.index', ['tim_id' => $ctx['tim']->id_tim]));
        $response->assertSessionHas('success');

        $rab = RabPengajuan::where('tim_id', $ctx['tim']->id_tim)->where('babak', 'final')->firstOrFail();
        $this->assertSame('menunggu_validasi', $rab->status);
        $this->assertSame($ctx['anggota']->nim, $rab->diisi_terakhir_oleh);

        $this->assertDatabaseHas('rab_riwayat', [
            'rab_pengajuan_id' => $rab->id,
            'aksi' => 'dikirim',
            'status_ke' => 'menunggu_validasi',
            'user_id' => $ctx['anggota']->nim,
        ]);
    }

    /**
     * TC_MHS_RAB_003: Memperbarui RAB berstatus perlu_revisi (draft tetap perlu_revisi, kirim ulang menjadi menunggu_validasi).
     */
    public function test_mahasiswa_dapat_memperbaiki_rab_perlu_revisi_dan_mengirim_ulang(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);
        $this->loginAsMahasiswa($ctx['ketua']);

        $rab = RabPengajuan::create([
            'tim_id' => $ctx['tim']->id_tim,
            'lomba_id' => $ctx['lomba']->id_lomba,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'jumlah_peserta' => 2,
            'total_anggaran' => 500000,
            'status' => 'perlu_revisi',
            'catatan_dosen' => 'Kurangi frekuensi uang harian.',
            'diisi_terakhir_oleh' => $ctx['ketua']->nim,
        ]);

        // 1. Simpan Draft saat perlu_revisi harus mempertahankan status perlu_revisi
        $this->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim'], [
            'aksi' => 'draft',
        ]))->assertRedirect();
        $this->assertSame('perlu_revisi', $rab->fresh()->status);

        // 2. Kirim ulang ke dosen -> menunggu_validasi & riwayat dikirim_ulang
        $this->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim'], [
            'aksi' => 'kirim',
        ]))->assertRedirect();

        $rab->refresh();
        $this->assertSame('menunggu_validasi', $rab->status);
        $this->assertDatabaseHas('rab_riwayat', [
            'rab_pengajuan_id' => $rab->id,
            'aksi' => 'dikirim_ulang',
            'status_dari' => 'perlu_revisi',
            'status_ke' => 'menunggu_validasi',
        ]);
    }

    /**
     * TC_MHS_RAB_004: Pengajuan RAB ditolak jika progres babak Semi Final/Final belum disetujui dosen.
     */
    public function test_pengajuan_rab_ditolak_jika_belum_ada_progres_semifinal_atau_final_tervalidasi(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(false, false);

        // Hanya punya Semi Final status menunggu (belum disetujui)
        ProgresBabak::create([
            'id_pengajuan' => $ctx['pengajuan']->id_pengajuan,
            'babak' => ProgresBabak::BABAK_SEMIFINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Lolos ke babak berikutnya',
            'status_setuju' => 'menunggu',
        ]);

        $this->loginAsMahasiswa($ctx['ketua']);

        $response = $this->from(route('bimbingan.index'))->post(
            route('bimbingan.rab.store'),
            $this->validRabPayload($ctx['tim'], ['aksi' => 'kirim'])
        );

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('rab_pengajuan', 0);
    }

    /**
     * TC_MHS_RAB_005: Tolak item uang_harian/penginapan jika tarif_satuan melebihi SBM provinsi tujuan.
     */
    public function test_validasi_rab_menolak_tarif_batas_tertinggi_yang_melebihi_sbm_provinsi(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);
        $this->loginAsMahasiswa($ctx['ketua']);

        $payload = $this->validRabPayload($ctx['tim'], [
            'items' => [
                [
                    'kategori' => 'penginapan',
                    'uraian' => 'Hotel Melebihi Standar SBM',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 1,
                    'tarif_satuan' => 950000, // SBM Jatim: 814000
                ],
            ],
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.rab.store'), $payload);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHasErrors('items.0.tarif_satuan');
        $this->assertDatabaseCount('rab_pengajuan', 0);
    }

    /**
     * TC_MHS_RAB_006: Tolak item bersifat dapat_dilampaui (transport_terminal) melebihi SBM tanpa alasan_melebihi.
     */
    public function test_validasi_rab_menolak_item_dapat_dilampaui_tanpa_alasan_melebihi(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);
        $this->loginAsMahasiswa($ctx['ketua']);

        $payload = $this->validRabPayload($ctx['tim'], [
            'items' => [
                [
                    'kategori' => 'transport_terminal',
                    'uraian' => 'Taksi Bandara Juanda',
                    'satuan' => 'Orang/Kali',
                    'jumlah_orang' => 2,
                    'frekuensi' => 1,
                    'tarif_satuan' => 300000, // SBM Jatim: 225000
                    'alasan_melebihi' => '',
                ],
            ],
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.rab.store'), $payload);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHasErrors('items.0.alasan_melebihi');
        $this->assertDatabaseCount('rab_pengajuan', 0);
    }

    /**
     * TC_MHS_RAB_007: Tolak item at_cost (biaya_pendaftaran/tiket_antar_kota/lain_lain) tanpa bukti_link HTTPS.
     */
    public function test_validasi_rab_menolak_item_at_cost_tanpa_bukti_link_https(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);
        $this->loginAsMahasiswa($ctx['ketua']);

        // 1. Tanpa bukti_link
        $payloadKosong = $this->validRabPayload($ctx['tim'], [
            'items' => [
                [
                    'kategori' => 'biaya_pendaftaran',
                    'uraian' => 'Registrasi Kompetisi',
                    'satuan' => 'Paket',
                    'jumlah_orang' => 1,
                    'frekuensi' => 1,
                    'tarif_satuan' => 200000,
                    'bukti_link' => '',
                ],
            ],
        ]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $payloadKosong)
            ->assertSessionHasErrors('items.0.bukti_link');

        // 2. Dengan URL http:// non-HTTPS
        $payloadHttp = $this->validRabPayload($ctx['tim'], [
            'items' => [
                [
                    'kategori' => 'biaya_pendaftaran',
                    'uraian' => 'Registrasi Kompetisi',
                    'satuan' => 'Paket',
                    'jumlah_orang' => 1,
                    'frekuensi' => 1,
                    'tarif_satuan' => 200000,
                    'bukti_link' => 'http://tidak-aman.example.com/bukti.pdf',
                ],
            ],
        ]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $payloadHttp)
            ->assertSessionHasErrors('items.0.bukti_link');
    }

    /**
     * TC_MHS_RAB_008: Tolak jika tanggal_selesai < tanggal_mulai atau array items kosong.
     */
    public function test_validasi_rab_menolak_tanggal_selesai_sebelum_tanggal_mulai_dan_items_kosong(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);
        $this->loginAsMahasiswa($ctx['ketua']);

        $payload = $this->validRabPayload($ctx['tim'], [
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(8)->toDateString(),
            'items' => [],
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.rab.store'), $payload);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHasErrors(['tanggal_selesai', 'items']);
    }

    /**
     * TC_MHS_RAB_009: RAB berstatus menunggu_validasi atau disetujui terkunci dari perubahan mahasiswa.
     */
    public function test_rab_yang_sudah_menunggu_validasi_atau_disetujui_terkunci_tidak_bisa_diedit(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, true);
        $this->loginAsMahasiswa($ctx['ketua']);

        $rabMenunggu = RabPengajuan::create([
            'tim_id' => $ctx['tim']->id_tim,
            'lomba_id' => $ctx['lomba']->id_lomba,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'jumlah_peserta' => 2,
            'total_anggaran' => 500000,
            'status' => 'menunggu_validasi',
        ]);

        $rabDisetujui = RabPengajuan::create([
            'tim_id' => $ctx['tim']->id_tim,
            'lomba_id' => $ctx['lomba']->id_lomba,
            'babak' => 'final',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(12)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'jumlah_peserta' => 2,
            'total_anggaran' => 1000000,
            'status' => 'disetujui',
        ]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim'], ['babak' => 'semi_final']))
            ->assertSessionHas('error');

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim'], ['babak' => 'final']))
            ->assertSessionHas('error');

        $this->assertSame(500000.0, (float) $rabMenunggu->fresh()->total_anggaran);
        $this->assertSame(1000000.0, (float) $rabDisetujui->fresh()->total_anggaran);
    }

    /**
     * TC_MHS_RAB_010: Mahasiswa bukan anggota tim, Dosen, dan Admin ditolak mengirim RAB.
     */
    public function test_mahasiswa_luar_tim_dosen_dan_admin_ditolak_mengisi_rab(): void
    {
        $ctx = $this->setupTimMemenuhiSyaratRab(true, false);

        // 1. Mahasiswa luar tim
        $orangLuar = Mahasiswa::create([
            'nim' => '244107069599',
            'nama' => 'Mahasiswa Luar Tim',
            'email_kampus' => '244107069599@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $this->loginAsMahasiswa($orangLuar);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim']))
            ->assertSessionHas('error');

        // 2. Dosen
        $dosenUser = User::create([
            'name' => $ctx['dosen']->nama,
            'email' => $ctx['dosen']->email_kampus,
            'nim_nip' => $ctx['dosen']->nip,
            'role' => UserRole::Dosen,
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($dosenUser);
        session(['auth_user' => ['id' => $ctx['dosen']->nip, 'nama' => $ctx['dosen']->nama, 'email' => $ctx['dosen']->email_kampus, 'role' => 'dosen']]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim']))
            ->assertSessionHas('error');

        // 3. Admin
        $admin = Admin::create([
            'nama' => 'Admin Non RAB',
            'email' => 'admin.nonrab@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);
        $adminUser = User::create([
            'name' => $admin->nama,
            'email' => $admin->email,
            'role' => UserRole::Admin,
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($adminUser);
        session(['auth_user' => ['id' => $admin->id_admin, 'nama' => $admin->nama, 'email' => $admin->email, 'role' => 'admin']]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.store'), $this->validRabPayload($ctx['tim']))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('rab_pengajuan', 0);
    }
}
