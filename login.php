<?php
require 'inc/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = $pdo->prepare('SELECT * FROM pengguna WHERE email=?'); $q->execute([trim($_POST['email'] ?? '')]); $r = $q->fetch();
    if ($r && password_verify($_POST['sandi'] ?? '', $r['kata_sandi'])) {
        session_regenerate_id(true);
        $_SESSION['u'] = ['id' => $r['id_pengguna'], 'nama' => $r['nama_lengkap'], 'peran' => $r['peran']];
        go($r['peran'] === 'pemilik' ? 'pemilik_tagihan.php' : ($r['peran'] === 'penghuni' ? 'penghuni.php' : 'index.php'));
    }
    flash('Email atau kata sandi salah.', 'err'); go('login.php');
}
$judul = 'Masuk'; require 'inc/header.php'; ?>
<h2>Masuk</h2>
<form method="post" class="form"><?= csrf() ?>
  <label>Email <input type="email" name="email" required autofocus></label>
  <label>Kata sandi <input type="password" name="sandi" required></label>
  <button class="btn">Masuk</button>
  <p class="muted">Belum punya akun? <a href="register.php">Daftar dengan kode kamar</a>.</p>
</form>
<?php require 'inc/footer.php';
