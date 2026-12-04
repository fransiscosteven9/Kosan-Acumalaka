<?php
require 'inc/config.php';
need('pemilik');
$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $b = preg_match('/^\d{4}-\d{2}$/', $_POST['bulan'] ?? '') ? $_POST['bulan'] : $bulan;
    if ($aksi === 'buat') {
        $q = $pdo->prepare("INSERT INTO tagihan (id_sewa,bulan_tahun,jumlah_bayar,status_bayar)
            SELECT s.id_sewa,?,k.harga_bulanan,'belum' FROM sewa s JOIN kamar k USING(id_kamar)
            WHERE s.status_sewa='aktif' AND NOT EXISTS (SELECT 1 FROM tagihan t WHERE t.id_sewa=s.id_sewa AND t.bulan_tahun=?)");
        $q->execute([$b, $b]); flash($q->rowCount() . ' tagihan dibuat untuk ' . $b . ' (sewa yang sudah punya tagihan dilewati).');
    } elseif ($aksi === 'terima') {
        $pdo->prepare("UPDATE tagihan SET status_bayar='lunas',catatan_pemilik=NULL WHERE id_tagihan=? AND status_bayar='menunggu'")->execute([(int)$_POST['id']]);
        flash('Pembayaran diterima, status lunas.');
    } elseif ($aksi === 'tolak') {
        $c = trim($_POST['catatan'] ?? '');
        if (!$c) flash('Isi alasan penolakan agar penghuni tahu apa yang harus diperbaiki.', 'err');
        else { $pdo->prepare("UPDATE tagihan SET status_bayar='belum',catatan_pemilik=?,metode_pembayaran=NULL,tanggal_bayar=NULL,bukti_bayar=NULL WHERE id_tagihan=? AND status_bayar='menunggu'")->execute([$c, (int)$_POST['id']]); flash('Bukti ditolak dan catatan dikirim ke penghuni.'); }
    }
    go('pemilik_tagihan.php?bulan=' . $b . '&status=' . urlencode($_POST['status'] ?? ''));
}
tandai_terlambat($pdo);
$st = $_GET['status'] ?? '';
$c = $pdo->prepare('SELECT status_bayar,COUNT(*) FROM tagihan WHERE bulan_tahun=? GROUP BY status_bayar'); $c->execute([$bulan]); $cnt = $c->fetchAll(PDO::FETCH_KEY_PAIR);
$sql = 'SELECT t.*,p.nama_lengkap,k.nomor_kamar FROM tagihan t JOIN sewa s USING(id_sewa) JOIN pengguna p ON p.id_pengguna=s.id_pengguna JOIN kamar k ON k.id_kamar=s.id_kamar WHERE t.bulan_tahun=?';
$par = [$bulan]; if (in_array($st, ['belum', 'menunggu', 'lunas', 'terlambat'])) { $sql .= ' AND t.status_bayar=?'; $par[] = $st; }
$q = $pdo->prepare($sql . ' ORDER BY k.nomor_kamar'); $q->execute($par); $rows = $q->fetchAll();
$judul = 'Tagihan'; require 'inc/header.php'; ?>
<h2>Tagihan &amp; pembayaran</h2>
<form class="filter" method="get"><label>Bulan <input type="month" name="bulan" value="<?= e($bulan) ?>"></label><button class="btn dark">Tampilkan</button></form>
<div class="stats">
  <?php foreach (['lunas' => 'Sudah bayar', 'menunggu' => 'Perlu diverifikasi', 'belum' => 'Belum bayar', 'terlambat' => 'Menunggak'] as $k => $lbl): ?>
    <a class="stat<?= $st === $k ? ' on' : '' ?>" href="?bulan=<?= e($bulan) ?>&status=<?= $k ?>"><b><?= (int)($cnt[$k] ?? 0) ?></b><?= $lbl ?></a>
  <?php endforeach; ?>
</div>
<div class="row">
  <form method="post"><?= csrf() ?><input type="hidden" name="aksi" value="buat"><input type="hidden" name="bulan" value="<?= e($bulan) ?>"><button class="btn">Buat tagihan <?= e($bulan) ?></button></form>
  <?php if ($st): ?><a class="btn alt" href="?bulan=<?= e($bulan) ?>">Hapus filter</a><?php endif; ?>
</div>
<?php if (!$rows): ?><p class="muted">Tidak ada tagihan untuk tampilan ini. Tekan "Buat tagihan" untuk bulan ini.</p><?php else: ?>
<div class="scroll"><table class="tbl">
  <tr><th>Penghuni</th><th>Kamar</th><th>Jumlah</th><th>Jatuh tempo</th><th>Metode</th><th>Status</th><th>Bukti</th><th>Verifikasi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['nama_lengkap']) ?></td><td><span class="tag"><?= e($r['nomor_kamar']) ?></span></td><td><?= rp($r['jumlah_bayar']) ?></td>
    <td><?= jatuh_tempo($r['bulan_tahun']) ?></td><td><?= $r['metode_pembayaran'] ? e(strtoupper($r['metode_pembayaran'])) : '-' ?></td><td><?= badge($r['status_bayar']) ?></td>
    <td><?= $r['bukti_bayar'] ? '<a target="_blank" rel="noopener" href="uploads/' . e($r['bukti_bayar']) . '">Lihat</a>' : '-' ?></td>
    <td><?php if ($r['status_bayar'] === 'menunggu'): ?>
      <form method="post" class="row" style="margin:0;flex-wrap:nowrap"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id_tagihan'] ?>"><input type="hidden" name="bulan" value="<?= e($bulan) ?>"><input type="hidden" name="status" value="<?= e($st) ?>">
        <input name="catatan" placeholder="Alasan jika ditolak" style="width:170px">
        <button name="aksi" value="terima" class="btn ok sm">Terima</button><button name="aksi" value="tolak" class="btn bad sm">Tolak</button></form>
    <?php elseif ($r['catatan_pemilik']): ?><small class="muted"><?= e($r['catatan_pemilik']) ?></small><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; require 'inc/footer.php';
