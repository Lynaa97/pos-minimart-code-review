# POS Minimart — Code Review & Perbaikan

Aplikasi Point of Sale (POS) minimarket berbasis **PHP (PDO) + MySQL/MariaDB** dengan tiga role
(**Admin, Kasir, Gudang**). Repositori ini berisi hasil **code review individu**: pengujian,
temuan, kritik, perbaikan, dan bukti pengujian pada source code asli.

## Dokumen hasil review

| Dokumen | Isi |
|---|---|
| [docs/CODE_REVIEW.md](docs/CODE_REVIEW.md) | 5 temuan utama, kritik & komentar, status perbaikan |
| [docs/TEST_CASES.md](docs/TEST_CASES.md) | 10 skenario uji (sebelum vs sesudah perbaikan) |
| [tests/test_logic.php](tests/test_logic.php) | Unit test logika perhitungan transaksi (27 pengujian) |

## Instalasi (Laragon)

1. Salin folder proyek ke `C:\laragon\www\pos_minimart\`, lalu klik **Start All** di Laragon.
2. Buka `http://localhost/pos_minimart/install.php` (membuat database `pos_minimart` dan mengimpor `database/schema.sql`).
3. Buka `http://localhost/pos_minimart/` dan login.

| Username | Password | Role |
|---|---|---|
| admin | password | Admin |
| kasir1 | password | Kasir |
| gudang1 | password | Gudang |

Koneksi database ada di `config/database.php` (bawaan Laragon: user `root`, tanpa password).

## Menjalankan unit test

```
php tests/test_logic.php
```
