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
    <title>Dashboard - Toko Emas Singgalang Jaya</title>
    <?= render_head_assets(); ?>
</head>
<body class="text-gray-300 min-h-screen flex">
    <?= render_sidebar('dashboard'); ?>
    <main class="page-enter flex-grow p-8 space-y-7 overflow-y-auto max-w-7xl mx-auto">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-2 border-b border-white/[0.06]">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-white tracking-tight">Dashboard</h1>
                <p class="text-xs text-gray-400 mt-1">Sistem informasi manajemen pembukuan & klasifikasi aset toko emas.</p>
            </div>
            <div class="dark-card px-4 py-2.5 rounded-2xl text-right border-[#e5c07b]/15">
                <span id="live-date" class="text-[11px] font-medium text-gray-400 tracking-wider block">Memuat tanggal...</span>
                <span id="live-clock" class="text-base font-bold text-[#f3d9a4] font-mono tabular-nums mt-0.5 block tracking-wide">00:00:00 WIB</span>
            </div>
        </div>

        <div class="stagger-group grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl border-l-2 border-l-amber-400/70">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Berat Stok Perhiasan</p>
                <h3 class="text-2xl font-extrabold text-white tabular-nums mt-2"><?= number_format($total_berat_perhiasan, 2) ?> <span class="text-xs text-gray-400 font-medium">gr</span></h3>
                <p class="text-[11px] text-gray-500 mt-1.5">Total unit: <b class="text-gray-300"><?= number_format($total_stok_perhiasan, 0, ',', '.') ?> pcs</b></p>
            </div>

            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl border-l-2 border-l-yellow-500/70">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Berat Stok Logam Mulia</p>
                <h3 class="text-2xl font-extrabold text-white tabular-nums mt-2"><?= number_format($total_berat_lm, 2) ?> <span class="text-xs text-gray-400 font-medium">gr</span></h3>
                <p class="text-[11px] text-gray-500 mt-1.5">Total unit: <b class="text-gray-300"><?= number_format($total_stok_lm, 0, ',', '.') ?> pcs</b></p>
            </div>

            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl border-l-2 border-l-cyan-400/70">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Aset Berlian</p>
                <h3 class="text-xl font-extrabold text-cyan-300 tabular-nums mt-2">Rp <?= number_format($total_nilai_harga_berlian, 0, ',', '.') ?></h3>
                <p class="text-[11px] text-gray-400 mt-1.5">Stok Ready: <b class="text-white"><?= number_format($total_stok_berlian_pcs, 0, ',', '.') ?> pcs</b></p>
            </div>

            <div class="dark-card card-interactive stagger-item p-5 rounded-2xl border border-[#e5c07b]/25 bg-gradient-to-br from-[#1d1912] via-[#151820] to-[#11141b]">
                <p class="text-[10px] font-bold text-[#e5c07b] uppercase tracking-wider">Harga Acuan Toko</p>
                <h3 class="text-xl font-extrabold text-[#f3d9a4] tabular-nums mt-2">Rp <?= number_format($harga_acuan_toko, 0, ',', '.') ?></h3>
                <p class="text-[11px] text-gray-400 mt-1.5">Logam Mulia: <b class="text-gray-200">Rp <?= number_format($harga_lm_antam, 0, ',', '.') ?>/gr</b></p>
            </div>
        </div>

        <div class="dark-card p-6 rounded-3xl">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-xs font-bold text-white uppercase tracking-wider">Distribusi Berat & Kuantitas Perhiasan Berdasarkan Karat</h4>
                <a href="stok.php" class="btn-motion text-[11px] font-semibold text-[#e5c07b] hover:text-[#f3d9a4] px-3 py-1 rounded-lg bg-[#e5c07b]/10 border border-[#e5c07b]/20">Lihat Stok</a>
            </div>
            <div class="stagger-group grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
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
                <div class="stagger-item card-interactive bg-[#0f131a] p-3.5 rounded-2xl border border-white/[0.06] text-center flex flex-col justify-between">
                    <p class="text-[10px] font-bold text-gray-400 truncate"><?= $labels[$karat] ?></p>
                    <div class="mt-2.5">
                        <p class="text-sm font-extrabold text-[#e5c07b] tabular-nums"><?= number_format($berat, 2) ?> <span class="text-[10px] text-gray-500 font-normal">gr</span></p>
                        <p class="text-[10px] text-gray-400 font-medium mt-1 border-t border-white/[0.06] pt-1.5 tabular-nums"><?= number_format($pcs_ready, 0, ',', '.') ?> Pcs</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="dark-card p-6 rounded-3xl lg:col-span-2 flex flex-col justify-between">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <p class="text-xs font-bold text-white uppercase tracking-wider">Trend Pergerakan Harga Emas Dunia</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Live streaming grafik via TradingView (XAU/IDR)</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-[11px] bg-red-950/70 text-red-400 border border-red-800/60 px-2.5 py-1 rounded-full font-bold">
                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                        LIVE
                    </span>
                </div>

                <div class="w-full bg-[#0d1016] p-2 rounded-2xl border border-white/[0.06] overflow-hidden text-center">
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
                            "toolbar_bg": "#0d1016",
                            "enable_publishing": false,
                            "hide_top_toolbar": true,
                            "hide_legend": false,
                            "save_image": false,
                            "container_id": "tradingview_gold"
                        });
                        </script>
                    </div>
                </div>

                <div class="flex justify-between items-center mt-3.5 text-[11px] text-gray-500">
                    <span>*Grafik otomatis mengikuti pergerakan pasar global harian.</span>
                    <a href="https://goldprice.org" target="_blank" class="btn-motion text-[#e5c07b] hover:text-[#f3d9a4] font-medium px-2.5 py-1 rounded-lg hover:bg-white/[0.04]">Buka Goldprice.org</a>
                </div>
            </div>

            <div class="dark-card p-6 rounded-3xl space-y-3.5">
                <div class="flex justify-between items-center">
                    <p class="text-xs font-bold text-red-400 uppercase tracking-wider">Perlu Re-stock</p>
                    <span class="text-[10px] bg-red-950/80 text-red-300 px-2.5 py-1 rounded-full border border-red-800/50 font-bold tabular-nums"><?= $item_stok_rendah ?> Barang</span>
                </div>
                <div class="space-y-2.5 max-h-[300px] overflow-y-auto pr-1">
                    <?php
                    $ada_stok_rendah = false;
                    if (isset($_SESSION['stok_db']) && is_array($_SESSION['stok_db'])) {
                        foreach($_SESSION['stok_db'] as $item):
                            if(isset($item['perlu_restock']) && ($item['perlu_restock'] === true || $item['perlu_restock'] == 1)):
                                $ada_stok_rendah = true;
                    ?>
                    <div class="card-interactive bg-[#10141c] p-3.5 rounded-2xl flex justify-between items-center border border-white/[0.06] hover:border-red-500/40">
                        <div>
                            <h5 class="text-xs font-bold text-white"><?= htmlspecialchars($item['nama']) ?></h5>
                            <p class="text-[10px] text-gray-500 font-mono mt-0.5"><?= htmlspecialchars($item['kode']) ?> (<?= htmlspecialchars($item['jenis']) ?>)</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-red-400 bg-red-950/60 border border-red-900/50 px-2.5 py-1 rounded-lg tabular-nums block"><?= $item['stok'] ?> pcs</span>
                        </div>
                    </div>
                    <?php
                            endif;
                        endforeach;
                    }
                    if (!$ada_stok_rendah):
                    ?>
                    <div class="text-xs text-gray-500 text-center py-8 bg-[#0f131a] rounded-2xl border border-dashed border-white/[0.07]">
                        Tidak ada instruksi re-stock manual saat ini.
                    </div>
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