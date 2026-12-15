<?php

namespace Tests\Unit;

use App\Models\Dosen;
use App\Models\Lomba;
use App\Services\DosenRecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DosenRecommendationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeLomba(array $overrides = []): Lomba
    {
        return Lomba::create(array_merge([
            'nama_lomba' => 'Kompetisi Cyber Security Nasional',
            'kategori' => 'Cyber Security',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'Polinema',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/cyber',
            'deskripsi' => 'Kompetisi keamanan jaringan dan web exploitation.',
            'status_verifikasi' => 'terverifikasi',
        ], $overrides));
    }

    private function makeDosen(string $nip, string $nama, string $keahlian, int $kuota = 5): Dosen
    {
        return Dosen::create([
            'nip' => $nip,
            'nama' => $nama,
            'email_kampus' => $nip.'@polinema.ac.id',
            'password' => 'hashed',
            'bidang_keahlian' => $keahlian,
            'kuota_bimbingan' => $kuota,
        ]);
    }

    /**
     * TC_UNIT_001: Service memakai heuristic_rule saat GEMINI_API_KEY kosong.
     */
    public function test_recommend_menggunakan_heuristic_fallback_saat_api_key_kosong(): void
    {
        config(['services.gemini.api_key' => '']);
        Http::fake();
        Cache::flush();

        $lomba = $this->makeLomba();
        $dosenList = collect([
            $this->makeDosen('198501012010121001', 'Dosen Satu', 'Cyber Security', 5),
            $this->makeDosen('198501012010121002', 'Dosen Dua', 'Web Development', 5),
            $this->makeDosen('198501012010121003', 'Dosen Tiga', 'Mobile Application', 5),
            $this->makeDosen('198501012010121004', 'Dosen Empat', 'UI/UX Design', 5),
        ]);

        $result = app(DosenRecommendationService::class)->recommend($lomba, $dosenList);

        Http::assertNothingSent();
        $this->assertSame('heuristic_rule', $result['source']);
        $this->assertCount(4, $result['map']);
        $this->assertCount(3, $result['top']);

        foreach ($result['map'] as $item) {
            $this->assertGreaterThanOrEqual(40, $item['skor']);
            $this->assertLessThanOrEqual(99, $item['skor']);
            $this->assertNotEmpty($item['alasan']);
        }
    }

    /**
     * TC_UNIT_002: Service menangani koleksi dosen kosong dengan return source='none'.
     */
    public function test_recommend_mengembalikan_kosong_saat_daftar_dosen_kosong(): void
    {
        $lomba = $this->makeLomba();

        $result = app(DosenRecommendationService::class)->recommend($lomba, collect());

        $this->assertSame([
            'map' => [],
            'top' => [],
            'source' => 'none',
        ], $result);
    }

    /**
     * TC_UNIT_003: Hasil recommend tersimpan di cache key dan terhapus oleh clearAllRecommendationsCache.
     */
    public function test_recommend_menggunakan_cache_dan_clear_cache_menghapus_kunci_lomba(): void
    {
        config(['services.gemini.api_key' => '']);
        Cache::flush();

        $lomba = $this->makeLomba();
        $dosenList = collect([
            $this->makeDosen('198501012010121010', 'Dosen Cache', 'Cyber Security', 5),
        ]);

        app(DosenRecommendationService::class)->recommend($lomba, $dosenList);

        $cacheKey = "ai_dosen_rec_v1_{$lomba->id_lomba}";
        $this->assertTrue(Cache::has($cacheKey));

        DosenRecommendationService::clearAllRecommendationsCache();

        $this->assertFalse(Cache::has($cacheKey));
    }

    /**
     * TC_UNIT_004: Algoritma heuristic memberi skor lebih tinggi pada bidang keahlian yang sesuai kategori lomba.
     */
    public function test_heuristic_memberikan_skor_lebih_tinggi_pada_dosen_dengan_keahlian_relevan(): void
    {
        config(['services.gemini.api_key' => '']);
        Cache::flush();

        $lomba = $this->makeLomba([
            'nama_lomba' => 'Lomba Cyber Security & Network Defense',
            'kategori' => 'Cyber Security',
            'deskripsi' => 'Capture The Flag dan Network Security.',
        ]);

        $dosenRelevan = $this->makeDosen('198501012010121021', 'Dosen Cyber', 'Cyber Security & Network', 5);
        $dosenLain = $this->makeDosen('198501012010121022', 'Dosen Desain', 'Desain Grafis', 5);

        $result = app(DosenRecommendationService::class)->recommend($lomba, collect([$dosenLain, $dosenRelevan]));

        $skorRelevan = $result['map'][$dosenRelevan->nip]['skor'];
        $skorLain = $result['map'][$dosenLain->nip]['skor'];

        $this->assertGreaterThan($skorLain, $skorRelevan);
        $this->assertSame($dosenRelevan->nip, $result['top'][0]['nip']);
    }
}
