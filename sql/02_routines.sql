-- ============================================================================
-- SIMPATI UPI - Views, Triggers, dan Stored Procedures
-- ============================================================================

USE `db_simpati_upi`;

DROP VIEW IF EXISTS `v_profil_lengkap_dosen`;
DROP VIEW IF EXISTS `v_rekap_bimbingan_dosen`;
DROP VIEW IF EXISTS `v_rekap_publikasi_tahunan`;
DROP VIEW IF EXISTS `v_rekap_penelitian_sumber_dana`;
DROP VIEW IF EXISTS `v_rekap_kinerja_dosen`;

-- View 1: Profil lengkap dosen beserta jabatan fungsional terakhir & pendidikan tertinggi
CREATE VIEW `v_profil_lengkap_dosen` AS
SELECT
  d.nidn,
  d.nama_dosen,
  d.status_kepegawaian,
  d.email,
  ps.id_prodi,
  ps.nama_prodi,
  ps.jenjang AS jenjang_prodi,
  COALESCE(
    (SELECT jf.nama_jabfung
     FROM riwayat_jabatan_fungsional rjf
     JOIN jabatan_fungsional jf ON jf.id_jabfung = rjf.id_jabfung
     WHERE rjf.nidn = d.nidn
     ORDER BY rjf.tmt_jabatan DESC, jf.angka_kredit_min DESC
     LIMIT 1),
    'Tenaga Pengajar'
  ) AS jabatan_fungsional_terakhir,
  COALESCE(
    (SELECT rp.jenjang
     FROM riwayat_pendidikan rp
     WHERE rp.nidn = d.nidn
     ORDER BY FIELD(rp.jenjang, 'S3', 'S2', 'Profesi', 'S1', 'D4') ASC, rp.tahun_lulus DESC
     LIMIT 1),
    '-'
  ) AS pendidikan_terakhir
FROM dosen d
JOIN program_studi ps ON ps.id_prodi = d.id_prodi;

-- View 2: Rekapitulasi bimbingan tugas akhir per dosen (JOIN + Agregat)
CREATE VIEW `v_rekap_bimbingan_dosen` AS
SELECT
  d.nidn,
  d.nama_dosen,
  ps.nama_prodi,
  ps.jenjang AS jenjang_prodi,
  COUNT(pta.id_tugas_akhir) AS total_bimbingan,
  SUM(CASE WHEN pta.peran_pembimbing = 'Pembimbing 1' THEN 1 ELSE 0 END) AS jumlah_pembimbing_1,
  SUM(CASE WHEN pta.peran_pembimbing = 'Pembimbing 2' THEN 1 ELSE 0 END) AS jumlah_pembimbing_2,
  SUM(CASE WHEN ta.status = 'Selesai' THEN 1 ELSE 0 END) AS jumlah_selesai,
  SUM(CASE WHEN ta.status <> 'Selesai' THEN 1 ELSE 0 END) AS jumlah_aktif
FROM dosen d
JOIN program_studi ps ON ps.id_prodi = d.id_prodi
LEFT JOIN pembimbing_tugas_akhir pta ON pta.nidn = d.nidn
LEFT JOIN tugas_akhir ta ON ta.id_tugas_akhir = pta.id_tugas_akhir
GROUP BY d.nidn, d.nama_dosen, ps.nama_prodi, ps.jenjang;

-- View 3: Rekapitulasi publikasi per tahun berdasarkan peringkat media (JOIN + Agregat)
CREATE VIEW `v_rekap_publikasi_tahunan` AS
SELECT
  p.tahun_terbit,
  m.jenis_media,
  m.peringkat_indeks,
  COUNT(p.id_publikasi) AS jumlah_publikasi
FROM publikasi p
JOIN media_publikasi m ON m.id_media = p.id_media
GROUP BY p.tahun_terbit, m.jenis_media, m.peringkat_indeks;

-- View 4: Rekapitulasi penelitian dan dana berdasarkan sumber dana (JOIN + Agregat)
CREATE VIEW `v_rekap_penelitian_sumber_dana` AS
SELECT
  sd.id_sumber_dana,
  sd.nama_sumber,
  sd.kategori,
  COUNT(pen.id_penelitian) AS jumlah_penelitian,
  COALESCE(SUM(pen.besar_dana), 0) AS total_dana,
  COALESCE(AVG(pen.besar_dana), 0) AS rata_dana
FROM sumber_dana sd
LEFT JOIN penelitian pen ON pen.id_sumber_dana = sd.id_sumber_dana
GROUP BY sd.id_sumber_dana, sd.nama_sumber, sd.kategori;

-- View 5: Ringkasan kinerja Tri Dharma per dosen
CREATE VIEW `v_rekap_kinerja_dosen` AS
SELECT
  d.nidn,
  d.nama_dosen,
  ps.nama_prodi,
  (SELECT COUNT(*) FROM pengampu_kelas pk WHERE pk.nidn = d.nidn) AS total_kelas,
  (SELECT COUNT(*) FROM pembimbing_tugas_akhir pta WHERE pta.nidn = d.nidn) AS total_bimbingan,
  (SELECT COUNT(*) FROM anggota_penelitian ap WHERE ap.nidn = d.nidn) AS total_penelitian,
  (SELECT COUNT(*) FROM anggota_pengabdian apkm WHERE apkm.nidn = d.nidn) AS total_pengabdian,
  (SELECT COUNT(*) FROM penulis_publikasi pp WHERE pp.nidn = d.nidn) AS total_publikasi,
  (SELECT COUNT(*) FROM pencipta_hki ph WHERE ph.nidn = d.nidn) AS total_hki,
  (SELECT COUNT(*) FROM dokumen_bukti db WHERE db.nidn = d.nidn AND db.status_verifikasi = 'Terverifikasi') AS dokumen_terverifikasi
FROM dosen d
JOIN program_studi ps ON ps.id_prodi = d.id_prodi;

-- ============================================================================
-- TRIGGERS
-- ============================================================================

DROP TRIGGER IF EXISTS `trg_bkd_before_insert`;
DROP TRIGGER IF EXISTS `trg_bkd_before_update`;

DELIMITER $$

CREATE TRIGGER `trg_bkd_before_insert`
BEFORE INSERT ON `beban_kerja_dosen`
FOR EACH ROW
BEGIN
  DECLARE total_sks DECIMAL(6,2);
  SET total_sks = NEW.sks_pengajaran + NEW.sks_penelitian + NEW.sks_pengabdian + NEW.sks_penunjang;
  IF total_sks < 12.00 THEN
    SET NEW.status_kesimpulan = 'Tidak Memenuhi';
  ELSEIF total_sks <= 16.00 THEN
    SET NEW.status_kesimpulan = 'Memenuhi';
  ELSE
    SET NEW.status_kesimpulan = 'Lebih';
  END IF;
END$$

CREATE TRIGGER `trg_bkd_before_update`
BEFORE UPDATE ON `beban_kerja_dosen`
FOR EACH ROW
BEGIN
  DECLARE total_sks DECIMAL(6,2);
  SET total_sks = NEW.sks_pengajaran + NEW.sks_penelitian + NEW.sks_pengabdian + NEW.sks_penunjang;
  IF total_sks < 12.00 THEN
    SET NEW.status_kesimpulan = 'Tidak Memenuhi';
  ELSEIF total_sks <= 16.00 THEN
    SET NEW.status_kesimpulan = 'Memenuhi';
  ELSE
    SET NEW.status_kesimpulan = 'Lebih';
  END IF;
END$$

-- ============================================================================
-- STORED PROCEDURES
-- ============================================================================

DROP PROCEDURE IF EXISTS `sp_hitung_bkd_dosen`$$

CREATE PROCEDURE `sp_hitung_bkd_dosen`(
  IN p_nidn VARCHAR(20),
  IN p_id_ta INT
)
BEGIN
  DECLARE v_sks_ajar DECIMAL(5,2) DEFAULT 0.00;
  DECLARE v_sks_penelitian DECIMAL(5,2) DEFAULT 0.00;
  DECLARE v_sks_pkm DECIMAL(5,2) DEFAULT 0.00;
  DECLARE v_sks_penunjang DECIMAL(5,2) DEFAULT 0.00;
  DECLARE v_tahun INT DEFAULT 2025;

  SELECT CAST(LEFT(tahun_ajaran, 4) AS UNSIGNED)
    INTO v_tahun
    FROM tahun_akademik
    WHERE id_ta = p_id_ta
    LIMIT 1;

  SELECT COALESCE(SUM(pk.sks_ekuivalen), 0.00)
    INTO v_sks_ajar
    FROM pengampu_kelas pk
    JOIN kelas k ON k.id_kelas = pk.id_kelas
    WHERE pk.nidn = p_nidn AND k.id_ta = p_id_ta;

  SELECT COALESCE(COUNT(*) * 2.00, 0.00)
    INTO v_sks_penelitian
    FROM anggota_penelitian ap
    JOIN penelitian pen ON pen.id_penelitian = ap.id_penelitian
    WHERE ap.nidn = p_nidn AND pen.tahun_pelaksanaan BETWEEN v_tahun AND v_tahun + 1;

  SELECT COALESCE(COUNT(*) * 1.50, 0.00)
    INTO v_sks_pkm
    FROM anggota_pengabdian apkm
    JOIN pengabdian_masyarakat pkm ON pkm.id_pkm = apkm.id_pkm
    WHERE apkm.nidn = p_nidn AND pkm.tahun_pelaksanaan BETWEEN v_tahun AND v_tahun + 1;

  SELECT COALESCE(COUNT(*) * 1.00, 0.00)
    INTO v_sks_penunjang
    FROM tugas_tambahan tt
    WHERE tt.nidn = p_nidn;

  IF EXISTS (SELECT 1 FROM beban_kerja_dosen WHERE nidn = p_nidn AND id_ta = p_id_ta) THEN
    UPDATE beban_kerja_dosen
       SET sks_pengajaran = v_sks_ajar,
           sks_penelitian = v_sks_penelitian,
           sks_pengabdian = v_sks_pkm,
           sks_penunjang  = v_sks_penunjang
     WHERE nidn = p_nidn AND id_ta = p_id_ta;
  ELSE
    INSERT INTO beban_kerja_dosen
      (sks_pengajaran, sks_penelitian, sks_pengabdian, sks_penunjang, status_kesimpulan, nidn, id_ta)
    VALUES
      (v_sks_ajar, v_sks_penelitian, v_sks_pkm, v_sks_penunjang, 'Memenuhi', p_nidn, p_id_ta);
  END IF;
END$$

DELIMITER ;
