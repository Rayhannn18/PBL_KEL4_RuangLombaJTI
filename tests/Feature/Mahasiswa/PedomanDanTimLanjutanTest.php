<?php

namespace Tests\Feature\Mahasiswa;

use App\Enums\UserRole;
use App\Models\AnggotaTim;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PedomanDanTimLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsMahasiswa(string $nim, string $nama): Mahasiswa
    {
        $mhs = Mahasiswa::firstOrCreate(
            ['nim' => $nim],
            [
                'nama' => $nama,
                'email_kampus' => $nim.'@student.polinema.ac.id',
                'password' => Hash::make('password123'),
                'prodi' => 'D-IV Teknik Informatika',
                'angkatan' => 2024,
            ]
        );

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

        return $mhs;
    }

    private function createLomba(string $nama = 'Lomba Tim Lanjutan'): Lomba
    {
        return Lomba::create([
            'nama_lomba' => $nama,
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI Polinema',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/lomba',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    /**
     * TC_MHS_TIM_001: Pratinjau inline PDF buku panduan dan penanganan jika berkas kosong.
     */
    public function test_pengguna_dapat_melihat_buku_panduan_lomba_inline_dan_fallback_jika_kosong(): void
    {
        Storage::fake('public');

        $pedomanPath = UploadedFile::fake()->create('guidebook.pdf', 100, 'application/pdf')
            ->store('lomba/pedoman', 'public');

        $lombaAda = $this->createLomba('Lomba Ada Panduan');
        $lombaAda->update(['buku_pedoman_path' => $pedomanPath]);

        $lombaKosong = $this->createLomba('Lomba Tanpa Panduan');

        $resAda = $this->get(route('lomba.pedoman.view', $lombaAda->id_lomba));
        $resAda->assertOk();
        $resAda->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline;', (string) $resAda->headers->get('Content-Disposition'));

        $resKosong = $this->from(route('lomba.show', $lombaKosong->id_lomba))
            ->get(route('lomba.pedoman.view', $lombaKosong->id_lomba));
        $resKosong->assertRedirect(route('lomba.show', $lombaKosong->id_lomba));
        $resKosong->assertSessionHas('error');
    }

    /**
     * TC_MHS_TIM_002: Satu mahasiswa dilarang membentuk dua tim aktif pada lomba yang sama.
     */
    public function test_ketua_gagal_membentuk_tim_kedua_pada_lomba_yang_sama(): void
    {
        Storage::fake('public');
        $ketua = $this->actingAsMahasiswa('244107069301', 'Ketua Duplikat Tim');
        $lomba = $this->createLomba('Lomba Satu Tim Per Ketua');

        Tim::create([
            'nama_tim' => 'Tim Pertama',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'menunggu_persetujuan',
        ]);

        $response = $this->from(route('tim.create'))->post(route('tim.store'), [
            'nama_tim' => 'Tim Kedua Pada Lomba Sama',
            'id_lomba' => $lomba->id_lomba,
            'kuota_anggota' => 3,
            'catatan' => 'Butuh 2 developer.',
            'cv' => UploadedFile::fake()->create('cv_ketua.pdf', 120, 'application/pdf'),
        ]);

        $response->assertRedirect(route('tim.create'));
        $response->assertSessionHasErrors('id_lomba');
        $this->assertDatabaseMissing('tim', ['nama_tim' => 'Tim Kedua Pada Lomba Sama']);
    }

    /**
     * TC_MHS_TIM_003: Mahasiswa dapat membentuk tim ulang pada lomba sama jika pengajuan sebelumnya ditolak.
     */
    public function test_ketua_boleh_mengajukan_tim_ulang_jika_pengajuan_sebelumnya_ditolak(): void
    {
        Storage::fake('public');
        $ketua = $this->actingAsMahasiswa('244107069302', 'Ketua Ajukan Ulang');
        $lomba = $this->createLomba('Lomba Ajukan Ulang');

        Tim::create([
            'nama_tim' => 'Tim Ditolak Sebelumnya',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'ditolak',
        ]);

        $response = $this->post(route('tim.store'), [
            'nama_tim' => 'Tim Pengganti Baru',
            'id_lomba' => $lomba->id_lomba,
            'kuota_anggota' => 3,
            'catatan' => 'Perbaikan proposal dan kebutuhan anggota.',
            'cv' => UploadedFile::fake()->create('cv_baru.pdf', 120, 'application/pdf'),
        ]);

        $response->assertRedirect(route('tim.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('tim', [
            'nama_tim' => 'Tim Pengganti Baru',
            'nim' => $ketua->nim,
            'status_tim' => 'menunggu_persetujuan',
        ]);
    }

    /**
     * TC_MHS_TIM_004: Ketua tim gagal menyetujui pelamar baru ketika kuota anggota sudah penuh.
     */
    public function test_ketua_tim_gagal_menerima_anggota_jika_kuota_tim_sudah_penuh(): void
    {
        $ketua = $this->actingAsMahasiswa('244107069303', 'Ketua Kuota Penuh');
        $anggota1 = Mahasiswa::create([
            'nim' => '244107069304',
            'nama' => 'Anggota Satu',
            'email_kampus' => 'anggota1.kuota@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $pelamarExtra = Mahasiswa::create([
            'nim' => '244107069305',
            'nama' => 'Pelamar Kelebihan',
            'email_kampus' => 'pelamar.extra@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $lomba = $this->createLomba();
        $tim = Tim::create([
            'nama_tim' => 'Tim Kuota Maks 2',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 2,
            'status_tim' => 'disetujui',
        ]);

        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $anggota1->nim, 'status_gabung' => 'diterima', 'peran' => 'Backend']);
        $permintaan = AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $pelamarExtra->nim, 'status_gabung' => 'menunggu', 'peran' => 'Frontend']);

        $response = $this->from(route('tim.index'))->post(route('tim.anggota.respon', $permintaan->id_anggota), [
            'status' => 'diterima',
        ]);

        $response->assertRedirect(route('tim.index'));
        $response->assertSessionHas('error');
        $this->assertSame('menunggu', $permintaan->fresh()->status_gabung);
    }

    /**
     * TC_MHS_TIM_005: Mahasiswa bukan ketua tim tujuan ditolak merespon permintaan gabung anggota.
     */
    public function test_mahasiswa_lain_ditolak_merespon_permintaan_gabung_anggota(): void
    {
        $ketua = Mahasiswa::create([
            'nim' => '244107069306',
            'nama' => 'Ketua Asli',
            'email_kampus' => 'ketua.asli@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $pelamar = Mahasiswa::create([
            'nim' => '244107069307',
            'nama' => 'Pelamar Asli',
            'email_kampus' => 'pelamar.asli@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $lomba = $this->createLomba();
        $tim = Tim::create([
            'nama_tim' => 'Tim Terproteksi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        $permintaan = AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $pelamar->nim, 'status_gabung' => 'menunggu', 'peran' => 'Designer']);

        // Login sebagai mahasiswa lain yang bukan ketua tim ini
        $this->actingAsMahasiswa('244107069308', 'Mahasiswa Luar');

        $response = $this->from(route('tim.index'))->post(route('tim.anggota.respon', $permintaan->id_anggota), [
            'status' => 'diterima',
        ]);

        $response->assertRedirect(route('tim.index'));
        $response->assertSessionHas('error');
        $this->assertSame('menunggu', $permintaan->fresh()->status_gabung);
    }

    /**
     * TC_MHS_TIM_006: Pelamar yang ditolak dapat melamar ulang ke tim dan file CV lama terhapus.
     */
    public function test_pelamar_yang_ditolak_dapat_mengajukan_ulang_dan_cv_lama_terhapus(): void
    {
        Storage::fake('public');

        $ketua = Mahasiswa::create([
            'nim' => '244107069309',
            'nama' => 'Ketua Penerima Ulang',
            'email_kampus' => 'ketua.ulang@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $pelamar = $this->actingAsMahasiswa('244107069310', 'Pelamar Ditolak');
        $lomba = $this->createLomba();

        $tim = Tim::create([
            'nama_tim' => 'Tim Reapply',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        $oldCvPath = UploadedFile::fake()->create('cv_lama.pdf', 80, 'application/pdf')->store('cv', 'public');
        $record = AnggotaTim::create([
            'id_tim' => $tim->id_tim,
            'nim' => $pelamar->nim,
            'status_gabung' => 'ditolak',
            'peran' => 'UI/UX',
            'file_cv' => $oldCvPath,
        ]);

        $response = $this->post(route('tim.gabung', $tim->id_tim), [
            'posisi_dilamar' => 'Fullstack Developer',
            'pesan' => 'Saya telah memperbarui portofolio dan CV.',
            'cv' => UploadedFile::fake()->create('cv_baru_reapply.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('tim.lowongan'));
        $response->assertSessionHas('success');

        $record->refresh();
        $this->assertSame('menunggu', $record->status_gabung);
        $this->assertSame('Fullstack Developer', $record->peran);
        $this->assertNotSame($oldCvPath, $record->file_cv);
        Storage::disk('public')->assertMissing($oldCvPath);
        Storage::disk('public')->assertExists($record->file_cv);
    }
}
