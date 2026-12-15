<?php

namespace Tests\Unit;

use App\Models\AnggotaTim;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\ProgresBabak;
use App\Models\RabItem;
use App\Models\RabPengajuan;
use App\Models\Tim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimAndRabModelTest extends TestCase
{
    use RefreshDatabase;

    private function seedTimWithBimbingan(): array
    {
        $lomba = Lomba::create([
            'nama_lomba' => 'Kompetisi Unit Tim & RAB',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI',
            'tenggat' => now()->addDays(15)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/tim-rab',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $ketua = Mahasiswa::create([
            'nim' => '244107069101',
            'nama' => 'Ketua Unit',
            'email_kampus' => 'ketua.unit@student.polinema.ac.id',
            'password' => 'hashed',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);

        $anggota = Mahasiswa::create([
            'nim' => '244107069102',
            'nama' => 'Anggota Unit',
            'email_kampus' => 'anggota.unit@student.polinema.ac.id',
            'password' => 'hashed',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
        ]);

        $pelamar = Mahasiswa::create([
            'nim' => '244107069103',
            'nama' => 'Pelamar Unit',
            'email_kampus' => 'pelamar.unit@student.polinema.ac.id',
            'password' => 'hashed',
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);

        $dosen = Dosen::create([
            'nip' => '198501012010121100',
            'nama' => 'Dosen Unit',
            'email_kampus' => 'dosen.unit@polinema.ac.id',
            'password' => 'hashed',
            'bidang_keahlian' => 'Software Development',
            'kuota_bimbingan' => 5,
        ]);

        $tim = Tim::create([
            'nama_tim' => 'Tim Unit Alpha',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        AnggotaTim::create([
            'id_tim' => $tim->id_tim,
            'nim' => $ketua->nim,
            'status_gabung' => 'diterima',
            'peran' => 'Ketua Tim',
        ]);

        AnggotaTim::create([
            'id_tim' => $tim->id_tim,
            'nim' => $anggota->nim,
            'status_gabung' => 'diterima',
            'peran' => 'Developer',
        ]);

        AnggotaTim::create([
            'id_tim' => $tim->id_tim,
            'nim' => $pelamar->nim,
            'status_gabung' => 'menunggu',
            'peran' => 'UI/UX',
        ]);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->toDateString(),
            'status' => 'disetujui',
        ]);

        return compact('lomba', 'ketua', 'anggota', 'pelamar', 'dosen', 'tim', 'pengajuan');
    }

    /**
     * TC_UNIT_012: Perhitungan sisa_kuota_anggota mencakup ketua & anggota diterima tanpa menghitung pelamar menunggu.
     */
    public function test_tim_sisa_kuota_anggota_memperhitungkan_ketua_dan_anggota_diterima(): void
    {
        $ctx = $this->seedTimWithBimbingan();
        $tim = $ctx['tim']->fresh(['anggotaDiterima']);

        $this->assertSame(1, $tim->sisa_kuota_anggota);
        $this->assertTrue($tim->isAnggotaAtauKetua($ctx['ketua']->nim));
        $this->assertTrue($tim->isAnggotaAtauKetua($ctx['anggota']->nim));
        $this->assertFalse($tim->isAnggotaAtauKetua($ctx['pelamar']->nim));
    }

    /**
     * TC_UNIT_013: Method isKompetisiSelesai dan babakRabTervalidasi mengikuti status progres_babak.
     */
    public function test_tim_is_kompetisi_selesai_dan_babak_rab_tervalidasi_sesuai_status_progres(): void
    {
        $ctx = $this->seedTimWithBimbingan();
        $tim = $ctx['tim'];
        $pengajuan = $ctx['pengajuan'];

        $this->assertSame([], $tim->babakRabTervalidasi($pengajuan));
        $this->assertFalse($tim->isKompetisiSelesai($pengajuan));

        // Semi Final disetujui -> membuka 'semi_final', kompetisi belum selesai
        ProgresBabak::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_SEMIFINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Lolos ke babak berikutnya',
            'status_setuju' => 'disetujui',
        ]);

        $pengajuan->refresh();
        $this->assertSame(['semi_final'], $tim->babakRabTervalidasi($pengajuan));
        $this->assertFalse($tim->isKompetisiSelesai($pengajuan));

        // Final peringkat disetujui -> membuka 'final' dan mengunci kompetisi
        ProgresBabak::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 1',
            'status_setuju' => 'disetujui',
        ]);

        $pengajuan->refresh();
        $this->assertSame(['semi_final', 'final'], $tim->babakRabTervalidasi($pengajuan));
        $this->assertTrue($tim->isKompetisiSelesai($pengajuan));
    }

    /**
     * TC_UNIT_014: Pemetaan sifat biaya SBM dan status editabilitas RAB bekerja sesuai aturan.
     */
    public function test_rab_item_default_meta_dan_rab_pengajuan_is_editable(): void
    {
        $this->assertSame('batas_tertinggi', RabItem::defaultMetaForKategori('uang_harian_luar_kota')['sifat']);
        $this->assertSame('batas_tertinggi', RabItem::defaultMetaForKategori('uang_harian_dalam_kota')['sifat']);
        $this->assertSame('batas_tertinggi', RabItem::defaultMetaForKategori('penginapan')['sifat']);
        $this->assertSame('dapat_dilampaui', RabItem::defaultMetaForKategori('transport_terminal')['sifat']);
        $this->assertSame('dapat_dilampaui', RabItem::defaultMetaForKategori('transport_lokal')['sifat']);
        $this->assertSame('at_cost', RabItem::defaultMetaForKategori('tiket_antar_kota')['sifat']);
        $this->assertSame('at_cost', RabItem::defaultMetaForKategori('biaya_pendaftaran')['sifat']);
        $this->assertSame('at_cost', RabItem::defaultMetaForKategori('lain_lain')['sifat']);

        $this->assertTrue((new RabPengajuan(['status' => 'draft']))->isEditable());
        $this->assertTrue((new RabPengajuan(['status' => 'perlu_revisi']))->isEditable());
        $this->assertFalse((new RabPengajuan(['status' => 'menunggu_validasi']))->isEditable());
        $this->assertFalse((new RabPengajuan(['status' => 'disetujui']))->isEditable());

        $this->assertSame('Semi Final', (new RabPengajuan(['babak' => 'semi_final']))->labelBabak());
        $this->assertSame('Final', (new RabPengajuan(['babak' => 'final']))->labelBabak());
    }
}
