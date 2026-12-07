<?php
/**
 * Logika perhitungan transaksi penjualan.
 *
 * Fungsi di file ini sengaja MURNI (tidak menyentuh database) supaya bisa
 * diuji otomatis (lihat tests/test_logic.php). Harga & stok yang dipakai
 * SELALU berasal dari data database ($barangDb), bukan dari browser.
 */

/**
 * @param array $items       Keranjang dari browser: [['id'=>1,'quantity'=>2,'diskon'=>0], ...]
 * @param array $barangDb    Data barang dari database, key = id barang:
 *                           [1 => ['id'=>1,'nama_barang'=>'..','harga_jual'=>3500,'stok'=>10], ...]
 * @param mixed $diskonGlobal Diskon tambahan untuk seluruh transaksi (Rp)
 * @param mixed $ppnPersen    Persentase PPN (0-100)
 * @param mixed $totalBayar   Uang yang dibayarkan pelanggan
 * @return array subtotal, diskon, ppn, total, bayar, kembalian, items[]
 * @throws InvalidArgumentException jika ada data yang tidak valid
 */
function hitungTransaksi(array $items, array $barangDb, $diskonGlobal, $ppnPersen, $totalBayar) {
    if (count($items) === 0) {
        throw new InvalidArgumentException('Keranjang masih kosong.');
    }
    if (!is_numeric($ppnPersen) || $ppnPersen < 0 || $ppnPersen > 100) {
        throw new InvalidArgumentException('Pengaturan PPN tidak valid (harus 0-100).');
    }

    // 1) Gabungkan baris yang barangnya sama, validasi jumlah
    $baris = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException('Format item keranjang tidak valid.');
        }
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || !isset($barangDb[$id])) {
            throw new InvalidArgumentException('Barang tidak ditemukan.');
        }
        $nama = $barangDb[$id]['nama_barang'];

        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($qty === false) {
            throw new InvalidArgumentException("Jumlah untuk \"$nama\" harus bilangan bulat minimal 1.");
        }

        $diskonItem = $item['diskon'] ?? 0;
        if ($diskonItem === '' || $diskonItem === null) {
            $diskonItem = 0;
        }
        if (!is_numeric($diskonItem) || $diskonItem < 0) {
            throw new InvalidArgumentException("Diskon untuk \"$nama\" tidak valid.");
        }

        if (!isset($baris[$id])) {
            $baris[$id] = ['id' => $id, 'nama_barang' => $nama, 'quantity' => 0, 'diskon' => 0.0];
        }
        $baris[$id]['quantity'] += $qty;
        $baris[$id]['diskon']   += (float)$diskonItem;
    }

    // 2) Hitung ulang memakai harga & stok dari database
    $subtotal = 0.0;
    $hasilItems = [];
    foreach ($baris as $id => $b) {
        $stok = (int)$barangDb[$id]['stok'];
        if ($b['quantity'] > $stok) {
            throw new InvalidArgumentException("Stok \"{$b['nama_barang']}\" tidak mencukupi (tersisa $stok).");
        }
        $harga = (float)$barangDb[$id]['harga_jual'];
        $kotor = $harga * $b['quantity'];
        if ($b['diskon'] > $kotor) {
            throw new InvalidArgumentException("Diskon untuk \"{$b['nama_barang']}\" melebihi harga barang.");
        }
        $sub = round($kotor - $b['diskon'], 2);
        $subtotal += $sub;
        $hasilItems[] = [
            'id'           => $id,
            'quantity'     => $b['quantity'],
            'harga_satuan' => $harga,
            'diskon'       => round($b['diskon'], 2),
            'subtotal'     => $sub,
        ];
    }
    $subtotal = round($subtotal, 2);

    // 3) Diskon global, PPN, total
    if ($diskonGlobal === '' || $diskonGlobal === null) {
        $diskonGlobal = 0;
    }
    if (!is_numeric($diskonGlobal) || $diskonGlobal < 0) {
        throw new InvalidArgumentException('Diskon transaksi tidak valid.');
    }
    $diskon = round((float)$diskonGlobal, 2);
    if ($diskon > $subtotal) {
        throw new InvalidArgumentException('Diskon transaksi melebihi subtotal.');
    }
    $setelahDiskon = round($subtotal - $diskon, 2);
    $ppn   = round($setelahDiskon * ((float)$ppnPersen / 100), 2);
    $total = round($setelahDiskon + $ppn, 2);
    if ($total <= 0) {
        throw new InvalidArgumentException('Total transaksi harus lebih dari 0.');
    }

    // 4) Pembayaran
    if (!is_numeric($totalBayar)) {
        throw new InvalidArgumentException('Jumlah bayar tidak valid.');
    }
    $bayar = round((float)$totalBayar, 2);
    if ($bayar < $total) {
        throw new InvalidArgumentException('Jumlah bayar kurang dari total belanja.');
    }

    return [
        'items'     => $hasilItems,
        'subtotal'  => $subtotal,
        'diskon'    => $diskon,
        'ppn'       => $ppn,
        'total'     => $total,
        'bayar'     => $bayar,
        'kembalian' => round($bayar - $total, 2),
    ];
}
