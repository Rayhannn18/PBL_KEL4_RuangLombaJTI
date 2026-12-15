<?php

namespace Tests\Feature\Integration;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\AnggotaTim;
use App\Models\Dosen;
use App\Models\Logbook;
use App\Models\Lomba;
use App\Models\Mahasiswa;
use App\Models\PengajuanBimbingan;
use App\Models\ProgresBabak;
use App\Models\RabPengajuan;
use App\Models\SbmTarif;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiklusLanjutanIntegrasiTest extends TestCase
{
    use RefreshDatabase;

    private function createMahasiswa(string $nim, string $nama, string $prodi = 'D-IV Teknik Informatika', int $angkatan = 2024): Mahasiswa
    {
        return Mahasiswa::create([
            'nim' => $nim,
            'nama' => $nama,
            'email_kampus' => $nim.'@student.polinema.ac.id',
            'password' => Hash::make('password123'),
            'prodi' => $prodi,
            'angkatan' => $angkatan,
        ]);
    }

    private function createDosen(string $nip, string $nama, string $bidang = 'Software Development', int $kuota = 5): Dosen
    {
        return Dosen::create([
            'nip' => $nip,
            'nama' => $nama,
            'email_kampus' => strtolower(str_replace(' ', '.', $nip)).'@polinema.ac.id',
            'password' => Hash::make('password123'),
            'bidang_keahlian' => $bidang,
            'kuota_bimbingan' => $kuota,
        ]);
    }

    private function createAdmin(string $email = 'admin.lanjutan@polinema.ac.id'): Admin
    {
        return Admin::create([
            'nama' => 'Admin Lanjutan E2E',
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
    }

    private function createVerifiedLomba(string $nama = 'Lomba Integrasi Lanjutan', string $kategori = 'Software Development'): Lomba
    {
        return Lomba::create([
            'nama_lomba' => $nama,
            'kategori' => $kategori,
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Hybrid',
            'penyelenggara' => 'JTI Polinema',
            'tenggat' => now()->addDays(30)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/lomba-lanjutan',
            'deskripsi' => 'Kompetisi integrasi lanjutan untuk pengujian sistem.',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    private function loginMahasiswa(Mahasiswa $mhs): void
    {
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
    }

    private function loginDosen(Dosen $dosen): void
    {
        $user = User::firstOrCreate(
            ['email' => $dosen->email_kampus],
            [
                'name' => $dosen->nama,
                'nim_nip' => $dosen->nip,
                'role' => UserRole::Dosen,
                'password' => Hash::make('password123'),
            ]
        );
        $this->actingAs($user);
        session([
            'auth_user' => [
                'id' => $dosen->nip,
                'nama' => $dosen->nama,
                'email' => $dosen->email_kampus,
                'role' => 'dosen',
                'extra' => $dosen->bidang_keahlian,
            ],
        ]);
    }

    private function loginAdmin(Admin $admin): void
    {
        $user = User::firstOrCreate(
            ['email' => $admin->email],
            [
                'name' => $admin->nama,
                'role' => UserRole::Admin,
                'password' => Hash::make('password123'),
            ]
        );
        $this->actingAs($user);
        session([
            'auth_user' => [
                'id' => (string) $admin->id_admin,
                'nama' => $admin->nama,
                'email' => $admin->email,
                'role' => 'admin',
                'extra' => 'Kemahasiswaan JTI',
            ],
        ]);
    }

    private function logoutActor(): void
    {
        $this->post(route('logout'))->assertRedirect(route('dashboard.analitik'));
    }

    /**
     * TC_INT_007: Prasyarat lintas modul bimbingan (tim menunggu ditolak -> disetujui admin -> ajukan ulang -> disetujui dosen).
     */
    public function test_e2e_prasyarat_bimbingan_tim_menunggu_ditolak_lalu_berhasil_setelah_disetujui_admin(): void
    {
        Storage::fake('public');

        $ketua = $this->createMahasiswa('244107069801', 'Ketua Prasyarat');
        $admin = $this->createAdmin('admin.prasyarat@polinema.ac.id');
        $dosen = $this->createDosen('198501012010121801', 'Dosen Prasyarat, M.T.');
        $lomba = $this->createVerifiedLomba('Lomba Prasyarat Bimbingan');

        // Tahap 1: Ketua membuat tim (status awal menunggu_persetujuan)
        $this->loginMahasiswa($ketua);
        $this->post(route('tim.store'), [
            'nama_tim' => 'Tim Prasyarat E2E',
            'id_lomba' => $lomba->id_lomba,
            'kuota_anggota' => 3,
            'catatan' => 'Butuh 2 anggota tambahan.',
            'cv' => UploadedFile::fake()->create('cv_ketua_007.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('tim.index'));

        $tim = Tim::where('nama_tim', 'Tim Prasyarat E2E')->firstOrFail();
        $this->assertDatabaseHas('tim', [
            'id_tim' => $tim->id_tim,
            'status_tim' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseHas('anggota_tim', [
            'id_tim' => $tim->id_tim,
            'nim' => $ketua->nim,
            'status_gabung' => 'menunggu',
        ]);

        // Tahap 2: Ketua mencoba mengajukan dosen saat tim belum disetujui Admin -> harus ditolak
        $this->from(route('bimbingan.index'))->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'catatan' => 'Mencoba ajukan sebelum disetujui admin.',
        ])->assertRedirect(route('bimbingan.index'))->assertSessionHas('error');

        $this->assertDatabaseMissing('pengajuan_bimbingan', [
            'id_tim' => $tim->id_tim,
        ]);

        // Tahap 3: Admin menyetujui tim & ketua tim
        $this->loginAdmin($admin);
        $this->post(route('admin.tim.verifikasi', $tim->id_tim), [
            'status' => 'disetujui',
        ])->assertRedirect(route('admin.index', ['tab' => 'tim']))->assertSessionHas('success');

        $this->assertDatabaseHas('tim', [
            'id_tim' => $tim->id_tim,
            'status_tim' => 'disetujui',
            'id_admin' => $admin->id_admin,
        ]);
        $this->assertDatabaseHas('anggota_tim', [
            'id_tim' => $tim->id_tim,
            'nim' => $ketua->nim,
            'status_gabung' => 'diterima',
        ]);

        // Tahap 4: Ketua mengajukan ulang bimbingan setelah tim disetujui -> berhasil (status menunggu)
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.ajukan'), [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'catatan' => 'Mohon kesediaan membimbing tim kami.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'status' => 'menunggu',
        ]);
        $pengajuan = PengajuanBimbingan::where('id_tim', $tim->id_tim)->firstOrFail();

        // Tahap 5: Dosen menyetujui pengajuan bimbingan
        $this->loginDosen($dosen);
        $this->post(route('bimbingan.pengajuan.respon', $pengajuan->id_pengajuan), [
            'status' => 'disetujui',
            'catatan' => 'Siap membimbing tim.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'status' => 'disetujui',
        ]);
    }

    /**
     * TC_INT_008: Lomba ditolak Admin -> tidak tampil di katalog, alasan tampil di Pengajuan Saya, dan terkunci dari edit Admin.
     */
    public function test_e2e_lomba_ditolak_admin_tersembunyi_di_katalog_tampil_alasan_dan_terkunci_dari_edit(): void
    {
        $mhs = $this->createMahasiswa('244107069802', 'Pengaju Lomba Ditolak');
        $admin = $this->createAdmin('admin.tolak.lomba@polinema.ac.id');
        $namaLomba = 'Lomba Kredibilitas Diragukan 2026';
        $alasan = 'Tautan pendaftaran tidak mengarah ke domain penyelenggara resmi.';

        // Tahap 1: Mahasiswa mengajukan info lomba
        $this->loginMahasiswa($mhs);
        $this->post(route('lomba.store'), [
            'nama_lomba' => $namaLomba,
            'penyelenggara' => 'Komunitas Tanpa Domain',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'biaya' => 25000,
            'tenggat' => now()->addDays(15)->toDateString(),
            'tautan_daftar' => 'https://example.com/meragukan',
            'deskripsi' => 'Deskripsi lomba uji penolakan admin.',
        ])->assertRedirect(route('lomba.index'));

        $lomba = Lomba::where('nama_lomba', $namaLomba)->firstOrFail();
        $this->assertDatabaseHas('lomba', [
            'id_lomba' => $lomba->id_lomba,
            'status_verifikasi' => 'menunggu',
            'nim' => $mhs->nim,
        ]);

        // Tahap 2: Admin menolak lomba dengan alasan >= 10 karakter
        $this->loginAdmin($admin);
        $this->post(route('admin.lomba.verifikasi', $lomba->id_lomba), [
            'status' => 'ditolak',
            'alasan_penolakan' => $alasan,
        ])->assertRedirect(route('admin.index', ['tab' => 'lomba']))->assertSessionHas('success');

        $this->assertDatabaseHas('lomba', [
            'id_lomba' => $lomba->id_lomba,
            'status_verifikasi' => 'ditolak',
            'alasan_penolakan' => $alasan,
            'id_admin' => $admin->id_admin,
        ]);

        // Tahap 3: Publik tidak melihat lomba di katalog & mendapat 404 pada detail
        $this->logoutActor();
        $this->assertGuest();
        $this->get(route('lomba.index'))
            ->assertOk()
            ->assertSessionMissing('success')
            ->assertDontSee('berhasil ditolak.')
            ->assertDontSee($namaLomba);
        $this->get(route('lomba.show', $lomba->id_lomba))->assertNotFound();

        // Tahap 4: Mahasiswa pengaju melihat status Ditolak dan alasan penolakan di panel Pengajuan Saya
        $this->loginMahasiswa($mhs);
        $this->get(route('lomba.index'))
            ->assertOk()
            ->assertSee($namaLomba)
            ->assertSee('Alasan Penolakan:')
            ->assertSee($alasan);

        // Tahap 5: Admin tidak dapat mengedit lomba yang sudah berstatus ditolak
        $this->loginAdmin($admin);
        $this->put(route('admin.lomba.update', $lomba->id_lomba), [
            'nama_lomba' => 'Nama Lomba Diubah Setelah Ditolak',
            'kategori' => 'Software Development',
            'tingkat' => 'Nasional',
            'tipe_peserta' => 'Kelompok',
            'mode_pelaksanaan' => 'Online',
            'penyelenggara' => 'Penyelenggara Baru',
            'tenggat' => now()->addDays(20)->toDateString(),
            'biaya' => 0,
            'tautan_daftar' => 'https://example.com/baru',
            'status_verifikasi' => 'terverifikasi',
            'deskripsi' => 'Mencoba ubah lomba yang sudah ditolak.',
            'persyaratan' => 'Mahasiswa aktif.',
            'benefit' => 'Sertifikat.',
        ])->assertRedirect(route('admin.index', ['tab' => 'lomba']))->assertSessionHas('error');

        $this->assertDatabaseHas('lomba', [
            'id_lomba' => $lomba->id_lomba,
            'nama_lomba' => $namaLomba,
            'status_verifikasi' => 'ditolak',
        ]);
    }

    /**
     * TC_INT_009: Sinkronisasi kuota dosen penuh -> tim B ditolak -> dosen naikkan kuota via PUT /profil -> tim B berhasil mengajukan.
     */
    public function test_e2e_sinkronisasi_kuota_dosen_penuh_menolak_tim_lalu_berhasil_setelah_kuota_dinaikkan(): void
    {
        $ketuaA = $this->createMahasiswa('244107069803', 'Ketua Kuota A');
        $ketuaB = $this->createMahasiswa('244107069804', 'Ketua Kuota B');
        $dosen = $this->createDosen('198501012010121802', 'Dosen Kuota Terbatas', 'Software Development', 1);
        $lomba = $this->createVerifiedLomba('Lomba Kuota Dosen');

        $timA = Tim::create([
            'nama_tim' => 'Tim Kuota A',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketuaA->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $timA->id_tim, 'nim' => $ketuaA->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        $timB = Tim::create([
            'nama_tim' => 'Tim Kuota B',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketuaB->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $timB->id_tim, 'nim' => $ketuaB->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        $this->assertSame(1, $dosen->fresh()->sisa_kuota);

        // Tahap 1: Tim A mengajukan bimbingan dan disetujui Dosen (kuota 1/1 -> sisa_kuota = 0)
        $this->loginMahasiswa($ketuaA);
        $this->post(route('bimbingan.ajukan'), [
            'id_tim' => $timA->id_tim,
            'nip' => $dosen->nip,
            'catatan' => 'Pengajuan tim A.',
        ])->assertSessionHas('success');

        $pengajuanA = PengajuanBimbingan::where('id_tim', $timA->id_tim)->firstOrFail();

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.pengajuan.respon', $pengajuanA->id_pengajuan), [
            'status' => 'disetujui',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_pengajuan' => $pengajuanA->id_pengajuan,
            'status' => 'disetujui',
        ]);
        $this->assertSame(0, $dosen->fresh()->sisa_kuota);

        // Tahap 2: Tim B ditolak saat mengajukan karena sisa_kuota dosen = 0
        $this->loginMahasiswa($ketuaB);
        $this->from(route('bimbingan.index', ['tim_id' => $timB->id_tim]))
            ->post(route('bimbingan.ajukan'), [
                'id_tim' => $timB->id_tim,
                'nip' => $dosen->nip,
                'catatan' => 'Pengajuan tim B saat penuh.',
            ])->assertSessionHas('error');

        $this->assertDatabaseMissing('pengajuan_bimbingan', [
            'id_tim' => $timB->id_tim,
        ]);

        // Tahap 3: Dosen menaikkan kuota_bimbingan dari 1 menjadi 2 via PUT /profil
        $this->loginDosen($dosen);
        $this->put(route('profil.update'), [
            'bidang_keahlian' => $dosen->bidang_keahlian,
            'kuota_bimbingan' => 2,
        ])->assertRedirect(route('profil.show'))->assertSessionHas('success');

        $this->assertDatabaseHas('dosen', [
            'nip' => $dosen->nip,
            'kuota_bimbingan' => 2,
        ]);
        $this->assertSame(1, $dosen->fresh()->sisa_kuota);

        // Tahap 4: Tim B berhasil mengajukan dan disetujui Dosen -> sisa_kuota kembali 0
        $this->loginMahasiswa($ketuaB);
        $this->post(route('bimbingan.ajukan'), [
            'id_tim' => $timB->id_tim,
            'nip' => $dosen->nip,
            'catatan' => 'Pengajuan tim B setelah kuota ditambah.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_tim' => $timB->id_tim,
            'nip' => $dosen->nip,
            'status' => 'menunggu',
        ]);
        $pengajuanB = PengajuanBimbingan::where('id_tim', $timB->id_tim)->firstOrFail();

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.pengajuan.respon', $pengajuanB->id_pengajuan), [
            'status' => 'disetujui',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_bimbingan', [
            'id_pengajuan' => $pengajuanB->id_pengajuan,
            'status' => 'disetujui',
        ]);
        $this->assertSame(0, $dosen->fresh()->sisa_kuota);
    }

    /**
     * TC_INT_010: Rekomendasi Gemini (Http::fake sukses -> cache; 500 -> fallback heuristic_rule; update profil -> cache terhapus).
     */
    public function test_e2e_rekomendasi_gemini_sukses_cache_fallback_error_dan_invalidasi_saat_update_profil(): void
    {
        Cache::flush();
        config([
            'services.gemini.api_key' => 'fake-gemini-key-for-integration-test',
            'services.gemini.model' => 'gemini-flash-lite-latest',
        ]);

        $ketua = $this->createMahasiswa('244107069805', 'Ketua Gemini');
        $dosen1 = $this->createDosen('198501012010121803', 'Dosen AI Gemini', 'Software Development & AI', 5);
        $dosen2 = $this->createDosen('198501012010121804', 'Dosen Pendamping Lain', 'Networking', 5);
        $lomba = $this->createVerifiedLomba('Lomba AI Recommendation', 'Software Development');

        $tim = Tim::create([
            'nama_tim' => 'Tim Gemini E2E',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        $geminiSuccessPayload = [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    [
                                        'nip' => $dosen1->nip,
                                        'skor' => 97,
                                        'alasan' => 'Rekomendasi Gemini AI: keahlian sangat selaras dengan lomba.',
                                    ],
                                    [
                                        'nip' => $dosen2->nip,
                                        'skor' => 72,
                                        'alasan' => 'Dapat mendukung aspek infrastruktur.',
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ];

        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push($geminiSuccessPayload, 200)
            ->push(['error' => 'Internal Server Error'], 500)
            ->push($geminiSuccessPayload, 200);

        $cacheKey = "ai_dosen_rec_v1_{$lomba->id_lomba}";

        // Tahap 1: Respons Gemini 200 OK -> source = gemini_ai dan cache terbentuk
        $this->loginMahasiswa($ketua);
        $this->get(route('bimbingan.index'))
            ->assertOk()
            ->assertSee('Rekomendasi Gemini AI: keahlian sangat selaras dengan lomba.');

        $this->assertTrue(Cache::has($cacheKey));
        $cachedGemini = Cache::get($cacheKey);
        $this->assertSame('gemini_ai', $cachedGemini['source'] ?? null);
        $this->assertSame(97, $cachedGemini['map'][$dosen1->nip]['skor'] ?? null);

        // Tahap 2: Cache dihapus & Gemini 500 -> fallback ke heuristic_rule tanpa exception
        Cache::forget($cacheKey);
        $this->get(route('bimbingan.index'))->assertOk();

        $this->assertTrue(Cache::has($cacheKey));
        $cachedFallback = Cache::get($cacheKey);
        $this->assertSame('heuristic_rule', $cachedFallback['source'] ?? null);
        $this->assertArrayHasKey($dosen1->nip, $cachedFallback['map'] ?? []);

        // Tahap 3: Bangun kembali cache dari Gemini, lalu Dosen update bidang_keahlian -> cache terhapus
        Cache::forget($cacheKey);
        $this->get(route('bimbingan.index'))->assertOk();
        $this->assertTrue(Cache::has($cacheKey));
        $this->assertSame('gemini_ai', Cache::get($cacheKey)['source'] ?? null);

        $this->loginDosen($dosen1);
        $this->put(route('profil.update'), [
            'bidang_keahlian' => 'Cloud Architecture & Distributed Systems',
            'kuota_bimbingan' => 6,
        ])->assertRedirect(route('profil.show'))->assertSessionHas('success');

        $this->assertDatabaseHas('dosen', [
            'nip' => $dosen1->nip,
            'bidang_keahlian' => 'Cloud Architecture & Distributed Systems',
            'kuota_bimbingan' => 6,
        ]);
        $this->assertFalse(Cache::has($cacheKey));
        Http::assertSentCount(3);
    }

    /**
     * TC_INT_011: Kuota tim penuh menolak pelamar -> anggota ditolak/keluar sehingga longgar -> pelamar melamar ulang dengan CV baru -> CV lama terhapus -> diterima.
     */
    public function test_e2e_batas_kuota_tim_pelonggaran_anggota_dan_lamaran_ulang_hapus_cv_lama(): void
    {
        Storage::fake('public');

        $ketua = $this->createMahasiswa('244107069806', 'Ketua Kuota Tim');
        $pelamar1 = $this->createMahasiswa('244107069807', 'Pelamar Pertama');
        $pelamar2 = $this->createMahasiswa('244107069808', 'Pelamar Kedua');
        $lomba = $this->createVerifiedLomba('Lomba Kuota & Reapply');

        $tim = Tim::create([
            'nama_tim' => 'Tim Kuota 2 Orang',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 2,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);

        // Tahap 1: Pelamar 1 dan Pelamar 2 melamar saat sisa kuota = 1
        $this->loginMahasiswa($pelamar1);
        $this->post(route('tim.gabung', $tim->id_tim), [
            'posisi_dilamar' => 'Backend Engineer',
            'pesan' => 'Siap bergabung.',
            'cv' => UploadedFile::fake()->create('cv_pelamar1.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('tim.lowongan'));

        $this->loginMahasiswa($pelamar2);
        $this->post(route('tim.gabung', $tim->id_tim), [
            'posisi_dilamar' => 'UI/UX Designer',
            'pesan' => 'Siap desain UI.',
            'cv' => UploadedFile::fake()->create('cv_pelamar2_lama.pdf', 90, 'application/pdf'),
        ])->assertRedirect(route('tim.lowongan'));

        $req1 = AnggotaTim::where('id_tim', $tim->id_tim)->where('nim', $pelamar1->nim)->firstOrFail();
        $req2 = AnggotaTim::where('id_tim', $tim->id_tim)->where('nim', $pelamar2->nim)->firstOrFail();
        $cvLamaPelamar2 = $req2->file_cv;
        Storage::disk('public')->assertExists($cvLamaPelamar2);

        // Tahap 2: Ketua menerima Pelamar 1 -> kuota penuh (2/2, sisa_kuota_anggota = 0)
        $this->loginMahasiswa($ketua);
        $this->post(route('tim.anggota.respon', $req1->id_anggota), [
            'status' => 'diterima',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('anggota_tim', [
            'id_anggota' => $req1->id_anggota,
            'status_gabung' => 'diterima',
        ]);
        $this->assertSame(0, $tim->fresh()->sisa_kuota_anggota);

        // Tahap 3: Ketua gagal menerima Pelamar 2 karena kuota penuh
        $this->from(route('tim.index'))->post(route('tim.anggota.respon', $req2->id_anggota), [
            'status' => 'diterima',
        ])->assertRedirect(route('tim.index'))->assertSessionHas('error');

        $this->assertDatabaseHas('anggota_tim', [
            'id_anggota' => $req2->id_anggota,
            'status_gabung' => 'menunggu',
        ]);

        // Tahap 4: Ketua menolak Pelamar 2 lalu mengeluarkan/menolak Pelamar 1 sehingga kuota longgar kembali (sisa = 1)
        $this->post(route('tim.anggota.respon', $req2->id_anggota), [
            'status' => 'ditolak',
        ])->assertSessionHas('success');

        $this->post(route('tim.anggota.respon', $req1->id_anggota), [
            'status' => 'ditolak',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('anggota_tim', [
            'id_anggota' => $req1->id_anggota,
            'status_gabung' => 'ditolak',
        ]);
        $this->assertDatabaseHas('anggota_tim', [
            'id_anggota' => $req2->id_anggota,
            'status_gabung' => 'ditolak',
        ]);
        $this->assertSame(1, $tim->fresh()->sisa_kuota_anggota);

        // Tahap 5: Pelamar 2 melamar ulang dengan CV baru -> CV lama terhapus di Storage::fake('public')
        $this->loginMahasiswa($pelamar2);
        $this->post(route('tim.gabung', $tim->id_tim), [
            'posisi_dilamar' => 'Product Designer',
            'pesan' => 'Lamaran ulang dengan CV terbaru.',
            'cv' => UploadedFile::fake()->create('cv_pelamar2_baru.pdf', 110, 'application/pdf'),
        ])->assertRedirect(route('tim.lowongan'))->assertSessionHas('success');

        $req2->refresh();
        $this->assertSame('menunggu', $req2->status_gabung);
        $this->assertSame('Product Designer', $req2->peran);
        $this->assertNotSame($cvLamaPelamar2, $req2->file_cv);
        Storage::disk('public')->assertMissing($cvLamaPelamar2);
        Storage::disk('public')->assertExists($req2->file_cv);

        // Tahap 6: Ketua menerima Pelamar 2 -> resmi bergabung & kuota kembali penuh
        $this->loginMahasiswa($ketua);
        $this->post(route('tim.anggota.respon', $req2->id_anggota), [
            'status' => 'diterima',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('anggota_tim', [
            'id_anggota' => $req2->id_anggota,
            'status_gabung' => 'diterima',
        ]);
        $this->assertSame(0, $tim->fresh()->sisa_kuota_anggota);
    }

    /**
     * TC_INT_012: Penguncian kompetisi selesai -> logbook baru, progres baru, & pengajuan/ubah RAB ditolak, serta sinkron di /analitik dan /profil.
     */
    public function test_e2e_penguncian_kompetisi_selesai_blokir_logbook_progres_rab_dan_sinkron_analitik_profil(): void
    {
        Storage::fake('local');

        SbmTarif::create([
            'kode' => 'uang_harian_luar_kota',
            'uraian' => 'Uang Harian Jawa Timur',
            'provinsi' => 'Jawa Timur',
            'satuan' => 'OH',
            'tarif' => 410000,
            'sifat' => 'batas_tertinggi',
            'tahun_anggaran' => 2026,
            'sumber' => 'PMK 32/2025',
        ]);

        $ketua = $this->createMahasiswa('244107069809', 'Ketua Lock Kompetisi', 'D-IV Sistem Informasi Bisnis');
        $anggota = $this->createMahasiswa('244107069810', 'Anggota Lock Kompetisi', 'D-IV Teknik Informatika');
        $dosen = $this->createDosen('198501012010121805', 'Dosen Lock Kompetisi');
        $lomba = $this->createVerifiedLomba('Lomba Lock Kompetisi 2026');

        $tim = Tim::create([
            'nama_tim' => 'Tim Final Lock Integrasi',
            'id_lomba' => $lomba->id_lomba,
            'nim' => $ketua->nim,
            'kuota_anggota' => 3,
            'status_tim' => 'disetujui',
        ]);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $ketua->nim, 'status_gabung' => 'diterima', 'peran' => 'Ketua Tim']);
        AnggotaTim::create(['id_tim' => $tim->id_tim, 'nim' => $anggota->nim, 'status_gabung' => 'diterima', 'peran' => 'Developer']);

        $pengajuan = PengajuanBimbingan::create([
            'id_tim' => $tim->id_tim,
            'nip' => $dosen->nip,
            'tgl_pengajuan' => now()->subDays(10)->toDateString(),
            'status' => 'disetujui',
        ]);

        // Tahap 1: Progres Semifinal disetujui -> RAB Semi Final diajukan & disetujui Dosen
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.progres.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_SEMIFINAL,
            'tanggal_update' => now()->subDays(5)->toDateString(),
            'hasil_akhir' => 'Lolos ke babak berikutnya',
        ])->assertSessionHas('success');

        $progresSemi = ProgresBabak::where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.progres.respon', $progresSemi->id_progres), [
            'status_setuju' => 'disetujui',
        ])->assertSessionHas('success');

        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'kota_tujuan' => 'Surabaya',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'Uang Harian Semi Final',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 1,
                    'tarif_satuan' => 410000,
                ],
            ],
        ])->assertRedirect(route('bimbingan.index', ['tim_id' => $tim->id_tim]));

        $rabSemi = RabPengajuan::where('tim_id', $tim->id_tim)->where('babak', 'semi_final')->firstOrFail();

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.rab.respon', $rabSemi->id), [
            'status' => 'disetujui',
            'catatan_dosen' => 'Disetujui.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('rab_pengajuan', [
            'id' => $rabSemi->id,
            'status' => 'disetujui',
        ]);

        // Tahap 2: Ketua lapor progres Final Juara 2 -> Dosen setujui -> kompetisi terkunci & prestasi tersinkron
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.progres.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_FINAL,
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Juara 2',
            'keterangan_hasil' => 'Divisi Software Engineering',
            'file_bukti' => UploadedFile::fake()->create('sertifikat_juara2.pdf', 120, 'application/pdf'),
        ])->assertSessionHas('success');

        $progresFinal = ProgresBabak::where('id_pengajuan', $pengajuan->id_pengajuan)
            ->where('babak', ProgresBabak::BABAK_FINAL)
            ->firstOrFail();

        $this->loginDosen($dosen);
        $this->post(route('bimbingan.progres.respon', $progresFinal->id_progres), [
            'status_setuju' => 'disetujui',
        ])->assertSessionHas('success');

        $this->assertTrue($tim->fresh()->isKompetisiSelesai());
        $this->assertDatabaseHas('prestasi_mahasiswa', [
            'nim' => $ketua->nim,
            'id_progres' => $progresFinal->id_progres,
            'hasil' => 'Juara 2',
        ]);
        $this->assertDatabaseHas('prestasi_mahasiswa', [
            'nim' => $anggota->nim,
            'id_progres' => $progresFinal->id_progres,
            'hasil' => 'Juara 2',
        ]);

        // Tahap 3: Penguncian - logbook baru dan progres baru harus ditolak
        $this->loginMahasiswa($ketua);
        $this->post(route('bimbingan.logbook.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'tanggal' => now()->toDateString(),
            'materi' => 'Logbook setelah kompetisi selesai.',
            'tindak_lanjut' => 'Tidak semestinya tersimpan.',
        ])->assertSessionHas('error');

        $this->assertSame(0, Logbook::where('id_pengajuan', $pengajuan->id_pengajuan)->count());

        $this->post(route('bimbingan.progres.store'), [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => ProgresBabak::BABAK_LAINNYA,
            'babak_lainnya' => 'Babak Ekstra',
            'tanggal_update' => now()->toDateString(),
            'hasil_akhir' => 'Lolos ke babak berikutnya',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('progres_babak', [
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'babak' => 'Babak Ekstra',
        ]);

        // Tahap 4: RAB yang sudah disetujui tetap terkunci & pengajuan RAB baru (final) ditolak
        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'semi_final',
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'kota_tujuan' => 'Malang',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'Coba ubah RAB terkunci',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 2,
                    'tarif_satuan' => 410000,
                ],
            ],
        ])->assertSessionHas('error');

        $rabSemi->refresh();
        $this->assertSame('disetujui', $rabSemi->status);
        $this->assertSame(820000.0, (float) $rabSemi->total_anggaran);

        $this->post(route('bimbingan.rab.store'), [
            'tim_id' => $tim->id_tim,
            'babak' => 'final',
            'tanggal_mulai' => now()->addDays(4)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'kota_tujuan' => 'Jakarta',
            'provinsi_tujuan' => 'Jawa Timur',
            'aksi' => 'kirim',
            'items' => [
                [
                    'kategori' => 'uang_harian_luar_kota',
                    'uraian' => 'RAB Final setelah selesai',
                    'satuan' => 'OH',
                    'jumlah_orang' => 2,
                    'frekuensi' => 1,
                    'tarif_satuan' => 410000,
                ],
            ],
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('rab_pengajuan', [
            'tim_id' => $tim->id_tim,
            'babak' => 'final',
        ]);

        // Tahap 5: Verifikasi data tersinkron di /analitik (HTML & JSON) dan /profil (Ketua & Anggota)
        $this->get(route('dashboard.analitik.alias'))
            ->assertOk()
            ->assertSee('Tim Final Lock Integrasi')
            ->assertSee('Juara 2');

        $this->getJson(route('dashboard.analitik.alias', ['format' => 'json']))
            ->assertOk()
            ->assertJsonPath('kpi.totalPrestasi', 2)
            ->assertJsonFragment(['nama_tim' => 'Tim Final Lock Integrasi', 'hasil' => 'Juara 2']);

        $this->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Tim Final Lock Integrasi')
            ->assertSee('Juara 2');

        $this->loginMahasiswa($anggota);
        $this->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Tim Final Lock Integrasi')
            ->assertSee('Juara 2');
    }
}
