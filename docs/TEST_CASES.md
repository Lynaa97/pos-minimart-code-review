# Test Case — POS Minimart

Pengujian **black-box manual** di Laragon. Tiap skenario dijalankan pada **versi asli** (tag `v1.0-asli`) dan **versi perbaikan**.
Kolom *Prediksi versi asli* adalah hasil analisis kode: buktikan sendiri, lalu isi *Hasil aktual* (dan nama file screenshot) serta *Status*.

Persiapan: jalankan `install.php`, login memakai akun bawaan (password `password`). Pastikan ada barang berstok ≥ 5
dan catat stok awalnya (mis. "Indomie", stok 10).

| ID | Temuan | Skenario | Langkah | Hasil yang diharapkan | Prediksi versi asli | Hasil aktual (isi) | Status |
|---|---|---|---|---|---|---|---|
| TC-01 | — | Transaksi normal | Login `kasir1` → tambah 2 barang → bayar lebih dari total → Proses | Struk tampil, stok berkurang 2, total = subtotal + PPN | Sesuai | | |
| TC-02 | F-01 | Manipulasi total | Jalankan **Skrip A**, isi keranjang, klik Proses | Ditolak ("Jumlah bayar kurang…") | Tersimpan dengan total Rp 1 | | |
| TC-03 | F-01/F-02 | Jumlah negatif | **Skrip B** | Ditolak ("minimal 1"), stok tidak berubah | Tersimpan, **stok bertambah** | | |
| TC-04 | F-01/F-02 | Melebihi stok | **Skrip C** | Ditolak ("Stok … tidak mencukupi") | Tersimpan, stok negatif | | |
| TC-05 | F-02 | Penyesuaian stok negatif | Login `gudang1` → Manajemen Stok → penyesuaian `-9999` | Ditolak, stok tidak berubah | Stok menjadi negatif | | |
| TC-06 | F-03 | Terima pembelian berulang | Buat pembelian 5 barang → klik "Terima" → tekan **F5** → "Kirim ulang" | Ditolak ("sudah diselesaikan"), stok tetap | Stok **bertambah lagi** (+5) | | |
| TC-07 | F-04 | CSRF | Login `admin`, buka `csrf_test.html` (di bawah) di tab lain | 403 "token CSRF tidak valid", user tidak terhapus | User **terhapus** | | |
| TC-08 | F-10 | Karakter `&` | Tambah barang bernama `Susu & Roti` | Tampil "Susu & Roti" | Tampil "Susu &amp; Roti" | | |
| TC-09 | — | Regresi login & hak akses | Login salah → pesan error; `kasir1` buka `users.php` → ditolak | Sesuai | Sesuai | | |
| TC-10 | F-01 | Unit test logika | `php tests/test_logic.php` | 27 lulus, 0 gagal | Tidak ada tes | | |

**Skrip A** — buka Console DevTools (F12) di halaman Penjualan, tempel, lalu isi keranjang seperti biasa dan klik Proses:
```js
const _s = HTMLFormElement.prototype.submit;
HTMLFormElement.prototype.submit = function () {
  const set = (n, v) => { const el = this.querySelector('[name=' + n + ']'); if (el) el.value = v; };
  set('total_harga', 1); set('total_bayar', 1); set('kembalian', 0);
  _s.call(this);
};
```
**Skrip B** — setelah menambah barang ke keranjang, di Console: `cart[0].quantity = -5; updateCartDisplay();` lalu isi bayar dan Proses.
**Skrip C** — `cart[0].quantity = 9999; updateCartDisplay();` lalu isi bayar besar dan Proses.
Setelah tiap skrip, cek stok di *Manajemen Stok* dan angkanya di *Laporan Penjualan*.

**`csrf_test.html`** (simpan di Desktop; ganti `2` dengan id user non-admin yang ada, dan alamat sesuai Laragon-mu):
```html
<form action="http://localhost/pos_minimart/users.php" method="POST" id="f">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="2">
</form>
<script>document.getElementById('f').submit()</script>
```

## Ringkasan (isi setelah pengujian)

| | Jumlah |
|---|---|
| Total skenario | 10 |
| Gagal pada versi asli (bug terbukti) | |
| Lulus pada versi perbaikan | |
