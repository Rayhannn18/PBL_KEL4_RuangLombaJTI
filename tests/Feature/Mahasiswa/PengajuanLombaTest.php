<?php

namespace Tests\Feature\Mahasiswa;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PengajuanLombaTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsMahasiswa(string $nim = '244107069201', string $nama = 'Mahasiswa Pengaju'): User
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

        return $user;
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_lomba' => 'Hackathon Polinema Innovation 2026',
            'penyelenggara' => 'HMTI Polinema',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'biaya' => 0,
            'tenggat' => now()->addDays(25)->toDateString(),
            'tautan_daftar' => 'https://example.com/hackathon-2026',
            'deskripsi' => 'Kompetisi pengembangan solusi perangkat lunak inovatif.',
        ], $overrides);
    }

    /**
     * TC_MHS_LMB_001: Mahasiswa mengajukan info lomba baru dengan data valid berstatus menunggu.
     */
    public function test_mahasiswa_dapat_mengajukan_info_lomba_baru_berstatus_menunggu(): void
    {
        $this->actingAsMahasiswa();

        $response = $this->post(route('lomba.store'), $this->validPayload());

        $response->assertRedirect(route('lomba.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('lomba', [
            'nama_lomba' => 'Hackathon Polinema Innovation 2026',
            'penyelenggara' => 'HMTI Polinema',
            'status_verifikasi' => 'menunggu',
            'nim' => '244107069201',
        ]);

        $katalog = $this->get(route('lomba.index'));
        $katalog->assertOk();
        $katalog->assertSee('Hackathon Polinema Innovation 2026');
        $this->assertCount(0, Lomba::terverifikasi()->where('nama_lomba', 'Hackathon Polinema Innovation 2026')->get());
    }

    /**
     * TC_MHS_LMB_002: Pengajuan lomba dengan field alias dan format biaya Rupiah dinormalisasi dengan benar.
     */
    public function test_pengajuan_lomba_menerima_field_alias_dan_format_rupiah(): void
    {
        $this->actingAsMahasiswa('244107069202', 'Calon Ketua Alias');

        $lombaRef = Lomba::create([
            'nama_lomba' => 'Lomba Awal',
            'kategori' => 'Web Development',
            'tingkat' => 'Nasional',
            'penyelenggara' => 'JTI',
            'tenggat' => now()->addDays(10)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/awal',
            'status_verifikasi' => 'terverifikasi',
        ]);

        Tim::create([
            'nama_tim' => 'Tim Ketua Resmi',
            'id_lomba' => $lombaRef->id_lomba,
            'nim' => '244107069202',
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);

        $response = $this->post(route('lomba.store'), [
            'nama_lomba' => 'Lomba Alias Field 2026',
            'penyelenggara' => 'Komunitas Web',
            'kategori' => 'Web Development',
            'tingkat' => 'nasional',
            'tipe' => 'tim',
            'mode' => 'online',
            'biaya' => 'Rp 50.000',
            'tanggal' => now()->addDays(20)->toDateString(),
            'link_pendaftaran' => 'https://example.com/alias',
            'deskripsi_singkat' => 'Pengajuan melalui alias field.',
        ]);

        $response->assertRedirect(route('lomba.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lomba', [
            'nama_lomba' => 'Lomba Alias Field 2026',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'biaya' => 50000,
            'status_verifikasi' => 'menunggu',
        ]);
    }

    /**
     * TC_MHS_LMB_003: Tolak pengajuan lomba duplikat (nama dan penyelenggara sama secara case-insensitive).
     */
    public function test_pengajuan_lomba_gagal_jika_duplikat_nama_dan_penyelenggara(): void
    {
        $this->actingAsMahasiswa('244107069203', 'Mahasiswa Duplikat');

        Lomba::create([
            'nama_lomba' => 'Hackathon Polinema',
            'penyelenggara' => 'HMTI',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tenggat' => now()->addDays(15)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/dup',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $response = $this->from(route('lomba.index'))->post(route('lomba.store'), $this->validPayload([
            'nama_lomba' => 'hackathon polinema',
            'penyelenggara' => 'hmti',
        ]));

        $response->assertRedirect(route('lomba.index'));
        $response->assertSessionHasErrors('nama_lomba');
        $this->assertSame(1, Lomba::whereRaw('LOWER(nama_lomba) = ?', ['hackathon polinema'])->count());
    }

    /**
     * TC_MHS_LMB_004: Gagal mengajukan info lomba dengan URL tidak valid, kategori tidak valid, atau biaya negatif.
     */
    public function test_pengajuan_lomba_gagal_jika_input_atau_url_tidak_valid(): void
    {
        $this->actingAsMahasiswa('244107069204', 'Mahasiswa Invalid');

        $response = $this->from(route('lomba.index'))->post(route('lomba.store'), $this->validPayload([
            'tautan_daftar' => 'bukan-url-valid',
            'biaya' => -5000,
            'kategori' => 'Kategori Tidak Ada',
            'deskripsi' => '',
        ]));

        $response->assertRedirect(route('lomba.index'));
        $response->assertSessionHasErrors(['tautan_daftar', 'biaya', 'kategori', 'deskripsi']);
        $this->assertDatabaseMissing('lomba', ['nama_lomba' => 'Hackathon Polinema Innovation 2026']);
    }

    /**
     * TC_MHS_LMB_005: Guest, Dosen, dan Admin ditolak mengakses POST /lomba.
     */
    public function test_dosen_admin_dan_tamu_ditolak_saat_mengajukan_info_lomba(): void
    {
        // 1. Guest
        $this->post(route('lomba.store'), $this->validPayload())
            ->assertRedirect(route('login'));

        // 2. Dosen
        $dosen = Dosen::create([
            'nip' => '198501012010121205',
            'nama' => 'Dosen Uji Lomba',
            'email_kampus' => 'dosen.lomba@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => 'AI',
            'kuota_bimbingan' => 5,
        ]);
        $dosenUser = User::create([
            'name' => $dosen->nama,
            'email' => $dosen->email_kampus,
            'nim_nip' => $dosen->nip,
            'role' => UserRole::Dosen,
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($dosenUser);
        session(['auth_user' => ['id' => $dosen->nip, 'nama' => $dosen->nama, 'email' => $dosen->email_kampus, 'role' => 'dosen']]);

        $this->post(route('lomba.store'), $this->validPayload())->assertStatus(403);

        // 3. Admin
        $admin = Admin::create([
            'nama' => 'Admin Uji Lomba',
            'email' => 'admin.lomba@polinema.ac.id',
            'password' => Hash::make('password123'),
        ]);
        $adminUser = User::create([
            'name' => $admin->nama,
            'email' => $admin->email,
            'role' => UserRole::Admin,
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($adminUser);
        session(['auth_user' => ['id' => $admin->id_admin, 'nama' => $admin->nama, 'email' => $admin->email, 'role' => 'admin']]);

        $this->post(route('lomba.store'), $this->validPayload())->assertStatus(403);
    }

    /**
     * TC_MHS_LMB_006: Mahasiswa melihat status ditolak beserta alasan penolakan admin di tab Pengajuan Saya.
     */
    public function test_mahasiswa_melihat_alasan_penolakan_lomba_di_tab_pengajuan_saya(): void
    {
        $this->actingAsMahasiswa('244107069206', 'Mahasiswa Ditolak');

        Lomba::create([
            'nama_lomba' => 'Lomba Ditolak Admin',
            'penyelenggara' => 'Penyelenggara Fiktif',
            'kategori' => 'Web Development',
            'tingkat' => 'Nasional',
            'tenggat' => now()->addDays(15)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/ditolak',
            'status_verifikasi' => 'ditolak',
            'alasan_penolakan' => 'Tautan pendaftaran resmi tidak dapat diverifikasi keabsahannya.',
            'nim' => '244107069206',
        ]);

        $response = $this->get(route('lomba.index'));

        $response->assertOk();
        $response->assertSee('Lomba Ditolak Admin');
        $response->assertSee('Tautan pendaftaran resmi tidak dapat diverifikasi keabsahannya.');
    }

    /**
     * TC_MHS_LMB_007: Rate limiter throttle:5,1 membatasi pengiriman POST /lomba ke-6 dalam 1 menit.
     */
    public function test_pengajuan_lomba_dibatasi_rate_limit_5_kali_per_menit(): void
    {
        $this->actingAsMahasiswa('244107069207', 'Mahasiswa Throttle');
        RateLimiter::clear('throttle:'.sha1('244107069207'));

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->post(route('lomba.store'), $this->validPayload([
                'nama_lomba' => 'Lomba Throttle Ke-'.$i,
                'penyelenggara' => 'Panitia '.$i,
            ]));
            $res->assertStatus(302);
        }

        $resLimit = $this->post(route('lomba.store'), $this->validPayload([
            'nama_lomba' => 'Lomba Throttle Ke-6',
            'penyelenggara' => 'Panitia 6',
        ]));

        $resLimit->assertStatus(429);
    }
}
