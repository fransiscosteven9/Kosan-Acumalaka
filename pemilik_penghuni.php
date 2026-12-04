<?php
require 'inc/config.php';
need('pemilik');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare("SELECT id_pengguna,id_kamar FROM sewa WHERE id_sewa=? AND status_sewa='aktif' FOR UPDATE"); $s->execute([(int)$_POST['id']]); $s = $s->fetch();
        if ($s) {
            $pdo->prepare("UPDATE sewa SET status_sewa='selesai',tanggal_selesai=CURDATE() WHERE id_sewa=?")->execute([(int)$_POST['id']]);
            // kamar kembali tersedia dengan kode baru agar kode lama tidak bisa dipakai ulang
            $pdo->prepare("UPDATE kamar SET status_kamar='tersedia',kode_akses=? WHERE id_kamar=?")->execute(['KOS-' . strtoupper(bin2hex(random_bytes(3))), $s['id_kamar']]);
            $pdo->prepare("UPDATE pengguna SET peran='calon',kode_kamar=NULL WHERE id_pengguna=?")->execute([$s['id_pengguna']]);
        }
        $pdo->commit(); flash('Sewa diakhiri. Kamar kembali tersedia dengan kode baru.');
    } catch (Throwable $x) { $pdo->inTransaction() && $pdo->rollBack(); flash('Gagal mengakhiri sewa.', 'err'); }
    go('pemilik_penghuni.php');
}
$rows = $pdo->query("SELECT s.*,p.nama_lengkap,p.email,p.no_hp,k.nomor_kamar FROM sewa s JOIN pengguna p USING(id_pengguna) JOIN kamar k USING(id_kamar)
                     ORDER BY s.status_sewa,k.nomor_kamar,s.tanggal_mulai DESC")->fetchAll();
$judul = 'Penghuni'; require 'inc/header.php'; ?>
<h2>Daftar penghuni</h2>
<?php if (!$rows): ?><p class="muted">Belum ada penghuni. Bagikan kode kamar agar penghuni bisa mendaftar.</p><?php else: ?>
<div class="scroll"><table class="tbl">
  <tr><th>Nama</th><th>Kamar</th><th>Kontak</th><th>Mulai</th><th>Selesai</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['nama_lengkap']) ?></td><td><span class="tag"><?= e($r['nomor_kamar']) ?></span></td>
    <td><?= e($r['no_hp']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
    <td><?= date('d/m/Y', strtotime($r['tanggal_mulai'])) ?></td><td><?= $r['tanggal_selesai'] ? date('d/m/Y', strtotime($r['tanggal_selesai'])) : '-' ?></td>
    <td><?= badge($r['status_sewa']) ?></td>
    <td><?php if ($r['status_sewa'] === 'aktif'): ?>
      <form method="post" onsubmit="return confirm('Akhiri sewa <?= e($r['nama_lengkap']) ?>?')"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id_sewa'] ?>"><button class="btn bad sm">Akhiri sewa</button></form>
    <?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; require 'inc/footer.php';
