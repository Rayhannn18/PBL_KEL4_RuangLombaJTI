<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\AnggotaTim;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\RabPengajuan;
use App\Models\Tim;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminExtendedValidationTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): Admin
    {
        $admin = Admin::first() ?? Admin::create([
            'nama' => 'Admin Kemahasiswaan JTI',
            'email' => 'admin.ext@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);

        $user = User::firstOrCreate(
            ['email' => $admin->email],
            [
                'name' => $admin->nama,
                'role' => UserRole::Admin,
                'password' => Hash::make('password123'),
            ]
        );

        $this->actingAs($user);
        session([
            'auth_user' => [
                'id' => (string) $admin->id_admin,
                'nama' => $admin->nama,
                'email' => $admin->email,
                'role' => 'admin',
                'extra' => 'Kemahasiswaan JTI',
            ],
        ]);

        return $admin;
    }

    private function makeLomba(string $status = 'menunggu', string $nama = 'Lomba Admin Ext'): Lomba
    {
        return Lomba::create([
            'nama_lomba' => $nama,
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'Penyelenggara Ext',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/ext',
            'deskripsi' => 'Deskripsi lomba.',
            'persyaratan' => 'Mahasiswa JTI.',
            'benefit' => 'Sertifikat.',
            'status_verifikasi' => $status,
        ]);
    }

    /**
     * TC_ADM_EXT_001: Admin menolak pengajuan lomba menunggu beserta alasan penolakan minimal 10 karakter.
     */
    public function test_admin_dapat_menolak_pengajuan_lomba_dengan_alasan_minimal_10_karakter(): void
    {
        $admin = $this->loginAsAdmin();
        $lomba = $this->makeLomba('menunggu', 'Lomba Akan Ditolak');

        $response = $this->post(route('admin.lomba.verifikasi', $lomba->id_lomba), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'Informasi penyelenggara dan tautan tidak resmi.',
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'lomba']));
        $response->assertSessionHas('success');

        $lomba->refresh();
        $this->assertSame('ditolak', $lomba->status_verifikasi);
        $this->assertSame('Informasi penyelenggara dan tautan tidak resmi.', $lomba->alasan_penolakan);
        $this->assertEquals($admin->id_admin, $lomba->id_admin);
    }

    /**
     * TC_ADM_EXT_002: Penolakan lomba gagal jika alasan penolakan kosong atau kurang dari 10 karakter.
     */
    public function test_admin_menolak_lomba_gagal_jika_alasan_kurang_dari_10_karakter(): void
    {
        $this->loginAsAdmin();
        $lomba = $this->makeLomba('menunggu', 'Lomba Alasan Pendek');

        $response = $this->post(route('admin.lomba.verifikasi', $lomba->id_lomba), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'Pendek',
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'lomba']));
        $response->assertSessionHasErrors('alasan_penolakan');
        $this->assertSame('menunggu', $lomba->fresh()->status_verifikasi);
    }

    /**
     * TC_ADM_EXT_003: Tolak verifikasi terhadap lomba yang sudah terverifikasi atau sudah ditolak.
     */
    public function test_admin_gagal_memverifikasi_ulang_lomba_yang_tidak_berstatus_menunggu(): void
    {
        $this->loginAsAdmin();
        $lomba = $this->makeLomba('terverifikasi', 'Lomba Sudah Terverifikasi');

        $response = $this->post(route('admin.lomba.verifikasi', $lomba->id_lomba), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'Mencoba menolak lomba yang sudah terverifikasi.',
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'lomba']));
        $response->assertSessionHas('error');
        $this->assertSame('terverifikasi', $lomba->fresh()->status_verifikasi);
    }

    /**
     * TC_ADM_EXT_004: Lomba yang berstatus ditolak tidak dapat diedit via PUT /admin/lomba/{id}.
     */
    public function test_admin_gagal_mengubah_lomba_yang_sudah_berstatus_ditolak(): void
    {
        $this->loginAsAdmin();
        $lomba = $this->makeLomba('ditolak', 'Lomba Ditolak Permanen');

        $response = $this->put(route('admin.lomba.update', $lomba->id_lomba), [
            'nama_lomba' => 'Nama Baru Tidak Boleh Tersimpan',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'Penyelenggara Ext',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/ext',
            'status_verifikasi' => 'terverifikasi',
            'deskripsi' => 'Edit',
            'persyaratan' => 'Edit',
            'benefit' => 'Edit',
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'lomba']));
        $response->assertSessionHas('error');
        $this->assertSame('Lomba Ditolak Permanen', $lomba->fresh()->nama_lomba);
    }

    /**
     * TC_ADM_EXT_005: Endpoint DELETE /admin/lomba/{id}/poster dan /pedoman menghapus file fisik dan kolom DB.
     */
    public function test_admin_dapat_menghapus_pamflet_dan_pedoman_melalui_endpoint_destroy(): void
    {
        Storage::fake('public');
        $this->loginAsAdmin();

        $posterPath = UploadedFile::fake()->image('poster_ext.jpg')->store('lomba/poster', 'public');
        $pedomanPath = UploadedFile::fake()->create('pedoman_ext.pdf', 100, 'application/pdf')->store('lomba/pedoman', 'public');

        $lomba = $this->makeLomba('terverifikasi', 'Lomba Media Hapus');
        $lomba->update([
            'poster_path' => $posterPath,
            'buku_pedoman_path' => $pedomanPath,
        ]);

        $this->delete(route('admin.lomba.destroy_poster', $lomba->id_lomba))
            ->assertRedirect(route('admin.index', ['tab' => 'lomba']))
            ->assertSessionHas('success');

        $this->delete(route('admin.lomba.destroy_pedoman', $lomba->id_lomba))
            ->assertRedirect(route('admin.index', ['tab' => 'lomba']))
            ->assertSessionHas('success');

        $lomba->refresh();
        $this->assertNull($lomba->poster_path);
        $this->assertNull($lomba->buku_pedoman_path);
        Storage::disk('public')->assertMissing($posterPath);
        Storage::disk('public')->assertMissing($pedomanPath);
    }

    /**
     * TC_ADM_EXT_006: Penolakan tim gagal bila alasan < 10 karakter, dan status sama/non-menunggu ditolak.
     */
    public function test_admin_menolak_tim_gagal_jika_alasan_kurang_10_karakter_atau_status_sama(): void
    {
        $this->loginAsAdmin();
        $lomba = $this->makeLomba('terverifikasi');
        $mhs = Mahasiswa::create([
            'nim' => '244107069801',
            'nama' => 'Ketua Tim Ext',
            'email_kampus' => '244107069801@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $timMenunggu = Tim::create([
            'nama_tim' => 'Tim Menunggu Validasi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $mhs->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'menunggu_persetujuan',
        ]);

        $timDisetujui = Tim::create([
            'nama_tim' => 'Tim Sudah Disetujui',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $mhs->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        // 1. Alasan terlalu pendek
        $this->post(route('admin.tim.verifikasi', $timMenunggu->id_tim), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'pendek',
        ])->assertSessionHasErrors('alasan_penolakan');
        $this->assertSame('menunggu_persetujuan', $timMenunggu->fresh()->status_tim);

        // 2. Status sama (disetujui -> disetujui)
        $this->post(route('admin.tim.verifikasi', $timDisetujui->id_tim), [
            'status' => 'disetujui',
        ])->assertSessionHas('error');

        // 3. Tolak tim yang sudah disetujui
        $this->post(route('admin.tim.verifikasi', $timDisetujui->id_tim), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'Mencoba menolak tim yang sudah disetujui.',
        ])->assertSessionHas('error');
        $this->assertSame('disetujui', $timDisetujui->fresh()->status_tim);
    }

    /**
     * TC_ADM_EXT_007: Admin dapat menghapus tim berstatus ditolak/menunggu yang tidak punya relasi turunan.
     */
    public function test_admin_dapat_menghapus_tim_yang_ditolak_atau_menunggu_tanpa_turunan(): void
    {
        $this->loginAsAdmin();
        $lomba = $this->makeLomba('terverifikasi');
        $mhs = Mahasiswa::create([
            'nim' => '244107069802',
            'nama' => 'Calon Ketua Ditolak',
            'email_kampus' => '244107069802@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $tim = Tim::create([
            'nama_tim' => 'Tim Ditolak Bersih',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $mhs->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'ditolak',
        ]);
        AnggotaTim::create([
            'id_tim' => $tim->id_tim,
            'nim' => $mhs->nim,
            'status_gabung' => 'ditolak',
            'peran' => 'Ketua Tim',
        ]);

        $response = $this->delete(route('admin.tim.destroy', $tim->id_tim));

        $response->assertRedirect(route('admin.index', ['tab' => 'tim']));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('tim', ['id_tim' => $tim->id_tim]);
        $this->assertDatabaseMissing('anggota_tim', ['id_tim' => $tim->id_tim]);
    }

    /**
     * TC_ADM_EXT_008: Cegah penghapusan tim berstatus disetujui atau tim dengan data turunan.
     */
    public function test_admin_gagal_menghapus_tim_disetujui_atau_yang_memiliki_data_turunan(): void
    {
        $this->loginAsAdmin();
        $lomba = $this->makeLomba('terverifikasi');
        $ketua = Mahasiswa::create([
            'nim' => '244107069803',
            'nama' => 'Ketua Berelasi',
            'email_kampus' => '244107069803@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $anggotaLain = Mahasiswa::create([
            'nim' => '244107069804',
            'nama' => 'Anggota Turunan',
            'email_kampus' => '244107069804@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $timDisetujui = Tim::create([
            'nama_tim' => 'Tim Disetujui Terproteksi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $timBerelasi = Tim::create([
            'nama_tim' => 'Tim Menunggu Berelasi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'menunggu_persetujuan',
        ]);
        AnggotaTim::create([
            'id_tim' => $timBerelasi->id_tim,
            'nim' => $anggotaLain->nim,
            'status_gabung' => 'menunggu',
            'peran' => 'Backend',
        ]);

        $this->delete(route('admin.tim.destroy', $timDisetujui->id_tim))->assertSessionHas('error');
        $this->delete(route('admin.tim.destroy', $timBerelasi->id_tim))->assertSessionHas('error');

        $this->assertDatabaseHas('tim', ['id_tim' => $timDisetujui->id_tim]);
        $this->assertDatabaseHas('tim', ['id_tim' => $timBerelasi->id_tim]);
    }

    /**
     * TC_ADM_EXT_009: Tolak penambahan dosen jika NIP bukan 18 digit angka atau NIP/email sudah terdaftar.
     */
    public function test_admin_gagal_menambah_dosen_dengan_nip_tidak_18_digit_atau_duplikat(): void
    {
        $this->loginAsAdmin();

        Dosen::create([
            'nip' => '198501012010121801',
            'nama' => 'Dosen Terdaftar',
            'email_kampus' => 'terdaftar.dsn@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'AI',
            'kuota_bimbingan' => 5,
        ]);

        // NIP bukan 18 digit
        $this->post(route('admin.dosen.store'), [
            'nip' => '12345',
            'nama' => 'Dosen NIP Pendek',
            'email_kampus' => 'pendek@polinema.ac.id',
            'password' => 'password123',
            'bidang_keahlian' => 'AI',
        ])->assertSessionHasErrors('nip');

        // NIP & email duplikat
        $this->post(route('admin.dosen.store'), [
            'nip' => '198501012010121801',
            'nama' => 'Dosen Duplikat',
            'email_kampus' => 'terdaftar.dsn@polinema.ac.id',
            'password' => 'password123',
            'bidang_keahlian' => 'AI',
        ])->assertSessionHasErrors(['nip', 'email_kampus']);
    }

    /**
     * TC_ADM_EXT_010: Tolak penambahan mahasiswa bila NIM/email duplikat atau angkatan di luar 2020-2027.
     */
    public function test_admin_gagal_menambah_mahasiswa_dengan_nim_atau_email_duplikat(): void
    {
        $this->loginAsAdmin();

        Mahasiswa::create([
            'nim' => '244107069805',
            'nama' => 'Mahasiswa Eksisting',
            'email_kampus' => 'eksisting.mhs@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $this->post(route('admin.mahasiswa.store'), [
            'nim' => '244107069805',
            'nama' => 'Mahasiswa Duplikat',
            'email_kampus' => 'eksisting.mhs@student.polinema.ac.id',
            'password' => 'password123',
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2018,
        ])->assertSessionHasErrors(['nim', 'email_kampus', 'angkatan']);
    }

    /**
     * TC_ADM_EXT_011: Seluruh parameter filter dan search pada tab /admin berfungsi akurat.
     */
    public function test_admin_dapat_memfilter_dan_mencari_pada_tab_lomba_tim_dosen_dan_mahasiswa(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->loginAsAdmin();

        $this->get(route('admin.index', [
            'tab' => 'lomba',
            'lomba_status' => 'terverifikasi',
            'lomba_search' => 'GEMASTIK',
        ]))->assertOk()->assertSee('GEMASTIK');

        $this->get(route('admin.index', [
            'tab' => 'tim',
            'tim_status' => 'disetujui',
            'tim_search' => 'Garuda',
        ]))->assertOk()->assertSee('Garuda Tech SIB');

        $this->get(route('admin.index', [
            'tab' => 'dosen',
            'dosen_search' => 'Ade Ismail',
        ]))->assertOk()->assertSee('Ade Ismail');

        $this->get(route('admin.index', [
            'tab' => 'mahasiswa',
            'mhs_prodi' => 'D-IV Sistem Informasi Bisnis',
            'mhs_angkatan' => '2024',
            'mhs_role' => 'ketua_tim',
            'mhs_search' => 'Sastra',
        ]))->assertOk()->assertSee('Sastra');
    }

    /**
     * TC_ADM_EXT_012: Request update/verifikasi/delete untuk ID tidak valid mengembalikan HTTP 404.
     */
    public function test_admin_mendapat_404_jika_id_lomba_tim_dosen_atau_mahasiswa_tidak_ditemukan(): void
    {
        $this->loginAsAdmin();

        $this->delete(route('admin.lomba.destroy', 999999))->assertNotFound();
        $this->delete(route('admin.tim.destroy', 999999))->assertNotFound();
        $this->delete(route('admin.dosen.destroy', '999999999999999999'))->assertNotFound();
        $this->delete(route('admin.mahasiswa.destroy', '9999999999'))->assertNotFound();
    }

    /**
     * TC_ADM_EXT_013: Admin tidak dapat memvalidasi RAB atau mengajukan info lomba sebagai mahasiswa.
     */
    public function test_admin_ditolak_mengakses_aksi_khusus_dosen_dan_pengajuan_lomba_mahasiswa(): void
    {
        $this->loginAsAdmin();

        $lomba = $this->makeLomba('terverifikasi');
        $mhs = Mahasiswa::create([
            'nim' => '244107069806',
            'nama' => 'Ketua Mhs',
            'email_kampus' => '244107069806@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);
        $dosen = Dosen::create([
            'nip' => '198501012010121806',
            'nama' => 'Dosen Tim',
            'email_kampus' => 'dosen.tim@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Web',
            'kuota_bimbingan' => 5,
        ]);
        $tim = Tim::create([
            'nama_tim' => 'Tim Uji Admin Isolasi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $mhs->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'disetujui',
        ]);
        $rab = RabPengajuan::create([
            'tim_id' => $tim->id_tim,
            'lomba_id' => $lomba->id_lomba,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'jumlah_peserta' => 1,
            'total_anggaran' => 500000,
            'status' => 'menunggu_validasi',
        ]);

        $this->from(route('bimbingan.index'))
            ->post(route('bimbingan.rab.respon', $rab->id), ['status' => 'disetujui'])
            ->assertSessionHas('error');

        $this->post(route('lomba.store'), [
            'nama_lomba' => 'Lomba Admin Reject',
            'penyelenggara' => 'Admin',
            'kategori' => 'Web Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'biaya' => 0,
            'tenggat' => now()->addDays(15)->toDateString(),
            'tautan_daftar' => 'https://example.com',
            'deskripsi' => 'Tes',
        ])->assertStatus(403);
    }
}
