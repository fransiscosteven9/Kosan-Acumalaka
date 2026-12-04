<?php
require 'inc/config.php';
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $hp = trim($_POST['hp'] ?? '');
    $sandi = $_POST['sandi'] ?? ''; $kode = strtoupper(trim($_POST['kode'] ?? ''));
    if (!$nama || !$hp || !$kode || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Lengkapi semua kolom dengan benar.';
    elseif (strlen($sandi) < 6) $err = 'Kata sandi minimal 6 karakter.';
    else {
        try {
            $pdo->beginTransaction();
            $k = $pdo->prepare('SELECT id_kamar,status_kamar FROM kamar WHERE kode_akses=? FOR UPDATE'); $k->execute([$kode]); $k = $k->fetch();
            $dup = $pdo->prepare('SELECT 1 FROM pengguna WHERE email=?'); $dup->execute([$email]);
            if (!$k) $err = 'Kode kamar tidak ditemukan. Periksa kode dari pemilik.';
            elseif ($k['status_kamar'] !== 'tersedia') $err = 'Kamar dengan kode ini sedang tidak tersedia.';
            elseif ($dup->fetch()) $err = 'Email ini sudah terdaftar. Silakan masuk.';
            else {
                $pdo->prepare("INSERT INTO pengguna (nama_lengkap,email,no_hp,kata_sandi,peran,kode_kamar) VALUES (?,?,?,?,'penghuni',?)")
                    ->execute([$nama, $email, $hp, password_hash($sandi, PASSWORD_DEFAULT), $kode]);
                $pdo->prepare("INSERT INTO sewa (id_pengguna,id_kamar,tanggal_mulai,status_sewa) VALUES (?,?,CURDATE(),'aktif')")
                    ->execute([$pdo->lastInsertId(), $k['id_kamar']]);
                $pdo->prepare("UPDATE kamar SET status_kamar='ditempati' WHERE id_kamar=?")->execute([$k['id_kamar']]);
            }
            $err ? $pdo->rollBack() : $pdo->commit();
        } catch (Throwable $x) { $pdo->inTransaction() && $pdo->rollBack(); $err = 'Pendaftaran gagal. Coba lagi.'; }
        if (!$err) { flash('Akun dibuat dan terhubung ke kamarmu. Silakan masuk.'); go('login.php'); }
    }
}
$judul = 'Daftar penghuni'; require 'inc/header.php'; ?>
<h2>Daftar sebagai penghuni</h2>
<p class="muted">Masukkan kode kamar dari pemilik. Akunmu otomatis terhubung ke kamar itu.</p>
<?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="form"><?= csrf() ?>
  <label>Nama lengkap <input name="nama" required value="<?= e($_POST['nama'] ?? '') ?>"></label>
  <label>Email <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>No. HP <input name="hp" required value="<?= e($_POST['hp'] ?? '') ?>"></label>
  <label>Kata sandi <input type="password" name="sandi" minlength="6" required></label>
  <label>Kode kamar <input name="kode" required placeholder="mis. KOS-A102" value="<?= e($_POST['kode'] ?? '') ?>"></label>
  <button class="btn">Buat akun</button>
</form>
<?php require 'inc/footer.php';
