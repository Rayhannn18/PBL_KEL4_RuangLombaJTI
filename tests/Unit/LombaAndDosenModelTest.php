<?php

namespace Tests\Unit;

use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\Tim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LombaAndDosenModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC_UNIT_009: Accessor is_buka, sisa_hari, dan formatted_biaya menghitung nilai secara presisi.
     */
    public function test_lomba_accessors_is_buka_sisa_hari_dan_formatted_biaya_akurat(): void
    {
        $lombaBukaGratis = new Lomba([
            'tenggat' => now()->addDays(5)->toDateString(),
            'biaya' => 0,
        ]);

        $lombaTutupBerbayar = new Lomba([
            'tenggat' => now()->subDays(3)->toDateString(),
            'biaya' => 75000,
        ]);

        $this->assertTrue($lombaBukaGratis->is_buka);
        $this->assertSame(5, $lombaBukaGratis->sisa_hari);
        $this->assertSame('Gratis', $lombaBukaGratis->formatted_biaya);

        $this->assertFalse($lombaTutupBerbayar->is_buka);
        $this->assertSame(0, $lombaTutupBerbayar->sisa_hari);
        $this->assertSame('Rp 75.000', $lombaTutupBerbayar->formatted_biaya);
    }

    /**
     * TC_UNIT_010: Scope filter pada model Lomba menyaring keyword, tingkat, biaya, tipe, mode, dan tenggat.
     */
    public function test_lomba_scope_filter_menyaring_berdasarkan_kombinasi_parameter(): void
    {
        $cocok = Lomba::create([
            'nama_lomba' => 'Gemastik Software Engineering',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'Kemdikbud',
            'tenggat' => now()->addDays(5)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/1',
            'status_verifikasi' => 'terverifikasi',
        ]);

        Lomba::create([
            'nama_lomba' => 'Design Challenge Berbayar',
            'kategori' => 'UI/UX Design',
            'tingkat' => 'Internasional',
            'tipe_peserta' => 'Individu',
            'mode_pelaksanaan' => 'Offline',
            'penyelenggara' => 'Komunitas',
            'tenggat' => now()->subDays(2)->toDateString(),
            'biaya' => 100000,
            'tautan_daftar' => 'https://example.com/2',
            'status_verifikasi' => 'terverifikasi',
        ]);

        Lomba::create([
            'nama_lomba' => 'Gemastik Menunggu Verifikasi',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'Kemdikbud',
            'tenggat' => now()->addDays(5)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/3',
            'status_verifikasi' => 'menunggu',
        ]);

        $hasil = Lomba::terverifikasi()->filter([
            'search' => 'gemastik',
            'kategori' => 'Software Development',
            'tingkat' => 'nasional',
            'biaya' => 'gratis',
            'tipe' => 'tim',
            'mode' => 'online',
            'status_tenggat' => 'segera',
        ])->get();

        $this->assertCount(1, $hasil);
        $this->assertSame($cocok->id_lomba, $hasil->first()->id_lomba);
    }

    /**
     * TC_UNIT_011: Accessor sisa_kuota menghitung kuota tersisa dan terjepit minimal 0.
     */
    public function test_dosen_get_sisa_kuota_menghitung_selisih_kuota_dan_bimbingan_disetujui_tidak_negatif(): void
    {
        $lomba = Lomba::create([
            'nama_lomba' => 'Lomba Uji Kuota',
            'kategori' => 'Web Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI',
            'tenggat' => now()->addDays(10)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/kuota',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $mhs = Mahasiswa::create([
            'nim' => '244107069001',
            'nama' => 'Ketua Uji',
            'email_kampus' => 'ketua.uji@student.polinema.ac.id',
            'password' => 'hashed',
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $dosen = Dosen::create([
            'nip' => '198501012010121099',
            'nama' => 'Dosen Uji Kuota',
            'email_kampus' => 'dosen.kuota@polinema.ac.id',
            'password' => 'hashed',
            'bidang_keahlian' => 'Web Development',
            'kuota_bimbingan' => 2,
        ]);

        $this->assertSame(2, $dosen->sisa_kuota);

        // Buat 1 menunggu dan 1 ditolak (tidak boleh mengurangi kuota)
        foreach (['menunggu', 'ditolak'] as $i => $status) {
            $tim = Tim::create([
                'nama_tim' => 'Tim Non Aktif '.$i,
                'id_lomba' => $lomba->id_lomba,
                'nim' => $mhs->nim,
                'kuota_anggota' => 3,
                'status_tim' => 'disetujui',
            ]);
            PengajuanBimbingan::create([
                'id_tim' => $tim->id_tim,
                'nip' => $dosen->nip,
                'tgl_pengajuan' => now()->toDateString(),
                'status' => $status,
            ]);
        }

        $this->assertSame(2, $dosen->fresh()->sisa_kuota);

        // Tambah 2 disetujui -> sisa_kuota menjadi 0
        for ($i = 1; $i <= 2; $i++) {
            $tim = Tim::create([
                'nama_tim' => 'Tim Aktif '.$i,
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
        }

        $this->assertSame(0, $dosen->fresh()->sisa_kuota);

        // Tambah disetujui ke-3 melebihi kuota -> tetap terjepit minimal 0
        $timOver = Tim::create([
            'nama_tim' => 'Tim Over Kuota',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $mhs->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        PengajuanBimbingan::create([
            'id_tim' => $timOver->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'disetujui',
        ]);

        $this->assertSame(0, $dosen->fresh()->sisa_kuota);
    }
}
