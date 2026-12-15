<?php

namespace Tests\Feature\Dosen;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\RabPengajuan;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResponRabTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsDosen(Dosen $dosen): User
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

        return $user;
    }

    private function setupRabKonteks(string $rabStatus = 'menunggu_validasi', string $bimbinganStatus = 'disetujui'): array
    {
        $ketua = Mahasiswa::create([
            'nim' => '244107069701',
            'nama' => 'Ketua Respon RAB',
            'email_kampus' => '244107069701@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);

        $dosenUtama = Dosen::create([
            'nip' => '198501012010121701',
            'nama' => 'Dosen Pembimbing Utama',
            'email_kampus' => 'dosen.utama.rab@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Software Development',
            'kuota_bimbingan' => 5,
        ]);

        $dosenLain = Dosen::create([
            'nip' => '198501012010121702',
            'nama' => 'Dosen Bukan Pembimbing',
            'email_kampus' => 'dosen.lain.rab@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'UI/UX',
            'kuota_bimbingan' => 5,
        ]);

        $lomba = Lomba::create([
            'nama_lomba' => 'Lomba Validasi RAB',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'ITS',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/validasi-rab',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $tim = Tim::create([
            'nama_tim' => 'Tim Respon RAB',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosenUtama->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => $bimbinganStatus,
        ]);

        $rab = RabPengajuan::create([
            'tim_id' => $tim->id_tim,
            'lomba_id' => $lomba->id_lomba,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(7)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'jumlah_peserta' => 2,
            'total_anggaran' => 1200000,
            'status' => $rabStatus,
            'diisi_terakhir_oleh' => $ketua->nim,
        ]);

        return compact('ketua', 'dosenUtama', 'dosenLain', 'lomba', 'tim', 'pengajuan', 'rab');
    }

    /**
     * TC_DSN_RAB_001: Dosen pembimbing menyetujui RAB berstatus menunggu_validasi dan mencatat riwayat.
     */
    public function test_dosen_pembimbing_dapat_menyetujui_pengajuan_rab_dan_mencatat_riwayat(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi');
        $this->actingAsDosen($ctx['dosenUtama']);

        $response = $this->from(route('bimbingan.index'))->post(
            route('bimbingan.rab.respon', $ctx['rab']->id),
            [
                'status' => 'disetujui',
                'catatan_dosen' => 'Rincian anggaran sudah sesuai standar SBM.',
            ]
        );

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('success');

        $rab = $ctx['rab']->fresh();
        $this->assertSame('disetujui', $rab->status);
        $this->assertSame($ctx['dosenUtama']->nip, $rab->divalidasi_oleh);
        $this->assertNotNull($rab->divalidasi_pada);

        $this->assertDatabaseHas('rab_riwayat', [
            'rab_pengajuan_id' => $rab->id,
            'aksi' => 'disetujui',
            'status_dari' => 'menunggu_validasi',
            'status_ke' => 'disetujui',
            'user_id' => $ctx['dosenUtama']->nip,
        ]);
    }

    /**
     * TC_DSN_RAB_002: Dosen pembimbing mengembalikan RAB dengan status perlu_revisi dan catatan feedback.
     */
    public function test_dosen_pembimbing_dapat_meminta_revisi_rab_dengan_catatan(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi');
        $this->actingAsDosen($ctx['dosenUtama']);

        $response = $this->from(route('bimbingan.index'))->post(
            route('bimbingan.rab.respon', $ctx['rab']->id),
            [
                'status' => 'perlu_revisi',
                'catatan_dosen' => 'Mohon lampirkan bukti tarif tiket kereta.',
            ]
        );

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('success');

        $rab = $ctx['rab']->fresh();
        $this->assertSame('perlu_revisi', $rab->status);
        $this->assertSame('Mohon lampirkan bukti tarif tiket kereta.', $rab->catatan_dosen);

        $this->assertDatabaseHas('rab_riwayat', [
            'rab_pengajuan_id' => $rab->id,
            'aksi' => 'direvisi_dosen',
            'status_ke' => 'perlu_revisi',
        ]);
    }

    /**
     * TC_DSN_RAB_003: Tolak status perlu_revisi jika catatan_dosen kosong.
     */
    public function test_permintaan_revisi_rab_gagal_jika_catatan_dosen_kosong(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi');
        $this->actingAsDosen($ctx['dosenUtama']);

        $response = $this->from(route('bimbingan.index'))->post(
            route('bimbingan.rab.respon', $ctx['rab']->id),
            [
                'status' => 'perlu_revisi',
                'catatan_dosen' => '',
            ]
        );

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHasErrors('catatan_dosen');
        $this->assertSame('menunggu_validasi', $ctx['rab']->fresh()->status);
    }

    /**
     * TC_DSN_RAB_004: Dosen lain yang bukan pembimbing resmi tim ditolak merespon RAB.
     */
    public function test_dosen_bukan_pembimbing_ditolak_memvalidasi_rab(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi');
        $this->actingAsDosen($ctx['dosenLain']);

        $response = $this->from(route('bimbingan.index'))->post(
            route('bimbingan.rab.respon', $ctx['rab']->id),
            ['status' => 'disetujui']
        );

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('error');
        $this->assertSame('menunggu_validasi', $ctx['rab']->fresh()->status);
    }

    /**
     * TC_DSN_RAB_005: Mahasiswa dan Admin ditolak saat mencoba mengakses POST /bimbingan/rab/{id}/respon.
     */
    public function test_mahasiswa_dan_admin_ditolak_merespon_rab(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi');

        // 1. Mahasiswa
        $mhsUser = User::create([
            'name' => $ctx['ketua']->nama,
            'email' => $ctx['ketua']->email_kampus,
            'nim_nip' => $ctx['ketua']->nim,
            'role' => UserRole::Mahasiswa,
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($mhsUser);
        session(['auth_user' => ['id' => $ctx['ketua']->nim, 'nama' => $ctx['ketua']->nama, 'email' => $ctx['ketua']->email_kampus, 'role' => 'mahasiswa']]);

        $this->post(route('bimbingan.rab.respon', $ctx['rab']->id), ['status' => 'disetujui'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        // 2. Admin
        $admin = Admin::create([
            'nama' => 'Admin RAB',
            'email' => 'admin.respon.rab@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);
        $adminUser = User::create([
            'name' => $admin->nama,
            'email' => $admin->email,
            'role' => UserRole::Admin,
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($adminUser);
        session(['auth_user' => ['id' => (string) $admin->id_admin, 'nama' => $admin->nama, 'email' => $admin->email, 'role' => 'admin']]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.respon', $ctx['rab']->id), ['status' => 'disetujui'])
            ->assertSessionHas('error');

        $this->assertSame('menunggu_validasi', $ctx['rab']->fresh()->status);
    }

    /**
     * TC_DSN_RAB_006: Dosen tidak dapat merespon RAB berstatus draft maupun RAB yang sudah disetujui.
     */
    public function test_respon_rab_gagal_jika_status_masih_draft_atau_sudah_disetujui(): void
    {
        $ctxDraft = $this->setupRabKonteks('draft');
        $this->actingAsDosen($ctxDraft['dosenUtama']);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.respon', $ctxDraft['rab']->id), ['status' => 'disetujui'])
            ->assertSessionHas('error');
        $this->assertSame('draft', $ctxDraft['rab']->fresh()->status);

        $rabFinal = RabPengajuan::create([
            'tim_id' => $ctxDraft['tim']->id_tim,
            'lomba_id' => $ctxDraft['lomba']->id_lomba,
            'babak' => 'final',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(12)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'jumlah_peserta' => 2,
            'total_anggaran' => 1500000,
            'status' => 'disetujui',
        ]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.respon', $rabFinal->id), [
                'status' => 'perlu_revisi',
                'catatan_dosen' => 'Mencoba ubah yang sudah disetujui.',
            ])
            ->assertSessionHas('error');
        $this->assertSame('disetujui', $rabFinal->fresh()->status);
    }

    /**
     * TC_DSN_RAB_007: Portal /bimbingan dosen menampilkan indikator dan RAB tim bimbingannya (bukan draft).
     */
    public function test_portal_bimbingan_dosen_menampilkan_indikator_jumlah_rab_menunggu_validasi(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi');

        // Tambah 1 draft di babak final yang tidak boleh masuk antrian dosen
        RabPengajuan::create([
            'tim_id' => $ctx['tim']->id_tim,
            'lomba_id' => $ctx['lomba']->id_lomba,
            'babak' => 'final',
            'tanggal_mulai' => now()->addDays(15)->toDateString(),
            'tanggal_selesai' => now()->addDays(16)->toDateString(),
            'kota_tujuan' => 'Bandung',
            'provinsi_tujuan' => 'Jawa Barat',
            'jumlah_peserta' => 2,
            'total_anggaran' => 999999,
            'status' => 'draft',
        ]);

        $this->actingAsDosen($ctx['dosenUtama']);

        $response = $this->get(route('bimbingan.index'));

        $response->assertOk();
        $response->assertViewHas('rabMenungguValidasiCount', 1);
        $response->assertSee('Surabaya');
        $response->assertDontSee('Bandung');
    }

    /**
     * TC_DSN_RAB_008: Dosen ditolak memvalidasi RAB jika status pengajuan bimbingannya masih menunggu.
     */
    public function test_dosen_tidak_dapat_merespon_rab_tim_yang_pengajuan_bimbingannya_masih_menunggu(): void
    {
        $ctx = $this->setupRabKonteks('menunggu_validasi', 'menunggu');
        $this->actingAsDosen($ctx['dosenUtama']);

        $response = $this->from(route('bimbingan.index'))->post(
            route('bimbingan.rab.respon', $ctx['rab']->id),
            ['status' => 'disetujui']
        );

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('error');
        $this->assertSame('menunggu_validasi', $ctx['rab']->fresh()->status);
    }
}
