<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AnggotaTim;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\Tim;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * MOD-03: Dashboard Mahasiswa (Analitik, Lomba, Tim & Bimbingan)
 * Sesuai dengan spesifikasi Laporan Unit Testing RuangLombaJTI (Sheet: MOD 3 DB MHS)
 * Mencakup test case TC_MHS_001 sampai TC_MHS_020.
 */
class Modul03DashboardMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $sastra;

    private Mahasiswa $nadya;

    private Mahasiswa $bima;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // Ambil data Mahasiswa yang sudah di-seed
        $this->sastra = Mahasiswa::where('nim', '244107060116')->firstOrFail(); // Ketua Tim Garuda Tech SIB
        $this->nadya = Mahasiswa::where('nim', '244107060147')->firstOrFail();  // Anggota Tim Garuda Tech SIB
        $this->bima = Mahasiswa::where('nim', '254107060012')->firstOrFail();   // Anggota Tim JTI Smart Sensor
    }

    /**
     * Helper untuk mensimulasikan login mahasiswa beserta session 'auth_user'.
     */
    private function actingAsStudent(Mahasiswa $student): User
    {
        $user = User::firstOrCreate(
            ['email' => $student->email_kampus],
            [
                'name' => $student->nama,
                'nim_nip' => $student->nim,
                'role' => UserRole::Mahasiswa,
                'password' => Hash::make('password123'),
                'prodi' => $student->prodi,
                'angkatan' => $student->angkatan,
            ]
        );

        $this->actingAs($user);
        session([
            'auth_user' => [
                'id' => $student->nim,
                'nama' => $student->nama,
                'email' => $student->email_kampus,
                'role' => 'mahasiswa',
                'prodi' => $student->prodi,
                'angkatan' => $student->angkatan,
                'extra' => $student->prodi.' ('.$student->angkatan.')',
            ],
        ]);

        return $user;
    }

    // =========================================================================
    // TC_MHS_001: Dasbor Analitik (Publik)
    // =========================================================================

    /**
     * TC_MHS_001: test_guest_can_view_analytic_dashboard
     * Endpoint GET dasbor analitik merespons HTTP 200 dan menampilkan data/grafik statistik secara publik meskipun tanpa login.
     */
    public function test_guest_can_view_analytic_dashboard(): void
    {
        $response = $this->get('/analitik');

        $response->assertStatus(200);
        $response->assertSee('RuangLombaJTI');
    }

    // =========================================================================
    // TC_MHS_002 - TC_MHS_009: Modul Lomba (Katalog, Filter & Detail)
    // =========================================================================

    /**
     * TC_MHS_002: test_student_can_view_verified_competitions
     * Endpoint GET /lomba merespons HTTP 200 dan merender daftar lomba dengan status "terverifikasi" pada Direktori Lomba.
     */
    public function test_student_can_view_verified_competitions(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba');

        $response->assertStatus(200);
        $response->assertSee('GEMASTIK XVIII');
    }

    /**
     * TC_MHS_003: test_student_can_filter_competitions_by_level
     * Filter Tingkat Lomba merespons HTTP 200 dan menampilkan hasil yang sesuai (misal: hanya lomba tingkat "Nasional").
     */
    public function test_student_can_filter_competitions_by_level(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba?tingkat=Nasional');

        $response->assertStatus(200);
        $response->assertSee('GEMASTIK XVIII');
    }

    /**
     * TC_MHS_004: test_student_can_filter_competitions_by_cost
     * Filter Biaya Pendaftaran merespons HTTP 200 dan menampilkan hasil yang sesuai (misal: hanya lomba "Gratis").
     */
    public function test_student_can_filter_competitions_by_cost(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba?biaya=gratis');

        $response->assertStatus(200);
        $response->assertSee('GEMASTIK XVIII');
    }

    /**
     * TC_MHS_005: test_student_can_filter_competitions_by_participant_type
     * Filter Tipe Peserta merespons HTTP 200 dan menampilkan hasil yang sesuai (misal: hanya "Kelompok" / "tim").
     */
    public function test_student_can_filter_competitions_by_participant_type(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba?tipe=tim');

        $response->assertStatus(200);
        $response->assertSee('GEMASTIK XVIII');
    }

    /**
     * TC_MHS_006: test_student_can_filter_competitions_by_execution_mode
     * Filter Mode Pelaksanaan merespons HTTP 200 dan menampilkan hasil yang sesuai (misal: hanya "Online").
     */
    public function test_student_can_filter_competitions_by_execution_mode(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba?mode=online');

        $response->assertStatus(200);
        $response->assertSee('UI/UX Design Challenge');
    }

    /**
     * TC_MHS_007: test_student_can_filter_competitions_by_interest_category
     * Filter Kategori Minat merespons HTTP 200 dan menampilkan hasil sesuai kriteria (misal: "UI/UX Design").
     */
    public function test_student_can_filter_competitions_by_interest_category(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba?kategori=UI/UX+Design');

        $response->assertStatus(200);
        $response->assertSee('UI/UX Design Challenge');
    }

    /**
     * TC_MHS_008: test_student_can_filter_competitions_by_time_status
     * Filter Status Waktu merespons HTTP 200 dan menampilkan hasil sesuai kriteria (misal: "Segera Berakhir ≤ 7 Hari").
     */
    public function test_student_can_filter_competitions_by_time_status(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/lomba?tenggat=segera');

        $response->assertStatus(200);
        $response->assertSee('UI/UX Design Challenge');
    }

    /**
     * TC_MHS_009: test_student_can_view_competition_detail
     * Klik detail lomba merespons HTTP 200 dan menampilkan informasi rinci mengenai kompetisi tersebut.
     */
    public function test_student_can_view_competition_detail(): void
    {
        $this->actingAsStudent($this->sastra);
        $lomba = Lomba::terverifikasi()->firstOrFail();

        $response = $this->get('/lomba/'.$lomba->id_lomba);

        $response->assertStatus(200);
        $response->assertSee($lomba->nama_lomba);
    }

    // =========================================================================
    // TC_MHS_010 - TC_MHS_014: Modul Tim Mahasiswa
    // =========================================================================

    /**
     * TC_MHS_010: test_student_can_submit_new_team_form_as_leader
     * Form "Bentuk Tim" menyimpan data ke tabel teams, status mahasiswa diset menjadi ketua tim dengan status pengajuan pending.
     */
    public function test_student_can_submit_new_team_form_as_leader(): void
    {
        Storage::fake('public');

        // Gunakan mahasiswa yang belum memiliki tim untuk lomba target
        $student = Mahasiswa::create([
            'nim' => '244107069888',
            'nama' => 'Rizky Ketua Baru',
            'email_kampus' => 'rizky.ketua@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => 'D-IV Teknik Informatika',
            'angkatan' => 2024,
        ]);
        $this->actingAsStudent($student);

        $lomba = Lomba::terverifikasi()->where('kategori', 'Software Development')->firstOrFail();
        $cvFile = UploadedFile::fake()->create('cv_rizky.pdf', 300, 'application/pdf');

        $response = $this->post('/tim/buat', [
            'nama_tim' => 'Tim Pengembang Inovatif JTI',
            'id_lomba' => $lomba->id_lomba,
            'kuota_anggota' => 3,
            'catatan' => 'Mencari anggota programmer backend dan mobile flutter.',
            'cv' => $cvFile,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tim', [
            'nama_tim' => 'Tim Pengembang Inovatif JTI',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $student->nim,
            'status_tim' => 'menunggu_persetujuan',
        ]);
    }

    /**
     * TC_MHS_011: test_student_can_view_currently_joined_teams
     * Modul Tim merespons HTTP 200 dan merender UI "Tim yang Anda Ikuti Saat Ini".
     */
    public function test_student_can_view_currently_joined_teams(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/tim');

        $response->assertStatus(200);
        $response->assertSee('Tim yang Anda Ikuti Saat Ini');
    }

    /**
     * TC_MHS_012: test_student_can_view_leader_application_status
     * Modul Tim merespons HTTP 200 dan merender UI "Status Pengajuan Calon Ketua Tim / Pengajuan Pembentukan Tim Saya".
     */
    public function test_student_can_view_leader_application_status(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/tim');

        $response->assertStatus(200);
        $response->assertSee('Status Pengajuan Calon Ketua Tim');
        $response->assertSee('Pengajuan Pembentukan Tim Saya');
    }

    /**
     * TC_MHS_013: test_student_can_view_join_team_applications
     * Modul Tim merespons HTTP 200 dan merender UI riwayat "Pengajuan Gabung Tim Saya".
     */
    public function test_student_can_view_join_team_applications(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/tim');

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Gabung Tim Saya');
    }

    /**
     * TC_MHS_014: test_student_can_view_all_student_competition_teams
     * Modul Tim merespons HTTP 200 dan merender UI "Daftar Tim Kompetisi Mahasiswa".
     */
    public function test_student_can_view_all_student_competition_teams(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/tim');

        $response->assertStatus(200);
        $response->assertSee('Daftar Tim Kompetisi Mahasiswa');
    }

    // =========================================================================
    // TC_MHS_015 - TC_MHS_020: Modul Bimbingan Tim Lomba
    // =========================================================================

    /**
     * TC_MHS_015: test_student_can_view_joined_teams_in_guidance_module
     * Halaman Monitoring Bimbingan Tim merespons HTTP 200 dan menampilkan tab "Tim yang Anda Ikuti".
     */
    public function test_student_can_view_joined_teams_in_guidance_module(): void
    {
        // Daftarkan mahasiswa ke tim kedua agar selector/tab "Tim yang Anda Ikuti" aktif ($timList->count() > 1)
        $lomba2 = Lomba::terverifikasi()->skip(1)->firstOrFail();
        $timKedua = Tim::create([
            'nama_tim' => 'Tim Riset Sekunder Sastra',
            'id_lomba' => $lomba2->id_lomba,
            'nim' => '2341720055',
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create([
            'id_tim' => $timKedua->id_tim,
            'nim' => $this->sastra->nim,
            'status_gabung' => 'diterima',
            'peran' => 'Researcher',
        ]);

        $this->actingAsStudent($this->sastra);

        $response = $this->get('/bimbingan');

        $response->assertStatus(200);
        $response->assertSee('Tim yang Anda Ikuti');
    }

    /**
     * TC_MHS_016: test_student_can_view_team_and_competition_identity
     * Sistem merender blok "Identitas Tim & Kompetisi" yang berisi nama tim, detail lomba, dan susunan anggota.
     */
    public function test_student_can_view_team_and_competition_identity(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/bimbingan');

        $response->assertStatus(200);
        $response->assertSee('Identitas Tim');
    }

    /**
     * TC_MHS_017: test_team_leader_can_add_guidance_logbook
     * Formulir tambah catatan pada "Logbook Aktivitas Bimbingan" berhasil menyimpan data jika role pengisi adalah Ketua Tim.
     */
    public function test_team_leader_can_add_guidance_logbook(): void
    {
        $this->actingAsStudent($this->sastra);

        // Buat fixture tim dan pengajuan bimbingan aktif (kompetisi belum selesai) milik Ketua Tim
        $lomba = Lomba::where('status_verifikasi', 'terverifikasi')->firstOrFail();
        $dosen = Dosen::firstOrFail();

        $timAktif = Tim::create([
            'nama_tim' => 'Garuda Tech Active Logbook',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $this->sastra->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        AnggotaTim::create([
            'id_tim' => $timAktif->id_tim,
            'nim' => $this->sastra->nim,
            'status_gabung' => 'diterima',
            'peran' => 'Ketua Tim',
        ]);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $timAktif->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->subDays(2),
            'status' => 'disetujui',
            'catatan' => 'Bimbingan aktif untuk pengujian logbook.',
        ]);

        $response = $this->post('/bimbingan/logbook', [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->toDateString(),
            'materi' => 'Konsultasi arsitektur microservices dan skema data.',
            'tindak_lanjut' => 'Melakukan refactoring controller dan pembuatan unit testing.',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('logbook', [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'materi' => 'Konsultasi arsitektur microservices dan skema data.',
        ]);
    }

    /**
     * TC_MHS_018: test_team_member_cannot_add_guidance_logbook
     * Sistem menolak aksi atau menyembunyikan form tambah Logbook jika role mahasiswa hanya sebagai Anggota Tim biasa.
     */
    public function test_team_member_cannot_add_guidance_logbook(): void
    {
        // Nadya adalah anggota biasa (bukan Ketua Tim) pada Garuda Tech SIB
        $this->actingAsStudent($this->nadya);

        $pengajuan = PengajuanBimbingan::where('status', 'disetujui')->firstOrFail();

        $response = $this->post('/bimbingan/logbook', [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->toDateString(),
            'materi' => 'Percobaan pengisian logbook oleh anggota biasa.',
            'tindak_lanjut' => 'Tidak boleh tersimpan.',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('logbook', [
            'materi' => 'Percobaan pengisian logbook oleh anggota biasa.',
        ]);
    }

    /**
     * TC_MHS_019: test_student_can_view_stage_progress_monitoring
     * Sistem merender blok "Monitoring Progres Babak" yang menunjukkan tahapan (misal: Final) dan status persetujuan.
     */
    public function test_student_can_view_stage_progress_monitoring(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/bimbingan');

        $response->assertStatus(200);
        $response->assertSee('Monitoring Progres Babak');
    }

    /**
     * TC_MHS_020: test_student_can_view_assigned_supervisor_lecturer
     * Sistem merender blok "Dosen Pembimbing" yang menampilkan nama, NIDN dosen, bidang keahlian, dan arahan pembimbing.
     */
    public function test_student_can_view_assigned_supervisor_lecturer(): void
    {
        $this->actingAsStudent($this->sastra);

        $response = $this->get('/bimbingan');

        $response->assertStatus(200);
        $response->assertSee('Dosen Pembimbing');
        $response->assertSee('Ade Ismail');
    }
}
