<?php
$pdo = getDB();
$q = trim($_GET['q'] ?? '');

$dosenHits = $pubHits = $hkiHits = $penHits = $pkmHits = [];
if ($q !== '') {
    $like = "%$q%";
    $st = $pdo->prepare("SELECT nidn, nama_dosen, email, jabatan_fungsional_terakhir FROM v_profil_lengkap_dosen WHERE nama_dosen LIKE ? OR nidn LIKE ? OR email LIKE ?");
    $st->execute([$like, $like, $like]);
    $dosenHits = $st->fetchAll();

    $st = $pdo->prepare("SELECT p.id_publikasi, p.judul_publikasi, p.tahun_terbit, mp.nama_media, mp.peringkat_indeks FROM publikasi p JOIN media_publikasi mp ON mp.id_media = p.id_media WHERE p.judul_publikasi LIKE ? OR p.doi LIKE ? OR mp.nama_media LIKE ?");
    $st->execute([$like, $like, $like]);
    $pubHits = $st->fetchAll();

    $st = $pdo->prepare("SELECT id_hki, judul_hki, jenis_hki, nomor_pencatatan, tahun FROM hki WHERE judul_hki LIKE ? OR nomor_pencatatan LIKE ?");
    $st->execute([$like, $like]);
    $hkiHits = $st->fetchAll();

    $st = $pdo->prepare("SELECT id_penelitian, judul_penelitian, tahun_pelaksanaan, besar_dana FROM penelitian WHERE judul_penelitian LIKE ?");
    $st->execute([$like]);
    $penHits = $st->fetchAll();

    $st = $pdo->prepare("SELECT id_pkm, judul_pkm, tahun_pelaksanaan, lokasi FROM pengabdian_masyarakat WHERE judul_pkm LIKE ? OR lokasi LIKE ?");
    $st->execute([$like, $like]);
    $pkmHits = $st->fetchAll();
}

renderHeader('Pencarian Global', [['label' => 'Pencarian Global']], 'dashboard');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Hasil Pencarian Global</h1>
    <p class="page-subtitle">Kata kunci: <strong>"<?= e($q) ?>"</strong></p>
  </div>
</div>

<?php if ($q === ''): ?>
  <div class="card"><div class="card-body"><div class="empty-state"><h4>Masukkan kata kunci pencarian pada kolom di atas</h4></div></div></div>
<?php else: ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Dosen (<?= count($dosenHits) ?>)</h3></div>
    <div class="card-body">
      <?php if (empty($dosenHits)): ?><p style="margin:0;color:var(--text-secondary);">Tidak ada hasil dosen.</p>
      <?php else: foreach ($dosenHits as $d): ?>
        <div style="padding:8px 0;border-bottom:1px solid #f1f5f9;">
          <a href="index.php?page=dosen_detail&nidn=<?= urlencode($d['nidn']) ?>"><strong><?= e($d['nama_dosen']) ?></strong></a>
          <span class="badge badge-primary"><?= e($d['jabatan_fungsional_terakhir']) ?></span>
          <div style="font-size:12px;color:var(--text-secondary);">NIDN: <?= e($d['nidn']) ?> &bull; <?= e($d['email']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Publikasi (<?= count($pubHits) ?>)</h3></div>
    <div class="card-body">
      <?php if (empty($pubHits)): ?><p style="margin:0;color:var(--text-secondary);">Tidak ada hasil publikasi.</p>
      <?php else: foreach ($pubHits as $p): ?>
        <div style="padding:8px 0;border-bottom:1px solid #f1f5f9;">
          <a href="index.php?page=publikasi&q=<?= urlencode($q) ?>"><strong><?= e($p['judul_publikasi']) ?></strong></a>
          <div style="font-size:12px;color:var(--text-secondary);"><?= e($p['nama_media']) ?> (<?= e($p['tahun_terbit']) ?>) &bull; <?= e($p['peringkat_indeks']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">HKI (<?= count($hkiHits) ?>) &amp; Penelitian (<?= count($penHits) ?>) &amp; PKM (<?= count($pkmHits) ?>)</h3></div>
    <div class="card-body">
      <?php if (empty($hkiHits) && empty($penHits) && empty($pkmHits)): ?>
        <p style="margin:0;color:var(--text-secondary);">Tidak ada hasil tambahan.</p>
      <?php else: ?>
        <?php foreach ($hkiHits as $h): ?>
          <div style="padding:6px 0;"><span class="badge badge-gold">HKI</span> <a href="index.php?page=hki&q=<?= urlencode($q) ?>"><?= e($h['judul_hki']) ?></a> (<?= e($h['tahun']) ?>)</div>
        <?php endforeach; ?>
        <?php foreach ($penHits as $pn): ?>
          <div style="padding:6px 0;"><span class="badge badge-primary">Penelitian</span> <a href="index.php?page=penelitian&q=<?= urlencode($q) ?>"><?= e($pn['judul_penelitian']) ?></a> (<?= e($pn['tahun_pelaksanaan']) ?>)</div>
        <?php endforeach; ?>
        <?php foreach ($pkmHits as $pk): ?>
          <div style="padding:6px 0;"><span class="badge badge-info">PKM</span> <a href="index.php?page=pengabdian&q=<?= urlencode($q) ?>"><?= e($pk['judul_pkm']) ?></a> (<?= e($pk['tahun_pelaksanaan']) ?>)</div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php renderFooter(); ?>
