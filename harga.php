<?php
require_once 'config.php';
proteksi_halaman();

// Definisikan daftar kadar emas perhiasan
$daftar_kadar = [
    '6k'    => ['nama' => '6K (Kadar 300)', 'persen' => 0.300],
    '8k'    => ['nama' => '8K (Kadar 375)', 'persen' => 0.375],
    '10k'   => ['nama' => '10K (Kadar 420)', 'persen' => 0.420],
    '16k'   => ['nama' => '16K (Kadar 700)', 'persen' => 0.700],
    '17_18' => ['nama' => '17K/18K (Kadar 750)', 'persen' => 0.750],
    '21k'   => ['nama' => '21K (Kadar 875)', 'persen' => 0.875],
    '22k'   => ['nama' => '22K (Kadar 916)', 'persen' => 0.916],
];

$success_message = "";
$error_message = "";

// 1. HANDLER UPDATE DATA KE DATABASE
if (isset($_POST['update_harga'])) {
    $harga_beli = intval(preg_replace('/[^0-9]/', '', $_POST['harga_beli']));
    $harga_logam_mulia_antam = intval(preg_replace('/[^0-9]/', '', $_POST['harga_logam_mulia_antam']));
    
    // Cek apakah data sudah pernah ada di tabel harga_emas
    $cek_data = mysqli_query($koneksi, "SELECT id_harga FROM harga_emas LIMIT 1");
    
    if (mysqli_num_rows($cek_data) > 0) {
        // Jika sudah ada data, lakukan UPDATE
        $sql_save = "UPDATE harga_emas SET harga_toko_24k = $harga_beli, harga_antam = $harga_logam_mulia_antam";
    } else {
        // Jika tabel masih kosong, lakukan INSERT baru
        $sql_save = "INSERT INTO harga_emas (harga_toko_24k, harga_antam) VALUES ($harga_beli, $harga_logam_mulia_antam)";
    }
    
    if (mysqli_query($koneksi, $sql_save)) {
        $success_message = "Data Harga Emas 24K & Logam Mulia Berhasil Diperbarui di Database!";
    } else {
        $error_message = "Gagal memperbarui data harga: " . mysqli_error($koneksi);
    }
}

// 2. AMBIL DATA TERBARU DARI DATABASE UNTUK DIRENDERING DI HALAMAN
$query_harga = mysqli_query($koneksi, "SELECT * FROM harga_emas LIMIT 1");
$data_harga = mysqli_fetch_assoc($query_harga);

$harga_beli_skrg = $data_harga['harga_toko_24k'] ?? 0;
$harga_lm_skrg   = $data_harga['harga_antam'] ?? 0;
$terakhir_update = isset($data_harga['updated_at']) ? date('d-m-Y H:i:s', strtotime($data_harga['updated_at'])) : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Harga Harian - Singgalang Jaya</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0d0f12; } 
        .dark-card { background-color: #16191e; border: 1px solid #22272f; } 
        .gold-gradient { background: linear-gradient(135deg, #e5c07b 0%, #c49746 100%); }
    </style>
</head>
<body class="text-gray-300 min-h-screen flex">
    <?= render_sidebar('harga'); ?>
    
    <main class="flex-grow p-8 space-y-6 max-w-5xl mx-auto">
        <?php if(!empty($success_message)): ?>
            <div class="bg-emerald-950/40 border border-emerald-800 text-emerald-400 p-4 rounded-xl text-sm"><?= $success_message ?></div>
        <?php endif; ?>
        <?php if(!empty($error_message)): ?>
            <div class="bg-red-950/40 border border-red-800 text-red-400 p-4 rounded-xl text-sm"><?= $error_message ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <div class="dark-card p-6 rounded-3xl">
                <h3 class="text-lg font-bold text-white mb-2">Harga Emas Terkini</h3>
                <p class="text-xs text-gray-500 mb-6">Terakhir diperbarui: <?= $terakhir_update ?></p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Harga Per Gram Toko (24K - Rp / Gram) <span class="text-[#e5c07b]"> Harga Hari ini</span></label>
                        <input type="text" id="harga_beli" name="harga_beli" onkeyup="formatRupiah(this); hitungOtomatisPerhiasan();" value="<?= number_format($harga_beli_skrg, 0, ',', '.') ?>" class="w-full bg-[#111419] border border-gray-800 text-sm text-white p-3 rounded-xl font-bold focus:border-[#c49746] outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Harga Logam Mulia Antam (Rp / Gram)</label>
                        <input type="text" id="harga_logam_mulia_antam" name="harga_logam_mulia_antam" onkeyup="formatRupiah(this);" value="<?= number_format($harga_lm_skrg, 0, ',', '.') ?>" class="w-full bg-[#111419] border border-gray-800 text-sm text-white p-3 rounded-xl font-bold focus:border-[#c49746] outline-none">
                    </div>
                </div>
            </div>

            <div class="dark-card p-6 rounded-3xl">
                <h3 class="text-md font-bold text-white mb-1">Harga Emas Perhiasan Sesuai Karatnya </h3>
                <p class="text-xs text-gray-500 mb-4">Seluruh Harga di bawah ini dikonfigurasi satu pintu melalui Harga Per Gram diatas</p>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-800 text-gray-500 text-[10px] uppercase font-bold tracking-wider">
                                <th class="pb-3">Jenis / Jenis Kadar</th>
                                <th class="pb-3 text-right">Harga Jual Toko (Rp / Gram)</th>
                                <th class="pb-3 text-right">Harga Buyback (Rp / Gram)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-800/50 font-medium">
                            <?php foreach ($daftar_kadar as $key => $info): 
                                // Kalkulasi balik di sisi PHP untuk rendering server-side yang presisi sesuai rumus awal
                                $val_jual = round(($harga_beli_skrg * $info['persen']) * 1.2);
                                $val_bb   = round(($harga_beli_skrg * $info['persen']) * 0.828);
                            ?>
                            <tr class="hover:bg-gray-900/30">
                                <td class="py-3.5 text-gray-200"><?= $info['nama'] ?></td>
                                <td class="py-3.5 text-right text-amber-400 font-bold">
                                    Rp <span id="display_jual_<?= $key ?>"><?= number_format($val_jual, 0, ',', '.') ?></span>
                                </td>
                                <td class="py-3.5 text-right text-emerald-400 font-bold">
                                    Rp <span id="display_buyback_<?= $key ?>"><?= number_format($val_bb, 0, ',', '.') ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    <button type="submit" name="update_harga" class="w-full gold-gradient text-slate-950 p-3 rounded-xl font-bold text-xs transition uppercase hover:opacity-90 tracking-wider">Simpan Perubahan Harga</button>
                </div>
            </div>
        </form>
    </main>

    <script>
    // Konstanta kadar pengali desimal
    const daftarKadar = {
        '6k': 0.300,
        '8k': 0.375,
        '10k': 0.420,
        '16k': 0.700,
        '17_18': 0.750,
        '21k': 0.875,
        '22k': 0.916
    };

    // Fungsi penyesuaian visual instan (Client-Side) saat mengetik nominal
    function hitungOtomatisPerhiasan() {
        let hargaBeli24k = parseInt(document.getElementById('harga_beli').value.replace(/[^0-9]/g, '')) || 0;

        for (let key in daftarKadar) {
            let kadar = daftarKadar[key];

            // Rumus disesuaikan dengan handler PHP agar data inputan sinkron
            let hasilJual = Math.round((hargaBeli24k * kadar) * 1.2);
            let hasilBuyback = Math.round((hargaBeli24k * kadar) * 0.828);

            document.getElementById('display_jual_' + key).innerText = formatAngka(hasilJual);
            document.getElementById('display_buyback_' + key).innerText = formatAngka(hasilBuyback);
        }
    }

    function formatAngka(angka) {
        let reverse = angka.toString().split('').reverse().join(''),
        ribuan = reverse.match(/\d{1,3}/g);
        return ribuan.join('.').split('').reverse().join('');
    }

    function formatRupiah(input) {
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