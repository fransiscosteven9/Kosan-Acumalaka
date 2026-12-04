<?php
require 'inc/config.php';
$judul = 'Daftar kamar';
$cols = 'id_kamar,nomor_kamar,tipe_kamar,harga_bulanan,fasilitas,foto_kamar,status_kamar'; // kode_akses tidak pernah dipublikasikan

function fasilitas($t) { foreach (array_filter(array_map('trim', explode(',', $t))) as $f) echo '<span class="chip">' . e($f) . '</span>'; }
function foto($r) { return $r['foto_kamar'] ? '<img src="uploads/' . e($r['foto_kamar']) . '" alt="Foto kamar ' . e($r['nomor_kamar']) . '">' : '<span>Foto belum tersedia</span>'; }

if (isset($_GET['id'])) {
    $q = $pdo->prepare("SELECT $cols FROM kamar WHERE id_kamar=?"); $q->execute([(int)$_GET['id']]); $d = $q->fetch();
    if ($d) $judul = 'Kamar ' . $d['nomor_kamar'];
}
$st = $_GET['status'] ?? ''; $min = (int)($_GET['min'] ?? 0); $max = (int)($_GET['max'] ?? 0);
$sql = "SELECT $cols FROM kamar WHERE 1"; $p = [];
if (in_array($st, ['tersedia', 'ditempati', 'perbaikan'])) { $sql .= ' AND status_kamar=?'; $p[] = $st; }
if ($min > 0) { $sql .= ' AND harga_bulanan>=?'; $p[] = $min; }
if ($max > 0) { $sql .= ' AND harga_bulanan<=?'; $p[] = $max; }
$q = $pdo->prepare($sql . ' ORDER BY nomor_kamar'); $q->execute($p); $rows = $q->fetchAll();
require 'inc/header.php';
if (!empty($d)): ?>
  <p><a href="index.php">&larr; Semua kamar</a></p>
  <div class="card two" style="grid-template-columns:1.2fr 1fr">
    <div class="photo" style="aspect-ratio:auto;min-height:280px"><?= foto($d) ?><span class="tag"><?= e($d['nomor_kamar']) ?></span></div>
    <div class="pad">
      <h2>Kamar <?= e($d['tipe_kamar']) ?> <?= badge($d['status_kamar']) ?></h2>
      <p class="price"><?= rp($d['harga_bulanan']) ?> <small>/ bulan</small></p>
      <div class="chips" style="margin-bottom:18px"><?php fasilitas($d['fasilitas']) ?></div>
      <?php if ($d['status_kamar'] === 'tersedia'): ?>
        <p class="muted">Tertarik? Minta kode kamar ke pemilik, lalu daftar.</p>
        <a class="btn" href="register.php">Daftar dengan kode kamar</a>
      <?php else: ?><p class="muted">Kamar ini sedang tidak tersedia.</p><?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <section class="hero hero-grid">
    <div class="hero-text">
        <h1>Cari kos tanpa tebak-tebakan harga.</h1>
        <p>Harga bulanan, fasilitas, dan status setiap kamar tampil terbuka. Tidak perlu login untuk melihat.</p>
        <a class="btn" href="#kamar">Lihat kamar</a>
        <p class="hero-contact">
          Ingin bertanya? Hubungi pemilik:
          <a href="https://wa.me/6285692211200" target="_blank" rel="noopener noreferrer">
            H.Fransisco S.kom  (WhatsApp)
          </a>
        </p>
    </div>
    <div class="foto-kos">
        <img src="uploads/kos.webp" alt="Ilustrasi Kosan Acumalaka" loading="lazy">
    </div>
  </section>

  <form class="filter" id="kamar" method="get">
    <label>Status <select name="status"><option value="">Semua</option>
      <?php foreach (['tersedia', 'ditempati', 'perbaikan'] as $s) echo '<option value="' . $s . '"' . ($st === $s ? ' selected' : '') . '>' . ucfirst($s) . '</option>'; ?></select></label>
    <label>Harga minimal
      <input type="number" name="min" min="0" value="<?= $min ?: '' ?>" placeholder="0">
    </label>
  <label>Harga maksimal
    <input type="number" name="max" min="0" value="<?= $max ?: '' ?>" placeholder="2000000">
  </label>

    <button class="btn dark">Terapkan filter</button>
  </form>
  <?php if (!$rows): ?><p class="muted">Tidak ada kamar yang cocok. Coba ubah rentang harga atau status.</p><?php endif; ?>
  <div class="grid">
  <?php foreach ($rows as $r): ?>
    <article class="card">
      <div class="photo"><?= foto($r) ?><span class="tag"><?= e($r['nomor_kamar']) ?></span></div>
      <div class="body">
        <div><strong><?= e($r['tipe_kamar']) ?></strong> <?= badge($r['status_kamar']) ?></div>
        <div class="price"><?= rp($r['harga_bulanan']) ?> <small>/ bulan</small></div>
        <div class="chips"><?php fasilitas($r['fasilitas']) ?></div>
        <a class="btn alt sm" style="margin-top:auto;text-align:center" href="index.php?id=<?= $r['id_kamar'] ?>">Lihat detail</a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif;
require 'inc/footer.php';
