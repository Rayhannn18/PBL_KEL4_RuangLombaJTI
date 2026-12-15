<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\ProgresBabak;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilAkunTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsMahasiswa(string $nim = '244107069601'): Mahasiswa
    {
        $mhs = Mahasiswa::create([
            'nim' => $nim,
            'nama' => 'Mahasiswa Profil',
            'email_kampus' => $nim.'@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);

        $user = User::create([
            'name' => $mhs->nama,
            'email' => $mhs->email_kampus,
            'nim_nip' => $mhs->nim,
            'role' => UserRole::Mahasiswa,
            'prodi' => $mhs->prodi,
            'angkatan' => $mhs->angkatan,
            'password' => Hash::make('password123'),
        ]);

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

        return $mhs;
    }

    private function loginAsDosen(string $nip = '198501012010121601'): Dosen
    {
        $dosen = Dosen::create([
            'nip' => $nip,
            'nama' => 'Dosen Profil, M.Kom.',
            'email_kampus' => 'dosen.profil@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Software Engineering',
            'kuota_bimbingan' => 5,
        ]);

        $user = User::create([
            'name' => $dosen->nama,
            'email' => $dosen->email_kampus,
            'nim_nip' => $dosen->nip,
            'role' => UserRole::Dosen,
            'password' => Hash::make('password123'),
        ]);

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

        return $dosen;
    }

    private function loginAsAdmin(): Admin
    {
        $admin = Admin::create([
            'nama' => 'Administrator JTI Profil',
            'email' => 'admin.profil@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);

        $user = User::create([
            'name' => $admin->nama,
            'email' => $admin->email,
            'role' => UserRole::Admin,
            'password' => Hash::make('password123'),
        ]);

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

    // =========================================================================
    // MAHASISWA PROFIL & PASSWORD
    // =========================================================================

    /**
     * TC_MHS_PRF_001: Mahasiswa melihat NIM, Program Studi, daftar tim, dan prestasi di /profil.
     */
    public function test_mahasiswa_dapat_membuka_halaman_profil_dan_melihat_nim_prodi_serta_tim(): void
    {
        $mhs = $this->loginAsMahasiswa();

        $lomba = Lomba::create([
            'nama_lomba' => 'Kompetisi Profil Nasional',
            'kategori' => 'Web Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI',
            'tenggat' => now()->addDays(15)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/profil',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $tim = Tim::create([
            'nama_tim' => 'Tim Profil Juara',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $mhs->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $dosen = Dosen::create([
            'nip' => '198501012010121699',
            'nama' => 'Dosen Pendamping',
            'email_kampus' => 'pendamping@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Web',
            'kuota_bimbingan' => 5,
        ]);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'disetujui',
        ]);

        ProgresBabak::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 1',
            'status_setuju' => 'disetujui',
        ]);

        $response = $this->get(route('profil.show'));

        $response->assertOk();
        $response->assertSee($mhs->nim);
        $response->assertSee('D-IV Sistem Informasi Bisnis');
        $response->assertSee('Tim Profil Juara');
        $response->assertSee('Juara 1');
    }

    /**
     * TC_MHS_PRF_002: Simpan 1-3 tautan portofolio berawalan https:// dan mengabaikan baris kosong.
     */
    public function test_mahasiswa_dapat_memperbarui_maksimal_tiga_tautan_portofolio_https(): void
    {
        $mhs = $this->loginAsMahasiswa('244107069602');

        $response = $this->put(route('profil.update'), [
            'portofolio' => [
                ['label' => 'GitHub', 'url' => 'https://github.com/mahasiswa-jti'],
                ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/mahasiswa-jti'],
                ['label' => '', 'url' => ''],
            ],
        ]);

        $response->assertRedirect(route('profil.show'));
        $response->assertSessionHas('success');

        $mhs->refresh();
        $this->assertCount(2, $mhs->portofolio);
        $this->assertSame('https://github.com/mahasiswa-jti', $mhs->portofolio[0]['url']);
    }

    /**
     * TC_MHS_PRF_003: Tolak jika portofolio > 3 tautan atau URL tidak memakai https://.
     */
    public function test_update_portofolio_gagal_jika_lebih_dari_tiga_atau_bukan_https(): void
    {
        $mhs = $this->loginAsMahasiswa('244107069603');

        // 1. Lebih dari 3 tautan
        $this->from(route('profil.show'))->put(route('profil.update'), [
            'portofolio' => [
                ['label' => '1', 'url' => 'https://example.com/1'],
                ['label' => '2', 'url' => 'https://example.com/2'],
                ['label' => '3', 'url' => 'https://example.com/3'],
                ['label' => '4', 'url' => 'https://example.com/4'],
            ],
        ])->assertSessionHasErrors('portofolio');

        // 2. Tidak diawali https://
        $this->from(route('profil.show'))->put(route('profil.update'), [
            'portofolio' => [
                ['label' => 'HTTP Biasa', 'url' => 'http://example.com/profil'],
            ],
        ])->assertSessionHasErrors('portofolio.0.url');

        $this->assertEmpty($mhs->fresh()->portofolio);
    }

    /**
     * TC_MHS_PRF_004: Mahasiswa berhasil mengganti kata sandi dan dapat login dengan kata sandi baru.
     */
    public function test_mahasiswa_dapat_mengganti_kata_sandi_dengan_password_lama_benar(): void
    {
        $mhs = $this->loginAsMahasiswa('244107069604');

        $response = $this->put(route('profil.password'), [
            'password_lama' => 'password123',
            'password_baru' => 'SandiBaru!2026',
            'password_baru_confirmation' => 'SandiBaru!2026',
        ]);

        $response->assertRedirect(route('profil.show').'#kata-sandi');
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('SandiBaru!2026', $mhs->fresh()->password));

        $this->post(route('logout'));
        $loginRes = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => $mhs->nim,
            'password' => 'SandiBaru!2026',
        ]);

        $loginRes->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * TC_MHS_PRF_005: Tolak perubahan kata sandi mahasiswa bila password lama salah atau konfirmasi tidak cocok.
     */
    public function test_ganti_kata_sandi_mahasiswa_gagal_jika_password_lama_salah_atau_konfirmasi_beda(): void
    {
        $mhs = $this->loginAsMahasiswa('244107069605');

        $this->put(route('profil.password'), [
            'password_lama' => 'SalahTotal!99',
            'password_baru' => 'SandiBaru!2026',
            'password_baru_confirmation' => 'SandiBaru!2026',
        ])->assertSessionHasErrors('password_lama');

        $this->put(route('profil.password'), [
            'password_lama' => 'password123',
            'password_baru' => 'SandiBaru!2026',
            'password_baru_confirmation' => 'TidakCocok!99',
        ])->assertSessionHasErrors('password_baru');

        $this->assertTrue(Hash::check('password123', $mhs->fresh()->password));
    }

    /**
     * TC_MHS_PRF_006: Guest diarahkan ke login pada GET/PUT /profil dan PUT /profil/password.
     */
    public function test_tamu_tidak_dapat_mengakses_halaman_dan_endpoint_profil(): void
    {
        $this->get(route('profil.show'))->assertRedirect(route('login'));
        $this->put(route('profil.update'), [])->assertRedirect(route('login'));
        $this->put(route('profil.password'), [])->assertRedirect(route('login'));
    }

    // =========================================================================
    // DOSEN PROFIL & PASSWORD
    // =========================================================================

    /**
     * TC_DSN_PRF_001: Dosen mengakses GET /profil dan melihat NIP, bidang keahlian, kuota, dan daftar bimbingan.
     */
    public function test_dosen_dapat_melihat_profil_nip_bidang_keahlian_dan_bimbingan_di_profil_saya(): void
    {
        $dosen = $this->loginAsDosen();

        $response = $this->get(route('profil.show'));

        $response->assertOk();
        $response->assertSee($dosen->nip);
        $response->assertSee('Software Engineering');
        $response->assertSee('Dosen Pembimbing');
    }

    /**
     * TC_DSN_PRF_002: Dosen memperbarui bidang keahlian dan kuota bimbingan lewat PUT /profil.
     */
    public function test_dosen_dapat_memperbarui_bidang_keahlian_dan_kuota_melalui_profil_saya(): void
    {
        $dosen = $this->loginAsDosen();

        $response = $this->put(route('profil.update'), [
            'bidang_keahlian' => 'Machine Learning, Cloud Architecture',
            'kuota_bimbingan' => 12,
        ]);

        $response->assertRedirect(route('profil.show'));
        $response->assertSessionHas('success');

        $dosen->refresh();
        $this->assertSame('Machine Learning, Cloud Architecture', $dosen->bidang_keahlian);
        $this->assertSame(12, $dosen->kuota_bimbingan);
        $this->assertSame('Machine Learning, Cloud Architecture', session('auth_user')['extra']);
    }

    /**
     * TC_DSN_PRF_003: Dosen mengganti kata sandi melalui PUT /profil/password dan login ulang.
     */
    public function test_dosen_dapat_mengganti_kata_sandi_dan_login_dengan_sandi_baru(): void
    {
        $dosen = $this->loginAsDosen();

        $response = $this->put(route('profil.password'), [
            'password_lama' => 'password123',
            'password_baru' => 'DosenBaru!2026',
            'password_baru_confirmation' => 'DosenBaru!2026',
        ]);

        $response->assertRedirect(route('profil.show').'#kata-sandi');
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('DosenBaru!2026', $dosen->fresh()->password));

        $this->post(route('logout'));
        $loginRes = $this->post('/login', [
            'role' => 'dosen',
            'login' => $dosen->nip,
            'password' => 'DosenBaru!2026',
        ]);

        $loginRes->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * TC_DSN_PRF_004: Tolak update profil dosen via PUT /profil jika keahlian kosong atau kuota < 1 / > 30.
     */
    public function test_update_profil_dosen_via_profil_saya_gagal_jika_keahlian_kosong_atau_kuota_di_luar_batas(): void
    {
        $this->loginAsDosen();

        $this->from(route('profil.show'))->put(route('profil.update'), [
            'bidang_keahlian' => '',
            'kuota_bimbingan' => 0,
        ])->assertSessionHasErrors(['bidang_keahlian', 'kuota_bimbingan']);

        $this->from(route('profil.show'))->put(route('profil.update'), [
            'bidang_keahlian' => 'Artificial Intelligence',
            'kuota_bimbingan' => 31,
        ])->assertSessionHasErrors('kuota_bimbingan');
    }

    // =========================================================================
    // ADMIN PROFIL & PASSWORD
    // =========================================================================

    /**
     * TC_ADM_PRF_001: Admin mengakses GET /profil tanpa error dan melihat info akun Administrator.
     */
    public function test_admin_dapat_membuka_halaman_profil_saya_dan_melihat_info_akun_admin(): void
    {
        $admin = $this->loginAsAdmin();

        $response = $this->get(route('profil.show'));

        $response->assertOk();
        $response->assertSee($admin->nama);
        $response->assertSee($admin->email);
        $response->assertSee('Administrator');
    }

    /**
     * TC_ADM_PRF_002: Admin mengganti kata sandi melalui PUT /profil/password dan berhasil login ulang.
     */
    public function test_admin_dapat_mengganti_kata_sandi_dan_login_ulang_dengan_sandi_baru(): void
    {
        $admin = $this->loginAsAdmin();

        $response = $this->put(route('profil.password'), [
            'password_lama' => 'password123',
            'password_baru' => 'AdminBaru!2026',
            'password_baru_confirmation' => 'AdminBaru!2026',
        ]);

        $response->assertRedirect(route('profil.show').'#kata-sandi');
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('AdminBaru!2026', $admin->fresh()->password));

        $this->post(route('logout'));
        $loginRes = $this->post('/login', [
            'role' => 'admin',
            'login' => $admin->email,
            'password' => 'AdminBaru!2026',
        ]);

        $loginRes->assertRedirect(route('admin.index'));
        $this->assertAuthenticated();
    }

    /**
     * TC_ADM_PRF_003: Tolak ganti password admin bila sandi lama salah atau sandi baru < 6 karakter.
     */
    public function test_admin_gagal_mengganti_kata_sandi_jika_password_lama_salah_atau_kurang_6_karakter(): void
    {
        $admin = $this->loginAsAdmin();

        $this->put(route('profil.password'), [
            'password_lama' => 'SalahSandi',
            'password_baru' => 'AdminBaru!2026',
            'password_baru_confirmation' => 'AdminBaru!2026',
        ])->assertSessionHasErrors('password_lama');

        $this->put(route('profil.password'), [
            'password_lama' => 'password123',
            'password_baru' => '123',
            'password_baru_confirmation' => '123',
        ])->assertSessionHasErrors('password_baru');

        $this->assertTrue(Hash::check('password123', $admin->fresh()->password));
    }
}
