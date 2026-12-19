<?php
require 'inc/config.php';
require 'inc/otp.php';

$p = $_SESSION['otp_pending'] ?? null;
if (!$p) {
    go('login.php');
}

$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ----- Kirim ulang kode -----
    if (isset($_POST['kirim_ulang'])) {
        $sisa = OTP_JEDA_KIRIM - (time() - $p['kirim']);

        if ($sisa > 0) {
            $err = "Tunggu $sisa detik sebelum meminta kode baru.";
        } else {
            $otp = buat_otp();

            try {
                if ($p['kanal'] === 'wa') {
                    kirim_otp_wa($p['hp'], $otp, 'Masuk');
                } else {
                    kirim_otp($p['email'], $p['nama'], $otp, 'Masuk');
                }

                $_SESSION['otp_pending']['otp'] = password_hash($otp, PASSWORD_DEFAULT);
                $_SESSION['otp_pending']['exp'] = time() + OTP_BERLAKU;
                $_SESSION['otp_pending']['coba'] = 0;
                $_SESSION['otp_pending']['kirim'] = time();

                flash(otp_debug() ? '[DEBUG] Kode OTP baru: ' . $otp : 'Kode baru sudah dikirim.');
                go('login_otp.php');
            } catch (Throwable $x) {
                error_log('[OTP login resend] ' . $x->getMessage());
                $err = 'Gagal mengirim kode. Coba lagi sebentar.';
            }
        }
    }
    // ----- Verifikasi kode -----
    else {
        if (time() > $p['exp'] || $p['coba'] >= OTP_MAKS_COBA) {
            unset($_SESSION['otp_pending']);
            flash('Kode OTP kedaluwarsa atau terlalu banyak percobaan. Silakan masuk lagi.', 'err');
            go('login.php');
        }

        $input = trim($_POST['otp'] ?? '');

        if (!password_verify($input, $p['otp'])) {
            $_SESSION['otp_pending']['coba']++;
            $sisaCoba = OTP_MAKS_COBA - $_SESSION['otp_pending']['coba'];
            $err = "Kode OTP salah. Sisa percobaan: $sisaCoba.";
        } else {
            // OTP benar: baru sekarang sesi login dibuat.
            unset($_SESSION['otp_pending']);
            session_regenerate_id(true);
            $_SESSION['u'] = ['id' => $p['id'], 'nama' => $p['nama'], 'peran' => $p['peran']];

            go($p['peran'] === 'pemilik' ? 'pemilik_tagihan.php' : ($p['peran'] === 'penghuni' ? 'penghuni.php' : 'index.php'));
        }
    }
}

$tujuan = $p['kanal'] === 'wa' ? 'WhatsApp ' . samarkan_hp($p['hp']) : 'email ' . samarkan_email($p['email']);
$judul = 'Verifikasi OTP';
require 'inc/header.php'; ?>
<h2>Verifikasi OTP</h2>
<p class="muted">Kode 6 digit dikirim ke <?= e($tujuan) ?>. Berlaku 5 menit.</p>
<?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="form"><?= csrf() ?>
  <label>Kode OTP
    <input name="otp" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" placeholder="6 digit" required autofocus>
  </label>
  <button class="btn">Verifikasi &amp; masuk</button>
</form>
<form method="post" class="form"><?= csrf() ?>
  <button class="btn sm" name="kirim_ulang" value="1" formnovalidate>Kirim ulang kode</button>
  <p class="muted"><a href="login.php">&larr; Kembali ke login</a></p>
</form>
<?php require 'inc/footer.php';