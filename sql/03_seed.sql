-- ============================================================================
-- SIMPATI UPI - Data Awal (33 Tabel Terisi Lengkap)
-- Semua 7 dosen utama, jabatan, riwayat, penelitian, pengabdian, publikasi,
-- dan HKI diambil dari dokumen profil & publikasi dosen FPMIPA UPI.
-- ============================================================================

USE `db_simpati_upi`;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `mahasiswa_peserta_penelitian`;
TRUNCATE TABLE `pencipta_hki`;
TRUNCATE TABLE `penulis_publikasi`;
TRUNCATE TABLE `anggota_pengabdian`;
TRUNCATE TABLE `anggota_penelitian`;
TRUNCATE TABLE `pembimbing_tugas_akhir`;
TRUNCATE TABLE `pengampu_kelas`;
TRUNCATE TABLE `peserta_pelatihan`;
TRUNCATE TABLE `keahlian_dosen`;
TRUNCATE TABLE `riwayat_jabatan_fungsional`;
TRUNCATE TABLE `hki`;
TRUNCATE TABLE `publikasi`;
TRUNCATE TABLE `media_publikasi`;
TRUNCATE TABLE `pengabdian_masyarakat`;
TRUNCATE TABLE `penelitian`;
TRUNCATE TABLE `sumber_dana`;
TRUNCATE TABLE `beban_kerja_dosen`;
TRUNCATE TABLE `tugas_akhir`;
TRUNCATE TABLE `mahasiswa`;
TRUNCATE TABLE `kelas`;
TRUNCATE TABLE `mata_kuliah`;
TRUNCATE TABLE `dokumen_bukti`;
TRUNCATE TABLE `tugas_tambahan`;
TRUNCATE TABLE `pelatihan`;
TRUNCATE TABLE `sertifikasi`;
TRUNCATE TABLE `bidang_keahlian`;
TRUNCATE TABLE `riwayat_pendidikan`;
TRUNCATE TABLE `jabatan_fungsional`;
TRUNCATE TABLE `pengguna`;
TRUNCATE TABLE `dosen`;
TRUNCATE TABLE `periode_akreditasi`;
TRUNCATE TABLE `tahun_akademik`;
TRUNCATE TABLE `program_studi`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Program Studi (5 baris)
INSERT INTO `program_studi` (`id_prodi`, `nama_prodi`, `jenjang`) VALUES
(1, 'Pendidikan Ilmu Komputer', 'S1'),
(2, 'Ilmu Komputer', 'S1'),
(3, 'Pendidikan Ilmu Komputer', 'S2'),
(4, 'Ilmu Komputer', 'S2'),
(5, 'Pendidikan Profesi Guru Informatika', 'Profesi');

-- 2. Tahun Akademik (6 baris)
INSERT INTO `tahun_akademik` (`id_ta`, `tahun_ajaran`, `semester`) VALUES
(1, '2023/2024', 'Ganjil'),
(2, '2023/2024', 'Genap'),
(3, '2024/2025', 'Ganjil'),
(4, '2024/2025', 'Genap'),
(5, '2025/2026', 'Ganjil'),
(6, '2025/2026', 'Genap');

-- 3. Periode Akreditasi (5 baris)
INSERT INTO `periode_akreditasi` (`id_periode`, `nama_periode`, `tahun_mulai`, `tahun_selesai`, `lembaga_akreditasi`, `id_prodi`) VALUES
(1, 'Akreditasi LAM INFOKOM Pilkom S1 2022-2027', 2022, 2027, 'LAM INFOKOM', 1),
(2, 'Akreditasi LAM INFOKOM Ilkom S1 2023-2028', 2023, 2028, 'LAM INFOKOM', 2),
(3, 'Akreditasi LAMDIK Pilkom S2 2024-2029', 2024, 2029, 'LAMDIK', 3),
(4, 'Akreditasi BAN-PT Ilkom S2 2024-2029', 2024, 2029, 'BAN-PT', 4),
(5, 'Audit Mutu Internal (AMI) FPMIPA 2025/2026', 2025, 2026, 'SPM UPI', 1);

-- 4. Dosen (7 dosen utama sesuai dokumen profil & artikel dosen)
INSERT INTO `dosen` (`nidn`, `nama_dosen`, `status_kepegawaian`, `email`, `id_prodi`) VALUES
('0015087901', 'Prof. Dr. Lala Septem Riza, M.T., Ph.D.', 'Dosen Tetap PNS', 'lala.s.riza@upi.edu', 2),
('0025036601', 'Prof. Dr. Munir, M.IT.', 'Dosen Tetap PNS', 'munir@upi.edu', 1),
('0012077602', 'Dr. Yudi Wibisono, M.T.', 'Dosen Tetap PNS', 'yudi@upi.edu', 2),
('0014056501', 'Drs. H. Eka Fitrajaya Rahman, M.T.', 'Dosen Tetap PNS', 'ekafitrajaya@upi.edu', 1),
('0018096701', 'Dr. H. Enjang Ali Nurdin, M.Kom.', 'Dosen Tetap PNS', 'enjang@upi.edu', 1),
('0009117401', 'Dr. Wahyudin, M.T.', 'Dosen Tetap PNS', 'wahyudin_sanusi@upi.edu', 1),
('0022048201', 'Dr. Eki Nugraha, S.Pd., M.Kom.', 'Dosen Tetap PNS', 'ekinugraha@upi.edu', 1);

-- 5. Pengguna (10 akun, password default: simpati123)
INSERT INTO `pengguna` (`id_pengguna`, `username`, `password_hash`, `peran`, `nidn`) VALUES
(1, 'admin.prodi', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Admin Prodi', NULL),
(2, 'lala.riza', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0015087901'),
(3, 'munir', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0025036601'),
(4, 'yudi.wibisono', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0012077602'),
(5, 'eka.fitrajaya', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0014056501'),
(6, 'enjang.ali', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0018096701'),
(7, 'wahyudin', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0009117401'),
(8, 'eki.nugraha', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Dosen', '0022048201'),
(9, 'kaprodi.pilkom', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Pimpinan Prodi / Tim Mutu', '0009117401'),
(10, 'tim.mutu', '$2y$10$8UdtdzV3FIFDKEkKz68GPesBqr0SM9jKVceJBJG.yoiNg1vLlIrga', 'Pimpinan Prodi / Tim Mutu', NULL);

-- 6. Jabatan Fungsional (5 baris)
INSERT INTO `jabatan_fungsional` (`id_jabfung`, `nama_jabfung`, `angka_kredit_min`) VALUES
(1, 'Tenaga Pengajar', 0),
(2, 'Asisten Ahli', 150),
(3, 'Lektor', 200),
(4, 'Lektor Kepala', 400),
(5, 'Guru Besar (Profesor)', 850);

-- 7. Riwayat Pendidikan (20 baris)
INSERT INTO `riwayat_pendidikan` (`id_pendidikan`, `jenjang`, `bidang_studi`, `perguruan_tinggi`, `tahun_lulus`, `nidn`) VALUES
-- Prof. Munir (sesuai file dosen)
(1, 'S3', 'Doktor (Teknologi Maklumat & Multimedia Pendidikan)', 'Universiti Kebangsaan Malaysia', 2001, '0025036601'),
(2, 'S2', 'Master of Information Technology', 'Universiti Kebangsaan Malaysia', 1998, '0025036601'),
(3, 'S1', 'Doktorandes (Pendidikan)', 'Universitas Pendidikan Indonesia', 1992, '0025036601'),
-- Prof. Lala Septem Riza
(4, 'S3', 'Computer Science (Soft Computing & Data Science)', 'Universidad de Granada', 2015, '0015087901'),
(5, 'S2', 'Teknik Informatika', 'Institut Teknologi Bandung', 2006, '0015087901'),
(6, 'S1', 'Ilmu Komputer', 'Universitas Pendidikan Indonesia', 2002, '0015087901'),
-- Dr. Yudi Wibisono
(7, 'S3', 'Teknik Elektro dan Informatika (Computational Linguistics)', 'Institut Teknologi Bandung', 2018, '0012077602'),
(8, 'S2', 'Teknik Informatika', 'Institut Teknologi Bandung', 2004, '0012077602'),
(9, 'S1', 'Teknik Informatika', 'Institut Teknologi Bandung', 1999, '0012077602'),
-- Drs. H. Eka Fitrajaya Rahman
(10, 'S2', 'Teknik Informatika', 'Institut Teknologi Bandung', 2003, '0014056501'),
(11, 'S1', 'Pendidikan Matematika / Ilmu Komputer', 'Universitas Pendidikan Indonesia', 1990, '0014056501'),
-- Dr. H. Enjang Ali Nurdin
(12, 'S3', 'Pendidikan Ilmu Pengetahuan Alam / STEAM Computing', 'Universitas Pendidikan Indonesia', 2019, '0018096701'),
(13, 'S2', 'Ilmu Komputer', 'Universitas Indonesia', 2004, '0018096701'),
(14, 'S1', 'Pendidikan Matematika', 'Universitas Pendidikan Indonesia', 1992, '0018096701'),
-- Dr. Wahyudin
(15, 'S3', 'Pendidikan Matematika & Teknologi Informasi', 'Universitas Pendidikan Indonesia', 2016, '0009117401'),
(16, 'S2', 'Teknik Informatika', 'Institut Teknologi Bandung', 2005, '0009117401'),
(17, 'S1', 'Teknik Informatika', 'Universitas Pasundan', 1999, '0009117401'),
-- Dr. Eki Nugraha
(18, 'S3', 'Pendidikan Teknologi dan Kejuruan (Sistem Informasi)', 'Universitas Pendidikan Indonesia', 2021, '0022048201'),
(19, 'S2', 'Ilmu Komputer', 'Universitas Gadjah Mada', 2010, '0022048201'),
(20, 'S1', 'Pendidikan Ilmu Komputer', 'Universitas Pendidikan Indonesia', 2005, '0022048201');

-- 8. Bidang Keahlian (12 baris)
INSERT INTO `bidang_keahlian` (`id_keahlian`, `nama_keahlian`) VALUES
(1, 'Data Science & Big Data Analysis'),
(2, 'Artificial Intelligence & Machine Learning'),
(3, 'ICT for Education & Multimedia'),
(4, 'Natural Language Processing (Computational Linguistics)'),
(5, 'Parallel and Distributed Computation'),
(6, 'Collaborative Learning & Education Technology'),
(7, 'STEAM Model for Computer Science Learning'),
(8, 'E-Learning & Information System Management'),
(9, 'Human and Computer Interaction'),
(10, 'Information System & E-Business'),
(11, 'Augmented & Virtual Reality in Education'),
(12, 'Research Methodology');

-- 9. Sertifikasi (20 baris)
INSERT INTO `sertifikasi` (`id_sertifikasi`, `nama_sertifikasi`, `lembaga_penerbit`, `nomor_sertifikat`, `tanggal_terbit`, `nidn`) VALUES
(1, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendikbudristek RI', 'SERDOS-2016-0015087901', '2016-08-15', '0015087901'),
(2, 'TensorFlow Developer Certificate', 'Google Developers', 'TF-DEV-2022-8841', '2022-05-12', '0015087901'),
(3, 'Data Science & Big Data Analytics Professional', 'Dell EMC Education', 'EMC-DS-2021-4410', '2021-11-04', '0015087901'),
(4, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendiknas RI', 'SERDOS-2009-0025036601', '2009-07-20', '0025036601'),
(5, 'Asesor Beban Kerja Dosen (BKD) Nasional', 'Ditjen Diktiristek', 'BKD-ASR-2019-1120', '2019-03-14', '0025036601'),
(6, 'Lead Auditor Penjaminan Mutu Pendidikan Tinggi', 'BAN-PT / SPMI', 'SPMI-AUD-2021-0932', '2021-09-22', '0025036601'),
(7, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendikbud RI', 'SERDOS-2011-0012077602', '2011-09-10', '0012077602'),
(8, 'Natural Language Processing Specialization', 'DeepLearning.AI', 'DLAI-NLP-2023-5521', '2023-02-18', '0012077602'),
(9, 'Oracle Certified Java & Mobile Architect', 'Oracle Academy', 'ORA-JMA-2020-3318', '2020-06-11', '0012077602'),
(10, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendiknas RI', 'SERDOS-2009-0014056501', '2009-07-21', '0014056501'),
(11, 'Asesor Kompetensi Bidang TIK', 'BNSP RI', 'BNSP-TIK-2022-7741', '2022-04-08', '0014056501'),
(12, 'Certified Computational Thinking Educator', 'ISTE / Google for Education', 'ISTE-CT-2023-2201', '2023-07-15', '0014056501'),
(13, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendiknas RI', 'SERDOS-2010-0018096701', '2010-08-19', '0018096701'),
(14, 'ITIL Foundation Certificate in IT Service Management', 'AXELOS', 'ITIL-FND-2021-6192', '2021-10-05', '0018096701'),
(15, 'Certified STEAM Learning Facilitator', 'SEAMEO QITEP', 'SEAMEO-STM-2024-1104', '2024-03-21', '0018096701'),
(16, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendikbud RI', 'SERDOS-2012-0009117401', '2012-06-28', '0009117401'),
(17, 'Asesor Akreditasi Program Studi LAM INFOKOM', 'LAM INFOKOM', 'LAM-ASR-2023-0412', '2023-05-19', '0009117401'),
(18, 'Unity Certified VR/AR Education Developer', 'Unity Technologies', 'UNT-VR-2024-8820', '2024-08-14', '0009117401'),
(19, 'Sertifikasi Pendidik (Serdos) Dosen Profesional', 'Kemendikbud RI', 'SERDOS-2014-0022048201', '2014-10-12', '0022048201'),
(20, 'Adobe Certified Professional in Visual & Motion Design', 'Adobe / Certiport', 'ADB-VMD-2023-9015', '2023-11-09', '0022048201');

-- 10. Pelatihan (7 baris)
INSERT INTO `pelatihan` (`id_pelatihan`, `nama_pelatihan`, `penyelenggara`, `tahun`, `durasi_jam`) VALUES
(1, 'Pelatihan Penyusunan LED & LKPS Akreditasi LAM INFOKOM', 'LAM INFOKOM & SPM UPI', 2024, 32),
(2, 'Workshop Generative AI & Large Language Models for Research', 'Direktorat Riset & Pengabdian UPI', 2025, 24),
(3, 'Pelatihan Applied Approach (AA) dan PEKERTI Lanjutan', 'LPMPP Universitas Pendidikan Indonesia', 2022, 48),
(4, 'Bootcamp Big Data Analytics & Cloud Computing', 'Kemenkominfo & AWS Academy', 2023, 40),
(5, 'Workshop Penulisan Artikel Ilmiah Bereputasi Scopus Q1', 'DPPM UPI', 2025, 16),
(6, 'Pelatihan Pengembangan Media Pembelajaran VR/AR Berbasis Unity', 'FPMIPA UPI', 2024, 28),
(7, 'Bimbingan Teknis Pengelolaan Kekayaan Intelektual & Paten', 'DJKI Kemenkumham RI', 2023, 20);

-- 11. Tugas Tambahan (20 baris, termasuk seluruh jabatan struktural resmi)
INSERT INTO `tugas_tambahan` (`id_tugas`, `nama_jabatan`, `nomor_sk`, `tanggal_mulai`, `tanggal_selesai`, `nidn`) VALUES
(1, 'Direktur Direktorat Penelitian dan Pengabdian kepada Masyarakat (DPPM) UPI (PAW 2025-2030)', 'SK-REK-UPI/114/2025', '2025-01-15', '2030-01-14', '0015087901'),
(2, 'Ketua Program Studi Pendidikan Ilmu Komputer (Jenjang S1 & S2, Masa Bakti 2025-2030)', 'SK-REK-UPI/208/2025', '2025-02-01', '2030-01-31', '0009117401'),
(3, 'Sekretaris Program Studi Pendidikan Ilmu Komputer (Jenjang S1 & S2, Masa Bakti 2025-2030)', 'SK-REK-UPI/209/2025', '2025-02-01', '2030-01-31', '0022048201'),
(4, 'Dosen Tetap (Guru Besar Pertama Bidang TIK di UPI & Salah Satu Pendiri Prodi Pendidikan Ilmu Komputer)', 'SK-REK-UPI/042/2020', '2020-01-01', NULL, '0025036601'),
(5, 'Dosen Tetap & Ketua Grup Riset Pembelajaran Kolaboratif / AI (Salah Satu Pendiri Prodi Pilkom)', 'SK-DEK-FPMIPA/088/2023', '2023-03-01', '2027-02-28', '0014056501'),
(6, 'Dosen Tetap & Ketua Grup Riset STEAM Model for Computer Science Learning (Salah Satu Pendiri Prodi Pilkom)', 'SK-DEK-FPMIPA/089/2023', '2023-03-01', '2027-02-28', '0018096701'),
(7, 'Peneliti Bidang Computational Linguistics / AI (Mantan Kepala Pusat Data UPI)', 'SK-DEK-FPMIPA/102/2024', '2024-01-10', '2028-01-09', '0012077602'),
(8, 'Kepala Pusat Data Universitas Pendidikan Indonesia', 'SK-REK-UPI/311/2019', '2019-06-01', '2023-05-31', '0012077602'),
(9, 'Ketua Tim Penyusun Borang Akreditasi LAM INFOKOM Prodi Ilmu Komputer', 'SK-DEK-FPMIPA/145/2023', '2023-01-15', '2024-06-30', '0015087901'),
(10, 'Ketua Senat Akademik Komisi Pengembangan Riset FPMIPA UPI', 'SK-SENAT-UPI/051/2022', '2022-04-01', '2026-03-31', '0025036601'),
(11, 'Reviewer Internal Hibah Penelitian dan Pengabdian DPPM UPI', 'SK-DPPM-UPI/077/2024', '2024-02-01', '2026-12-31', '0025036601'),
(12, 'Koordinator Bidang Kurikulum OBE Prodi Pendidikan Ilmu Komputer', 'SK-DEK-FPMIPA/210/2024', '2024-07-01', '2026-06-30', '0014056501'),
(13, 'Ketua Tim Pengembang Sistem Informasi Akademik Terpadu FPMIPA', 'SK-DEK-FPMIPA/064/2022', '2022-02-15', '2024-12-31', '0018096701'),
(14, 'Sekretaris Gugus Kendali Mutu (GKM) FPMIPA UPI', 'SK-DEK-FPMIPA/190/2023', '2023-09-01', '2025-08-31', '0009117401'),
(15, 'Koordinator Lab Komputer dan Multimedia Pendidikan Ilmu Komputer', 'SK-DEK-FPMIPA/118/2022', '2022-08-01', '2025-01-31', '0022048201'),
(16, 'Pembina Kemahasiswaan Himpunan Mahasiswa Ilmu Komputer (KEMAKOM)', 'SK-DEK-FPMIPA/095/2024', '2024-01-15', '2026-01-14', '0022048201'),
(17, 'Tim Ahli Pengelola Jurnal Ilmiah JUPITER / Curricula UPI', 'SK-REK-UPI/402/2024', '2024-05-01', '2027-04-30', '0015087901'),
(18, 'Koordinator Program MBKM & Magang Industri Prodi Ilmu Komputer', 'SK-DEK-FPMIPA/175/2024', '2024-08-01', '2026-07-31', '0012077602'),
(19, 'Panitia Seleksi Nasional Mahasiswa Baru (SNPMB) Sub-Panitia UPI', 'SK-REK-UPI/088/2025', '2025-01-20', '2025-09-30', '0014056501'),
(20, 'Koordinator PPG Bidang Studi Informatika FPMIPA UPI', 'SK-DEK-FPMIPA/221/2024', '2024-03-01', '2026-02-28', '0018096701');

-- 12. Dokumen Bukti (22 baris - dilengkapi file PDF nyata di uploads/dokumen/)
INSERT INTO `dokumen_bukti` (`id_dokumen`, `jenis_dokumen`, `nama_berkas`, `tanggal_unggah`, `status_verifikasi`, `catatan_verifikasi`, `nidn`, `id_periode`, `id_pengguna`) VALUES
(1, 'SK Jabatan Akademik', 'SK_GuruBesar_LalaSeptemRiza.pdf', '2025-02-10', 'Terverifikasi', 'Sesuai dokumen resmi Kemendikbudristek', '0015087901', 2, 1),
(2, 'SK Jabatan Struktural', 'SK_Direktur_DPPM_LalaSeptemRiza.pdf', '2025-02-12', 'Terverifikasi', 'Terverifikasi oleh Admin Prodi', '0015087901', 2, 1),
(3, 'Artikel Jurnal Internasional', 'JOTSE_2026_UnityVR_Wahyudin_Lala.pdf', '2026-04-15', 'Terverifikasi', 'DOI dan indeks Scopus Q1 valid', '0015087901', 2, 1),
(4, 'Ijazah Pendidikan Terakhir', 'Ijazah_S3_UKM_Prof_Munir.pdf', '2025-01-18', 'Terverifikasi', 'Legalisir lengkap', '0025036601', 1, 1),
(5, 'Sertifikat HKI', 'HKI_ARLEDU_2025_Prof_Munir.pdf', '2025-06-20', 'Terverifikasi', 'Nomor pencatatan DJKI terkonfirmasi', '0025036601', 1, 1),
(6, 'Laporan Penelitian', 'Laporan_Hilirisasi_AR_ASD_2024_Munir.pdf', '2025-03-05', 'Terverifikasi', 'Laporan akhir dan luaran lengkap', '0025036601', 1, 1),
(7, 'Laporan Pengabdian', 'Laporan_PKM_TangibleAI_2026_Munir.pdf', '2026-05-11', 'Menunggu', NULL, '0025036601', 5, NULL),
(8, 'Artikel Jurnal Nasional', 'JUKTISI_2026_IndoNanoT5_Yudi.pdf', '2026-03-14', 'Terverifikasi', 'Terindeks Sinta 4 valid', '0012077602', 2, 1),
(9, 'Artikel Jurnal Nasional', 'JUKTISI_2026_Blockchain_EVoting_Yudi.pdf', '2026-03-18', 'Terverifikasi', 'Bukti PDF dan DOI terlampir', '0012077602', 2, 1),
(10, 'SK Pengampu Kelas', 'SK_Mengajar_Genap_2025_Yudi.pdf', '2026-02-22', 'Menunggu', NULL, '0012077602', 2, NULL),
(11, 'Artikel Jurnal Nasional', 'JPIP_2026_DidacticDesign_Eka.pdf', '2026-06-10', 'Terverifikasi', 'Terverifikasi Sinta 3', '0014056501', 1, 1),
(12, 'Artikel Jurnal Nasional', 'Elinvo_2026_KolbAR_Eka.pdf', '2026-05-25', 'Terverifikasi', 'Volume dan halaman sesuai', '0014056501', 1, 1),
(13, 'Sertifikat Kompetensi', 'Sertifikat_Asesor_BNSP_Eka.pdf', '2025-08-04', 'Perlu Perbaikan', 'Mohon unggah scan halaman belakang kompetensi unit', '0014056501', 5, 1),
(14, 'Artikel Jurnal Nasional', 'EDUTIC_2026_Subnetting_Enjang.pdf', '2026-04-02', 'Terverifikasi', 'PDF lengkap terlampir', '0018096701', 1, 1),
(15, 'Artikel Jurnal Nasional', 'JurnalKependidikan_2025_HardwareAR_Enjang.pdf', '2025-10-12', 'Terverifikasi', 'Sinta 2 valid', '0018096701', 1, 1),
(16, 'SK Ketua Grup Riset', 'SK_GrupRiset_STEAM_Enjang.pdf', '2025-03-21', 'Menunggu', NULL, '0018096701', 5, NULL),
(17, 'SK Jabatan Struktural', 'SK_Kaprodi_Pilkom_Wahyudin_2025.pdf', '2025-02-15', 'Terverifikasi', 'SK Rektor UPI 2025-2030 valid', '0009117401', 1, 1),
(18, 'Sertifikat Asesor', 'Sertifikat_Asesor_LAMINFOKOM_Wahyudin.pdf', '2025-04-09', 'Terverifikasi', 'Masih berlaku hingga 2028', '0009117401', 3, 1),
(19, 'Laporan BKD', 'BKD_2025_2026_Ganjil_Wahyudin.pdf', '2026-01-30', 'Menunggu', NULL, '0009117401', 5, NULL),
(20, 'SK Jabatan Struktural', 'SK_Sekprodi_Pilkom_EkiNugraha_2025.pdf', '2025-02-15', 'Terverifikasi', 'SK Rektor UPI 2025-2030 valid', '0022048201', 1, 1),
(21, 'Artikel Jurnal Nasional', 'Curricula_2026_AINarrativeGame_Eki.pdf', '2026-05-28', 'Terverifikasi', 'Terverifikasi Sinta 3', '0022048201', 1, 1),
(22, 'Artikel Jurnal Nasional', 'INTEC_2026_GenAI_SelfEfficacy_Eki.pdf', '2026-08-19', 'Perlu Perbaikan', 'Lampiran halaman LOA/terbitan belum terbaca jelas', '0022048201', 5, 1);

-- 13. Mata Kuliah (15 baris - berdasarkan Subjects dosen + kurikulum UPI)
INSERT INTO `mata_kuliah` (`kode_mk`, `nama_mk`, `sks`, `id_prodi`) VALUES
('IK101', 'Discrete Mathematic', 3, 1),
('IK102', 'Informatic Logic', 3, 1),
('IK201', 'Programming Paradigm', 3, 2),
('IK202', 'Mobile Programming', 3, 2),
('IK203', 'Paralel and Distributed Computation', 3, 2),
('IK301', 'Machine Learning', 3, 2),
('IK302', 'Research Methodology', 2, 1),
('IK303', 'Human and Computer Interaction', 3, 1),
('IK304', 'Computer and Society', 2, 1),
('PK201', 'ICT Literacy and Learning Media', 3, 1),
('PK202', 'Learning Planning', 3, 1),
('PK203', 'Learning Evaluation', 3, 1),
('PK301', 'Information System and Education Management', 3, 1),
('PK302', 'Graphic Design & Animation', 3, 1),
('PK303', 'Audio and Video Processing Technique & E-Business', 3, 1);

-- 14. Kelas (24 baris across TA 2024/2025 & 2025/2026)
INSERT INTO `kelas` (`id_kelas`, `nama_kelas`, `jumlah_mahasiswa`, `kode_mk`, `id_ta`) VALUES
(1, 'Pilkom-A', 38, 'IK101', 3),
(2, 'Pilkom-B', 36, 'IK101', 3),
(3, 'Pilkom-A', 38, 'IK102', 3),
(4, 'Ilkom-A', 42, 'IK201', 3),
(5, 'Ilkom-B', 40, 'IK202', 3),
(6, 'Ilkom-A', 39, 'IK203', 4),
(7, 'Ilkom-A', 41, 'IK301', 4),
(8, 'Pilkom-A', 37, 'IK302', 4),
(9, 'Ilkom-A', 40, 'IK302', 4),
(10, 'Pilkom-A', 36, 'IK303', 4),
(11, 'Pilkom-A', 36, 'IK304', 4),
(12, 'Pilkom-A', 39, 'PK201', 3),
(13, 'Pilkom-A', 38, 'PK202', 3),
(14, 'Pilkom-A', 37, 'PK203', 4),
(15, 'Pilkom-A', 35, 'PK301', 4),
(16, 'Pilkom-A', 38, 'PK302', 3),
(17, 'Pilkom-A', 36, 'PK303', 4),
(18, 'Ilkom-A', 43, 'IK301', 5),
(19, 'Ilkom-B', 41, 'IK202', 5),
(20, 'Pilkom-A', 40, 'IK302', 5),
(21, 'Pilkom-A', 38, 'PK201', 5),
(22, 'Pilkom-A', 39, 'IK101', 5),
(23, 'Pilkom-A', 38, 'IK303', 6),
(24, 'Ilkom-A', 42, 'IK203', 6);

-- 15. Mahasiswa (20 baris - termasuk nama mahasiswa penulis pada paper dosen)
INSERT INTO `mahasiswa` (`nim`, `nama_mahasiswa`, `angkatan`, `id_prodi`) VALUES
('2201101', 'Alghaniyu Naufal Hamid', 2022, 2),
('2201102', 'Villeneuve Andhira Suwandhi', 2022, 2),
('2201103', 'Dwi Novia Al Husaeni', 2022, 1),
('2201104', 'Ghina Firdha Nabila', 2022, 1),
('2201105', 'Hassan Hidayatullah', 2022, 1),
('2201106', 'Dzulfikri Najmul Falah', 2022, 1),
('2201107', 'Yogi Prasetyo', 2022, 1),
('2201108', 'Johannes Alexander Putra', 2022, 1),
('2201109', 'Anthonio Akbar', 2022, 1),
('2201110', 'Rebina Putri Sonjaya', 2022, 2),
('2302201', 'Andre Rangga Gintara', 2023, 2),
('2302202', 'Muhammad Nursalman', 2023, 2),
('2302203', 'Rona Ully', 2023, 3),
('2302204', 'Siti Nurhayati', 2023, 3),
('2302205', 'Sesi Siti Inayah', 2023, 1),
('2403301', 'Rizky Rahman', 2024, 2),
('2403302', 'Nadia Kartika Sari', 2024, 1),
('2403303', 'Fajar Ramadhan Putra', 2024, 2),
('2501174', 'Saskia Kirana', 2025, 1),
('2501175', 'Alya Putri Maharani', 2025, 2);

-- 16. Tugas Akhir (20 baris)
INSERT INTO `tugas_akhir` (`id_tugas_akhir`, `judul_tugas_akhir`, `jenis`, `status`, `nim`) VALUES
(1, 'Peringkasan Otomatis Risalah Rapat DPR RI Menggunakan IndoNanoT5 dan LongT5 TGlobal', 'Skripsi', 'Selesai', '2201101'),
(2, 'Implementasi Blockchain Menggunakan Multi-Signature Approval dan Merkle Tree untuk Sistem E-Voting Pemilu', 'Skripsi', 'Selesai', '2201102'),
(3, 'Identifikasi Pola Risiko Akademik Mahasiswa Menggunakan Metode Association Rules Mining', 'Skripsi', 'Selesai', '2201103'),
(4, 'Analisis Sentimen Kebijakan Pendidikan Berbasis IndoBERT pada Media Sosial', 'Skripsi', 'Selesai', '2201104'),
(5, 'Didactic Design Implementation on Algorithms and Programming to Improve Computational Thinking', 'Skripsi', 'Selesai', '2201105'),
(6, 'Development of Web-Based Interactive Learning Media on Subnetting through Flipped Classroom', 'Skripsi', 'Selesai', '2201106'),
(7, 'Simulasi Jaringan Komputer Interaktif Berbasis Gamifikasi untuk Siswa SMK', 'Skripsi', 'Sidang', '2201107'),
(8, 'Interactive Multimedia Applying Problem-Based Learning to Enhance Problem-Solving Skills', 'Skripsi', 'Selesai', '2201108'),
(9, 'Improving Cognitive Learning Outcomes through Unity-Based Virtual Reality Media', 'Skripsi', 'Selesai', '2201109'),
(10, 'Predicting Student Depression Using Naive Bayes Model on Student Dataset', 'Skripsi', 'Selesai', '2201110'),
(11, 'Implementasi Random Forest untuk Deteksi Dini Dropout Mahasiswa FPMIPA', 'Skripsi', 'Sidang', '2302201'),
(12, 'Sistem Rekomendasi Pemilihan Topik Skripsi Berbasis Content-Based Filtering', 'Skripsi', 'Seminar', '2302202'),
(13, 'Development of Computer Hardware Learning Media Using Augmented Reality', 'Tesis', 'Selesai', '2302203'),
(14, 'Need Analysis of AI Narrative Game for Computational Thinking in Junior High School', 'Tesis', 'Sidang', '2302204'),
(15, 'Pengembangan Sistem Pembelajaran Adaptif Berbasis Gaya Belajar Kolb', 'Skripsi', 'Bimbingan', '2302205'),
(16, 'Rancang Bangun Sistem Informasi Manajemen Data Dosen dan Tri Dharma Berbasis Web', 'Skripsi', 'Bimbingan', '2403301'),
(17, 'Media Pembelajaran Struktur Data Berbasis Visualisasi Algoritma Interaktif', 'Skripsi', 'Bimbingan', '2403302'),
(18, 'Klasifikasi Citra Aksara Sunda Menggunakan Convolutional Neural Network', 'Skripsi', 'Seminar', '2403303'),
(19, 'Perancangan Basis Data Terintegrasi untuk Dukungan Akreditasi Program Studi', 'Tugas Akhir', 'Pengajuan', '2501174'),
(20, 'Analisis Performa Query Basis Data Relasional pada Sistem Informasi Akademik', 'Tugas Akhir', 'Pengajuan', '2501175');

-- 17. Beban Kerja Dosen (28 baris: 7 dosen x 4 semester)
-- status_kesimpulan otomatis dihitung oleh trigger trg_bkd_before_insert
INSERT INTO `beban_kerja_dosen` (`id_bkd`, `sks_pengajaran`, `sks_penelitian`, `sks_pengabdian`, `sks_penunjang`, `status_kesimpulan`, `nidn`, `id_ta`) VALUES
(1, 6.00, 4.00, 2.00, 3.00, 'Memenuhi', '0015087901', 3),
(2, 6.00, 4.00, 2.00, 2.00, 'Memenuhi', '0025036601', 3),
(3, 7.50, 3.50, 1.50, 2.00, 'Memenuhi', '0012077602', 3),
(4, 8.00, 3.00, 2.00, 2.00, 'Memenuhi', '0014056501', 3),
(5, 7.00, 3.00, 2.00, 2.00, 'Memenuhi', '0018096701', 3),
(6, 6.50, 3.50, 1.50, 3.00, 'Memenuhi', '0009117401', 3),
(7, 7.00, 3.00, 1.50, 2.50, 'Memenuhi', '0022048201', 3),
(8, 5.50, 5.00, 2.00, 4.00, 'Lebih', '0015087901', 4),
(9, 6.00, 4.50, 2.50, 2.50, 'Memenuhi', '0025036601', 4),
(10, 7.00, 4.00, 1.50, 2.00, 'Memenuhi', '0012077602', 4),
(11, 7.50, 3.00, 2.00, 2.00, 'Memenuhi', '0014056501', 4),
(12, 7.00, 3.50, 2.00, 2.00, 'Memenuhi', '0018096701', 4),
(13, 6.00, 4.00, 2.00, 3.50, 'Memenuhi', '0009117401', 4),
(14, 6.50, 3.50, 2.00, 3.00, 'Memenuhi', '0022048201', 4),
(15, 5.00, 5.00, 2.50, 4.50, 'Lebih', '0015087901', 5),
(16, 6.00, 4.00, 2.00, 2.50, 'Memenuhi', '0025036601', 5),
(17, 7.50, 4.00, 1.50, 2.00, 'Memenuhi', '0012077602', 5),
(18, 8.00, 2.50, 1.50, 2.00, 'Memenuhi', '0014056501', 5),
(19, 7.50, 3.00, 2.00, 2.00, 'Memenuhi', '0018096701', 5),
(20, 6.00, 4.00, 1.50, 4.00, 'Memenuhi', '0009117401', 5),
(21, 6.50, 3.50, 1.50, 3.50, 'Memenuhi', '0022048201', 5),
(22, 5.50, 4.50, 2.00, 4.00, 'Memenuhi', '0015087901', 6),
(23, 6.00, 4.00, 2.50, 2.00, 'Memenuhi', '0025036601', 6),
(24, 7.00, 4.00, 1.50, 1.50, 'Memenuhi', '0012077602', 6),
(25, 7.00, 2.00, 1.00, 1.00, 'Tidak Memenuhi', '0014056501', 6),
(26, 7.00, 3.50, 2.00, 2.00, 'Memenuhi', '0018096701', 6),
(27, 6.00, 4.00, 2.00, 4.50, 'Lebih', '0009117401', 6),
(28, 6.50, 4.00, 1.50, 3.50, 'Memenuhi', '0022048201', 6);

-- 18. Sumber Dana (6 baris)
INSERT INTO `sumber_dana` (`id_sumber_dana`, `nama_sumber`, `kategori`) VALUES
(1, 'DRTPM Kemendikbudristek (Penelitian Terapan/Dasar)', 'Pemerintah / Kemendikbudristek'),
(2, 'LPPM / DPPM Universitas Pendidikan Indonesia (Hibah UPI)', 'Internal PT'),
(3, 'Hibah Riset Kolaborasi FPMIPA UPI', 'Internal PT'),
(4, 'Kementerian Komunikasi dan Digital / Industri Teknologi', 'Industri / Swasta'),
(5, 'Kerjasama Riset Internasional (Erasmus+ / SEAMEO)', 'Luar Negeri'),
(6, 'Dana Mandiri Peneliti', 'Mandiri');

-- 19. Penelitian (22 baris - 18 judul asli Prof. Munir + 4 judul dari dosen lain)
INSERT INTO `penelitian` (`id_penelitian`, `judul_penelitian`, `tahun_pelaksanaan`, `besar_dana`, `id_sumber_dana`) VALUES
(1, 'Hilirisasi Model Augmented Reality untuk Meningkatkan Komunikasi Siswa Autism Spectrum Disorder (ASD)', 2024, 145000000.00, 1),
(2, 'PERSONAL LEARNING BERBASIS AUGMENTED REALITY UNTUK MENINGKATKAN KOMUNIKASI SOSIAL ANAK AUTIS', 2023, 120000000.00, 1),
(3, 'Model Pembelajaran Berbasis Augmented Reality Untuk Meningkatkan Keterampilan Membaca Siswa Dengan Autism Spectrum Disorder', 2022, 110000000.00, 1),
(4, 'Model Pembelajaran Berbasis Augmented Reality Untuk Meningkatkan Keterampilan Membaca Siswa Dengan Autism Spectrum Disorder (ASD): Studi Banding SLB Indonesia Dan Malaysia', 2022, 135000000.00, 5),
(5, 'Penelitian dengan melakukan kajian literatur teori kesuksesan sistem informasi elearning', 2022, 35000000.00, 2),
(6, 'Smart Campus: Virtual Campus Tour Berbasis Virtual Reality pada Perangkat Android', 2022, 48000000.00, 2),
(7, 'Software untuk mendeteksi level dan sebagai media pembelajaran siswa autis: Studi banding SLB Malaysia dan SLB Indonesia', 2021, 95000000.00, 5),
(8, 'Multimedia Pembelajaran Berbasis MEME dalam Pemecahan Masalah untuk Meningkatkan Motivasi Belajar', 2020, 42000000.00, 2),
(9, 'Software untuk mendeteksi level dan sebagai media pembelajaran siswa autis: Studi banding SLB Malaysia dan SLB Indonesia (Tahap Awal)', 2020, 88000000.00, 1),
(10, 'Machine Learning based Multimedia for Special Need Education in Improving CALISTUNG', 2019, 105000000.00, 1),
(11, 'Digital Learning Berbasis Intelligent Tutoring System dalam lingkungan Virtual 3D', 2018, 75000000.00, 1),
(12, 'Pengembangan Metoda dan Frameworks untuk Evaluasi Pembelajaran Berbasis Machine Learning Approaches', 2018, 65000000.00, 2),
(13, 'Pengembangan Metoda dan Frameworks untuk Evaluasi Pembelajaran Berbasis Machine Learning Approaches (Tahun 1)', 2017, 60000000.00, 2),
(14, 'Pengokohan Manajemen Sekolah Indonesia untuk Memenuhi Tuntutan Abad 21 melalui Penerapan Sistem Manajemen Sekolah Berbasis TIK Secara Terintegrasi', 2017, 80000000.00, 1),
(15, 'Pengembangan E-Learning Berbasis Teknologi Cloud Computing dalam Pembelajaran', 2015, 55000000.00, 2),
(16, 'PENGEMBANGAN E-LEARNING BERBASIS TEKNOLOGI CLOUD COMPUTING DALAM PEMBELAJARAN (Studi Kasus FPMIPA)', 2014, 45000000.00, 3),
(17, 'Pengokohan Manajemen Sekolah Indonesia untuk Memenuhi Tuntutan Abad 21 melalui Penerapan Sistem Manajemen Sekolah (SMS-TIK) Secara Terintegrasi', 2014, 70000000.00, 1),
(18, 'Model Multimedia untuk Pendidikan Berkebutuhan Khusus dalam Meningkatkan CALISTUNG', 2013, 50000000.00, 2),
(19, 'Peringkasan Otomatis Dokumen Pemerintahan Berbasis Transformer dan Computational Linguistics Indonesia', 2025, 92000000.00, 1),
(20, 'Adopsi Big Data Analytics dan Readiness pada Institusi Pendidikan Tinggi Berbasis Resource-Based Theory', 2025, 85000000.00, 2),
(21, 'Pengembangan Unity-Based Virtual Reality Learning Media untuk Peningkatan Hasil Belajar Kognitif Sistem Komputer', 2025, 78000000.00, 2),
(22, 'Desain Game Naratif Berbasis Generative AI untuk Penguatan Computational Thinking Siswa', 2025, 68000000.00, 3);

-- 20. Pengabdian Masyarakat (20 baris - 8 judul asli Prof. Munir + 12 kegiatan dosen lainnya)
INSERT INTO `pengabdian_masyarakat` (`id_pkm`, `judul_pkm`, `tahun_pelaksanaan`, `lokasi`, `besar_dana`, `id_sumber_dana`) VALUES
(1, 'Pengembangan Media Manipulatif Digital Tangible AI sebagai Sarana Peningkatan Literasi AI Guru dan Siswa di Sekolah Dasar', 2026, 'Kota Bandung, Jawa Barat', 45000000.00, 2),
(2, 'PEMANFAATAN TEKNOLOGI MULTIMEDIA UNTUK PENDIDIKAN BERKEBUTUHAN KHUSUS DALAM PEMBELAJARAN', 2025, 'SLB Negeri Cicendo Bandung', 38000000.00, 2),
(3, 'Seminar Pendidikan dan Projek Kepemimpinan Euforia', 2024, 'Universitas Pendidikan Indonesia, Bandung', 20000000.00, 3),
(4, 'Pengejawantahan Computational Thinking pada Pembelajaran Kurikulum Merdeka', 2023, 'SMAN 9 Bandung & MGMP Informatika', 32000000.00, 2),
(5, 'Pelatihan Guru dalam Mengembangkan Media Pembelajaran Cerdas untuk Mendukung Pembelajaran Abad 21', 2022, 'Kabupaten Bandung Barat', 30000000.00, 2),
(6, 'Reviewer dalam Kegiatan Monev Kemajuan Penelitian dan Pengabdian', 2022, 'LPPM UPI Bandung', 12000000.00, 2),
(7, 'Seminar dan Diskusi Tentang Media Pembelajaran Berbasis Teknologi Informasi dan Komunikasi untuk Guru-guru', 2018, 'Kota Cimahi', 18000000.00, 3),
(8, 'Seminar dan Workshop Pengabdian Pada Masyarakat Keluarga Mahasiswa Komputer di Desa Cinta Kec. Karang Tengah Kab. Garut', 2014, 'Desa Cinta, Kab. Garut, Jawa Barat', 22000000.00, 2),
(9, 'Pelatihan Penerapan Artificial Intelligence dan Data Analytics bagi Guru Informatika SMA/SMK', 2025, 'Kota Bandung', 35000000.00, 2),
(10, 'Pendampingan Implementasi Sistem E-Learning Terintegrasi dan Flipped Classroom di SMK Negeri 1 Cimahi', 2025, 'Kota Cimahi', 28000000.00, 2),
(11, 'Workshop Desain Multimedia Interaktif Berbasis Problem-Based Learning untuk Guru Produktif RPL', 2024, 'SMK Negeri 11 Bandung', 26000000.00, 3),
(12, 'Pengembangan Literasi Digital dan Keamanan Siber Berbasis Blockchain untuk Komunitas Sekolah', 2025, 'Kabupaten Sumedang', 25000000.00, 4),
(13, 'Pelatihan Pemrograman Python dan Pemodelan Machine Learning untuk Siswa Madrasah Aliyah', 2024, 'Kota Bandung', 24000000.00, 3),
(14, 'Implementasi Media Pembelajaran Virtual Reality Perangkat Keras Komputer di SMP Laboratorium UPI', 2024, 'Kampus UPI Bumi Siliwangi', 27500000.00, 2),
(15, 'Bimbingan Teknis Pembuatan Aset Animasi 2D/3D dan Video Edukasi untuk Guru SD', 2024, 'Kabupaten Purwakarta', 21000000.00, 3),
(16, 'Pendampingan Penyusunan Soal Bebras dan Computational Thinking Guru Matematika dan Informatika', 2023, 'Bandung Raya', 29000000.00, 1),
(17, 'Workshop Manajemen Sistem Informasi Sekolah dan Evaluasi Pembelajaran Daring', 2023, 'Kabupaten Subang', 23000000.00, 2),
(18, 'Pelatihan Pemanfaatan Generative AI Secara Etis untuk Penulisan Ilmiah Mahasiswa dan Guru', 2025, 'FPMIPA UPI Bandung', 19500000.00, 3),
(19, 'Pemberdayaan UMKM Digital melalui Pelatihan E-Business dan Kepatuhan Kebijakan Privasi Data', 2025, 'Kota Tasikmalaya', 33000000.00, 4),
(20, 'Pendampingan Pengembangan Media Augmented Reality untuk Guru IPA dan Informatika', 2025, 'Kabupaten Bandung', 31000000.00, 2);

-- 21. Media Publikasi (17 baris sesuai jurnal asli di file artikel dosen)
INSERT INTO `media_publikasi` (`id_media`, `nama_media`, `issn`, `jenis_media`, `peringkat_indeks`) VALUES
(1, 'Journal of Innovation and Research in Primary Education (JIRPE)', '2829-775X', 'Jurnal Nasional', 'Sinta 3'),
(2, 'ARRUS Journal of Social Sciences and Humanities', '2807-3010', 'Jurnal Nasional', 'Sinta 2'),
(3, 'Research in Education, Technology, and Multiculture (RIETM)', '3025-6763', 'Jurnal Internasional', 'Terindeks Internasional'),
(4, 'Journal of Technology and Science Education (JOTSE)', '2014-5349', 'Jurnal Internasional', 'Scopus Q1'),
(5, 'Jurnal Komputer Teknologi Informasi Sistem Komputer (JUKTISI)', '2962-3022', 'Jurnal Nasional', 'Sinta 4'),
(6, 'Jurnal Teknologi Informasi dan Ilmu Komputer (JTIIK)', '2355-7699', 'Jurnal Nasional', 'Sinta 2'),
(7, 'Jurnal Penelitian Ilmu Pendidikan (JPIP)', '1979-9594', 'Jurnal Nasional', 'Sinta 3'),
(8, 'Elinvo (Electronics, Informatics, and Vocational Education)', '2580-6424', 'Jurnal Nasional', 'Sinta 2'),
(9, 'Jurnal Kursor', '0216-0544', 'Jurnal Nasional', 'Sinta 3'),
(10, 'EDUTIC: Jurnal Ilmiah Pendidikan dan Informatika', '2407-4489', 'Jurnal Nasional', 'Sinta 3'),
(11, 'Jurnal Kependidikan: Jurnal Hasil Penelitian dan Kajian Kepustakaan', '2442-7667', 'Jurnal Nasional', 'Sinta 2'),
(12, 'Bit-Tech (Binary Digital - Technology)', '2622-271X', 'Jurnal Nasional', 'Sinta 4'),
(13, 'Infinity Journal of Mathematics Education', '2089-6867', 'Jurnal Nasional', 'Sinta 2'),
(14, 'Jurnal Prima Edukasia', '2338-4743', 'Jurnal Nasional', 'Sinta 2'),
(15, 'Curricula: Journal of Curriculum Development', '2830-7917', 'Jurnal Nasional', 'Sinta 3'),
(16, 'Information Technology Education Journal (INTEC)', '2809-7971', 'Jurnal Nasional', 'Sinta 2'),
(17, 'JENTIK: Jurnal Pendidikan Teknologi Informasi dan Komunikasi', '2963-1963', 'Jurnal Nasional', 'Sinta 2');

-- 22. Publikasi (20 baris - publikasi nyata dari 7 dosen + tambahan relevan)
INSERT INTO `publikasi` (`id_publikasi`, `judul_publikasi`, `tahun_terbit`, `doi`, `id_media`) VALUES
(1, 'The Influence of Principal Instructional Leadership and Teacher Work Motivation on Elementary School Teacher Teaching Performance', 2026, '10.56916/jirpe.v5i1.3117', 1),
(2, 'Understanding Privacy Policy Compliance in Digital SMEs: The Role of TOE Factors, Compliance Readiness, and BPM Capability', 2026, '10.35877/soshum5132', 2),
(3, 'A Big Data Analytics Adoption Model in Private Higher Education Institutions: Integrating Technology Readiness and Resource-Based Theory', 2026, '10.61436/rietm/v5i3.pp349-363', 3),
(4, 'Improving Students Cognitive Learning Outcomes in Computer Systems Learning through Unity-Based Virtual Reality Media', 2026, '10.3926/jotse.3677', 4),
(5, 'Peringkasan Otomatis Risalah Rapat DPR RI Menggunakan IndoNanoT5 dan LongT5 TGlobal', 2026, '10.62712/juktisi.v4i3.772', 5),
(6, 'Implementasi Blockchain Menggunakan Multi-Signature Approval dan Merkle Tree untuk Sistem E-Voting Pemilu', 2026, '10.62712/juktisi.v4i3.782', 5),
(7, 'Identifikasi Pola Risiko Akademik dan Rekomendasi Peningkatan Kinerja Mahasiswa Menggunakan Metode Association Rules Mining', 2026, '10.25126/jtiik.134', 6),
(8, 'Didactic Design Implementation on Algorithms and Programming to Improve Students High School Computational Thinking', 2026, '10.21831/jpip.v19i1.94345', 7),
(9, 'Development of Augmented Reality Learning System Based on Kolb Experimental Learning Model', 2026, '10.21831/elinvo.v11i1.90265', 8),
(10, 'Implementation of Problem-Based Learning Multimedia with Find and Sort QR Code Games to Improve Student Computational Thinking Skills', 2023, '10.21107/kursor.v12i2.343', 9),
(11, 'Development of a Web-Based Interactive Learning Media to Improve Students Conceptual Understanding of Subnetting through Flipped Classroom', 2026, '10.21107/edutic.v13i2.34695', 10),
(12, 'Development of Computer Hardware Learning Media Using Augmented Reality: A Study on Student Engagement and Understanding', 2025, '10.33394/jk.v11i3.17029', 11),
(13, 'Design and Develop Interactive Multimedia Applying Problem-Based Learning to Enhance Problem-Solving Skills', 2024, '10.32877/bt.v6i3.1207', 12),
(14, 'Association Among Mathematical Critical Thinking Skill, Communication, and Curiosity Attitude as the Impact of PBLCCS in Number Theory Course', 2018, '10.22460/infinity.v7i1.p15-24', 13),
(15, 'The Effects of Contextual Group Guided Discovery Learning on Students Mathematical Understanding and Reasoning', 2020, '10.21831/jpe.v8i2.33059', 14),
(16, 'Need Analysis of AI Narrative Game for Computational Thinking', 2026, '10.17509/curricula.v5i2.602', 15),
(17, 'Generative Artificial Intelligence Use, AI Self-Efficacy, and Higher Order Thinking Skills Among Education Students in Indonesia', 2026, '10.59562/intec.v5i3.12693', 16),
(18, 'Predicting Student Depression Using the Naive Bayes Model on the Student Depression Dataset from Kaggle', 2025, '10.58723/jentik.v4i1.448', 17),
(19, 'Machine Learning Optimization for Educational Data Mining in Higher Education Accreditation Readiness', 2024, '10.3926/jotse.2981', 4),
(20, 'Framework Evaluasi E-Learning Terpadu untuk Peningkatan Mutu Pembelajaran Ilmu Komputer', 2023, '10.25126/jtiik.2023107', 6);

-- 23. HKI (30 baris - 30 karya HKI asli Prof. Dr. Munir, M.IT. sesuai dokumen dosen)
INSERT INTO `hki` (`id_hki`, `judul_hki`, `jenis_hki`, `nomor_pencatatan`, `tahun`) VALUES
(1, 'Sistem Manajemen Sekolah Berbasis Keunggulan (SMBK) jenjang SMA', 'Hak Cipta Nasional', 'EC00201400101', 2014),
(2, 'Sistem Manajemen Sekolah Berbasis Keunggulan (SMBK) jenjang SMP', 'Hak Cipta Nasional', 'EC00201400102', 2014),
(3, 'Sistem Pembelajaran Online Terpadu (SPOT)', 'Hak Cipta Nasional', 'EC00201400103', 2014),
(4, 'Multimedia in Education for Special Education (MESE)', 'Hak Cipta Nasional', 'EC00201500201', 2015),
(5, 'Pembelajaran Multimedia Interaktif (PAMINTER)', 'Hak Cipta Nasional', 'EC00201500202', 2015),
(6, 'Sistem Informasi Manajemen Pendidikan (SIMPEN)', 'Hak Cipta Nasional', 'EC00201500203', 2015),
(7, 'Sistem Informasi Nilai Online (SINO)', 'Hak Cipta Nasional', 'EC00201500204', 2015),
(8, 'Sistem Input Nilai Dosen Online (SINNDO)', 'Hak Cipta Nasional', 'EC00201500205', 2015),
(9, 'Sistem Kurikulum Online', 'Hak Cipta Nasional', 'EC00201500206', 2015),
(10, 'Sistem Penilaian Mahasiswa Terhadap Kinerja Dosen Mengajar', 'Hak Cipta Nasional', 'EC00201500207', 2015),
(11, 'Sistem Penilaian Mahasiswa Terhadap Kinerja Dosen', 'Hak Cipta Nasional', 'EC00201500208', 2015),
(12, 'Sistem Penjadwalan Perkuliahan Online Terintegrasi Dengan SIAK', 'Hak Cipta Nasional', 'EC00201500209', 2015),
(13, 'Sistem Penjadwalan Perkuliahan Online', 'Hak Cipta Nasional', 'EC00201500210', 2015),
(14, 'Sistem Perwalian dan Kontrak Kuliah Online (Versi 1)', 'Hak Cipta Nasional', 'EC00201500211', 2015),
(15, 'Sistem Perwalian dan Kontrak Kuliah Online (Versi 2)', 'Hak Cipta Nasional', 'EC00201500212', 2015),
(16, 'Kurikulum berbasis Teknologi Informasi dan Komunikasi', 'Hak Cipta Nasional', 'EC00201600301', 2016),
(17, 'Aplikasi Ujian Online', 'Hak Cipta Nasional', 'EC00201700401', 2017),
(18, 'SPMBTIVLE: Sistem Pembelajaran Berbasis MBTI Dalam Lingkungan Pembelajaran Virtual', 'Hak Cipta Nasional', 'EC00201800501', 2018),
(19, 'Sulira', 'Hak Cipta Nasional', 'EC00201900601', 2019),
(20, 'Aku Senang Membaca', 'Hak Cipta Nasional', 'EC00202000701', 2020),
(21, 'GBCalistung: Sistem Pembelajaran Membaca Menulis Dan Berhitung Untuk Anak Autis Dengan Pendekatan Game dan Applied Behavior Analysis', 'Hak Cipta Nasional', 'EC00202000702', 2020),
(22, 'MEMEL: Multimedia Pembelajaran Berbasis MEME Yang Mengintegrasikan Hiburan Dalam Pembelajaran', 'Hak Cipta Nasional', 'EC00202000703', 2020),
(23, 'AIBCalistung: Sistem Pembelajaran Membaca Menulis Dan Berhitung Untuk Anak Autis Dengan Sistem Pakar, ABA, dan PECS', 'Hak Cipta Nasional', 'EC00202100801', 2021),
(24, 'VCTUPI: Virtual Campus Tour Berbasis Virtual Reality Dengan Bantuan Kamera 360 Derajat', 'Hak Cipta Nasional', 'EC00202200901', 2022),
(25, 'ALFATISTY: Aplikasi Pengenalan Alfabet Untuk Anak Autis Berbasis Virtual Reality', 'Hak Cipta Nasional', 'EC00202301001', 2023),
(26, 'Angklung - Ambisonic 1st Order', 'Hak Cipta Nasional', 'EC00202401101', 2024),
(27, 'Gamelan Degung - Ambisonic 1st Order', 'Hak Cipta Nasional', 'EC00202401102', 2024),
(28, 'ARLEDU: Augmented Reality Learning Education', 'Hak Cipta Nasional', 'EC00202501201', 2025),
(29, 'Sistem Nilai Secara Online (SINO) - Pencatatan Internasional', 'Hak Cipta Internasional', 'INT-002015-SINO', 2015),
(30, 'Sistem Input Nilai Dosen Secara Online (SINDO).073284', 'Hak Cipta Internasional', 'INT-002015-073284', 2015);

-- ============================================================================
-- 10 TABEL PENGHUBUNG RELASI MANY-TO-MANY
-- ============================================================================

-- 24. Riwayat Jabatan Fungsional (23 baris)
INSERT INTO `riwayat_jabatan_fungsional` (`nidn`, `id_jabfung`, `tmt_jabatan`, `nomor_sk`) VALUES
('0015087901', 2, '2006-03-01', 'SK-JF/2006/101'),
('0015087901', 3, '2011-04-01', 'SK-JF/2011/202'),
('0015087901', 4, '2017-08-01', 'SK-JF/2017/305'),
('0015087901', 5, '2022-10-01', 'SK-GB-KEMDIKBUD/2022/089'),
('0025036601', 2, '1996-02-01', 'SK-JF/1996/014'),
('0025036601', 3, '2002-05-01', 'SK-JF/2002/044'),
('0025036601', 4, '2006-07-01', 'SK-JF/2006/078'),
('0025036601', 5, '2011-01-01', 'SK-GB-KEMDIKNAS/2011/005'),
('0012077602', 2, '2005-03-01', 'SK-JF/2005/112'),
('0012077602', 3, '2010-06-01', 'SK-JF/2010/218'),
('0012077602', 4, '2020-09-01', 'SK-JF/2020/412'),
('0014056501', 2, '1995-04-01', 'SK-JF/1995/033'),
('0014056501', 3, '2004-08-01', 'SK-JF/2004/152'),
('0014056501', 4, '2015-10-01', 'SK-JF/2015/391'),
('0018096701', 2, '1997-05-01', 'SK-JF/1997/056'),
('0018096701', 3, '2006-09-01', 'SK-JF/2006/188'),
('0018096701', 4, '2020-02-01', 'SK-JF/2020/405'),
('0009117401', 2, '2006-06-01', 'SK-JF/2006/141'),
('0009117401', 3, '2012-07-01', 'SK-JF/2012/264'),
('0009117401', 4, '2019-11-01', 'SK-JF/2019/388'),
('0022048201', 2, '2011-03-01', 'SK-JF/2011/177'),
('0022048201', 3, '2016-05-01', 'SK-JF/2016/299'),
('0022048201', 4, '2023-08-01', 'SK-JF/2023/451');

-- 25. Keahlian Dosen (24 baris)
INSERT INTO `keahlian_dosen` (`nidn`, `id_keahlian`) VALUES
('0015087901', 1), ('0015087901', 2), ('0015087901', 5), ('0015087901', 12),
('0025036601', 3), ('0025036601', 11), ('0025036601', 12),
('0012077602', 4), ('0012077602', 5), ('0012077602', 2),
('0014056501', 6), ('0014056501', 2), ('0014056501', 3),
('0018096701', 7), ('0018096701', 8), ('0018096701', 3),
('0009117401', 3), ('0009117401', 9), ('0009117401', 11),
('0022048201', 10), ('0022048201', 3), ('0022048201', 9), ('0022048201', 2), ('0015087901', 10);

-- 26. Peserta Pelatihan (20 baris)
INSERT INTO `peserta_pelatihan` (`nidn`, `id_pelatihan`, `nomor_sertifikat`) VALUES
('0015087901', 1, 'CERT-LAM-2024-001'),
('0015087901', 2, 'CERT-GAI-2025-001'),
('0015087901', 4, 'CERT-BDA-2023-001'),
('0015087901', 5, 'CERT-SCP-2025-001'),
('0025036601', 1, 'CERT-LAM-2024-002'),
('0025036601', 5, 'CERT-SCP-2025-002'),
('0025036601', 7, 'CERT-HKI-2023-002'),
('0012077602', 2, 'CERT-GAI-2025-003'),
('0012077602', 4, 'CERT-BDA-2023-003'),
('0012077602', 5, 'CERT-SCP-2025-003'),
('0014056501', 1, 'CERT-LAM-2024-004'),
('0014056501', 3, 'CERT-AA-2022-004'),
('0014056501', 6, 'CERT-VR-2024-004'),
('0018096701', 1, 'CERT-LAM-2024-005'),
('0018096701', 3, 'CERT-AA-2022-005'),
('0018096701', 6, 'CERT-VR-2024-005'),
('0009117401', 1, 'CERT-LAM-2024-006'),
('0009117401', 6, 'CERT-VR-2024-006'),
('0022048201', 1, 'CERT-LAM-2024-007'),
('0022048201', 2, 'CERT-GAI-2025-007');

-- 27. Pengampu Kelas (28 baris)
INSERT INTO `pengampu_kelas` (`nidn`, `id_kelas`, `peran_pengampu`, `sks_ekuivalen`) VALUES
('0014056501', 1, 'Koordinator', 3.00),
('0014056501', 2, 'Pengampu Utama', 3.00),
('0014056501', 3, 'Pengampu Utama', 3.00),
('0012077602', 4, 'Koordinator', 3.00),
('0012077602', 5, 'Pengampu Utama', 3.00),
('0012077602', 6, 'Pengampu Utama', 1.50),
('0015087901', 6, 'Koordinator', 1.50),
('0015087901', 7, 'Koordinator', 3.00),
('0025036601', 8, 'Koordinator', 2.00),
('0015087901', 9, 'Pengampu Utama', 2.00),
('0009117401', 10, 'Koordinator', 3.00),
('0009117401', 11, 'Pengampu Utama', 2.00),
('0018096701', 12, 'Koordinator', 1.50),
('0009117401', 12, 'Anggota Tim Teaching', 1.50),
('0014056501', 13, 'Pengampu Utama', 3.00),
('0018096701', 14, 'Koordinator', 3.00),
('0018096701', 15, 'Pengampu Utama', 3.00),
('0022048201', 16, 'Koordinator', 3.00),
('0022048201', 17, 'Pengampu Utama', 3.00),
('0015087901', 18, 'Koordinator', 3.00),
('0012077602', 19, 'Pengampu Utama', 3.00),
('0025036601', 20, 'Koordinator', 2.00),
('0018096701', 21, 'Koordinator', 1.50),
('0009117401', 21, 'Anggota Tim Teaching', 1.50),
('0014056501', 22, 'Pengampu Utama', 3.00),
('0009117401', 23, 'Koordinator', 3.00),
('0015087901', 24, 'Koordinator', 1.50),
('0012077602', 24, 'Anggota Tim Teaching', 1.50);

-- 28. Pembimbing Tugas Akhir (28 baris)
INSERT INTO `pembimbing_tugas_akhir` (`nidn`, `id_tugas_akhir`, `peran_pembimbing`) VALUES
('0012077602', 1, 'Pembimbing 1'),
('0015087901', 1, 'Pembimbing 2'),
('0012077602', 2, 'Pembimbing 1'),
('0025036601', 3, 'Pembimbing 1'),
('0009117401', 3, 'Pembimbing 2'),
('0012077602', 4, 'Pembimbing 1'),
('0014056501', 5, 'Pembimbing 1'),
('0018096701', 6, 'Pembimbing 1'),
('0018096701', 7, 'Pembimbing 1'),
('0022048201', 7, 'Pembimbing 2'),
('0018096701', 8, 'Pembimbing 1'),
('0009117401', 8, 'Pembimbing 2'),
('0009117401', 9, 'Pembimbing 1'),
('0022048201', 9, 'Pembimbing 2'),
('0015087901', 10, 'Pembimbing 1'),
('0022048201', 10, 'Pembimbing 2'),
('0015087901', 11, 'Pembimbing 1'),
('0012077602', 12, 'Pembimbing 1'),
('0018096701', 13, 'Pembimbing 1'),
('0022048201', 14, 'Pembimbing 1'),
('0025036601', 14, 'Pembimbing 2'),
('0014056501', 15, 'Pembimbing 1'),
('0022048201', 16, 'Pembimbing 1'),
('0014056501', 17, 'Pembimbing 1'),
('0015087901', 18, 'Pembimbing 1'),
('0025036601', 19, 'Pembimbing 1'),
('0009117401', 19, 'Pembimbing 2'),
('0012077602', 20, 'Pembimbing 1');

-- 29. Anggota Penelitian (36 baris)
INSERT INTO `anggota_penelitian` (`nidn`, `id_penelitian`, `peran`) VALUES
('0025036601', 1, 'Ketua'), ('0009117401', 1, 'Anggota'), ('0022048201', 1, 'Anggota'),
('0025036601', 2, 'Ketua'), ('0014056501', 2, 'Anggota'),
('0025036601', 3, 'Ketua'), ('0018096701', 3, 'Anggota'),
('0025036601', 4, 'Ketua'), ('0015087901', 4, 'Anggota'),
('0025036601', 5, 'Ketua'),
('0025036601', 6, 'Ketua'), ('0022048201', 6, 'Anggota'),
('0025036601', 7, 'Ketua'), ('0009117401', 7, 'Anggota'),
('0025036601', 8, 'Ketua'),
('0025036601', 9, 'Ketua'),
('0025036601', 10, 'Ketua'), ('0015087901', 10, 'Anggota'),
('0025036601', 11, 'Ketua'), ('0014056501', 11, 'Anggota'),
('0025036601', 12, 'Ketua'),
('0025036601', 13, 'Ketua'),
('0025036601', 14, 'Ketua'), ('0018096701', 14, 'Anggota'),
('0025036601', 15, 'Ketua'),
('0025036601', 16, 'Ketua'),
('0025036601', 17, 'Ketua'),
('0025036601', 18, 'Ketua'),
('0012077602', 19, 'Ketua'), ('0015087901', 19, 'Anggota'),
('0015087901', 20, 'Ketua'), ('0025036601', 20, 'Anggota'),
('0009117401', 21, 'Ketua'), ('0022048201', 21, 'Anggota'), ('0015087901', 21, 'Anggota'),
('0022048201', 22, 'Ketua');

-- 30. Anggota Pengabdian (32 baris)
INSERT INTO `anggota_pengabdian` (`nidn`, `id_pkm`, `peran`) VALUES
('0025036601', 1, 'Ketua'), ('0022048201', 1, 'Anggota'),
('0025036601', 2, 'Ketua'), ('0009117401', 2, 'Anggota'),
('0025036601', 3, 'Ketua'),
('0025036601', 4, 'Ketua'), ('0014056501', 4, 'Anggota'),
('0025036601', 5, 'Ketua'), ('0018096701', 5, 'Anggota'),
('0025036601', 6, 'Ketua'),
('0025036601', 7, 'Ketua'),
('0025036601', 8, 'Ketua'), ('0014056501', 8, 'Anggota'),
('0015087901', 9, 'Ketua'), ('0012077602', 9, 'Anggota'),
('0018096701', 10, 'Ketua'), ('0022048201', 10, 'Anggota'),
('0014056501', 11, 'Ketua'), ('0018096701', 11, 'Anggota'),
('0012077602', 12, 'Ketua'),
('0015087901', 13, 'Ketua'),
('0009117401', 14, 'Ketua'), ('0022048201', 14, 'Anggota'),
('0022048201', 15, 'Ketua'),
('0014056501', 16, 'Ketua'), ('0009117401', 16, 'Anggota'),
('0018096701', 17, 'Ketua'),
('0022048201', 18, 'Ketua'), ('0015087901', 18, 'Anggota'),
('0025036601', 19, 'Ketua'), ('0015087901', 19, 'Anggota'),
('0009117401', 20, 'Ketua');

-- 31. Penulis Publikasi (29 baris - urutan penulis persis sesuai artikel dosen)
INSERT INTO `penulis_publikasi` (`nidn`, `id_publikasi`, `urutan_penulis`) VALUES
('0025036601', 1, 2),
('0025036601', 2, 2),
('0015087901', 3, 2), ('0025036601', 3, 5),
('0009117401', 4, 1), ('0022048201', 4, 3), ('0015087901', 4, 4),
('0012077602', 5, 2),
('0012077602', 6, 2),
('0025036601', 7, 3), ('0009117401', 7, 4), ('0012077602', 7, 5), ('0015087901', 7, 7),
('0014056501', 8, 2),
('0014056501', 9, 4),
('0014056501', 10, 2),
('0018096701', 11, 2),
('0018096701', 12, 2),
('0018096701', 13, 2), ('0009117401', 13, 4),
('0009117401', 14, 2),
('0009117401', 15, 2),
('0022048201', 16, 2), ('0025036601', 16, 3),
('0022048201', 17, 3),
('0015087901', 18, 3), ('0022048201', 18, 5),
('0015087901', 19, 1), ('0012077602', 20, 1);

-- 32. Pencipta HKI (38 baris - seluruh 30 HKI Prof. Munir + kolaborator dosen UPI)
INSERT INTO `pencipta_hki` (`nidn`, `id_hki`, `urutan_pencipta`) VALUES
('0025036601', 1, 1),
('0025036601', 2, 1),
('0025036601', 3, 1), ('0014056501', 3, 2),
('0025036601', 4, 1),
('0025036601', 5, 1),
('0025036601', 6, 1), ('0018096701', 6, 2),
('0025036601', 7, 1), ('0012077602', 7, 2),
('0025036601', 8, 1), ('0012077602', 8, 2),
('0025036601', 9, 1),
('0025036601', 10, 1),
('0025036601', 11, 1),
('0025036601', 12, 1),
('0025036601', 13, 1),
('0025036601', 14, 1),
('0025036601', 15, 1),
('0025036601', 16, 1),
('0025036601', 17, 1), ('0009117401', 17, 2),
('0025036601', 18, 1),
('0025036601', 19, 1),
('0025036601', 20, 1),
('0025036601', 21, 1),
('0025036601', 22, 1),
('0025036601', 23, 1),
('0025036601', 24, 1), ('0022048201', 24, 2),
('0025036601', 25, 1),
('0025036601', 26, 1),
('0025036601', 27, 1),
('0025036601', 28, 1), ('0009117401', 28, 2), ('0022048201', 28, 3),
('0025036601', 29, 1),
('0025036601', 30, 1);

-- 33. Mahasiswa Peserta Penelitian (22 baris)
INSERT INTO `mahasiswa_peserta_penelitian` (`id_penelitian`, `nim`, `peran`) VALUES
(1, '2201103', 'Asisten Peneliti'),
(1, '2201109', 'Pengembang Perangkat Lunak'),
(2, '2201104', 'Pengumpul Data'),
(3, '2201105', 'Asisten Peneliti'),
(4, '2302203', 'Asisten Peneliti'),
(5, '2201106', 'Pengumpul Data'),
(6, '2201108', 'Pengembang Perangkat Lunak'),
(7, '2302204', 'Asisten Peneliti'),
(8, '2201107', 'Pengembang Perangkat Lunak'),
(10, '2201110', 'Asisten Peneliti'),
(11, '2302205', 'Pengembang Perangkat Lunak'),
(14, '2201103', 'Enumerator'),
(19, '2201101', 'Asisten Peneliti'),
(19, '2201102', 'Pengembang Perangkat Lunak'),
(19, '2302201', 'Pengumpul Data'),
(20, '2302202', 'Asisten Peneliti'),
(20, '2403303', 'Pengumpul Data'),
(21, '2201109', 'Pengembang Perangkat Lunak'),
(21, '2403301', 'Asisten Peneliti'),
(22, '2302204', 'Asisten Peneliti'),
(22, '2403302', 'Pengembang Perangkat Lunak'),
(22, '2501174', 'Enumerator');
