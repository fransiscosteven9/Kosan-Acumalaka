<?php
require 'inc/config.php';
need('pemilik');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['aksi'] ?? '') === 'kode') { // buat ulang kode akses
            $pdo->prepare('UPDATE kamar SET kode_akses=? WHERE id_kamar=?')->execute(['KOS-' . strtoupper(bin2hex(random_bytes(3))), (int)$_POST['id']]);
            flash('Kode akses baru dibuat.');
        } else {
            $id = (int)($_POST['id'] ?? 0); $no = trim($_POST['nomor']); $tipe = trim($_POST['tipe']); $harga = (int)$_POST['harga'];
            $fas = trim($_POST['fasilitas']); $st = $_POST['status'];
            if (!$no || !$tipe || $harga <= 0 || !in_array($st, ['tersedia', 'ditempati', 'perbaikan'])) throw new Exception('Lengkapi nomor, tipe, harga, dan status kamar.');
            $foto = upload($_FILES['foto'] ?? null, ['image/jpeg' => 'jpg', 'image/png' => 'png']);
            $kode = strtoupper(trim($_POST['kode'])) ?: 'KOS-' . strtoupper(bin2hex(random_bytes(3)));
            if ($id) $pdo->prepare('UPDATE kamar SET nomor_kamar=?,tipe_kamar=?,harga_bulanan=?,fasilitas=?,status_kamar=?,kode_akses=?,foto_kamar=COALESCE(?,foto_kamar) WHERE id_kamar=?')
                         ->execute([$no, $tipe, $harga, $fas, $st, $kode, $foto, $id]);
            else $pdo->prepare('INSERT INTO kamar (nomor_kamar,tipe_kamar,harga_bulanan,fasilitas,status_kamar,kode_akses,foto_kamar) VALUES (?,?,?,?,?,?,?)')
                     ->execute([$no, $tipe, $harga, $fas, $st, $kode, $foto]);
            flash('Data kamar disimpan.');
        }
    } catch (PDOException $x) { flash($x->getCode() === '23000' ? 'Nomor kamar atau kode akses sudah dipakai.' : 'Gagal menyimpan.', 'err');
    } catch (Exception $x) { flash($x->getMessage(), 'err'); }
    go('pemilik_kamar.php');
}
$edit = null;
if (isset($_GET['edit'])) { $q = $pdo->prepare('SELECT * FROM kamar WHERE id_kamar=?'); $q->execute([(int)$_GET['edit']]); $edit = $q->fetch(); }
$rows = $pdo->query('SELECT * FROM kamar ORDER BY nomor_kamar')->fetchAll();
$judul = 'Kelola kamar'; require 'inc/header.php'; ?>
<h2><?= $edit ? 'Ubah kamar ' . e($edit['nomor_kamar']) : 'Tambah kamar' ?></h2>
<form method="post" enctype="multipart/form-data" class="form wide card pad" style="margin-bottom:28px"><?= csrf() ?>
  <input type="hidden" name="id" value="<?= $edit['id_kamar'] ?? 0 ?>">
  <label>Nomor kamar <input name="nomor" required value="<?= e($edit['nomor_kamar'] ?? '') ?>"></label>
  <label>Tipe <input name="tipe" required placeholder="Standar / Premium" value="<?= e($edit['tipe_kamar'] ?? '') ?>"></label>
  <label>Harga bulanan (Rp) <input type="number" name="harga" min="1" required value="<?= e($edit['harga_bulanan'] ?? '') ?>"></label>
  <label>Status <select name="status"><?php foreach (['tersedia', 'ditempati', 'perbaikan'] as $s) echo '<option value="' . $s . '"' . (($edit['status_kamar'] ?? 'tersedia') === $s ? ' selected' : '') . '>' . ucfirst($s) . '</option>'; ?></select></label>
  <label>Kode akses <input name="kode" placeholder="Kosongkan untuk dibuat otomatis" value="<?= e($edit['kode_akses'] ?? '') ?>"></label>
  <label>Foto (JPG/PNG, maks 2 MB) <input type="file" name="foto" accept=".jpg,.jpeg,.png"></label>
  <label style="grid-column:1/-1">Fasilitas (pisahkan dengan koma) <textarea name="fasilitas" rows="2"><?= e($edit['fasilitas'] ?? '') ?></textarea></label>
  <div><button class="btn">Simpan kamar</button> <?php if ($edit): ?><a class="btn alt" href="pemilik_kamar.php">Batal</a><?php endif; ?></div>
</form>
<h2>Daftar kamar</h2>
<div class="scroll"><table class="tbl">
  <tr><th>Kamar</th><th>Tipe</th><th>Harga</th><th>Status</th><th>Kode akses</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><span class="tag"><?= e($r['nomor_kamar']) ?></span></td><td><?= e($r['tipe_kamar']) ?></td><td><?= rp($r['harga_bulanan']) ?></td>
    <td><?= badge($r['status_kamar']) ?></td><td><code><?= e($r['kode_akses']) ?></code></td>
    <td><a class="btn alt sm" href="?edit=<?= $r['id_kamar'] ?>">Ubah</a>
      <form method="post" style="display:inline"><?= csrf() ?><input type="hidden" name="aksi" value="kode"><input type="hidden" name="id" value="<?= $r['id_kamar'] ?>"><button class="btn alt sm">Kode baru</button></form></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php require 'inc/footer.php';
