describe('E2E - Admin Control Panel & Manajemen Entitas (Admin JTI)', () => {
    const adminEmail = 'admin.jti@polinema.ac.id';
    const password = 'password123';

    before(() => {
        cy.resetAppState();
    });

    beforeEach(() => {
        cy.clearRateLimit();
        cy.loginAs('Admin JTI', adminEmail, password);
    });

    it('TC_E2E_ADM_001: Admin dapat mengakses Panel Admin tab Overview beserta ringkasan sistem', () => {
        cy.visit('/admin?tab=overview');
        cy.contains('Panel Administrator RuangLombaJTI').should('be.visible');
        cy.contains('Tindakan Cepat Administrator').should('be.visible');
        cy.get('a[href*="tab=lomba"]').should('exist');
        cy.get('a[href*="tab=tim"]').should('exist');
        cy.get('a[href*="tab=dosen"]').should('exist');
        cy.get('a[href*="tab=mahasiswa"]').should('exist');
    });

    it('TC_E2E_ADM_002: Admin dapat mempublikasikan lomba resmi langsung melalui modal Tambah Lomba dengan file poster & pedoman', () => {
        cy.visit('/admin?tab=lomba');
        cy.contains('button', 'Tambah Lomba').click();
        cy.get('#modalTambahLomba').should('be.visible');

        cy.get('#modalTambahLomba input[name="nama_lomba"]').type('COMPFEST UI Cypress Championship');
        cy.get('#modalTambahLomba select[name="kategori"]').select('Competitive Programming');
        cy.get('#modalTambahLomba select[name="tingkat"]').select('Nasional');
        cy.get('#modalTambahLomba select[name="tipe_peserta"]').select('Kelompok');
        cy.get('#modalTambahLomba select[name="mode_pelaksanaan"]').select('Hybrid');
        cy.get('#modalTambahLomba input[name="penyelenggara"]').type('Fasilkom Universitas Indonesia');
        cy.get('#modalTambahLomba input[name="tenggat"]').type('2027-03-15');
        cy.get('#tambah_lomba_biaya_display').type('120000').trigger('input');
        cy.get('#modalTambahLomba input[name="tautan_daftar"]').type('https://compfest.id/register');
        cy.get('#modalTambahLomba textarea[name="deskripsi"]').type('Kompetisi pemrograman kompetitif nasional bergengsi untuk mahasiswa.');
        cy.get('#modalTambahLomba textarea[name="persyaratan"]').type('Mahasiswa aktif S1/D4.');
        cy.get('#modalTambahLomba textarea[name="benefit"]').type('Sertifikat, Uang Pembinaan, Medali.');
        cy.get('#tambah_lomba_poster').selectFile('cypress/fixtures/sample-pamflet.png', { force: true });
        cy.get('#tambah_lomba_pedoman').selectFile('cypress/fixtures/sample-guidebook.pdf', { force: true });

        cy.get('#modalTambahLomba').contains('button', 'Simpan & Publikasikan').click();
        cy.contains('COMPFEST UI Cypress Championship').should('be.visible');

        // Verifikasi poster termuat sempurna pada Modal Detail Informasi Lomba melalui route /lomba/{id}/poster
        cy.contains('tr', 'COMPFEST UI Cypress Championship').within(() => {
            cy.get('button[title="Lihat Detail Lomba"]').click();
        });
        cy.get('#modalPreviewLomba').should('be.visible');
        cy.get('#previewLombaContent img[src*="/poster"]')
            .should('be.visible')
            .and(($img) => {
                expect($img[0].naturalWidth).to.be.greaterThan(0);
            })
            .invoke('attr', 'src')
            .then((oldPosterSrc) => {
                expect(oldPosterSrc).to.include('?v=');
                cy.get('#modalPreviewLomba .modal-close').click();

                // Pastikan mengganti pamflet lewat modal Edit langsung mengubah cache-buster (?v=)
                cy.contains('tr', 'COMPFEST UI Cypress Championship').within(() => {
                    cy.get('button[title="Ubah Data Lomba"]').click();
                });
                cy.get('#modalEditLomba').should('be.visible');
                cy.get('#edit_lomba_poster').selectFile('cypress/fixtures/sample-pamflet.png', { force: true });
                cy.get('#modalEditLomba').contains('button', 'Simpan Perubahan').click();
                cy.contains('berhasil diperbarui').should('be.visible');

                cy.contains('tr', 'COMPFEST UI Cypress Championship').within(() => {
                    cy.get('button[title="Lihat Detail Lomba"]').click();
                });
                cy.get('#modalPreviewLomba').should('be.visible');
                cy.get('#previewLombaContent img[src*="/poster"]')
                    .should('be.visible')
                    .and(($newImg) => {
                        expect($newImg[0].naturalWidth).to.be.greaterThan(0);
                        expect($newImg.attr('src')).to.include('?v=');
                        expect($newImg.attr('src')).to.not.equal(oldPosterSrc);
                    });
                cy.get('#modalPreviewLomba .modal-close').click();
            });
    });

    it('TC_E2E_ADM_003: Admin dapat memverifikasi pengajuan lomba yang masih berstatus Menunggu', () => {
        cy.visit('/admin?tab=lomba');
        cy.contains('tr', 'Menunggu').first().within(() => {
            cy.get('form[action*="/admin/lomba/"][action$="/verifikasi"] button[type="submit"]').click();
        });
        cy.visit('/lomba');
        cy.get('.lomba-box').should('have.length.at.least', 6);
    });

    it('TC_E2E_ADM_004: Admin dapat menolak usulan lomba mahasiswa dengan menyertakan alasan penolakan', () => {
        cy.logoutApp();
        cy.loginAs('Mahasiswa', '244107060116', password);
        cy.visit('/lomba');
        cy.contains('button', 'Ajukan Info Lomba').click();
        cy.get('#modalAjukanLomba').should('be.visible');
        cy.get('#ajukan_nama_lomba').type('Lomba Fiktif Ditolak Admin');
        cy.get('#ajukan_kategori').select('UI/UX Design');
        cy.get('#ajukan_tingkat').select('Regional');
        cy.get('#ajukan_penyelenggara').type('Panitia Uji Coba');
        cy.get('#ajukan_tenggat').type('2027-02-10');
        cy.get('#ajukan_tipe_peserta').select('Kelompok');
        cy.get('#ajukan_mode_pelaksanaan').select('Online');
        cy.get('#ajukan_tautan_daftar').type('https://example.com/fake-lomba');
        cy.get('#ajukan_deskripsi').type('Pengajuan lomba fiktif untuk verifikasi penolakan oleh admin.');
        cy.get('#modalAjukanLomba button[type="submit"]').click();
        cy.logoutApp();

        cy.loginAs('Admin JTI', adminEmail, password);
        cy.visit('/admin?tab=lomba');
        cy.contains('tr', 'Lomba Fiktif Ditolak Admin').within(() => {
            cy.get('button[onclick*="openModalTolakLomba"]').click();
        });
        cy.get('#modalTolakLomba').should('be.visible');
        cy.get('#tolak_lomba_alasan').type('Tautan pendaftaran resmi tidak valid dan penyelenggara belum terverifikasi.');
        cy.get('#modalTolakLomba').contains('button', 'Tolak Pengajuan').click();

        cy.visit('/admin?tab=lomba');
        cy.contains('tr', 'Lomba Fiktif Ditolak Admin').contains('Ditolak').should('be.visible');
    });

    it('TC_E2E_ADM_005: Admin dapat menyetujui dan menolak pengajuan tim kompetisi mahasiswa', () => {
        cy.logoutApp();
        cy.loginAs('Mahasiswa', '244107060116', password);

        [
            { namaTim: 'Tim Approve Cypress', optIdx: 2 },
            { namaTim: 'Tim Reject Cypress', optIdx: 3 },
        ].forEach(({ namaTim, optIdx }) => {
            cy.visit('/tim/buat');
            cy.get('select[name="id_lomba"]').find('option').eq(optIdx).then(($opt) => {
                cy.get('select[name="id_lomba"]').select($opt.val());
            });
            cy.get('input[name="nama_tim"]').type(namaTim);
            cy.get('select[name="kuota_anggota"]').select('3');
            cy.get('#cvKetuaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
            cy.get('textarea[name="catatan"]').type(`Deskripsi ${namaTim}`);
            cy.contains('button[type="submit"]', 'Bentuk Tim Baru').click();
            cy.url().should('not.include', '/tim/buat');
        });
        cy.logoutApp();

        cy.loginAs('Admin JTI', adminEmail, password);
        cy.visit('/admin?tab=tim');
        cy.contains('tr', 'Tim Approve Cypress').within(() => {
            cy.get('form[action*="/admin/tim/"][action$="/verifikasi"] button[type="submit"]').click();
        });
        cy.contains('tr', 'Tim Approve Cypress').contains('Disetujui').should('be.visible');

        cy.contains('tr', 'Tim Reject Cypress').within(() => {
            cy.get('button[onclick*="openModalTolakTim"]').click();
        });
        cy.get('#modalTolakTim').should('be.visible');
        cy.get('#tolak_tim_alasan').type('Berkas CV ketua tim belum sesuai standar format yang ditetapkan.');
        cy.get('#modalTolakTim').contains('button', 'Tolak Pengajuan').click();

        cy.contains('tr', 'Tim Reject Cypress').contains('Ditolak').should('be.visible');
    });

    it('TC_E2E_ADM_006: Admin dapat menghapus entitas tim kompetisi dari tabel Kelola Tim', () => {
        cy.visit('/admin?tab=tim');
        cy.on('window:confirm', () => true);
        cy.contains('tr', 'Tim Reject Cypress').within(() => {
            cy.get('button[title="Hapus Tim"]').click();
        });
        cy.contains('tr', 'Tim Reject Cypress').should('not.exist');
    });

    it('TC_E2E_ADM_007: Admin dapat menambahkan dosen baru dengan NIP 18 digit dan memperbarui kuota dosen', () => {
        const newNip = '199001012020011099';
        cy.visit('/admin?tab=dosen');
        cy.contains('button', 'Tambah Dosen Baru').click();
        cy.get('#modalTambahDosen').should('be.visible');

        cy.get('#tambah_dosen_nip').type(newNip);
        cy.get('#modalTambahDosen input[name="nama"]').type('Dr. Cypress Test Pembimbing, M.T.');
        cy.get('#modalTambahDosen input[name="email_kampus"]').type('cypress.dosen@polinema.ac.id');
        cy.get('#modalTambahDosen input[name="password"]').clear().type('DosenBaru@2026!');
        cy.get('#modalTambahDosen input[name="bidang_keahlian"]').type('IoT, Embedded Systems, Machine Learning');
        cy.get('#modalTambahDosen').contains('button', 'Simpan Data Dosen').click();

        cy.contains('Dr. Cypress Test Pembimbing').should('be.visible');

        cy.contains('tr', 'Dr. Cypress Test Pembimbing').within(() => {
            cy.get('button[title="Ubah Data Dosen"]').click();
        });
        cy.get('#modalEditDosen').should('be.visible');
        cy.get('#edit_dosen_kuota').clear().type('10');
        cy.get('#modalEditDosen').contains('button', 'Perbarui Data Dosen').click();
        cy.contains('Dr. Cypress Test Pembimbing').should('be.visible');
    });

    it('TC_E2E_ADM_008: Admin dapat mencari, memfilter, melihat detail, dan menambah data mahasiswa baru', () => {
        cy.visit('/admin?tab=mahasiswa');

        cy.get('input[name="mhs_search"]').type('244107060116');
        cy.get('.filter-bar form button[type="submit"]').click();
        cy.contains('244107060116').should('be.visible');

        cy.contains('tr', '244107060116').within(() => {
            cy.get('button[title="Lihat Detail Profil Mahasiswa"]').click();
        });
        cy.get('#modalDetailMahasiswa').should('be.visible');
        cy.get('#modalDetailMahasiswa').contains('button', 'Tutup').click();

        cy.visit('/admin?tab=mahasiswa');
        cy.contains('button', 'Tambah Mahasiswa Baru').click();
        cy.get('#modalTambahMahasiswa').should('be.visible');
        cy.get('#modalTambahMahasiswa input[name="nim"]').type('244107069991');
        cy.get('#modalTambahMahasiswa select[name="angkatan"]').select('2024');
        cy.get('#modalTambahMahasiswa input[name="nama"]').type('Mahasiswa Baru Admin Cypress');
        cy.get('#modalTambahMahasiswa select[name="prodi"]').select('D-IV Teknik Informatika');
        cy.get('#modalTambahMahasiswa input[name="email_kampus"]').type('244107069991@student.polinema.ac.id');
        cy.get('#modalTambahMahasiswa').contains('button', 'Simpan Data Mahasiswa').click();

        cy.contains('244107069991').should('be.visible');
    });

    it('TC_E2E_ADM_009: Admin dapat memantau Rekapitulasi Seluruh Bimbingan JTI dalam mode read-only pada /bimbingan', () => {
        cy.visit('/bimbingan');
        cy.contains('Total Tim Bimbingan').should('be.visible');
        cy.contains('Total Sesi Logbook').should('be.visible');
        cy.contains('Tim Belum Ada Logbook').should('be.visible');
        cy.contains('Dosen Aktif Membimbing').should('be.visible');

        cy.contains('button', 'Isi Logbook Baru').should('not.exist');
        cy.contains('button', 'Terima Bimbingan').should('not.exist');
    });

    it('TC_E2E_ADM_010: Admin dapat mengakses halaman Profil Saya Administrator beserta formulir keamanan sandi', () => {
        cy.visit('/profil');
        cy.contains('Administrator').should('be.visible');
        cy.contains('.profil-section-title', 'Ganti Kata Sandi').should('be.visible');
        cy.get('#password_lama').should('exist');
        cy.get('#password_baru').should('exist');
    });
});
