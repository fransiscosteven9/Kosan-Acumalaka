<?php
$u = user();
$f = flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($judul ?? 'Beranda') . ' · Kosan Acumalaka') ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="nav">
    <div class="wrap bar">
        <a class="brand" href="index.php">Kosan <b>Acumalaka</b></a>
        <nav>
            <a href="index.php">Kamar</a>
            <?php if (!$u): ?>
                <a href="login.php">Masuk</a>
                <a class="btn sm" href="register.php">Daftar dengan kode kamar</a>
            <?php elseif ($u['peran'] === 'pemilik'): ?>
                <a href="pemilik_tagihan.php">Tagihan</a>
                <a href="pemilik_kamar.php">Kelola kamar</a>
                <a href="pemilik_penghuni.php">Penghuni</a>
                <a href="pemilik_laporan.php">Laporan</a>
                <a href="logout.php">Keluar</a>
            <?php else: ?>
                <a href="penghuni.php">Kamar &amp; tagihan saya</a>
                <a href="logout.php">Keluar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="wrap">
    <?php if ($f): ?>
        <div class="alert <?= e($f[1]) ?>" role="status">
            <?= e($f[0]) ?>
        </div>
    <?php endif; ?>
