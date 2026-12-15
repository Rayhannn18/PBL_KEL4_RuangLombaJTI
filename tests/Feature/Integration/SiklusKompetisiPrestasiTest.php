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
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiklusKompetisiPrestasiTest extends TestCase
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

    /**
     * TC_INT_001: Alur lengkap Mahasiswa ajukan lomba -> Admin verifikasi -> Lomba tampil publik & detail.
     */
    public function test_e2e_mahasiswa_ajukan_lomba_diverifikasi_admin_hingga_tampil_di_katalog(): void
    {
        $mhs = Mahasiswa::create([
            'nim' => '244107069901',
            'nama' => 'Pengaju E2E',
            'email_kampus' => '244107069901@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);
        $admin = Admin::create([
            'nama' => 'Admin E2E',
            'email' => 'admin.e2e@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);

        // 1. Mahasiswa mengajukan info lomba
        $this->loginMahasiswa($mhs);
        $this->post(route('lomba.store'), [
            'nama_lomba' => 'Integrasi Innovation Challenge 2026',
            'penyelenggara' => 'Polinema Center',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'biaya' => 0,
            'tenggat' => now()->addDays(20)->toDateString(),
            'tautan_daftar' => 'https://example.com/e2e-lomba',
            'deskripsi' => 'Kompetisi integrasi E2E.',
        ])->assertRedirect(route('lomba.index'));

        $lomba = Lomba::where('nama_lomba', 'Integrasi Innovation Challenge 2026')->firstOrFail();
        $this->assertSame('menunggu', $lomba->status_verifikasi);

        // 2. Belum tampil pada detail publik sebelum diverifikasi
        $this->get(route('lomba.show', $lomba->id_lomba))->assertNotFound();

        // 3. Admin memverifikasi lomba
        $this->loginAdmin($admin);
        $this->post(route('admin.lomba.verifikasi', $lomba->id_lomba), [
            'status' => 'terverifikasi',
        ])->assertRedirect(route('admin.index', ['tab' => 'lomba']));

        // 4. Lomba kini tampil di katalog & halaman detail publik
        $this->get(route('lomba.index'))->assertOk()->assertSee('Integrasi Innovation Challenge 2026');
        $this->get(route('lomba.show', $lomba->id_lomba))->assertOk()->assertSee('Integrasi Innovation Challenge 2026');
    }

    /**
     * TC_INT_002: Alur Ketua buat tim -> Admin setujui -> Anggota gabung -> Ketua terima -> Ajukan Dosen -> Dosen setujui.
     */
    public function test_e2e_pembentukan_tim_persetujuan_admin_rekrutmen_anggota_hingga_bimbingan_dosen(): void
    {
        Storage::fake('public');

        $ketua = Mahasiswa::create([
            'nim' => '244107069902',
            'nama' => 'Ketua E2E',
            'email_kampus' => '244107069902@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $pelamar = Mahasiswa::create([
            'nim' => '244107069903',
            'nama' => 'Anggota E2E',
            'email_kampus' => '244107069903@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);
        $admin = Admin::create([
            'nama' => 'Admin Tim E2E',
            'email' => 'admin.tim.e2e@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);
        $dosen = Dosen::create([
            'nip' => '198501012010121902',
            'nama' => 'Dosen E2E, M.T.',
            'email_kampus' => 'dosen.e2e@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Software Development',
            'kuota_bimbingan' => 5,
        ]);
        $lomba = Lomba::create([
            'nama_lomba' => 'Lomba Siklus Tim E2E',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI',
            'tenggat' => now()->addDays(25)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/siklus-tim',
            'status_verifikasi' => 'terverifikasi',
        ]);

        // 1. Ketua membentuk tim
        $this->loginMahasiswa($ketua);
        $this->post(route('tim.store'), [
            'nama_tim' => 'Tim E2E Juara',
            'id_lomba' => $lomba->id_lomba,
            'kuota_anggota' => 3,
            'catatan' => 'Mencari backend engineer.',
            'cv' => UploadedFile::fake()->create('cv_ketua.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('tim.index'));

        $tim = Tim::where('nama_tim', 'Tim E2E Juara')->firstOrFail();

        // 2. Admin menyetujui tim & ketua tim
        $this->loginAdmin($admin);
        $this->post(route('admin.tim.verifikasi', $tim->id_tim), ['status' => 'disetujui'])
            ->assertRedirect(route('admin.index', ['tab' => 'tim']));
        $this->assertTrue(Tim::ketuaDisetujui($ketua->nim));

        // 3. Pelamar mengajukan diri bergabung
        $this->loginMahasiswa($pelamar);
        $this->post(route('tim.gabung', $tim->id_tim), [
            'posisi_dilamar' => 'Backend Engineer',
            'pesan' => 'Siap berkontribusi penuh.',
            'cv' => UploadedFile::fake()->create('cv_pelamar.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('tim.lowongan'));

        $permintaan = AnggotaTim::where('id_tim', $tim->id_tim)->where('nim', $pelamar->nim)->firstOrFail();

        // 4. Ketua menerima anggota
        $this->loginMahasiswa($ketua);
        $this->post(route('tim.anggota.respon', $permintaan->id_anggota), ['status' => 'diterima'])
            ->assertSessionHas('success');

        // 5. Ketua mengajukan dosen pembimbing
        $this->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'catatan' => 'Mohon bimbingan untuk lomba.',
        ])->assertSessionHas('success');

        $pengajuan = PengajuanBimbingan::where('id_tim', $tim->id_tim)->firstOrFail();

        // 6. Dosen menyetujui bimbingan
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.pengajuan.respon', $pengajuan->id_pengajuan), ['status' => 'disetujui'])
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $pengajuan->fresh()->status);
        $this->assertSame('diterima', $permintaan->fresh()->status_gabung);
    }

    /**
     * TC_INT_003: Ketua isi logbook & progres Final Juara -> Dosen validasi -> PrestasiMahasiswa tersinkron & tampil di /analitik & /profil.
     */
    public function test_e2e_logbook_progres_final_juara_divalidasi_dosen_tersinkron_ke_prestasi_dan_analitik(): void
    {
        Storage::fake('local');

        $ketua = Mahasiswa::create([
            'nim' => '244107069904',
            'nama' => 'Ketua Prestasi E2E',
            'email_kampus' => '244107069904@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);
        $anggota = Mahasiswa::create([
            'nim' => '244107069905',
            'nama' => 'Anggota Prestasi E2E',
            'email_kampus' => '244107069905@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $dosen = Dosen::create([
            'nip' => '198501012010121904',
            'nama' => 'Dosen Prestasi E2E',
            'email_kampus' => 'dosen.prestasi.e2e@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'AI & Web',
            'kuota_bimbingan' => 5,
        ]);
        $lomba = Lomba::create([
            'nama_lomba' => 'Lomba Prestasi E2E',
            'kategori' => 'Software Development',
            'tingkat' => 'Internasional',
            'penyelenggara' => 'IEEE',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/prestasi-e2e',
            'status_verifikasi' => 'terverifikasi',
        ]);
        $tim = Tim::create([
            'nama_tim' => 'Tim Prestasi Integrasi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $anggota->nim, 'status_gabung' => 'diterima', 'peran' => 'ML Engineer']);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->subDays(10)->toDateString(),
            'status' => 'disetujui',
        ]);

        // 1. Ketua mengisi logbook & melaporkan progres Final Juara 1
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.logbook.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->toDateString(),
            'materi' => 'Finalisasi pitch deck dan demo produk.',
            'tindak_lanjut' => 'Persiapan presentasi juri.',
        ])->assertSessionHas('success');

        $logbook = Logbook::where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

        $this->post(route('bimbingan.progres.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 1',
            'keterangan_hasil' => 'Kategori Software Engineering',
            'file_bukti' => UploadedFile::fake()->create('sertifikat_juara1.pdf', 150, 'application/pdf'),
        ])->assertSessionHas('success');

        $progres = ProgresBabak::where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

        // 2. Dosen menyetujui logbook dan progres babak
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.logbook.validasi', $logbook->id_logbook), [
            'status_validasi' => 'disetujui',
            'catatan_dosen' => 'Mantap, lanjutkan ke final.',
        ])->assertSessionHas('success');

        $this->post(route('bimbingan.progres.respon', $progres->id_progres), [
            'status_setuju' => 'disetujui',
        ])->assertSessionHas('success');

        // 3. Verifikasi sinkronisasi ke prestasi_mahasiswa (2 anggota)
        $this->assertDatabaseHas('prestasi_mahasiswa', [
            'nim' => $ketua->nim,
            'id_progres' => $progres->id_progres,
            'hasil' => 'Juara 1',
        ]);
        $this->assertDatabaseHas('prestasi_mahasiswa', [
            'nim' => $anggota->nim,
            'id_progres' => $progres->id_progres,
            'hasil' => 'Juara 1',
        ]);

        // 4. Verifikasi muncul di Dashboard Analitik & Profil Anggota
        $this->get(route('dashboard.analitik.alias'))
            ->assertOk()
            ->assertSee('Tim Prestasi Integrasi')
            ->assertSee('Juara 1');

        $this->loginMahasiswa($anggota);
        $this->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Tim Prestasi Integrasi')
            ->assertSee('Juara 1');
    }
}
