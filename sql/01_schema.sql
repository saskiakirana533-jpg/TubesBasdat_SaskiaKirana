-- ============================================================================
-- SIMPATI UPI (Sistem Informasi Manajemen Profil dan Kinerja Tri Dharma UPI)
-- Basis Data: db_simpati_upi (MySQL 8.0, Normalisasi 3NF, 33 Tabel)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_simpati_upi`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_simpati_upi`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `mahasiswa_peserta_penelitian`;
DROP TABLE IF EXISTS `pencipta_hki`;
DROP TABLE IF EXISTS `penulis_publikasi`;
DROP TABLE IF EXISTS `anggota_pengabdian`;
DROP TABLE IF EXISTS `anggota_penelitian`;
DROP TABLE IF EXISTS `pembimbing_tugas_akhir`;
DROP TABLE IF EXISTS `pengampu_kelas`;
DROP TABLE IF EXISTS `peserta_pelatihan`;
DROP TABLE IF EXISTS `keahlian_dosen`;
DROP TABLE IF EXISTS `riwayat_jabatan_fungsional`;
DROP TABLE IF EXISTS `hki`;
DROP TABLE IF EXISTS `publikasi`;
DROP TABLE IF EXISTS `media_publikasi`;
DROP TABLE IF EXISTS `pengabdian_masyarakat`;
DROP TABLE IF EXISTS `penelitian`;
DROP TABLE IF EXISTS `sumber_dana`;
DROP TABLE IF EXISTS `beban_kerja_dosen`;
DROP TABLE IF EXISTS `tugas_akhir`;
DROP TABLE IF EXISTS `mahasiswa`;
DROP TABLE IF EXISTS `kelas`;
DROP TABLE IF EXISTS `mata_kuliah`;
DROP TABLE IF EXISTS `dokumen_bukti`;
DROP TABLE IF EXISTS `tugas_tambahan`;
DROP TABLE IF EXISTS `pelatihan`;
DROP TABLE IF EXISTS `sertifikasi`;
DROP TABLE IF EXISTS `bidang_keahlian`;
DROP TABLE IF EXISTS `riwayat_pendidikan`;
DROP TABLE IF EXISTS `jabatan_fungsional`;
DROP TABLE IF EXISTS `pengguna`;
DROP TABLE IF EXISTS `dosen`;
DROP TABLE IF EXISTS `periode_akreditasi`;
DROP TABLE IF EXISTS `tahun_akademik`;
DROP TABLE IF EXISTS `program_studi`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Program Studi
CREATE TABLE `program_studi` (
  `id_prodi` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_prodi` VARCHAR(120) NOT NULL,
  `jenjang` ENUM('S1','S2','S3','D3','D4','Profesi') NOT NULL,
  UNIQUE KEY `uq_prodi_nama_jenjang` (`nama_prodi`, `jenjang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tahun Akademik
CREATE TABLE `tahun_akademik` (
  `id_ta` INT AUTO_INCREMENT PRIMARY KEY,
  `tahun_ajaran` VARCHAR(20) NOT NULL,
  `semester` ENUM('Ganjil','Genap','Pendek') NOT NULL,
  UNIQUE KEY `uq_ta_semester` (`tahun_ajaran`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Periode Akreditasi
CREATE TABLE `periode_akreditasi` (
  `id_periode` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_periode` VARCHAR(100) NOT NULL,
  `tahun_mulai` YEAR NOT NULL,
  `tahun_selesai` YEAR NOT NULL,
  `lembaga_akreditasi` VARCHAR(80) NOT NULL,
  `id_prodi` INT NOT NULL,
  CONSTRAINT `fk_periode_prodi`
    FOREIGN KEY (`id_prodi`) REFERENCES `program_studi`(`id_prodi`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Dosen (tabel inti profil dosen)
CREATE TABLE `dosen` (
  `nidn` VARCHAR(20) PRIMARY KEY,
  `nama_dosen` VARCHAR(150) NOT NULL,
  `status_kepegawaian` ENUM('Dosen Tetap PNS','Dosen Tetap Non-PNS','PPPK','Dosen Tidak Tetap') NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `id_prodi` INT NOT NULL,
  UNIQUE KEY `uq_dosen_email` (`email`),
  CONSTRAINT `fk_dosen_prodi`
    FOREIGN KEY (`id_prodi`) REFERENCES `program_studi`(`id_prodi`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Pengguna
CREATE TABLE `pengguna` (
  `id_pengguna` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `peran` ENUM('Admin Prodi','Dosen','Pimpinan Prodi / Tim Mutu') NOT NULL,
  `nidn` VARCHAR(20) NULL,
  UNIQUE KEY `uq_pengguna_username` (`username`),
  CONSTRAINT `fk_pengguna_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Jabatan Fungsional
CREATE TABLE `jabatan_fungsional` (
  `id_jabfung` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_jabfung` VARCHAR(80) NOT NULL,
  `angka_kredit_min` INT UNSIGNED NOT NULL,
  UNIQUE KEY `uq_jabfung_nama` (`nama_jabfung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Riwayat Pendidikan (Entitas Lemah dari Dosen)
CREATE TABLE `riwayat_pendidikan` (
  `id_pendidikan` INT AUTO_INCREMENT PRIMARY KEY,
  `jenjang` ENUM('S1','S2','S3','D4','Profesi') NOT NULL,
  `bidang_studi` VARCHAR(150) NOT NULL,
  `perguruan_tinggi` VARCHAR(150) NOT NULL,
  `tahun_lulus` YEAR NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  CONSTRAINT `fk_pendidikan_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Bidang Keahlian
CREATE TABLE `bidang_keahlian` (
  `id_keahlian` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_keahlian` VARCHAR(120) NOT NULL,
  UNIQUE KEY `uq_keahlian_nama` (`nama_keahlian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Sertifikasi (Entitas Lemah dari Dosen)
CREATE TABLE `sertifikasi` (
  `id_sertifikasi` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_sertifikasi` VARCHAR(160) NOT NULL,
  `lembaga_penerbit` VARCHAR(120) NOT NULL,
  `nomor_sertifikat` VARCHAR(80) NOT NULL,
  `tanggal_terbit` DATE NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  UNIQUE KEY `uq_nomor_sertifikat` (`nomor_sertifikat`),
  CONSTRAINT `fk_sertifikasi_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Pelatihan
CREATE TABLE `pelatihan` (
  `id_pelatihan` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_pelatihan` VARCHAR(180) NOT NULL,
  `penyelenggara` VARCHAR(150) NOT NULL,
  `tahun` YEAR NOT NULL,
  `durasi_jam` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tugas Tambahan (Entitas Lemah dari Dosen)
CREATE TABLE `tugas_tambahan` (
  `id_tugas` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_jabatan` VARCHAR(220) NOT NULL,
  `nomor_sk` VARCHAR(80) NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NULL,
  `nidn` VARCHAR(20) NOT NULL,
  CONSTRAINT `fk_tugas_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Dokumen Bukti (Entitas Lemah/Dependen dari Dosen & Periode Akreditasi)
CREATE TABLE `dokumen_bukti` (
  `id_dokumen` INT AUTO_INCREMENT PRIMARY KEY,
  `jenis_dokumen` VARCHAR(80) NOT NULL,
  `nama_berkas` VARCHAR(255) NOT NULL,
  `tanggal_unggah` DATE NOT NULL,
  `status_verifikasi` ENUM('Terverifikasi','Menunggu','Perlu Perbaikan') NOT NULL DEFAULT 'Menunggu',
  `catatan_verifikasi` VARCHAR(255) NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `id_periode` INT NOT NULL,
  `id_pengguna` INT NULL,
  CONSTRAINT `fk_dokumen_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_dokumen_periode`
    FOREIGN KEY (`id_periode`) REFERENCES `periode_akreditasi`(`id_periode`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_dokumen_verifikator`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id_pengguna`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Mata Kuliah
CREATE TABLE `mata_kuliah` (
  `kode_mk` VARCHAR(20) PRIMARY KEY,
  `nama_mk` VARCHAR(150) NOT NULL,
  `sks` TINYINT UNSIGNED NOT NULL,
  `id_prodi` INT NOT NULL,
  CONSTRAINT `fk_mk_prodi`
    FOREIGN KEY (`id_prodi`) REFERENCES `program_studi`(`id_prodi`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Kelas (Entitas Dependen dari Mata Kuliah & Tahun Akademik)
CREATE TABLE `kelas` (
  `id_kelas` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kelas` VARCHAR(40) NOT NULL,
  `jumlah_mahasiswa` INT UNSIGNED NOT NULL DEFAULT 0,
  `kode_mk` VARCHAR(20) NOT NULL,
  `id_ta` INT NOT NULL,
  UNIQUE KEY `uq_kelas_mk_ta` (`nama_kelas`, `kode_mk`, `id_ta`),
  CONSTRAINT `fk_kelas_mk`
    FOREIGN KEY (`kode_mk`) REFERENCES `mata_kuliah`(`kode_mk`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_kelas_ta`
    FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik`(`id_ta`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Mahasiswa
CREATE TABLE `mahasiswa` (
  `nim` VARCHAR(20) PRIMARY KEY,
  `nama_mahasiswa` VARCHAR(150) NOT NULL,
  `angkatan` YEAR NOT NULL,
  `id_prodi` INT NOT NULL,
  CONSTRAINT `fk_mhs_prodi`
    FOREIGN KEY (`id_prodi`) REFERENCES `program_studi`(`id_prodi`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Tugas Akhir (Entitas Lemah dari Mahasiswa)
CREATE TABLE `tugas_akhir` (
  `id_tugas_akhir` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_tugas_akhir` VARCHAR(255) NOT NULL,
  `jenis` ENUM('Skripsi','Tesis','Disertasi','Tugas Akhir') NOT NULL,
  `status` ENUM('Pengajuan','Bimbingan','Seminar','Sidang','Selesai') NOT NULL,
  `nim` VARCHAR(20) NOT NULL,
  CONSTRAINT `fk_ta_mhs`
    FOREIGN KEY (`nim`) REFERENCES `mahasiswa`(`nim`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Beban Kerja Dosen (Entitas Lemah dari Dosen & Tahun Akademik)
CREATE TABLE `beban_kerja_dosen` (
  `id_bkd` INT AUTO_INCREMENT PRIMARY KEY,
  `sks_pengajaran` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `sks_penelitian` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `sks_pengabdian` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `sks_penunjang` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `status_kesimpulan` ENUM('Memenuhi','Tidak Memenuhi','Lebih') NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `id_ta` INT NOT NULL,
  UNIQUE KEY `uq_bkd_dosen_ta` (`nidn`, `id_ta`),
  CONSTRAINT `fk_bkd_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_bkd_ta`
    FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik`(`id_ta`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Sumber Dana
CREATE TABLE `sumber_dana` (
  `id_sumber_dana` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_sumber` VARCHAR(120) NOT NULL,
  `kategori` ENUM('Internal PT','Pemerintah / Kemendikbudristek','Industri / Swasta','Luar Negeri','Mandiri') NOT NULL,
  UNIQUE KEY `uq_sumber_nama` (`nama_sumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Penelitian
CREATE TABLE `penelitian` (
  `id_penelitian` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_penelitian` VARCHAR(300) NOT NULL,
  `tahun_pelaksanaan` YEAR NOT NULL,
  `besar_dana` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `id_sumber_dana` INT NOT NULL,
  CONSTRAINT `fk_penelitian_sumber`
    FOREIGN KEY (`id_sumber_dana`) REFERENCES `sumber_dana`(`id_sumber_dana`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Pengabdian Masyarakat
CREATE TABLE `pengabdian_masyarakat` (
  `id_pkm` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_pkm` VARCHAR(300) NOT NULL,
  `tahun_pelaksanaan` YEAR NOT NULL,
  `lokasi` VARCHAR(150) NOT NULL,
  `besar_dana` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `id_sumber_dana` INT NOT NULL,
  CONSTRAINT `fk_pkm_sumber`
    FOREIGN KEY (`id_sumber_dana`) REFERENCES `sumber_dana`(`id_sumber_dana`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Media Publikasi
CREATE TABLE `media_publikasi` (
  `id_media` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_media` VARCHAR(180) NOT NULL,
  `issn` VARCHAR(30) NULL,
  `jenis_media` ENUM('Jurnal Internasional','Jurnal Nasional','Prosiding Internasional','Prosiding Nasional','Buku') NOT NULL,
  `peringkat_indeks` VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Publikasi
CREATE TABLE `publikasi` (
  `id_publikasi` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_publikasi` VARCHAR(300) NOT NULL,
  `tahun_terbit` YEAR NOT NULL,
  `doi` VARCHAR(120) NULL,
  `id_media` INT NOT NULL,
  UNIQUE KEY `uq_publikasi_doi` (`doi`),
  CONSTRAINT `fk_publikasi_media`
    FOREIGN KEY (`id_media`) REFERENCES `media_publikasi`(`id_media`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. HKI
CREATE TABLE `hki` (
  `id_hki` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_hki` VARCHAR(300) NOT NULL,
  `jenis_hki` ENUM('Hak Cipta Nasional','Hak Cipta Internasional','Paten','Paten Sederhana','Merek','Desain Industri') NOT NULL,
  `nomor_pencatatan` VARCHAR(80) NOT NULL,
  `tahun` YEAR NOT NULL,
  UNIQUE KEY `uq_hki_nomor` (`nomor_pencatatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10 TABEL PENGHUBUNG RELASI MANY-TO-MANY (KUNCI GABUNGAN / COMPOSITE PK)
-- ============================================================================

-- 24. Riwayat Jabatan Fungsional (Dosen <-> Jabatan Fungsional)
CREATE TABLE `riwayat_jabatan_fungsional` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_jabfung` INT NOT NULL,
  `tmt_jabatan` DATE NOT NULL,
  `nomor_sk` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`nidn`, `id_jabfung`),
  CONSTRAINT `fk_rjf_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_rjf_jabfung`
    FOREIGN KEY (`id_jabfung`) REFERENCES `jabatan_fungsional`(`id_jabfung`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. Keahlian Dosen (Dosen <-> Bidang Keahlian)
CREATE TABLE `keahlian_dosen` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_keahlian` INT NOT NULL,
  PRIMARY KEY (`nidn`, `id_keahlian`),
  CONSTRAINT `fk_kd_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_kd_keahlian`
    FOREIGN KEY (`id_keahlian`) REFERENCES `bidang_keahlian`(`id_keahlian`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. Peserta Pelatihan (Dosen <-> Pelatihan)
CREATE TABLE `peserta_pelatihan` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_pelatihan` INT NOT NULL,
  `nomor_sertifikat` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`nidn`, `id_pelatihan`),
  CONSTRAINT `fk_pp_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pp_pelatihan`
    FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan`(`id_pelatihan`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. Pengampu Kelas (Dosen <-> Kelas)
CREATE TABLE `pengampu_kelas` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_kelas` INT NOT NULL,
  `peran_pengampu` ENUM('Koordinator','Pengampu Utama','Anggota Tim Teaching') NOT NULL,
  `sks_ekuivalen` DECIMAL(4,2) NOT NULL,
  PRIMARY KEY (`nidn`, `id_kelas`),
  CONSTRAINT `fk_pk_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pk_kelas`
    FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 28. Pembimbing Tugas Akhir (Dosen <-> Tugas Akhir)
CREATE TABLE `pembimbing_tugas_akhir` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_tugas_akhir` INT NOT NULL,
  `peran_pembimbing` ENUM('Pembimbing 1','Pembimbing 2') NOT NULL,
  PRIMARY KEY (`nidn`, `id_tugas_akhir`),
  CONSTRAINT `fk_pta_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pta_ta`
    FOREIGN KEY (`id_tugas_akhir`) REFERENCES `tugas_akhir`(`id_tugas_akhir`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 29. Anggota Penelitian (Dosen <-> Penelitian)
CREATE TABLE `anggota_penelitian` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_penelitian` INT NOT NULL,
  `peran` ENUM('Ketua','Anggota') NOT NULL,
  PRIMARY KEY (`nidn`, `id_penelitian`),
  CONSTRAINT `fk_ap_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ap_penelitian`
    FOREIGN KEY (`id_penelitian`) REFERENCES `penelitian`(`id_penelitian`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 30. Anggota Pengabdian (Dosen <-> Pengabdian Masyarakat)
CREATE TABLE `anggota_pengabdian` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_pkm` INT NOT NULL,
  `peran` ENUM('Ketua','Anggota') NOT NULL,
  PRIMARY KEY (`nidn`, `id_pkm`),
  CONSTRAINT `fk_apkm_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_apkm_pkm`
    FOREIGN KEY (`id_pkm`) REFERENCES `pengabdian_masyarakat`(`id_pkm`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 31. Penulis Publikasi (Dosen <-> Publikasi)
CREATE TABLE `penulis_publikasi` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_publikasi` INT NOT NULL,
  `urutan_penulis` TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (`nidn`, `id_publikasi`),
  CONSTRAINT `fk_pub_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pub_publikasi`
    FOREIGN KEY (`id_publikasi`) REFERENCES `publikasi`(`id_publikasi`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 32. Pencipta HKI (Dosen <-> HKI)
CREATE TABLE `pencipta_hki` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_hki` INT NOT NULL,
  `urutan_pencipta` TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (`nidn`, `id_hki`),
  CONSTRAINT `fk_phki_dosen`
    FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_phki_hki`
    FOREIGN KEY (`id_hki`) REFERENCES `hki`(`id_hki`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 33. Mahasiswa Peserta Penelitian (Penelitian <-> Mahasiswa)
CREATE TABLE `mahasiswa_peserta_penelitian` (
  `id_penelitian` INT NOT NULL,
  `nim` VARCHAR(20) NOT NULL,
  `peran` ENUM('Asisten Peneliti','Pengumpul Data','Pengembang Perangkat Lunak','Enumerator') NOT NULL,
  PRIMARY KEY (`id_penelitian`, `nim`),
  CONSTRAINT `fk_mpp_penelitian`
    FOREIGN KEY (`id_penelitian`) REFERENCES `penelitian`(`id_penelitian`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_mpp_mhs`
    FOREIGN KEY (`nim`) REFERENCES `mahasiswa`(`nim`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
