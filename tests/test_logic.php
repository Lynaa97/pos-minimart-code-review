<?php
/**
 * Unit test logika perhitungan transaksi (tanpa database).
 * Jalankan:  php tests/test_logic.php
 */
require_once __DIR__ . '/../includes/pos_logic.php';

$lulus = 0; $gagal = 0;

function cek($nama, $kondisi) {
    global $lulus, $gagal;
    if ($kondisi) { $lulus++; echo "  [LULUS] $nama\n"; }
    else          { $gagal++; echo "  [GAGAL] $nama\n"; }
}

function harusDitolak($nama, callable $fn, $kataKunci = '') {
    try { $fn(); cek($nama . ' (seharusnya ditolak)', false); }
    catch (InvalidArgumentException $e) {
        cek($nama, $kataKunci === '' || stripos($e->getMessage(), $kataKunci) !== false);
    }
}

$db = [
    1 => ['id' => 1, 'nama_barang' => 'Indomie Goreng', 'harga_jual' => 3500,  'stok' => 10],
    2 => ['id' => 2, 'nama_barang' => 'Susu UHT 1L',    'harga_jual' => 18000, 'stok' => 3],
    3 => ['id' => 3, 'nama_barang' => 'Permen',         'harga_jual' => 333.33,'stok' => 100],
];

echo "== Perhitungan normal\n";
$r = hitungTransaksi([['id'=>1,'quantity'=>2], ['id'=>2,'quantity'=>1]], $db, 0, 10, 50000);
cek('subtotal = 2*3500 + 18000 = 25000', $r['subtotal'] == 25000);
cek('PPN 10% = 2500',                    $r['ppn'] == 2500);
cek('total = 27500',                     $r['total'] == 27500);
cek('kembalian = 22500',                 $r['kembalian'] == 22500);

echo "== Diskon\n";
$r = hitungTransaksi([['id'=>1,'quantity'=>2,'diskon'=>1000]], $db, 500, 10, 10000);
cek('subtotal setelah diskon item = 6000', $r['subtotal'] == 6000);
cek('total = (6000-500)*1.1 = 6050',       $r['total'] == 6050);

echo "== Harga dari browser diabaikan (anti-manipulasi)\n";
$r = hitungTransaksi([['id'=>2,'quantity'=>1,'price'=>1,'subtotal'=>1,'harga_jual'=>1]], $db, 0, 0, 18000);
cek('harga tetap 18000 (bukan 1)', $r['items'][0]['harga_satuan'] == 18000 && $r['total'] == 18000);

echo "== Validasi jumlah\n";
harusDitolak('jumlah negatif ditolak',   fn() => hitungTransaksi([['id'=>1,'quantity'=>-5]], $db, 0, 10, 99999), 'minimal 1');
harusDitolak('jumlah nol ditolak',       fn() => hitungTransaksi([['id'=>1,'quantity'=>0]],  $db, 0, 10, 99999), 'minimal 1');
harusDitolak('jumlah desimal ditolak',   fn() => hitungTransaksi([['id'=>1,'quantity'=>1.5]],$db, 0, 10, 99999), 'minimal 1');
harusDitolak('jumlah teks ditolak',      fn() => hitungTransaksi([['id'=>1,'quantity'=>'abc']],$db,0, 10, 99999), 'minimal 1');

echo "== Stok\n";
harusDitolak('melebihi stok ditolak',    fn() => hitungTransaksi([['id'=>2,'quantity'=>4]], $db, 0, 10, 999999), 'tidak mencukupi');
harusDitolak('baris ganda digabung lalu dicek stok (2+2 > 3)', fn() => hitungTransaksi([['id'=>2,'quantity'=>2],['id'=>2,'quantity'=>2]], $db, 0, 10, 999999), 'tidak mencukupi');
$r = hitungTransaksi([['id'=>1,'quantity'=>10]], $db, 0, 0, 35000);
cek('beli tepat sebanyak stok diperbolehkan', $r['total'] == 35000);

echo "== Barang & keranjang\n";
harusDitolak('id barang tidak ada ditolak', fn() => hitungTransaksi([['id'=>99,'quantity'=>1]], $db, 0, 10, 99999), 'tidak ditemukan');
harusDitolak('keranjang kosong ditolak',    fn() => hitungTransaksi([], $db, 0, 10, 99999), 'kosong');

echo "== Diskon tidak valid\n";
harusDitolak('diskon item negatif ditolak',      fn() => hitungTransaksi([['id'=>1,'quantity'=>1,'diskon'=>-100]], $db, 0, 10, 99999), 'tidak valid');
harusDitolak('diskon item > harga ditolak',      fn() => hitungTransaksi([['id'=>1,'quantity'=>1,'diskon'=>99999]], $db, 0, 10, 99999), 'melebihi');
harusDitolak('diskon transaksi negatif ditolak', fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, -1000, 10, 99999), 'tidak valid');
harusDitolak('diskon transaksi > subtotal ditolak', fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 99999, 10, 99999), 'melebihi');
harusDitolak('total 0 (diskon 100%) ditolak',    fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 3500, 10, 0), 'lebih dari 0');

echo "== Pembayaran\n";
harusDitolak('bayar kurang ditolak',     fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 0, 10, 3000), 'kurang');
harusDitolak('bayar bukan angka ditolak',fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 0, 10, 'abc'), 'tidak valid');
$r = hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 0, 10, 3850);
cek('bayar pas (3500 + PPN 350 = 3850) diterima, kembalian 0', $r['kembalian'] == 0);

echo "== PPN & pembulatan\n";
harusDitolak('PPN > 100 ditolak',  fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 0, 150, 99999), 'PPN');
harusDitolak('PPN negatif ditolak',fn() => hitungTransaksi([['id'=>1,'quantity'=>1]], $db, 0, -5, 99999), 'PPN');
$r = hitungTransaksi([['id'=>3,'quantity'=>3]], $db, 0, 11, 2000);
cek('hasil dibulatkan 2 desimal (tidak ada ekor float)', $r['ppn'] == round($r['ppn'], 2) && $r['total'] == round($r['total'], 2));

echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
