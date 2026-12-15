<?php

namespace Tests\Feature\Integration;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\AnggotaTim;
use App\Models\Dosen;
use App\Models\Logbook;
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

class SiklusCakupanMenyeluruhTest extends TestCase
{
    use RefreshDatabase;

    private function createMahasiswa(string $nim, string $nama, string $prodi = 'D-IV Teknik Informatika', int $angkatan = 2024): Mahasiswa
    {
        return Mahasiswa::create([
            'nim' => $nim,
            'nama' => $nama,
            'email_kampus' => $nim.'@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => $prodi,
            'angkatan' => $angkatan,
        ]);
    }

    private function createDosen(string $nip, string $nama, string $bidang = 'Software Development', int $kuota = 5): Dosen
    {
        return Dosen::create([
            'nip' => $nip,
            'nama' => $nama,
            'email_kampus' => strtolower($nip).'@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => $bidang,
            'kuota_bimbingan' => $kuota,
        ]);
    }

    private function createAdmin(string $email = 'admin.menyeluruh@polinema.ac.id'): Admin
    {
        return Admin::create([
            'nama' => 'Admin Menyeluruh',
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
    }

    private function createVerifiedLomba(string $nama = 'Lomba Menyeluruh 2026', string $kategori = 'Software Development', string $tingkat = 'Nasional'): Lomba
    {
        return Lomba::create([
            'nama_lomba' => $nama,
            'kategori' => $kategori,
            'tingkat' => $tingkat,
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'JTI Polinema',
            'tenggat' => now()->addDays(25)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/lomba-menyeluruh',
            'deskripsi' => 'Lomba cakupan menyeluruh.',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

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

    private function loginAdmin(Admin $admin): void
    {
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
    }

    private function logoutActor(): void
    {
        $this->post(route('logout'))->assertRedirect(route('dashboard.analitik'));
    }

    /**
     * TC_INT_013: Registrasi mandiri (Dosen & Mahasiswa), profil dosen & portofolio, ganti password, login ulang, profil pelamar & CV 200 OK, serta SSO + throttle.
     */
    public function test_e2e_registrasi_sso_profil_portofolio_ganti_password_dan_relogin(): void
    {
        Cache::flush();
        Storage::fake('public');

        // Tahap 1: Guest registrasi Dosen -> diarahkan ke /dosen/profil -> lengkapi keahlian & kuota -> logout
        $this->get(route('register'))->assertOk();
        $this->post('/register', [
            'role' => 'dosen',
            'name' => 'Dosen Registrasi E2E, M.Kom.',
            'nim_nip' => '198801012015041001',
            'email' => 'dosen.reg.e2e@polinema.ac.id',
            'password' => 'Dosen!123',
            'password_confirmation' => 'Dosen!123',
            'terms' => '1',
        ])->assertRedirect(route('dosen.profil'));

        $this->assertDatabaseHas('dosen', [
            'nip' => '198801012015041001',
            'email_kampus' => 'dosen.reg.e2e@polinema.ac.id',
        ]);
        $this->assertDatabaseHas('users', [
            'nim_nip' => '198801012015041001',
            'role' => 'dosen',
        ]);

        $this->get(route('dosen.profil'))->assertOk()->assertSee('Dosen Registrasi E2E, M.Kom.');
        $this->put(route('dosen.profil.update'), [
            'bidang_keahlian' => 'Data Engineering & Cloud',
            'kuota_bimbingan' => 7,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('dosen', [
            'nip' => '198801012015041001',
            'bidang_keahlian' => 'Data Engineering & Cloud',
            'kuota_bimbingan' => 7,
        ]);
        $this->logoutActor();

        // Tahap 2: Guest registrasi Mahasiswa -> update portofolio -> ganti kata sandi -> logout
        $this->post('/register', [
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Registrasi E2E',
            'nim_nip' => '244107069701',
            'email' => 'mhs.reg.e2e@student.polinema.ac.id',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
            'password' => 'Mhs!1234',
            'password_confirmation' => 'Mhs!1234',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '244107069701',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
        ]);

        $this->put(route('profil.update'), [
            'portofolio' => [
                ['label' => 'GitHub E2E', 'url' => 'https://github.com/mhs-reg-e2e'],
                ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/mhs-reg-e2e'],
            ],
        ])->assertRedirect(route('profil.show'))->assertSessionHas('success');

        $this->put(route('profil.password'), [
            'password_lama' => 'Mhs!1234',
            'password_baru' => 'SandiBaru!99',
            'password_baru_confirmation' => 'SandiBaru!99',
        ])->assertRedirect(route('profil.show').'#kata-sandi')->assertSessionHas('success');

        $mhsBaru = Mahasiswa::where('nim', '244107069701')->firstOrFail();
        $userBaru = User::where('nim_nip', '244107069701')->firstOrFail();
        $this->assertTrue(Hash::check('SandiBaru!99', $mhsBaru->password));
        $this->assertTrue(Hash::check('SandiBaru!99', $userBaru->password));
        $this->logoutActor();

        // Tahap 3: Login ulang via POST /login menggunakan kata sandi baru & akses alias dashboard
        $this->get(route('login'))->assertOk();
        $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => '244107069701',
            'password' => 'SandiBaru!99',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard.analitik'))->assertOk();
        $this->get(route('home'))->assertOk();

        // Tahap 4: Mahasiswa melamar ke tim -> Ketua melihat profil pelamar (termasuk portofolio) & unduh CV Ketua/Anggota (200 OK)
        $ketua = $this->createMahasiswa('244107069702', 'Ketua Pemilik Tim');
        $lomba = $this->createVerifiedLomba('Lomba Profil & CV');
        $cvKetua = UploadedFile::fake()->create('cv_ketua_013.pdf', 80, 'application/pdf')->store('cv', 'public');

        $tim = Tim::create([
            'nama_tim' => 'Tim Profil Pelamar E2E',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
            'file_cv' => $cvKetua,
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim', 'file_cv' => $cvKetua]);

        $this->post(route('tim.gabung', $tim->id_tim), [
            'posisi_dilamar' => 'Backend Engineer',
            'pesan' => 'Lihat portofolio GitHub saya.',
            'cv' => UploadedFile::fake()->create('cv_pelamar_013.pdf', 90, 'application/pdf'),
        ])->assertRedirect(route('tim.lowongan'));

        $permintaan = AnggotaTim::where('id_tim', $tim->id_tim)->where('nim', $mhsBaru->nim)->firstOrFail();

        $this->loginMahasiswa($ketua);
        $this->get(route('tim.permintaan.profil', $permintaan->id_anggota))
            ->assertOk()
            ->assertSee('Mahasiswa Registrasi E2E')
            ->assertSee('https://github.com/mhs-reg-e2e');

        $this->get(route('tim.cv', ['type' => 'ketua', 'id' => $tim->id_tim]))->assertOk();
        $this->get(route('tim.cv', ['type' => 'anggota', 'id' => $permintaan->id_anggota]))->assertOk();
        $this->logoutActor();

        // Tahap 5: Login via SSO SIAKAD Polinema & proteksi throttle:10,1 pada SSO
        $this->get(route('sso.login'))->assertOk();
        $this->post(route('sso.authenticate'), [
            'nim' => '244107069701',
            'password' => 'SandiBaru!99',
        ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

        $this->logoutActor();
        Cache::flush();

        for ($i = 1; $i <= 10; $i++) {
            $this->post(route('sso.authenticate'), [
                'nim' => '244107069701',
                'password' => 'SalahSandi'.$i,
            ])->assertStatus(302);
        }

        $this->post(route('sso.authenticate'), [
            'nim' => '244107069701',
            'password' => 'SalahSandi11',
        ])->assertStatus(429);
    }

    /**
     * TC_INT_014: Admin CRUD master (Lomba+Media+Pedoman, Dosen, Mahasiswa), proteksi middleware admin, filter katalog, unduh pedoman, login akun baru & throttle /lomba.
     */
    public function test_e2e_admin_crud_master_lomba_media_dosen_mahasiswa_hingga_katalog_dan_login(): void
    {
        Cache::flush();
        Storage::fake('public');

        $admin = $this->createAdmin('admin.crud.e2e@polinema.ac.id');
        $mhsBiasa = $this->createMahasiswa('244107069703', 'Mahasiswa Non Admin');

        // Tahap 1: Mahasiswa ditolak mengakses panel Admin (EnsureAdmin)
        $this->loginMahasiswa($mhsBiasa);
        $this->get(route('admin.index'))->assertRedirect(route('dashboard.analitik'))->assertSessionHas('error');

        // Tahap 2: Admin membuat lomba baru beserta poster & buku pedoman PDF
        $this->loginAdmin($admin);
        $this->post(route('admin.lomba.store'), [
            'nama_lomba' => 'Lomba Nasional Admin CRUD 2026',
            'kategori' => 'Data Science & AI',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Hybrid',
            'penyelenggara' => 'Kominfo & JTI',
            'tenggat' => now()->addDays(5)->toDateString(),
            'biaya' => 50000,
            'tautan_daftar' => 'https://example.com/admin-crud-lomba',
            'deskripsi' => 'Lomba AI resmi oleh Admin.',
            'persyaratan' => 'Mahasiswa aktif D-IV.',
            'benefit' => 'Medali dan dana pembinaan.',
            'poster' => UploadedFile::fake()->image('poster_admin.png', 600, 800),
            'buku_pedoman' => UploadedFile::fake()->create('pedoman_admin.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('admin.index', ['tab' => 'lomba']))->assertSessionHas('success');

        $lomba = Lomba::where('nama_lomba', 'Lomba Nasional Admin CRUD 2026')->firstOrFail();
        $this->assertSame('terverifikasi', $lomba->status_verifikasi);
        Storage::disk('public')->assertExists($lomba->poster_path);
        Storage::disk('public')->assertExists($lomba->buku_pedoman_path);

        // Tahap 3: Publik memfilter katalog (/lomba) dan melihat serta mengunduh buku pedoman PDF
        $this->logoutActor();
        $this->get(route('lomba.index', [
            'q' => 'Admin CRUD',
            'tingkat' => 'nasional',
            'tipe' => 'tim',
            'biaya' => 'berbayar',
            'mode' => 'hybrid',
            'kategori' => 'Data Science & AI',
            'tenggat' => 'segera',
        ]))->assertOk()->assertSee('Lomba Nasional Admin CRUD 2026');

        $this->get(route('lomba.pedoman.view', $lomba->id_lomba))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('lomba.pedoman.download', $lomba->id_lomba))
            ->assertOk();

        // Tahap 4: Admin update lomba, hapus media poster & pedoman, lalu hapus lomba
        $this->loginAdmin($admin);
        $this->put(route('admin.lomba.update', $lomba->id_lomba), [
            'nama_lomba' => 'Lomba Nasional Admin CRUD 2026 Revisi',
            'kategori' => 'Data Science & AI',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Hybrid',
            'penyelenggara' => 'Kominfo & JTI',
            'tenggat' => now()->addDays(6)->toDateString(),
            'biaya' => 75000,
            'tautan_daftar' => 'https://example.com/admin-crud-lomba',
            'status_verifikasi' => 'terverifikasi',
            'deskripsi' => 'Deskripsi diperbarui.',
            'persyaratan' => 'Mahasiswa aktif.',
            'benefit' => 'Sertifikat nasional.',
        ])->assertRedirect(route('admin.index', ['tab' => 'lomba']))->assertSessionHas('success');

        $oldPoster = $lomba->poster_path;
        $oldPedoman = $lomba->buku_pedoman_path;

        $this->delete(route('admin.lomba.destroy_poster', $lomba->id_lomba))->assertSessionHas('success');
        $this->delete(route('admin.lomba.destroy_pedoman', $lomba->id_lomba))->assertSessionHas('success');

        Storage::disk('public')->assertMissing($oldPoster);
        Storage::disk('public')->assertMissing($oldPedoman);
        $this->from(route('lomba.show', $lomba->id_lomba))
            ->get(route('lomba.pedoman.view', $lomba->id_lomba))
            ->assertRedirect(route('lomba.show', $lomba->id_lomba))
            ->assertSessionHas('error');

        $this->delete(route('admin.lomba.destroy', $lomba->id_lomba))->assertSessionHas('success');
        $this->assertDatabaseMissing('lomba', ['id_lomba' => $lomba->id_lomba]);

        // Tahap 5: Admin CRUD Dosen & Mahasiswa -> akun baru berhasil login -> update -> delete
        $this->post(route('admin.dosen.store'), [
            'nip' => '199002022018031002',
            'nama' => 'Dosen Admin Provisioned',
            'email_kampus' => 'dosen.prov@polinema.ac.id',
            'password' => 'secret123',
            'bidang_keahlian' => 'Cyber Security',
        ])->assertRedirect(route('admin.index', ['tab' => 'dosen']))->assertSessionHas('success');

        $this->post(route('admin.mahasiswa.store'), [
            'nim' => '244107069704',
            'nama' => 'Mahasiswa Admin Provisioned',
            'email_kampus' => 'mhs.prov@student.polinema.ac.id',
            'password' => 'secret123',
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ])->assertRedirect(route('admin.index', ['tab' => 'mahasiswa']))->assertSessionHas('success');

        // Verifikasi tab admin menampilkan keduanya
        $this->get(route('admin.index', ['tab' => 'dosen', 'dosen_search' => 'Provisioned']))
            ->assertOk()->assertSee('Dosen Admin Provisioned');
        $this->get(route('admin.index', ['tab' => 'mahasiswa', 'mhs_search' => '244107069704', 'mhs_prodi' => 'D-IV Teknik Informatika', 'mhs_angkatan' => 2024]))
            ->assertOk()->assertSee('Mahasiswa Admin Provisioned');

        $this->logoutActor();
        $this->post('/login', ['role' => 'dosen', 'login' => '199002022018031002', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));
        $this->logoutActor();
        $this->post('/login', ['role' => 'mahasiswa', 'login' => '244107069704', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));

        // Tahap 6: Uji throttle:5,1 pada POST /lomba oleh Mahasiswa, lalu Admin update & hapus akun master
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('lomba.store'), [
                'nama_lomba' => "Lomba Throttle {$i}",
                'penyelenggara' => 'Org '.$i,
                'kategori' => 'Software Development',
                'tingkat' => 'Nasional',
                'tipe_peserta' => 'Kelompok',
                'mode_pelaksanaan' => 'Online',
                'biaya' => 0,
                'tenggat' => now()->addDays(10)->toDateString(),
                'tautan_daftar' => 'https://example.com/throttle-'.$i,
                'deskripsi' => 'Uji rate limiter pengajuan lomba.',
            ])->assertRedirect(route('lomba.index'));
        }
        $this->post(route('lomba.store'), [
            'nama_lomba' => 'Lomba Throttle 6',
            'penyelenggara' => 'Org 6',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'biaya' => 0,
            'tenggat' => now()->addDays(10)->toDateString(),
            'tautan_daftar' => 'https://example.com/throttle-6',
            'deskripsi' => 'Harus diblokir 429.',
        ])->assertStatus(429);

        $this->loginAdmin($admin);
        $this->put(route('admin.dosen.update', '199002022018031002'), [
            'nama' => 'Dosen Admin Updated',
            'email_kampus' => 'dosen.prov@polinema.ac.id',
            'bidang_keahlian' => 'Network Security',
            'kuota_bimbingan' => 8,
        ])->assertSessionHas('success');
        $this->put(route('admin.mahasiswa.update', '244107069704'), [
            'nama' => 'Mahasiswa Admin Updated',
            'email_kampus' => 'mhs.prov@student.polinema.ac.id',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2025,
        ])->assertSessionHas('success');

        $this->delete(route('admin.dosen.destroy', '199002022018031002'))->assertSessionHas('success');
        $this->delete(route('admin.mahasiswa.destroy', '244107069704'))->assertSessionHas('success');
        $this->assertDatabaseMissing('dosen', ['nip' => '199002022018031002']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => '244107069704']);
    }

    /**
     * TC_INT_015: Tim ditolak Admin & dihapus Admin, daftar tim cepat, filter lowongan & form gabung, dosen tolak pengajuan -> pindah ke dosen lain, & multi-tim switcher.
     */
    public function test_e2e_tim_ditolak_hapus_admin_daftar_cepat_filter_lowongan_dan_alihan_dosen(): void
    {
        Storage::fake('public');

        $ketua = $this->createMahasiswa('244107069705', 'Ketua Alihan Dosen');
        $pelamar = $this->createMahasiswa('244107069706', 'Pelamar Lowongan');
        $admin = $this->createAdmin('admin.tim.tolak@polinema.ac.id');
        $dosen1 = $this->createDosen('198501012010121701', 'Dosen Penolak');
        $dosen2 = $this->createDosen('198501012010121702', 'Dosen Pengganti');
        $lomba1 = $this->createVerifiedLomba('Lomba Filter Lowongan Alpha', 'Web Development', 'Nasional');
        $lomba2 = $this->createVerifiedLomba('Lomba Kedua Multi Tim', 'Mobile Application', 'Internasional');

        // Tahap 1: Mahasiswa tanpa tim buka /bimbingan (hasLomba=false), lalu daftar tim cepat
        $this->loginMahasiswa($ketua);
        $this->get(route('bimbingan.index'))->assertOk()->assertSee('Lomba Filter Lowongan Alpha');

        $this->post(route('bimbingan.daftar_tim'), [
            'id_lomba' => $lomba1->id_lomba,
            'nama_tim' => 'Tim Cepat Ditolak',
            'kuota_anggota' => 3,
        ])->assertRedirect(route('tim.index'))->assertSessionHas('success');

        $timCepat = Tim::where('nama_tim', 'Tim Cepat Ditolak')->firstOrFail();

        // Tahap 2: Admin tolak tim cepat (alasan >= 10 char), lalu hapus tim ditolak via DELETE /admin/tim/{id}
        $this->loginAdmin($admin);
        $this->post(route('admin.tim.verifikasi', $timCepat->id_tim), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'Deskripsi kebutuhan peran anggota belum dicantumkan.',
        ])->assertRedirect(route('admin.index', ['tab' => 'tim']))->assertSessionHas('success');

        $this->assertFalse(Tim::ketuaDisetujui($ketua->nim));
        $this->delete(route('admin.tim.destroy', $timCepat->id_tim))
            ->assertRedirect(route('admin.index', ['tab' => 'tim']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('tim', ['id_tim' => $timCepat->id_tim]);

        // Tahap 3: Ketua buka /tim/buat, buat tim resmi, Admin setujui -> Pelamar eksplor /tim/lowongan berfilter & /tim/{id}/gabung
        $this->loginMahasiswa($ketua);
        $this->get(route('tim.create', ['lomba_id' => $lomba1->id_lomba]))->assertOk();
        $this->post(route('tim.store'), [
            'nama_tim' => 'Tim Alpha Resmi',
            'id_lomba' => $lomba1->id_lomba,
            'kuota_anggota' => 3,
            'catatan' => 'Dicari frontend developer.',
            'cv' => UploadedFile::fake()->create('cv_alpha.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('tim.index'));

        $tim1 = Tim::where('nama_tim', 'Tim Alpha Resmi')->firstOrFail();

        $this->loginAdmin($admin);
        $this->post(route('admin.tim.verifikasi', $tim1->id_tim), ['status' => 'disetujui'])
            ->assertSessionHas('success');

        $this->loginMahasiswa($pelamar);
        $this->get(route('tim.lowongan', [
            'q' => 'Alpha',
            'tingkat' => 'Nasional',
            'kategori' => 'Web Development',
            'status_kuota' => 'terbuka',
        ]))->assertOk()->assertSee('Tim Alpha Resmi');

        $this->get(route('tim.gabung.form', $tim1->id_tim))->assertOk()->assertSee('Tim Alpha Resmi');
        $this->post(route('tim.gabung', $tim1->id_tim), [
            'posisi_dilamar' => 'Frontend Developer',
            'pesan' => 'Menguasai Blade dan Tailwind.',
            'cv' => UploadedFile::fake()->create('cv_pelamar_alpha.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('tim.lowongan'));

        $req = AnggotaTim::where('id_tim', $tim1->id_tim)->where('nim', $pelamar->nim)->firstOrFail();
        $this->loginMahasiswa($ketua);
        $this->post(route('tim.anggota.respon', $req->id_anggota), ['status' => 'diterima'])->assertSessionHas('success');

        // Tahap 4: Ketua ajukan bimbingan ke Dosen 1 -> ditolak -> ajukan ulang ke Dosen 2 -> disetujui
        $this->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim1->id_tim,
            'nip' => $dosen1->nip,
            'catatan' => 'Mohon bimbingan ke Dosen 1.',
        ])->assertSessionHas('success');
        $pengajuan1 = PengajuanBimbingan::where('id_tim', $tim1->id_tim)->where('nip', $dosen1->nip)->firstOrFail();

        $this->loginDosen($dosen1);
        $this->post(route('bimbingan.pengajuan.respon', $pengajuan1->id_pengajuan), [
            'status' => 'ditolak',
            'catatan' => 'Jadwal bimbingan sedang penuh di luar kampus.',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_pengajuan' => $pengajuan1->id_pengajuan,
            'status' => 'ditolak',
        ]);

        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim1->id_tim,
            'nip' => $dosen2->nip,
            'catatan' => 'Alihkan pengajuan ke Dosen 2.',
        ])->assertSessionHas('success');
        $pengajuan2 = PengajuanBimbingan::where('id_tim', $tim1->id_tim)->where('nip', $dosen2->nip)->firstOrFail();

        $this->loginDosen($dosen2);
        $this->post(route('bimbingan.pengajuan.respon', $pengajuan2->id_pengajuan), [
            'status' => 'disetujui',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_pengajuan' => $pengajuan2->id_pengajuan,
            'status' => 'disetujui',
        ]);

        // Tahap 5: Ketua memiliki tim ke-2 dan berpindah konteks via GET /bimbingan?tim_id=
        $tim2 = Tim::create([
            'nama_tim' => 'Tim Beta Multi',
            'id_lomba' => $lomba2->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 2,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim2->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        $this->loginMahasiswa($ketua);
        $this->get(route('bimbingan.index', ['tim_id' => $tim2->id_tim]))
            ->assertOk()
            ->assertSee('Tim Beta Multi')
            ->assertSee('Lomba Kedua Multi Tim');
    }

    /**
     * TC_INT_016: Siklus revisi & hapus logbook (anggota read-only), revisi progres ditolak, akses bukti 200 OK, rekap admin /bimbingan, & filter /analitik.
     */
    public function test_e2e_revisi_hapus_logbook_revisi_progres_rekap_admin_dan_filter_analitik(): void
    {
        Storage::fake('local');

        $ketua = $this->createMahasiswa('244107069707', 'Ketua Revisi Logbook', 'D-IV Sistem Informasi Bisnis');
        $anggota = $this->createMahasiswa('244107069708', 'Anggota ReadOnly', 'D-IV Teknik Informatika');
        $dosen = $this->createDosen('198501012010121703', 'Dosen Validator Revisi');
        $admin = $this->createAdmin('admin.rekap.bimbingan@polinema.ac.id');
        $lomba = $this->createVerifiedLomba('Lomba Revisi & Rekap', 'UI/UX Design', 'Nasional');

        $tim = Tim::create([
            'nama_tim' => 'Tim Revisi Terpadu',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $anggota->nim, 'status_gabung' => 'diterima', 'peran' => 'UI Designer']);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->subDays(12)->toDateString(),
            'status' => 'disetujui',
        ]);

        // Tahap 1: Ketua membuat 2 logbook; Anggota ditolak mengubah maupun menghapus (read-only)
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.logbook.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->subDays(4)->toDateString(),
            'materi' => 'Draft wireframe awal.',
            'tindak_lanjut' => 'Revisi flow checkout.',
            'link_dokumentasi' => 'https://drive.google.com/file/d/wireframe-awal',
        ])->assertSessionHas('success');

        $this->post(route('bimbingan.logbook.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->subDays(3)->toDateString(),
            'materi' => 'Catatan duplikat sementara.',
            'tindak_lanjut' => 'Akan dihapus.',
        ])->assertSessionHas('success');

        $logbook1 = Logbook::where('materi', 'Draft wireframe awal.')->firstOrFail();
        $logbook2 = Logbook::where('materi', 'Catatan duplikat sementara.')->firstOrFail();

        $this->loginMahasiswa($anggota);
        $this->put(route('bimbingan.logbook.update', $logbook1->id_logbook), [
            'tanggal' => now()->subDays(4)->toDateString(),
            'materi' => 'Coba ubah oleh anggota',
            'tindak_lanjut' => '-',
        ])->assertSessionHas('error');
        $this->delete(route('bimbingan.logbook.destroy', $logbook2->id_logbook))->assertSessionHas('error');
        $this->assertDatabaseHas('logbook', ['id_logbook' => $logbook2->id_logbook]);

        // Tahap 2: Dosen minta revisi logbook 1 -> Ketua perbaiki (PUT) -> Dosen setujui; Ketua hapus logbook 2 (DELETE)
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.logbook.validasi', $logbook1->id_logbook), [
            'status_validasi' => 'revisi',
            'catatan_dosen' => 'Tambahkan hasil usability testing pada materi.',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('logbook', ['id_logbook' => $logbook1->id_logbook, 'status_validasi' => 'revisi']);

        $this->loginMahasiswa($ketua);
        $this->put(route('bimbingan.logbook.update', $logbook1->id_logbook), [
            'tanggal' => now()->subDays(4)->toDateString(),
            'materi' => 'Wireframe final & hasil usability testing.',
            'tindak_lanjut' => 'Siapkan prototipe interaktif.',
            'link_dokumentasi' => 'https://drive.google.com/file/d/wireframe-revisi',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('logbook', ['id_logbook' => $logbook1->id_logbook, 'status_validasi' => 'menunggu']);

        $this->delete(route('bimbingan.logbook.destroy', $logbook2->id_logbook))->assertSessionHas('success');
        $this->assertDatabaseMissing('logbook', ['id_logbook' => $logbook2->id_logbook]);

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.logbook.validasi', $logbook1->id_logbook), [
            'status_validasi' => 'disetujui',
            'catatan_dosen' => 'Sudah lengkap.',
        ])->assertSessionHas('success');

        // Tahap 3: Ketua lapor progres Final Juara 3 -> Dosen tolak (alasan >= 10 char) -> tidak ada prestasi tersinkron
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.progres.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 3',
            'keterangan_hasil' => 'Klaim awal',
            'file_bukti' => UploadedFile::fake()->create('bukti_awal.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $progres = ProgresBabak::where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.progres.respon', $progres->id_progres), [
            'status_setuju' => 'ditolak',
            'alasan_penolakan' => 'Dokumen sertifikat belum menampilkan nama tim resmi.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('progres_babak', [
            'id_progres' => $progres->id_progres,
            'status_setuju' => 'ditolak',
        ]);
        $this->assertDatabaseMissing('prestasi_mahasiswa', ['id_progres' => $progres->id_progres]);

        // Tahap 4: Ketua perbaiki progres (PUT /bimbingan/progres/{id}) ke Juara 1 -> Dosen setujui -> bukti 200 OK untuk semua pihak berhak
        $this->loginMahasiswa($ketua);
        $this->put(route('bimbingan.progres.update', $progres->id_progres), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 1',
            'keterangan_hasil' => 'Best UI/UX Prototype',
            'file_bukti' => UploadedFile::fake()->create('bukti_resmi.pdf', 120, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.progres.respon', $progres->id_progres), [
            'status_setuju' => 'disetujui',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('prestasi_mahasiswa', ['nim' => $ketua->nim, 'hasil' => 'Juara 1']);
        $this->assertDatabaseHas('prestasi_mahasiswa', ['nim' => $anggota->nim, 'hasil' => 'Juara 1']);

        // Verifikasi lihatBuktiProgres (200 OK) untuk Dosen, Ketua, Anggota, dan Admin
        $this->get(route('bimbingan.progres.bukti', $progres->id_progres))->assertOk();
        $this->loginMahasiswa($ketua);
        $this->get(route('bimbingan.progres.bukti', $progres->id_progres))->assertOk();
        $this->loginMahasiswa($anggota);
        $this->get(route('bimbingan.progres.bukti', $progres->id_progres))->assertOk();

        // Tahap 5: Admin mengakses bukti progres (200 OK) & rekap /bimbingan dengan parameter filter
        $this->loginAdmin($admin);
        $this->get(route('bimbingan.progres.bukti', $progres->id_progres))->assertOk();
        $this->get(route('bimbingan.index', [
            'search' => 'Tim Revisi Terpadu',
            'lomba_id' => $lomba->id_lomba,
            'nip' => $dosen->nip,
            'status_logbook' => 'sudah',
        ]))->assertOk()->assertSee('Tim Revisi Terpadu')->assertSee('Wireframe final');

        // Tahap 6: Publik mengakses Dashboard Analitik dengan filter tahun, prodi, tingkat (JSON & HTML)
        $this->logoutActor();
        $tahunCapaian = now()->year;
        $this->getJson(route('dashboard.analitik.alias', [
            'tahun' => $tahunCapaian,
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'tingkat' => 'Nasional',
            'format' => 'json',
        ]))
            ->assertOk()
            ->assertJsonPath('filters.prodi', 'D-IV Sistem Informasi Bisnis')
            ->assertJsonPath('kpi.totalPrestasi', 1)
            ->assertJsonFragment(['nama_tim' => 'Tim Revisi Terpadu', 'hasil' => 'Juara 1']);
    }

    /**
     * TC_INT_017: Validasi SBM 3 sifat tarif RAB, siklus draft -> kirim -> revisi -> draft tetap revisi -> kirim ulang -> disetujui, portal dosen, & EnsureDosen.
     */
    public function test_e2e_rab_validasi_sbm_draft_hingga_disetujui_dan_portal_dosen(): void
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
            'kode' => 'transport_lokal',
            'uraian' => 'Transport Lokal PP',
            'provinsi' => null,
            'satuan' => 'Orang/Kali',
            'tarif' => 170000,
            'sifat' => 'dapat_dilampaui',
            'tahun_anggaran' => 2026,
            'sumber' => 'PMK 32/2025',
        ]);

        $ketua = $this->createMahasiswa('244107069709', 'Ketua RAB Lengkap');
        $dosen = $this->createDosen('198501012010121704', 'Dosen Portal RAB');
        $lomba = $this->createVerifiedLomba('Lomba RAB Komprehensif');

        $tim = Tim::create([
            'nama_tim' => 'Tim RAB Komprehensif',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 2,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->subDays(5)->toDateString(),
            'status' => 'disetujui',
        ]);

        // Prasyarat: progres Semifinal disetujui Dosen
        $progres = ProgresBabak::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_SEMIFINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Lolos ke babak berikutnya',
            'status_setuju' => 'disetujui',
        ]);

        $logbook = Logbook::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->toDateString(),
            'materi' => 'Persiapan RAB Semifinal',
            'tindak_lanjut' => 'Susun rincian biaya',
            'status_validasi' => 'menunggu',
        ]);

        // Tahap 1: Mahasiswa ditolak middleware EnsureDosen pada route dosen & validasi logbook
        $this->loginMahasiswa($ketua);
        $this->get(route('dosen.profil'))->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->post(route('bimbingan.logbook.validasi', $logbook->id_logbook), ['status_validasi' => 'disetujui'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('error');

        // Tahap 2: Mahasiswa mengirim item RAB yang melanggar ketiga sifat SBM -> harus ditolak validation error
        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'draft',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'Melebihi batas tertinggi',
                    'jumlah_orang' => 1,
                    'frekuensi' => 1,
                    'tarif_satuan' => 500000,
                ],
                [
                    'kategori' => 'transport_lokal',
                    'uraian' => 'Tanpa alasan melebihi',
                    'jumlah_orang' => 1,
                    'frekuensi' => 1,
                    'tarif_satuan' => 250000,
                ],
                [
                    'kategori' => 'tiket_antar_kota',
                    'uraian' => 'At cost tanpa bukti link',
                    'jumlah_orang' => 1,
                    'frekuensi' => 1,
                    'tarif_satuan' => 300000,
                ],
            ],
        ])->assertSessionHasErrors([
            'items.0.tarif_satuan',
            'items.1.alasan_melebihi',
            'items.2.bukti_link',
        ]);

        $this->assertDatabaseMissing('rab_pengajuan', ['tim_id' => $tim->id_tim]);

        // Tahap 3: Simpan Draft RAB valid (gabungan 3 sifat SBM) -> status='draft', rab_riwayat kosong
        $validItems = [
            [
                'kategori' => 'uang_harian_luar_kota',
                'uraian' => 'Uang Harian Surabaya',
                'jumlah_orang' => 1,
                'frekuensi' => 1,
                'tarif_satuan' => 410000,
            ],
            [
                'kategori' => 'transport_lokal',
                'uraian' => 'Transportasi Lokal Khusus',
                'jumlah_orang' => 1,
                'frekuensi' => 1,
                'tarif_satuan' => 200000,
                'alasan_melebihi' => 'Rute luar jangkauan angkutan reguler.',
            ],
            [
                'kategori' => 'tiket_antar_kota',
                'uraian' => 'Tiket Kereta Malang-Surabaya',
                'jumlah_orang' => 1,
                'frekuensi' => 1,
                'tarif_satuan' => 150000,
                'bukti_link' => 'https://drive.google.com/file/d/tiket-kereta',
            ],
        ];

        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'draft',
            'items' => $validItems,
        ])->assertRedirect(route('bimbingan.index', ['tim_id' => $tim->id_tim]))->assertSessionHas('success');

        $rab = RabPengajuan::where('tim_id', $tim->id_tim)->firstOrFail();
        $this->assertSame('draft', $rab->status);
        $this->assertSame(760000.0, (float) $rab->total_anggaran);
        $this->assertSame(0, RabRiwayat::where('rab_pengajuan_id', $rab->id)->count());

        // Tahap 4: Kirim RAB -> Dosen pantau via portal /bimbingan (filter) & minta revisi
        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => $validItems,
        ])->assertSessionHas('success');

        $this->loginDosen($dosen);
        $this->get(route('bimbingan.index', [
            'search' => 'Tim RAB Komprehensif',
            'status' => 'disetujui',
            'lomba_id' => $lomba->id_lomba,
        ]))->assertOk()->assertSee('Tim RAB Komprehensif');

        $this->post(route('bimbingan.rab.respon', $rab->id), [
            'status' => 'perlu_revisi',
            'catatan_dosen' => 'Mohon sesuaikan tarif transport lokal ke standar 170.000.',
        ])->assertSessionHas('success');

        // Tahap 5: Mahasiswa simpan draft lagi (status perlu_revisi dipertahankan), lalu kirim ulang -> Dosen setujui
        $this->loginMahasiswa($ketua);
        $revisedItems = $validItems;
        $revisedItems[1]['tarif_satuan'] = 170000;
        $revisedItems[1]['alasan_melebihi'] = null;

        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'draft',
            'items' => $revisedItems,
        ])->assertSessionHas('success');

        $this->assertSame('perlu_revisi', $rab->fresh()->status);

        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => $revisedItems,
        ])->assertSessionHas('success');

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.rab.respon', $rab->id), [
            'status' => 'disetujui',
            'catatan_dosen' => 'RAB sesuai SBM TA 2026.',
        ])->assertSessionHas('success');

        $rab->refresh();
        $this->assertSame('disetujui', $rab->status);
        $this->assertSame(730000.0, (float) $rab->total_anggaran);
        $this->assertSame(
            ['dikirim', 'direvisi_dosen', 'dikirim_ulang', 'disetujui'],
            RabRiwayat::where('rab_pengajuan_id', $rab->id)->orderBy('id')->pluck('aksi')->all()
        );
    }
}
