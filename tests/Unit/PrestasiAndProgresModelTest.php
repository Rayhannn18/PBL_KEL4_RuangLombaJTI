<?php

namespace Tests\Unit;

use App\Enums\ModePelaksanaan;
use App\Enums\Prodi;
use App\Enums\TingkatLomba;
use App\Enums\TipePeserta;
use App\Enums\UserRole;
use App\Models\PrestasiMahasiswa;
use App\Models\ProgresBabak;
use Tests\TestCase;

class PrestasiAndProgresModelTest extends TestCase
{
    /**
     * TC_UNIT_005: Perhitungan skorHasil memetakan peringkat juara ke bobot poin yang tepat.
     */
    public function test_skor_hasil_mengembalikan_bobot_skor_sesuai_peringkat(): void
    {
        $this->assertSame(4, PrestasiMahasiswa::skorHasil('Juara 1'));
        $this->assertSame(3, PrestasiMahasiswa::skorHasil('Juara 2'));
        $this->assertSame(2, PrestasiMahasiswa::skorHasil('Juara 3'));
        $this->assertSame(1, PrestasiMahasiswa::skorHasil('Harapan/Favorit'));
        $this->assertSame(1, PrestasiMahasiswa::skorHasil('Penghargaan Khusus'));
        $this->assertSame(0, PrestasiMahasiswa::skorHasil('Finalis (tanpa penghargaan)'));
        $this->assertSame(0, PrestasiMahasiswa::skorHasil('Lolos ke babak berikutnya'));
        $this->assertSame(0, PrestasiMahasiswa::skorHasil(null));
    }

    /**
     * TC_UNIT_006: Helper isHasilWajibBukti dan kategoriFinal memetakan hasil babak Final dengan akurat.
     */
    public function test_is_hasil_wajib_bukti_dan_kategori_final_memetakan_dengan_benar(): void
    {
        $this->assertTrue(ProgresBabak::isHasilWajibBukti('Juara 1'));
        $this->assertTrue(ProgresBabak::isHasilWajibBukti('Penghargaan Khusus'));
        $this->assertFalse(ProgresBabak::isHasilWajibBukti('Finalis (tanpa penghargaan)'));
        $this->assertFalse(ProgresBabak::isHasilWajibBukti('Tidak lolos'));

        $this->assertSame('peringkat', ProgresBabak::kategoriFinal('Juara 1'));
        $this->assertSame('peringkat', ProgresBabak::kategoriFinal('Finalis (tanpa penghargaan)'));
        $this->assertSame('penghargaan_khusus', ProgresBabak::kategoriFinal('Penghargaan Khusus'));
        $this->assertSame('penghargaan_khusus', ProgresBabak::kategoriFinal('Best Innovation'));
        $this->assertNull(ProgresBabak::kategoriFinal(''));
    }

    /**
     * TC_UNIT_007: Method isJuara bernilai true hanya untuk hasil prestasi.
     */
    public function test_is_juara_hanya_benar_untuk_babak_final_dengan_hasil_prestasi(): void
    {
        $juara = new ProgresBabak(['babak' => ProgresBabak::BABAK_FINAL, 'hasil_akhir' => 'Juara 1']);
        $penghargaan = new ProgresBabak(['babak' => ProgresBabak::BABAK_FINAL, 'hasil_akhir' => 'Penghargaan Khusus']);
        $finalis = new ProgresBabak(['babak' => ProgresBabak::BABAK_FINAL, 'hasil_akhir' => 'Finalis (tanpa penghargaan)']);
        $semifinal = new ProgresBabak(['babak' => ProgresBabak::BABAK_SEMIFINAL, 'hasil_akhir' => 'Lolos ke babak berikutnya']);
        $kosong = new ProgresBabak(['babak' => ProgresBabak::BABAK_PENYISIHAN, 'hasil_akhir' => null]);

        $this->assertTrue($juara->isJuara());
        $this->assertTrue($penghargaan->isJuara());
        $this->assertFalse($finalis->isJuara());
        $this->assertFalse($semifinal->isJuara());
        $this->assertFalse($kosong->isJuara());
    }

    /**
     * TC_UNIT_008: Verifikasi nilai dan helper method seluruh Enum aplikasi.
     */
    public function test_enums_mengembalikan_opsi_dan_label_yang_valid(): void
    {
        $this->assertSame(['mahasiswa', 'dosen'], UserRole::registrable());
        $this->assertSame('Mahasiswa', UserRole::Mahasiswa->label());
        $this->assertSame('Dosen', UserRole::Dosen->label());
        $this->assertSame('Admin', UserRole::Admin->label());

        $this->assertSame([
            'D-IV Sistem Informasi Bisnis',
            'D-IV Teknik Informatika',
        ], Prodi::options());

        $this->assertSame(['Internasional', 'Nasional', 'Kampus'], TingkatLomba::options());
        $this->assertSame(['Individu', 'Kelompok'], TipePeserta::options());
        $this->assertSame(['Online', 'Offline', 'Hybrid'], ModePelaksanaan::options());
        $this->assertSame('Online (Daring)', ModePelaksanaan::Online->label());
    }
}
