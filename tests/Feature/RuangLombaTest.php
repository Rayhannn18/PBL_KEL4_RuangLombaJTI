<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuangLombaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Test Dashboard Analitik Prestasi loads properly
     */
    public function test_dashboard_analitik_loads_successfully(): void
    {
        $response = $this->get('/analitik');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Analitik');
        $response->assertSee('Prestasi Juara');
        $response->assertSee('D-IV Sistem Informasi Bisnis');
        $response->assertSee('D-IV Teknik Informatika');
    }

    /**
     * Test Dashboard root URL / loads properly
     */
    public function test_dashboard_root_url_loads(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Analitik');
    }

    /**
     * Test Dashboard Analitik displays active summary KPIs, leaderboard, and progress monitoring
     */
    public function test_dashboard_displays_analytics_sections_and_seeded_achievements(): void
    {
        $response = $this->get('/analitik');

        $response->assertStatus(200);
        $response->assertSee('Tim Kompetisi');
        $response->assertSee('Lomba Terbuka');
        $response->assertSee('Mahasiswa Aktif');
        $response->assertSee('Dosen Pembimbing');
        $response->assertSee('Rekapitulasi Prestasi & Juara Terbaru', false);
        $response->assertSee('Monitoring Progres Babak');
        $response->assertSee('Garuda Tech SIB');
    }
}
