<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Test Login Page loads
     */
    public function test_login_page_loads_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Portal Masuk Sistem');
        $response->assertSee('Mahasiswa');
        $response->assertSee('Dosen');
        $response->assertSee('Admin');
    }

    /**
     * Test Register Page loads
     */
    public function test_register_page_loads_successfully(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Pendaftaran Akun');
        $response->assertSee('Mahasiswa');
        $response->assertSee('D-IV Sistem Informasi Bisnis');
    }

    /**
     * Test Mahasiswa login with valid credentials
     */
    public function test_mahasiswa_can_login_with_valid_credentials(): void
    {
        $mahasiswa = Mahasiswa::first();

        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => $mahasiswa->nim,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(session()->has('auth_user'));
        $this->assertEquals($mahasiswa->nama, session('auth_user')['nama']);
    }

    /**
     * Test login fails with invalid credentials
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'wrongnim',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse(session()->has('auth_user'));
    }

    /**
     * Test Mahasiswa registration
     */
    public function test_mahasiswa_can_register(): void
    {
        $payload = [
            'role' => 'mahasiswa',
            'nim_nip' => '244107069999',
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@student.polinema.ac.id',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
            'password' => 'Pass@123',
            'password_confirmation' => 'Pass@123',
            'terms' => '1',
        ];

        $response = $this->post('/register', $payload);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '244107069999',
            'nama' => 'Budi Santoso',
        ]);
        $this->assertDatabaseHas('users', [
            'nim_nip' => '244107069999',
            'email' => 'budi.santoso@student.polinema.ac.id',
            'role' => 'mahasiswa',
        ]);
        $this->assertTrue(session()->has('auth_user'));
    }

    /**
     * Test Dosen login with email and password
     */
    public function test_dosen_can_login_with_email_and_password(): void
    {
        $dosen = Dosen::first();

        $response = $this->post('/login', [
            'role' => 'dosen',
            'login' => $dosen->email_kampus,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(session()->has('auth_user'));
        $this->assertEquals('dosen', session('auth_user')['role']);
    }

    /**
     * Test login rejects mismatched role tab and redirects admin when matching role tab is selected
     */
    public function test_wrong_role_tab_is_rejected_and_admin_tab_redirects_to_admin(): void
    {
        $mismatchResponse = $this->from('/login')->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'admin.jti@polinema.ac.id',
            'password' => 'password123',
        ]);

        $mismatchResponse->assertRedirect('/login');
        $mismatchResponse->assertSessionHasErrors('login');
        $mismatchResponse->assertSessionHas('error', 'Akun terdaftar sebagai peran Admin. Silakan pilih tab peran Admin.');
        $this->assertFalse(session()->has('auth_user'));

        $adminResponse = $this->post('/login', [
            'role' => 'admin',
            'login' => 'admin.jti@polinema.ac.id',
            'password' => 'password123',
        ]);

        $adminResponse->assertRedirect(route('admin.index'));
        $this->assertTrue(session()->has('auth_user'));
        $this->assertEquals('admin', session('auth_user')['role']);
    }

    /**
     * Test logout functionality
     */
    public function test_user_can_logout(): void
    {
        $mahasiswa = Mahasiswa::first();
        $this->post('/login', [
            'role' => 'mahasiswa',
            'identifier' => $mahasiswa->nim,
            'password' => 'password123',
        ]);
        $this->assertTrue(session()->has('auth_user'));

        $response = $this->post('/logout');

        $response->assertRedirect(route('dashboard.analitik'));
        $this->assertFalse(session()->has('auth_user'));
    }
}
