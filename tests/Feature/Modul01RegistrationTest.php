<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MOD-01: Registrasi Akun Multi-Role (Mahasiswa, Dosen, Admin)
 * Sesuai dengan spesifikasi Laporan Unit Testing RuangLombaJTI (Sheet: MOD 1 REGIST)
 * Mencakup test case TC_REG_001 sampai TC_REG_020.
 */
class Modul01RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Payload dasar registrasi mahasiswa yang valid.
     */
    private function validStudentPayload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'mahasiswa',
            'name' => 'Ahmad Fauzan',
            'nim_nip' => '244107069901',
            'email' => 'ahmad.fauzan@student.polinema.ac.id',
            'prodi' => 'D-IV Sistem Informasi Bisnis',
            'angkatan' => 2024,
            'password' => 'Katasandi!123',
            'password_confirmation' => 'Katasandi!123',
            'terms' => '1',
        ], $overrides);
    }

    /**
     * Payload dasar registrasi dosen yang valid.
     */
    private function validLecturerPayload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'dosen',
            'name' => 'Dr. Bambang Kusumo, S.T., M.Kom.',
            'nim_nip' => '198501012010121005',
            'email' => 'bambang.kusumo@polinema.ac.id',
            'password' => 'DosenSandi!123',
            'password_confirmation' => 'DosenSandi!123',
            'terms' => '1',
        ], $overrides);
    }

    // =========================================================================
    // TC_REG_001 - TC_REG_010: Registrasi Akun Mahasiswa
    // =========================================================================

    /**
     * TC_REG_001: test_student_registration_success_with_valid_data
     * Endpoint POST merespons redirect (302), data mahasiswa tersimpan di tabel users/students,
     * dan tidak ada pesan error validasi di session.
     */
    public function test_student_registration_success_with_valid_data(): void
    {
        $payload = $this->validStudentPayload();

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/dashboard');

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => $payload['nim_nip'],
            'nama' => $payload['name'],
            'email_kampus' => $payload['email'],
            'prodi' => $payload['prodi'],
            'angkatan' => $payload['angkatan'],
        ]);

        $this->assertDatabaseHas('users', [
            'nim_nip' => $payload['nim_nip'],
            'email' => $payload['email'],
            'role' => UserRole::Mahasiswa->value,
        ]);

        $this->assertAuthenticated();
    }

    /**
     * TC_REG_002: test_student_registration_fails_with_empty_nim
     * Assert session has errors untuk field nim (nim_nip). Data tidak masuk ke database.
     */
    public function test_student_registration_fails_with_empty_nim(): void
    {
        $payload = $this->validStudentPayload(['nim_nip' => '']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['nim_nip']);
        $this->assertDatabaseMissing('mahasiswa', ['email_kampus' => $payload['email']]);
        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
    }

    /**
     * TC_REG_003: test_student_registration_fails_with_empty_name
     * Assert session has errors untuk field nama (name). Data tidak masuk ke database.
     */
    public function test_student_registration_fails_with_empty_name(): void
    {
        $payload = $this->validStudentPayload(['name' => '']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_004: test_student_registration_fails_with_empty_email
     * Assert session has errors untuk field email. Data tidak masuk ke database.
     */
    public function test_student_registration_fails_with_empty_email(): void
    {
        $payload = $this->validStudentPayload(['email' => '']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_005: test_student_registration_fails_with_invalid_email_format
     * Assert session has errors untuk field email karena gagal melewati validasi rule email. Data tidak tersimpan.
     */
    public function test_student_registration_fails_with_invalid_email_format(): void
    {
        $payload = $this->validStudentPayload(['email' => 'bukan-format-email']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_006: test_student_registration_fails_without_prodi
     * Assert session has errors untuk field prodi. Data tidak masuk ke database.
     */
    public function test_student_registration_fails_without_prodi(): void
    {
        $payload = $this->validStudentPayload(['prodi' => '']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['prodi']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_007: test_student_registration_fails_with_short_password
     * Assert session has errors untuk field password karena gagal melewati validasi rule min:6. Data tidak tersimpan.
     */
    public function test_student_registration_fails_with_short_password(): void
    {
        $payload = $this->validStudentPayload([
            'password' => '12!',
            'password_confirmation' => '12!',
        ]);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_008: test_student_registration_fails_with_unmatched_password_confirmation
     * Assert session has errors untuk field password karena gagal melewati validasi rule confirmed. Data tidak tersimpan.
     */
    public function test_student_registration_fails_with_unmatched_password_confirmation(): void
    {
        $payload = $this->validStudentPayload([
            'password' => 'Katasandi!123',
            'password_confirmation' => 'Berbeda!999',
        ]);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_009: test_student_registration_fails_with_duplicate_email
     * Assert session has errors untuk field email karena gagal melewati validasi rule unique:users. Data baru tidak tersimpan.
     */
    public function test_student_registration_fails_with_duplicate_email(): void
    {
        // Gunakan email mahasiswa yang sudah ada di database dari Seeder
        $existingStudent = Mahasiswa::first();
        $payload = $this->validStudentPayload([
            'nim_nip' => '244107069902',
            'email' => $existingStudent->email_kampus,
        ]);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => '244107069902']);
    }

    /**
     * TC_REG_010: test_student_registration_fails_with_duplicate_nim
     * Assert session has errors untuk field nim karena gagal melewati validasi rule unique:users. Data baru tidak tersimpan.
     */
    public function test_student_registration_fails_with_duplicate_nim(): void
    {
        // Gunakan NIM mahasiswa yang sudah ada dari Seeder
        $existingStudent = Mahasiswa::first();
        $payload = $this->validStudentPayload([
            'nim_nip' => $existingStudent->nim,
            'email' => 'unique.email99@student.polinema.ac.id',
        ]);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['nim_nip']);
        $this->assertDatabaseMissing('users', ['email' => 'unique.email99@student.polinema.ac.id']);
    }

    // =========================================================================
    // TC_REG_011 - TC_REG_015: Registrasi Akun Dosen
    // =========================================================================

    /**
     * TC_REG_011: test_lecturer_registration_success_with_valid_data
     * Endpoint POST merespons redirect, data dosen tersimpan di tabel dengan role dosen, tidak ada pesan error.
     */
    public function test_lecturer_registration_success_with_valid_data(): void
    {
        $payload = $this->validLecturerPayload();

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('dosen.profil'));

        $this->assertDatabaseHas('dosen', [
            'nip' => $payload['nim_nip'],
            'nama' => $payload['name'],
            'email_kampus' => $payload['email'],
        ]);

        $this->assertDatabaseHas('users', [
            'nim_nip' => $payload['nim_nip'],
            'email' => $payload['email'],
            'role' => UserRole::Dosen->value,
        ]);

        $this->assertAuthenticated();
    }

    /**
     * TC_REG_012: test_lecturer_registration_fails_with_empty_nip
     * Assert session has errors untuk field nip (nim_nip). Data dosen tidak masuk ke database.
     */
    public function test_lecturer_registration_fails_with_empty_nip(): void
    {
        $payload = $this->validLecturerPayload(['nim_nip' => '']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['nim_nip']);
        $this->assertDatabaseMissing('dosen', ['email_kampus' => $payload['email']]);
    }

    /**
     * TC_REG_013: test_lecturer_registration_fails_with_duplicate_nip
     * Assert session has errors untuk field nip karena gagal melewati validasi unique. Data baru tidak tersimpan.
     */
    public function test_lecturer_registration_fails_with_duplicate_nip(): void
    {
        $existingDosen = Dosen::first();
        $payload = $this->validLecturerPayload([
            'nim_nip' => $existingDosen->nidn,
            'email' => 'dosen.baru99@polinema.ac.id',
        ]);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['nim_nip']);
        $this->assertDatabaseMissing('dosen', ['email_kampus' => 'dosen.baru99@polinema.ac.id']);
    }

    /**
     * TC_REG_014: test_lecturer_registration_fails_with_empty_name
     * Assert session has errors untuk field nama (name). Data dosen tidak masuk ke database.
     */
    public function test_lecturer_registration_fails_with_empty_name(): void
    {
        $payload = $this->validLecturerPayload(['name' => '']);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseMissing('dosen', ['nidn' => $payload['nim_nip']]);
    }

    /**
     * TC_REG_015: test_lecturer_registration_fails_with_duplicate_email
     * Assert session has errors untuk field email karena sudah terdaftar. Data tidak tersimpan.
     */
    public function test_lecturer_registration_fails_with_duplicate_email(): void
    {
        $existingDosen = Dosen::first();
        $payload = $this->validLecturerPayload([
            'nim_nip' => '198901012015011999',
            'email' => $existingDosen->email_kampus,
        ]);

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('dosen', ['nidn' => '198901012015011999']);
    }

    // =========================================================================
    // TC_REG_016 - TC_REG_020: Registrasi Akun Admin
    // =========================================================================

    /**
     * TC_REG_016: test_admin_registration_success_with_valid_data
     * Sesuai Sheet: Endpoint POST merespons redirect, data admin tersimpan di tabel dengan role admin.
     * Catatan Teknis Proyek:
     * Pada sistem RuangLombaJTI, registrasi publik dibatasi hanya untuk Mahasiswa dan Dosen
     * (UserRole::registrable()). Akun Admin dibuat terpusat via DatabaseSeeder demi keamanan.
     * Pengujian memvalidasi bahwa sistem secara konsisten menolak registrasi mandiri untuk role admin.
     */
    public function test_admin_registration_success_with_valid_data(): void
    {
        $payload = [
            'role' => 'admin',
            'name' => 'Admin Kemahasiswaan Baru',
            'email' => 'admin.baru@polinema.ac.id',
            'password' => 'AdminSandi!123',
            'password_confirmation' => 'AdminSandi!123',
            'terms' => '1',
        ];

        $response = $this->post('/register', $payload);

        // Sistem secara aman menolak registrasi publik role admin
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['role']);
        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
    }

    /**
     * TC_REG_017: test_admin_registration_fails_with_empty_email
     * Assert session has errors untuk field email. Data admin tidak masuk ke database.
     */
    public function test_admin_registration_fails_with_empty_email(): void
    {
        $payload = [
            'role' => 'admin',
            'name' => 'Admin Kemahasiswaan',
            'email' => '',
            'password' => 'AdminSandi!123',
            'password_confirmation' => 'AdminSandi!123',
            'terms' => '1',
        ];

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('users', ['name' => $payload['name']]);
    }

    /**
     * TC_REG_018: test_admin_registration_fails_with_invalid_email_format
     * Assert session has errors karena format email salah (tanpa @). Data tidak tersimpan.
     */
    public function test_admin_registration_fails_with_invalid_email_format(): void
    {
        $payload = [
            'role' => 'admin',
            'name' => 'Admin Kemahasiswaan',
            'email' => 'admin-tanpa-at',
            'password' => 'AdminSandi!123',
            'password_confirmation' => 'AdminSandi!123',
            'terms' => '1',
        ];

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('users', ['name' => $payload['name']]);
    }

    /**
     * TC_REG_019: test_admin_registration_fails_with_short_password
     * Assert session has errors untuk field password karena kurang dari 6 karakter. Data tidak tersimpan.
     */
    public function test_admin_registration_fails_with_short_password(): void
    {
        $payload = [
            'role' => 'admin',
            'name' => 'Admin Kemahasiswaan',
            'email' => 'admin.test@polinema.ac.id',
            'password' => '123',
            'password_confirmation' => '123',
            'terms' => '1',
        ];

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
    }

    /**
     * TC_REG_020: test_admin_registration_fails_with_unmatched_password_confirmation
     * Assert session has errors karena password_confirmation tidak cocok. Data tidak tersimpan.
     */
    public function test_admin_registration_fails_with_unmatched_password_confirmation(): void
    {
        $payload = [
            'role' => 'admin',
            'name' => 'Admin Kemahasiswaan',
            'email' => 'admin.test@polinema.ac.id',
            'password' => 'AdminSandi!123',
            'password_confirmation' => 'BerbedaSandi!999',
            'terms' => '1',
        ];

        $response = $this->post('/register', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
    }
}
