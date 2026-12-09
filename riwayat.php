<?php
require_once 'config.php';
proteksi_halaman();

$success_message = "";
$error_message = "";

// 1. HANDLER INPUT DATA TRANSAKSI BARU (MANUAL UPLOAD)
if (isset($_POST['tambah_transaksi'])) {
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis']); 
    $kode = mysqli_real_escape_string($koneksi, strtoupper($_POST['kode']));
    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $gram = floatval($_POST['gram']);
    $kadar = intval($_POST['kadar']);
    $jumlah = intval($_POST['jumlah']);
    $harga_input = intval(preg_replace('/[^0-9]/', '', $_POST['total'])); 

    // Insert ke tabel transaksi menggunakan mysqli_query
    $query_insert = "INSERT INTO transaksi (tanggal, jenis_transaksi, sku, nama_produk, berat, karat_emas, jumlah, total_harga) 
                     VALUES ('$tanggal', '$jenis', '$kode', '$nama_produk', $gram, $kadar, $jumlah, $harga_input)";
    
    if (mysqli_query($koneksi, $query_insert)) {
        $success_message = "Data transaksi berhasil disimpan ke database pembukuan!";
    } else {
        $error_message = "Gagal menyimpan data transaksi: " . mysqli_error($koneksi);
    }
}

// 2. HANDLER SINKRONISASI SISA KAS PERIODE LALU
if (isset($_POST['update_sisa_kas'])) {
    $sisa_kas_input = intval(preg_replace('/[^0-9]/', '', $_POST['sisa_kas_sebelumnya']));
    $_SESSION['pembukuan_db']['sisa_kas_sebelumnya'] = $sisa_kas_input;
    $success_message = "Sisa kas periode sebelumnya berhasil disinkronkan!";
}

// =========================================================
// 3. AMBIL DATA TRANSAKSI MENGGUNAKAN MYSQLI (DENGAN FILTER)
// =========================================================
$filter_bulan = isset($_POST['filter_bulan']) ? mysqli_real_escape_string($koneksi, $_POST['filter_bulan']) : '';
$filter_tanggal = isset($_POST['filter_tanggal']) ? mysqli_real_escape_string($koneksi, $_POST['filter_tanggal']) : '';
$filtered_transaksi = [];

if (!empty($filter_tanggal)) {
    // Filter harian spesifik
    $query_select = "SELECT * FROM transaksi WHERE tanggal = '$filter_tanggal' ORDER BY tanggal DESC, id_transaksi DESC";
} elseif (!empty($filter_bulan)) {
    // Filter bulanan
    $query_select = "SELECT * FROM transaksi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$filter_bulan' ORDER BY tanggal DESC, id_transaksi DESC";
} else {
    $query_select = "SELECT * FROM transaksi ORDER BY tanggal DESC, id_transaksi DESC";
}

$result = mysqli_query($koneksi, $query_select);
if ($result) {
    $filtered_transaksi = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// =========================================================
// 4. KALKULASI ARUS KAS REAL-TIME BERDASARKAN HASIL FILTER/DATABASE
// =========================================================
$total_penjualan = 0;
$total_pembelian = 0;
$sisa_kas_sebelumnya = $_SESSION['pembukuan_db']['sisa_kas_sebelumnya'] ?? 0;

foreach ($filtered_transaksi as $t) {
    if (strcasecmp($t['jenis_transaksi'], 'Penjualan') === 0) {
        $total_penjualan += intval($t['total_harga']);
    } elseif (strcasecmp($t['jenis_transaksi'], 'Pembelian') === 0) {
        $total_pembelian += intval($t['total_harga']);
    }
}

$arus_kas_bersih = $total_penjualan - $total_pembelian;
$total_saldo_akhir = $sisa_kas_sebelumnya + $arus_kas_bersih;

// =========================================================
// 5. HANDLER EKSPOR LAPORAN CSV (SUDAH DISESUAIKAN DENGAN EXCEL & TABEL WEB)
// =========================================================
if (isset($_POST['export_data'])) {
    $filename_periode = 'Semua_Periode';
    if (!empty($filter_tanggal)) {
        $filename_periode = 'Tanggal_' . $filter_tanggal;
    } elseif (!empty($filter_bulan)) {
        $filename_periode = 'Bulan_' . $filter_bulan;
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Laporan_Pembukuan_Emas_'.$filename_periode.'.csv"');
    
    $out = fopen('php://output', 'w');
    
    // OUTPUT BOM AGAR EXCEL TIDAK BERANTAK_AN KOLOMNYA
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($out, ['LAPORAN DATA TRANSAKSI PEMBUKUAN - TOKO EMAS SINGGALANG JAYA']);
    fputcsv($out, ['Periode Laporan:', !empty($filter_tanggal) ? 'Tanggal '.$filter_tanggal : (!empty($filter_bulan) ? 'Bulan '.$filter_bulan : 'Semua Riwayat')]);
    fputcsv($out, ['Waktu Unduh:', date('Y-m-d H:i:s')]);
    fputcsv($out, []); 
    
    fputcsv($out, ['RINGKASAN JURNAL ARUS KAS']);
    fputcsv($out, ['Sisa Kas Sebelumnya', 'Total Penjualan (+)', 'Total Pembelian (-)', 'Arus Kas Bersih', 'Total Saldo Akhir']);
    fputcsv($out, [
        'Rp ' . number_format($sisa_kas_sebelumnya, 0, ',', '.'), 
        'Rp ' . number_format($total_penjualan, 0, ',', '.'), 
        'Rp ' . number_format($total_pembelian, 0, ',', '.'), 
        'Rp ' . number_format($arus_kas_bersih, 0, ',', '.'), 
        'Rp ' . number_format($total_saldo_akhir, 0, ',', '.')
    ]);
    fputcsv($out, []); 
    
    // HEADERS STRUKTUR TABEL DISAMAKAN PERSIS DENGAN WEB
    fputcsv($out, ['DETAIL RIWAYAT TRANSAKSI']);
    fputcsv($out, ['Tanggal', 'Alur Arus', 'Detail Produk', 'SKU', 'Spesifikasi (Berat / Kadar)', 'Kuantitas', 'Harga Terjual']);
    
    foreach ($filtered_transaksi as $row) { 
        $spesifikasi = (!empty($row['berat']) ? $row['berat'].'g' : '-') . ' / ' . (!empty($row['karat_emas']) ? $row['karat_emas'].'K' : '-');
        fputcsv($out, [
            $row['tanggal'], 
            $row['jenis_transaksi'], 
            $row['nama_produk'] ?? 'Produk Logam Mulia', 
            $row['sku'], 
            $spesifikasi, 
            $row['jumlah'] . ' pcs', 
            'Rp ' . number_format($row['total_harga'], 0, ',', '.')
        ]); 
    }
    
    fclose($out); 
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Transaksi - Singgalang Jaya</title>
    <?= render_head_assets(); ?>
</head>
<body class="text-gray-300 min-h-screen flex">
    <?= render_sidebar('riwayat'); ?>
    <main class="page-enter flex-grow p-8 space-y-6 max-w-7xl mx-auto">

        <?php if(!empty($success_message)): ?>
            <div class="bg-emerald-950/50 border border-emerald-700/70 text-emerald-300 p-4 rounded-2xl text-sm font-medium"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        <?php if(!empty($error_message)): ?>
            <div class="bg-red-950/50 border border-red-800/70 text-red-300 p-4 rounded-2xl text-sm font-medium"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pb-2 border-b border-white/[0.06]">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-white tracking-tight">Riwayat Transaksi Pembukuan</h1>
                <p class="text-xs text-gray-400 mt-1">Kelola arus kas masuk dan kas keluar inventori toko emas.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                <form action="" method="POST" class="flex items-center gap-2 bg-[#0f131a] p-2 border border-white/[0.08] rounded-2xl flex-grow md:flex-grow-0">
                    <div class="px-2">
                        <label class="block text-[9px] text-gray-400 font-bold uppercase tracking-wider">Sisa Kas Sebelumnya (Rp)</label>
                        <input type="text" name="sisa_kas_sebelumnya" onkeyup="formatRupiahInput(this)"
                               value="<?= number_format($sisa_kas_sebelumnya, 0, ',', '.') ?>"
                               class="bg-transparent text-xs text-[#f3d9a4] font-bold tabular-nums outline-none mt-0.5 w-32">
                    </div>
                    <button type="submit" name="update_sisa_kas" class="btn-motion bg-white/[0.07] hover:bg-white/[0.14] text-[10px] text-gray-200 px-3 py-2 rounded-xl font-bold shrink-0">
                        SINKRON KAS
                    </button>
                </form>

                <button onclick="openAnimatedModal('modal-transaksi')" class="btn-gold px-4 py-3 rounded-xl text-xs font-bold uppercase tracking-wider shrink-0">
                    + Upload Transaksi
                </button>
            </div>
        </div>

        <div class="stagger-group grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl relative overflow-hidden border-l-2 border-l-emerald-400/70">
                <div class="absolute right-4 top-4 text-emerald-400/15">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
                <p class="text-[10px] uppercase font-bold tracking-wider text-gray-400">Total Penjualan <?= !empty($filter_tanggal) ? '('.$filter_tanggal.')' : (!empty($filter_bulan) ? '('.$filter_bulan.')' : '(Semua)') ?></p>
                <h3 class="text-xl font-extrabold text-emerald-400 tabular-nums mt-2">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></h3>
                <p class="text-[10px] text-gray-500 mt-1">Akumulasi uang kas masuk</p>
            </div>

            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl relative overflow-hidden border-l-2 border-l-red-400/70">
                <div class="absolute right-4 top-4 text-red-400/15">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"/></svg>
                </div>
                <p class="text-[10px] uppercase font-bold tracking-wider text-gray-400">Total Pembelian <?= !empty($filter_tanggal) ? '('.$filter_tanggal.')' : (!empty($filter_bulan) ? '('.$filter_bulan.')' : '(Semua)') ?></p>
                <h3 class="text-xl font-extrabold text-red-400 tabular-nums mt-2">Rp <?= number_format($total_pembelian, 0, ',', '.') ?></h3>
                <p class="text-[10px] text-gray-500 mt-1">Akumulasi modal belanja stok</p>
            </div>

            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl relative overflow-hidden border border-[#e5c07b]/25 bg-gradient-to-br from-[#1d1912] via-[#151820] to-[#11141b]">
                <div class="absolute right-4 top-4 text-[#e5c07b]/15">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <p class="text-[10px] uppercase font-bold tracking-wider text-[#e5c07b]">Total Saldo Akhir Kas Toko</p>
                <h3 class="text-xl font-extrabold text-white tabular-nums mt-2">
                    Rp <?= number_format($total_saldo_akhir, 0, ',', '.') ?>
                </h3>
                <div class="text-[10px] text-gray-400 mt-1 flex justify-between">
                    <span>Selisih Berjalan: <b class="<?= $arus_kas_bersih >= 0 ? 'text-emerald-400' : 'text-red-400' ?> tabular-nums">Rp <?= number_format($arus_kas_bersih, 0, ',', '.') ?></b></span>
                </div>
            </div>
        </div>

        <div class="dark-card p-6 rounded-3xl">
            <h3 class="text-xs font-bold text-gray-400 mb-4 uppercase tracking-wider">Penyaringan Pembukuan & Laporan</h3>

            <form action="" method="POST" class="flex flex-wrap gap-3 items-end mb-6 bg-[#0f131a] p-4 rounded-2xl border border-white/[0.06]">
                <div>
                    <label class="block text-[9px] text-gray-400 font-bold uppercase mb-1">Pilih Periode Bulan & Tahun</label>
                    <input type="month" name="filter_bulan" value="<?= htmlspecialchars($filter_bulan) ?>" class="input-luxury text-xs text-white p-2.5 rounded-xl">
                </div>
                <div>
                    <label class="block text-[9px] text-gray-400 font-bold uppercase mb-1">Pilih Spesifik Tanggal (Opsional)</label>
                    <input type="date" name="filter_tanggal" value="<?= htmlspecialchars($filter_tanggal) ?>" class="input-luxury text-xs text-white p-2.5 rounded-xl">
                </div>
                <button type="submit" class="btn-motion bg-white/[0.08] hover:bg-white/[0.15] text-white px-4 py-2.5 rounded-xl text-xs font-semibold">Saring Data</button>
                <a href="riwayat.php" class="btn-motion bg-white/[0.03] border border-white/[0.08] hover:bg-white/[0.08] text-gray-300 px-4 py-2.5 rounded-xl text-xs font-semibold text-center">Reset</a>
                <button type="submit" name="export_data" class="btn-motion btn-emerald px-4 py-2.5 rounded-xl text-xs font-bold">Unduh CSV Laporan</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-gray-400 border-b border-white/[0.08] uppercase text-[10px] tracking-wider">
                            <th class="pb-3.5">Tanggal</th>
                            <th class="pb-3.5">Alur Arus</th>
                            <th class="pb-3.5">Detail Produk (SKU)</th>
                            <th class="pb-3.5 text-center">Spesifikasi</th>
                            <th class="pb-3.5 text-right">Kuantitas</th>
                            <th class="pb-3.5 text-right">Harga Terjual</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.05]">
                        <?php if (empty($filtered_transaksi)): ?>
                            <tr>
                                <td colspan="6" class="py-10 text-center text-gray-500 italic bg-[#0f131a]/60 rounded-2xl">
                                    Tidak ada riwayat transaksi pada periode yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($filtered_transaksi as $t): ?>
                            <tr class="table-row-interactive">
                                <td class="py-4 text-gray-400 tabular-nums"><?= htmlspecialchars($t['tanggal']) ?></td>
                                <td class="py-4">
                                    <span class="px-2.5 py-1 text-[10px] rounded-lg font-bold <?= strcasecmp($t['jenis_transaksi'], 'Penjualan') === 0 ? 'bg-emerald-950/70 text-emerald-300 border border-emerald-800/40' : 'bg-red-950/70 text-red-300 border border-red-800/40' ?>">
                                        <?= htmlspecialchars($t['jenis_transaksi']) ?>
                                    </span>
                                </td>
                                <td class="py-4">
                                    <div class="font-semibold text-white"><?= htmlspecialchars($t['nama_produk'] ?? 'Produk Logam Mulia') ?></div>
                                    <div class="text-[10px] text-gray-500 font-mono mt-0.5">SKU: <?= htmlspecialchars($t['sku']) ?></div>
                                </td>
                                <td class="py-4 text-center text-gray-300 tabular-nums">
                                    <span class="bg-[#0f131a] px-2.5 py-1 rounded-lg text-[10px] border border-white/[0.07]">
                                        <?= !empty($t['berat']) ? $t['berat'].'g' : '-' ?> / <?= !empty($t['karat_emas']) ? $t['karat_emas'].'K' : '-' ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right font-semibold text-gray-300 tabular-nums"><?= number_format($t['jumlah']) ?> pcs</td>
                                <td class="py-4 text-right font-bold text-[#e5c07b] tabular-nums">Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modal-transaksi" class="modal-backdrop hidden fixed inset-0 bg-black/75 backdrop-blur-md flex items-center justify-center p-4 z-50">
        <div class="modal-panel dark-card border-[#e5c07b]/20 p-6 rounded-3xl w-full max-w-lg text-left">
            <div class="flex justify-between items-center mb-4 border-b border-white/[0.07] pb-3">
                <h3 class="text-base font-bold text-white">Form Upload Transaksi Baru</h3>
                <button onclick="closeAnimatedModal('modal-transaksi')" class="btn-motion text-gray-400 hover:text-white w-8 h-8 rounded-lg hover:bg-white/[0.08] flex items-center justify-center">✕</button>
            </div>

            <form action="" method="POST" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Tanggal</label>
                        <input type="date" name="tanggal" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Alur Arus</label>
                        <select name="jenis" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                            <option value="Penjualan">Penjualan (Barang Keluar)</option>
                            <option value="Pembelian">Pembelian (Barang Masuk)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-1">
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Kode SKU</label>
                        <input type="text" name="kode" placeholder="Misal: PM-001" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Nama Produk</label>
                        <input type="text" name="nama_produk" placeholder="Nama lengkap perhiasan / emas" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Berat (Gram)</label>
                        <input type="number" step="0.01" name="gram" placeholder="0.00" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Kadar Emas (Karat)</label>
                        <input type="number" name="kadar" placeholder="Contoh: 18 atau 24" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Jumlah (Pcs)</label>
                        <input type="number" name="jumlah" placeholder="Kuantitas" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Total Harga Transaksi (Rp)</label>
                    <input type="text" id="total_input" name="total" onkeyup="formatRupiahInput(this)" placeholder="Contoh: 15.000.000" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl font-bold">
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-white/[0.07]">
                    <button type="button" onclick="closeAnimatedModal('modal-transaksi')" class="btn-motion bg-white/[0.06] hover:bg-white/[0.12] text-gray-200 px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" name="tambah_transaksi" class="btn-gold px-5 py-2 rounded-xl text-xs font-bold">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function formatRupiahInput(input) {
        let value = input.value.replace(/[^,\d]/g, '').toString();
        let split = value.split(',');
        let sisa = split[0].length % 3;
        let rupiah = split[0].substr(0, sisa);
        let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        input.value = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    }
    </script>
</body>
</html>