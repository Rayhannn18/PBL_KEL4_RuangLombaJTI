<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MOD-02: Login Akun Multi-Role (Mahasiswa, Dosen, Admin)
 * Sesuai dengan spesifikasi Laporan Unit Testing RuangLombaJTI (Sheet: MOD 2 LOGIN)
 * Mencakup test case TC_LOG_001 sampai TC_LOG_010.
 */
class Modul02LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * TC_LOG_001: test_user_can_login_with_valid_credentials
     * Endpoint POST /login berhasil (302 Redirect), session pengguna terautentikasi (assertAuthenticated),
     * dan diarahkan ke dashboard yang sesuai.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'sastra.maheva@student.polinema.ac.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertTrue(session()->has('auth_user'));
        $this->assertSame('mahasiswa', session('auth_user')['role']);
    }

    /**
     * TC_LOG_002: test_login_fails_with_unregistered_email
     * Assert session has errors untuk field email/login (pesan kredensial tidak cocok).
     * Pengguna tetap sebagai guest (assertGuest).
     */
    public function test_login_fails_with_unregistered_email(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'email.tidak.terdaftar@student.polinema.ac.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    /**
     * TC_LOG_003: test_login_fails_with_incorrect_password
     * Assert session has errors untuk kredensial. Sistem menolak akses masuk dan pengguna tetap sebagai guest.
     */
    public function test_login_fails_with_incorrect_password(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'sastra.maheva@student.polinema.ac.id',
            'password' => 'KataSandiSalahTotal!999',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['password', 'login']);
        $this->assertGuest();
    }

    /**
     * TC_LOG_004: test_login_fails_with_empty_email
     * Assert session has errors untuk field email/login karena gagal melewati validasi rule required.
     */
    public function test_login_fails_with_empty_email(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => '',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['login']);
        $this->assertGuest();
    }

    /**
     * TC_LOG_005: test_login_fails_with_empty_password
     * Assert session has errors untuk field password karena gagal melewati validasi rule required.
     */
    public function test_login_fails_with_empty_password(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'sastra.maheva@student.polinema.ac.id',
            'password' => '',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    /**
     * TC_LOG_006: test_login_fails_with_invalid_email_format
     * Assert session has errors untuk field email karena gagal validasi format email (tidak menggunakan @).
     * Pada sistem RuangLombaJTI, Admin wajib login menggunakan email resmi (bukan NIM/NIP).
     */
    public function test_login_fails_with_invalid_email_format(): void
    {
        $response = $this->post('/login', [
            'role' => 'admin',
            'login' => 'admin_tanpa_karakter_at',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['login']);
        $this->assertGuest();
    }

    /**
     * TC_LOG_007: test_admin_is_redirected_to_admin_dashboard
     * Setelah login berhasil, pengguna dengan role admin diarahkan (assertRedirect) ke rute /admin (Panel Admin).
     */
    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'role' => 'admin',
            'login' => 'admin.jti@polinema.ac.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticated();
        $this->assertSame('admin', session('auth_user')['role']);
    }

    /**
     * TC_LOG_008: test_student_is_redirected_to_student_dashboard
     * Setelah login berhasil, mahasiswa diarahkan (assertRedirect) ke rute dashboard utama peserta.
     */
    public function test_student_is_redirected_to_student_dashboard(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'sastra.maheva@student.polinema.ac.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('mahasiswa', session('auth_user')['role']);
    }

    /**
     * TC_LOG_009: test_lecturer_is_redirected_to_lecturer_dashboard
     * Setelah login berhasil, dosen diarahkan (assertRedirect) ke rute dashboard sistem.
     */
    public function test_lecturer_is_redirected_to_lecturer_dashboard(): void
    {
        $response = $this->post('/login', [
            'role' => 'dosen',
            'login' => 'ade.ismail@polinema.ac.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('dosen', session('auth_user')['role']);
    }

    /**
     * TC_LOG_010: test_authenticated_user_can_logout
     * Endpoint POST /logout menghapus sesi autentikasi, mengubah status menjadi guest, dan redirect ke halaman utama/login.
     */
    public function test_authenticated_user_can_logout(): void
    {
        // Login terlebih dahulu sebagai mahasiswa
        $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'sastra.maheva@student.polinema.ac.id',
            'password' => 'password123',
        ]);
        $this->assertAuthenticated();

        // Lakukan logout
        $response = $this->post('/logout');

        $response->assertStatus(302);
        $response->assertRedirect(route('dashboard.analitik'));
        $this->assertGuest();
        $this->assertFalse(session()->has('auth_user'));
    }
}
