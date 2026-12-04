<?php
// Konfigurasi, koneksi database, dan fungsi bantuan aplikasi.
session_start();
date_default_timezone_set('Asia/Jakarta');

const JATUH_TEMPO = 10; // Tanggal jatuh tempo setiap bulan.

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=kosan_acumalaka;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $exception) {
    exit('Koneksi database gagal. Nyalakan MySQL di XAMPP dan impor database.sql.');
}

// Token CSRF dibuat sekali untuk setiap sesi.
if (empty($_SESSION['t'])) {
    $_SESSION['t'] = bin2hex(random_bytes(16));
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !hash_equals($_SESSION['t'], (string) ($_POST['t'] ?? ''))
) {
    http_response_code(400);
    exit('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rp($number)
{
    return 'Rp ' . number_format((float) $number, 0, ',', '.');
}

function csrf()
{
    return '<input type="hidden" name="t" value="' . $_SESSION['t'] . '">';
}

function user()
{
    return $_SESSION['u'] ?? null;
}

function go($path)
{
    header("Location: $path");
    exit;
}

function flash($message = null, $type = 'ok')
{
    if ($message !== null) {
        $_SESSION['f'] = [$message, $type];
        return null;
    }

    $flash = $_SESSION['f'] ?? null;
    unset($_SESSION['f']);

    return $flash;
}

function need($role)
{
    $currentUser = user();

    if (!$currentUser || $currentUser['peran'] !== $role) {
        flash('Masuk sebagai ' . $role . ' untuk membuka halaman ini.', 'err');
        go('login.php');
    }
}

function badge($status)
{
    return '<span class="badge b-' . e($status) . '">'
        . e(ucfirst($status))
        . '</span>';
}

function jatuh_tempo($month)
{
    $day = sprintf('%02d', JATUH_TEMPO);

    return date('d/m/Y', strtotime($month . '-' . $day));
}

// Tagihan berstatus "belum" yang melewati jatuh tempo menjadi "terlambat".
function tandai_terlambat(PDO $pdo)
{
    $day = sprintf('%02d', JATUH_TEMPO);

    $sql = "UPDATE tagihan
            SET status_bayar = 'terlambat'
            WHERE status_bayar = 'belum'
              AND CONCAT(bulan_tahun, '-$day') < CURDATE()";

    $pdo->exec($sql);
}

// Unggah aman: tipe berkas diperiksa dari isi, maksimal 2 MB, dan nama dibuat acak.
function upload($file, array $allowedTypes)
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (
        $file['error'] !== UPLOAD_ERR_OK
        || $file['size'] > 2 * 1024 * 1024
    ) {
        throw new Exception('Berkas gagal diunggah atau lebih dari 2 MB.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

    if (!isset($allowedTypes[$mimeType])) {
        $formats = strtoupper(implode('/', $allowedTypes));
        throw new Exception('Format berkas harus ' . $formats . '.');
    }

    $fileName = bin2hex(random_bytes(10)) . '.' . $allowedTypes[$mimeType];
    $destination = __DIR__ . '/../uploads/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Berkas tidak dapat disimpan.');
    }

    return $fileName;
}
