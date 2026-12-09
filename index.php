<?php
require_once 'config.php';
proteksi_halaman();

// Ambil data harga acuan terkini dari session (atau database jika session kosong)
$harga_acuan_toko = $_SESSION['harga_emas_db']['harga_beli'] ?? 0;
$harga_lm_antam   = $_SESSION['harga_emas_db']['harga_logam_mulia_antam'] ?? 0;

// Fallback: Jika session kosong, ambil langsung dari database agar tetap sinkron
if ($harga_acuan_toko == 0) {
    $query_harga = mysqli_query($koneksi, "SELECT * FROM harga_emas LIMIT 1");
    if ($query_harga && mysqli_num_rows($query_harga) > 0) {
        $data_harga = mysqli_fetch_assoc($query_harga);
        $harga_acuan_toko = $data_harga['harga_toko_24k'] ?? 0;
        $harga_lm_antam   = $data_harga['harga_antam'] ?? 0;
    }
}

// Inisialisasi variabel pemisah parameter inventori
$total_berat_lm = 0;
$total_stok_lm = 0;

$total_berat_perhiasan = 0;
$total_stok_perhiasan = 0;

// Parameter Kalkulasi Berlian Ter-update
$total_nilai_harga_berlian = 0; 
$total_stok_berlian_pcs = 0; 
$item_stok_rendah = 0;

// Inisialisasi array untuk menghitung berat murni berdasarkan kadar karat perhiasan
$berat_per_karat = [6 => 0, 8 => 0, 10 => 0, 16 => 0, 18 => 0, 21 => 0, 22 => 0];

// Inisialisasi array untuk menghitung jumlah pcs per karat
$stok_pcs_per_karat = [6 => 0, 8 => 0, 10 => 0, 16 => 0, 18 => 0, 21 => 0, 22 => 0];

// Memastikan data stok selalu segar dari database
bootstrap_stok_from_db();

if (isset($_SESSION['stok_db']) && is_array($_SESSION['stok_db'])) {
    foreach ($_SESSION['stok_db'] as $item) {
        $berat_total_item = $item['berat'] * $item['stok'];
        
        // Klasifikasi Berdasarkan Kategori Jenis Barang yang Benar
        if ($item['jenis'] === 'Logam Mulia') {
            $total_berat_lm += $berat_total_item;
            $total_stok_lm  += $item['stok'];
        } elseif ($item['jenis'] === 'Perhiasan') {
            $total_berat_perhiasan += $berat_total_item;
            $total_stok_perhiasan  += $item['stok'];
            
            $k = intval($item['karat']);
            if ($k == 17) { $k = 18; } // Normalisasi karat 17k ke slot 18k
            
            if (array_key_exists($k, $berat_per_karat)) {
                $berat_per_karat[$k] += $berat_total_item;
                $stok_pcs_per_karat[$k] += $item['stok']; // Tambah hitungan Pcs
            }
        } elseif ($item['jenis'] === 'Berlian') {
            $total_nilai_harga_berlian += (intval($item['harga_modal'] ?? 0) * intval($item['stok']));
            $total_stok_berlian_pcs    += $item['stok'];
        }
        
        // Peringatan stok kritis (Mendukung boolean true ataupun nilai integer 1 dari database)
        if (isset($item['perlu_restock']) && ($item['perlu_restock'] === true || $item['perlu_restock'] == 1)) { 
            $item_stok_rendah++; 
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Toko Emas Sianggalang Jaya</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0d0f12; } 
        .dark-card { background-color: #16191e; border: 1px solid #22272f; } 
        .gold-gradient { background: linear-gradient(135deg, #e5c07b 0%, #c49746 100%); }
    </style>
</head>
<body class="text-gray-300 min-h-screen flex">
    <?= render_sidebar('dashboard'); ?>
    <main class="flex-grow p-8 space-y-8 overflow-y-auto max-w-7xl mx-auto">
        
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Dashboard</h1>
                <p class="text-xs text-gray-500 mt-1">Sistem informasi manajemen pembukuan & klasifikasi aset toko emas.</p>
            </div>
            <div class="text-right">
                <span id="live-date" class="text-[11px] font-medium text-gray-400 tracking-wider block">Memuat tanggal...</span>
                <span id="live-clock" class="text-base font-bold text-amber-400 font-mono mt-0.5 block tracking-wide">00:00:00 WIB</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="dark-card p-5 rounded-2xl border-l-2 border-amber-500/40">
                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Berat Stok Perhiasan</p>
                <h3 class="text-xl font-bold text-white mt-1.5"><?= number_format($total_berat_perhiasan, 2) ?> <span class="text-xs text-gray-400 font-normal">gr</span></h3>
                <p class="text-[9px] text-gray-600 mt-1">Total unit: <b><?= number_format($total_stok_perhiasan, 0, ',', '.') ?> pcs</b></p>
            </div>
            
            <div class="dark-card p-5 rounded-2xl border-l-2 border-yellow-600/40">
                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Berat Stok Logam Mulia</p>
                <h3 class="text-xl font-bold text-white mt-1.5"><?= number_format($total_berat_lm, 2) ?> <span class="text-xs text-gray-400 font-normal">gr</span></h3>
                <p class="text-[9px] text-gray-600 mt-1">Total unit: <b><?= number_format($total_stok_lm, 0, ',', '.') ?> pcs</b></p>
            </div>

            <div class="dark-card p-5 rounded-2xl border-l-2 border-cyan-500/40">
                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Total Aset Berlian</p>
                <h3 class="text-xl font-bold text-cyan-400 mt-1.5">Rp <?= number_format($total_nilai_harga_berlian, 0, ',', '.') ?></h3>
                <p class="text-[9px] text-gray-400 mt-1">Stok Ready: <b class="text-white"><?= number_format($total_stok_berlian_pcs, 0, ',', '.') ?> pcs</b></p>
            </div>

            <div class="dark-card p-5 rounded-2xl bg-gradient-to-br from-[#16191e] to-[#111419] border border-gray-800">
                <p class="text-[10px] font-bold text-[#e5c07b] uppercase tracking-wider">Harga Acuan Toko</p>
                <h3 class="text-xl font-extrabold text-[#e5c07b] mt-1.5">Rp <?= number_format($harga_acuan_toko, 0, ',', '.') ?></h3>
                <p class="text-[9px] text-gray-500 mt-1">Logam Mulia: <b>Rp <?= number_format($harga_lm_antam, 0, ',', '.') ?>/gr</b></p>
            </div>
        </div>

        <div class="dark-card p-5 rounded-3xl">
            <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4"> Distribusi Berat & Kuantitas Perhiasan Berdasarkan Karat</h4>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                <?php 
                $labels = [
                    6  => '6K (Kadar 300)',
                    8  => '8K (Kadar 375)',
                    10 => '10K (Kadar 420)',
                    16 => '16K (Kadar 700)',
                    18 => '17K/18K (750)',
                    21 => '21K (Kadar 875)',
                    22 => '22K (Kadar 916)'
                ];
                foreach ($berat_per_karat as $karat => $berat): 
                    $pcs_ready = $stok_pcs_per_karat[$karat];
                ?>
                <div class="bg-[#111419] p-3 rounded-xl border border-gray-800/80 text-center flex flex-col justify-between">
                    <p class="text-[9px] font-bold text-gray-500 truncate"><?= $labels[$karat] ?></p>
                    <div class="mt-2">
                        <p class="text-sm font-bold text-amber-400"><?= number_format($berat, 2) ?> <span class="text-[10px] text-gray-500 font-normal">gr</span></p>
                        <p class="text-[10px] text-gray-400 font-medium mt-0.5 border-t border-gray-800/60 pt-1"><?= number_format($pcs_ready, 0, ',', '.') ?> Pcs</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="dark-card p-6 rounded-2xl lg:col-span-2 flex flex-col justify-between">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <p class="text-xs font-bold text-white uppercase tracking-wider">Trend Pergerakan Harga Emas Dunia</p>
                        <p class="text-[10px] text-gray-500 mt-0.5">Live streaming grafik via TradingView (XAU/IDR)</p>
                    </div>
                    <span class="text-xs bg-amber-950 text-[#FF0000] border border-amber-900/50 px-2 py-1 rounded-lg font-bold animate-pulse">● LIVE</span>
                </div>
                
                <div class="w-full bg-[#111419] p-2 rounded-xl border border-gray-800 overflow-hidden text-center">
                    <div class="tradingview-widget-container" style="height: 300px; width: 100%;">
                        <div id="tradingview_gold" style="height: 300px; width: 100%;"></div>
                        <script type="text/javascript" src="https://s3.tradingview.com/tv.js"></script>
                        <script type="text/javascript">
                        new TradingView.widget({
                            "width": "100%",
                            "height": 300,
                            "symbol": "FX_IDC:XAUIDR",
                            "interval": "D",
                            "timezone": "Asia/Jakarta",
                            "theme": "dark",
                            "style": "3",
                            "locale": "id",
                            "toolbar_bg": "#111419",
                            "enable_publishing": false,
                            "hide_top_toolbar": true,
                            "hide_legend": false,
                            "save_image": false,
                            "container_id": "tradingview_gold"
                        });
                        </script>
                    </div>
                </div>
                
                <div class="flex justify-between items-center mt-3 text-[10px] text-gray-500">
                    <span>*Grafik otomatis mengikuti pergerakan pasar global harian.</span>
                    <a href="https://goldprice.org" target="_blank" class="text-[#e5c07b] hover:underline">Buka Goldprice.org ↗</a>
                </div>
            </div>

            <div class="dark-card p-6 rounded-2xl space-y-3">
                <div class="flex justify-between items-center">
                    <p class="text-xs font-bold text-red-400 uppercase tracking-wider">Pemberitahuan Perlu Re-stock</p>
                    <span class="text-[10px] bg-red-950/80 text-red-400 px-2 py-0.5 rounded-full border border-red-950 font-bold"><?= $item_stok_rendah ?> Barang</span>
                </div>
                <div class="space-y-2 max-h-[290px] overflow-y-auto">
                    <?php 
                    $ada_stok_rendah = false;
                    if (isset($_SESSION['stok_db']) && is_array($_SESSION['stok_db'])) {
                        foreach($_SESSION['stok_db'] as $item): 
                            // Mengubah kondisi filter agar menerima tipe integer 1 (true) dari query database stok_db
                            if(isset($item['perlu_restock']) && ($item['perlu_restock'] === true || $item['perlu_restock'] == 1)): 
                                $ada_stok_rendah = true;
                    ?>
                    <div class="bg-[#1b1f26] p-3 rounded-xl flex justify-between items-center border border-gray-800 hover:border-red-900/40 transition">
                        <div>
                            <h5 class="text-xs font-bold text-white"><?= htmlspecialchars($item['nama']) ?></h5>
                            <p class="text-[9px] text-gray-500 font-mono mt-0.5"><?= $item['kode'] ?> (<?= $item['jenis'] ?>)</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-red-400 block"><?= $item['stok'] ?> pcs</span>
                        </div>
                    </div>
                    <?php 
                            endif; 
                        endforeach;
                    }
                    if (!$ada_stok_rendah):
                    ?>
                    <p class="text-xs text-gray-500 text-center py-4">Tidak ada instruksi re-stock manual saat ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
    function updateClock() {
        const now = new Date();
        const daftarHari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
        const daftarBulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        
        const namaHari = daftarHari[now.getDay()];
        const tanggal  = String(now.getDate()).padStart(2, '0');
        const namaBulan = daftarBulan[now.getMonth()];
        const tahun     = now.getFullYear();
        
        const jam   = String(now.getHours()).padStart(2, '0');
        const menit = String(now.getMinutes()).padStart(2, '0');
        const detik = String(now.getSeconds()).padStart(2, '0');
        
        document.getElementById('live-date').textContent = `${namaHari}, ${tanggal} ${namaBulan} ${tahun}`;
        document.getElementById('live-clock').textContent = `${jam}:${menit}:${detik} WIB`;
    }

    setInterval(updateClock, 1000);
    updateClock();
    </script>
</body>
</html>