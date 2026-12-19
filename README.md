# Kosan Acumalaka (PHP + MySQL, tanpa framework)

## Menjalankan di XAMPP
1. Salin folder `kosan_acumalaka` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin` > tab **Import** > pilih `database.sql` > Go.
4. Buka `http://localhost/kosan_acumalaka/`.

Jika MySQL memakai password, ubah di `inc/config.php`.

## Akun contoh
| Peran | Email | Kata sandi |
|---|---|---|
| Pemilik | pemilik@kosan.test | admin123 |
| Penghuni | budi@kosan.test | penghuni123 |

Kode kamar contoh untuk uji registrasi: `KOS-A102`, `KOS-B201`, `KOS-C103`.

## Struktur
- `index.php` katalog publik | `register.php` `login.php` `logout.php`
- `penghuni.php` kamar, tagihan, bayar + unggah bukti
- `pemilik_kamar.php` `pemilik_penghuni.php` `pemilik_tagihan.php` `pemilik_laporan.php`
- `inc/` konfigurasi, header, footer | `assets/style.css` | `uploads/` bukti bayar dan foto kamar
