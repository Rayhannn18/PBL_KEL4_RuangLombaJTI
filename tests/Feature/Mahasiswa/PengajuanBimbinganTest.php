<?php

namespace Tests\Feature\Mahasiswa;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengajuanBimbinganTest extends TestCase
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
                'prodi' => 'D-IV Sistem Informasi Bisnis',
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

    private function createDosen(string $nip, string $nama, int $kuota = 5): Dosen
    {
        return Dosen::create([
            'nip' => $nip,
            'nama' => $nama,
            'email_kampus' => $nip.'@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'Software Engineering',
            'kuota_bimbingan' => $kuota,
        ]);
    }

    private function createLomba(string $nama = 'Lomba Bimbingan Test'): Lomba
    {
        return Lomba::create([
            'nama_lomba' => $nama,
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'Polinema',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/bim',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    /**
     * TC_MHS_BIM_001: Ketua tim resmi berhasil mengajukan dosen pembimbing berkuota tersedia.
     */
    public function test_ketua_tim_disetujui_dapat_mengajukan_dosen_pembimbing_dengan_sukses(): void
    {
        $ketua = $this->actingAsMahasiswa('244107069401', 'Ketua Ajukan Dosen');
        $lomba = $this->createLomba();
        $dosen = $this->createDosen('198501012010121401', 'Dosen Pembimbing A', 5);

        $tim = Tim::create([
            'nama_tim' => 'Tim Bimbingan Sukses',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'catatan' => 'Mohon kesediaan Bapak/Ibu membimbing tim kami.',
        ]);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'status' => 'menunggu',
            'catatan' => 'Mohon kesediaan Bapak/Ibu membimbing tim kami.',
        ]);
    }

    /**
     * TC_MHS_BIM_002: Gagal mengajukan dosen pembimbing jika status tim masih menunggu atau ditolak.
     */
    public function test_pengajuan_bimbingan_gagal_jika_tim_belum_disetujui_admin(): void
    {
        $ketua = $this->actingAsMahasiswa('244107069402', 'Ketua Tim Menunggu');
        $lomba = $this->createLomba();
        $dosen = $this->createDosen('198501012010121402', 'Dosen Pembimbing B', 5);

        $tim = Tim::create([
            'nama_tim' => 'Tim Belum Disetujui',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'menunggu_persetujuan',
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
        ]);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('pengajuan_bimbingan', ['id_tim' => $tim->id_tim]);
    }

    /**
     * TC_MHS_BIM_003: Cegah pengajuan dosen ganda saat tim sudah memiliki pengajuan menunggu atau disetujui.
     */
    public function test_pengajuan_bimbingan_gagal_jika_sudah_ada_pengajuan_menunggu_atau_disetujui(): void
    {
        $ketua = $this->actingAsMahasiswa('244107069403', 'Ketua Pengajuan Ganda');
        $lomba = $this->createLomba();
        $dosen1 = $this->createDosen('198501012010121403', 'Dosen Pertama', 5);
        $dosen2 = $this->createDosen('198501012010121404', 'Dosen Kedua', 5);

        $tim = Tim::create([
            'nama_tim' => 'Tim Sudah Ajukan',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen1->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'menunggu',
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen2->nip,
        ]);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('pengajuan_bimbingan', [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen2->nip,
        ]);
    }

    /**
     * TC_MHS_BIM_004: Gagal mengajukan dosen yang sisa kuota bimbingannya habis (0).
     */
    public function test_pengajuan_bimbingan_gagal_jika_kuota_dosen_sudah_penuh(): void
    {
        $ketua1 = Mahasiswa::create([
            'nim' => '244107069404',
            'nama' => 'Ketua Pemakai Kuota',
            'email_kampus' => '244107069404@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $ketua2 = $this->actingAsMahasiswa('244107069405', 'Ketua Terlambat');
        $lomba = $this->createLomba();
        $dosenPenuh = $this->createDosen('198501012010121405', 'Dosen Kuota Penuh', 1);

        $tim1 = Tim::create([
            'nama_tim' => 'Tim Pengisi Kuota',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua1->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        PengajuanBimbingan::create([
            'id_tim' => $tim1->id_tim,
            'nip' => $dosenPenuh->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'disetujui',
        ]);

        $tim2 = Tim::create([
            'nama_tim' => 'Tim Mengajukan Ke Penuh',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua2->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $response = $this->from(route('bimbingan.index'))->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim2->id_tim,
            'nip' => $dosenPenuh->nip,
        ]);

        $response->assertRedirect(route('bimbingan.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('pengajuan_bimbingan', ['id_tim' => $tim2->id_tim]);
    }

    /**
     * TC_MHS_BIM_005: Mahasiswa anggota/ketua >1 tim dapat berpindah konteks via query ?tim_id.
     */
    public function test_mahasiswa_bisa_beralih_antar_tim_melalui_parameter_tim_id_di_bimbingan(): void
    {
        $ketua = $this->actingAsMahasiswa('244107069406', 'Ketua Multi Tim');
        $lombaA = $this->createLomba('Kompetisi Alpha');
        $lombaB = $this->createLomba('Kompetisi Beta');

        $timA = Tim::create([
            'nama_tim' => 'Tim Multi Alpha',
            'id_lomba' => $lombaA->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $timB = Tim::create([
            'nama_tim' => 'Tim Multi Beta',
            'id_lomba' => $lombaB->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $response = $this->get(route('bimbingan.index', ['tim_id' => $timB->id_tim]));

        $response->assertOk();
        $response->assertSee('Tim Multi Beta');
        $response->assertSee('Kompetisi Beta');
        $response->assertSee('Tim yang Anda Ikuti');
        $response->assertViewHas('selectedTim', fn ($selected) => $selected->id_tim === $timB->id_tim);
        $this->assertNotEquals($timA->id_tim, $timB->id_tim);
    }
}
