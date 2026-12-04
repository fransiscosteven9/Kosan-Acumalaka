<?php
require 'inc/config.php';
need('penghuni');
$uid = user()['id'];
$s = $pdo->prepare("SELECT s.id_sewa,s.tanggal_mulai,k.* FROM sewa s JOIN kamar k USING(id_kamar) WHERE s.id_pengguna=? AND s.status_sewa='aktif'");
$s->execute([$uid]); $sewa = $s->fetch();

if ($sewa && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $metode = $_POST['metode'] ?? '';
        if (!in_array($metode, ['cash', 'va'])) throw new Exception('Pilih metode pembayaran.');
        $bukti = upload($_FILES['bukti'] ?? null, ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf']);
        if (!$bukti) throw new Exception('Unggah bukti pembayaran (JPG, PNG, atau PDF).');
        $u = $pdo->prepare("UPDATE tagihan SET metode_pembayaran=?,bukti_bayar=?,tanggal_bayar=CURDATE(),status_bayar='menunggu',catatan_pemilik=NULL
                            WHERE id_tagihan=? AND id_sewa=? AND status_bayar IN ('belum','terlambat')");
        $u->execute([$metode, $bukti, (int)$_POST['id'], $sewa['id_sewa']]);
        $u->rowCount() ? flash('Bukti terkirim. Pemilik akan memeriksanya.') : flash('Tagihan ini tidak bisa dibayar sekarang.', 'err');
    } catch (Exception $x) { flash($x->getMessage(), 'err'); }
    go('penghuni.php');
}
tandai_terlambat($pdo);
$t = [];
if ($sewa) { $q = $pdo->prepare('SELECT * FROM tagihan WHERE id_sewa=? ORDER BY bulan_tahun DESC'); $q->execute([$sewa['id_sewa']]); $t = $q->fetchAll(); }
$judul = 'Kamar & tagihan saya'; require 'inc/header.php'; ?>
<h2>Halo, <?= e(user()['nama']) ?></h2>
<?php if (!$sewa): ?><p class="muted">Kamu belum memiliki sewa aktif.</p><?php else: ?>
<div class="card pad" style="margin-bottom:24px">
  <div class="row" style="margin:0;align-items:center">
    <span class="tag"><?= e($sewa['nomor_kamar']) ?></span>
    <strong>Kamar <?= e($sewa['tipe_kamar']) ?></strong><?= badge('aktif') ?>
    <span class="price"><?= rp($sewa['harga_bulanan']) ?> <small>/ bulan</small></span>
  </div>
  <p class="muted" style="margin:10px 0 8px">Mulai sewa <?= date('d/m/Y', strtotime($sewa['tanggal_mulai'])) ?></p>
  <div class="chips"><?php foreach (array_filter(array_map('trim', explode(',', $sewa['fasilitas']))) as $f) echo '<span class="chip">' . e($f) . '</span>'; ?></div>
</div>
<h2>Tagihan bulanan</h2>
<?php if (!$t): ?><p class="muted">Belum ada tagihan. Pemilik akan membuatnya tiap bulan.</p><?php else: ?>
<div class="scroll"><table class="tbl">
  <tr><th>Bulan</th><th>Jumlah</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($t as $r): ?>
  <tr>
    <td><?= date('m/Y', strtotime($r['bulan_tahun'] . '-01')) ?></td>
    <td><?= rp($r['jumlah_bayar']) ?></td>
    <td><?= jatuh_tempo($r['bulan_tahun']) ?></td>
    <td><?= badge($r['status_bayar']) ?><?php if ($r['catatan_pemilik']): ?><br><small class="muted">Catatan pemilik: <?= e($r['catatan_pemilik']) ?></small><?php endif; ?></td>
    <td>
    <?php if (in_array($r['status_bayar'], ['belum', 'terlambat'])): ?>
      <details class="pay"><summary class="btn sm">Bayar</summary>
        <form method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id_tagihan'] ?>">
          <label>Metode <select name="metode"><option value="cash">Cash (bayar ke pemilik)</option><option value="va">Virtual Account</option></select></label>
          <div class="va" title="Nomor VA simulasi">VA: 8807<?= str_pad($r['id_tagihan'], 8, '0', STR_PAD_LEFT) ?></div>
          <label>Bukti pembayaran <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></label>
          <button class="btn sm">Kirim bukti</button>
        </form>
      </details>
    <?php elseif ($r['status_bayar'] === 'menunggu'): ?><span class="muted">Menunggu verifikasi</span>
    <?php else: ?><span class="muted">Dibayar <?= date('d/m/Y', strtotime($r['tanggal_bayar'])) ?></span><?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; endif;
require 'inc/footer.php';
