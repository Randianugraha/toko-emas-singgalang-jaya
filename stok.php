<?php
require_once 'config.php';
proteksi_halaman();

$success_message = "";
$error_message = "";

// Ambil daftar kategori dari database untuk memetakan nama ke ID dan sebaliknya
$kategori_map = [];
$res_kat = mysqli_query($koneksi, "SELECT * FROM kategori");
while ($row_kat = mysqli_fetch_assoc($res_kat)) {
    $kategori_map[$row_kat['nama_kategori']] = $row_kat['id_kategori'];
}

if (isset($_POST['crud_action'])) {
    $action = $_POST['crud_action'];
    
    // 1. HANDLER TAMBAH BARANG (INSERT TO DATABASE)
    if ($action == 'tambah') {
        $sku = mysqli_real_escape_string($koneksi, strtoupper($_POST['kode']));
        $nama_barang = mysqli_real_escape_string($koneksi, $_POST['nama']);
        $jenis_nama = $_POST['jenis'];
        
        // --- PROSES VALIDASI DUPLIKASI SKU ---
        $cek_sku = mysqli_query($koneksi, "SELECT sku FROM produk WHERE sku = '$sku' LIMIT 1");
        if ($cek_sku && mysqli_num_rows($cek_sku) > 0) {
            $error_message = "Gagal menambah produk: Kode SKU '$sku' sudah terdaftar silakan gunakan kode lain.";
        } else {
            // Jika lolos validasi (SKU belum ada), jalankan insert data
            $db_kategori_nama = $jenis_nama;
            if ($jenis_nama === 'Perhiasan') {
                $db_kategori_nama = 'Perhiasan Emas';
            }
            $id_kategori = isset($kategori_map[$db_kategori_nama]) ? $kategori_map[$db_kategori_nama] : NULL;
            
            $karat_emas = ($jenis_nama == 'Berlian') ? "NULL" : "'".intval($_POST['karat'])."K'";
            $berat = floatval($_POST['berat']);
            $stok = intval($_POST['stok']);
            
            $carat_berlian = ($jenis_nama == 'Berlian') ? floatval($_POST['carat']) : "NULL";
            $harga_modal_berlian = ($jenis_nama == 'Berlian') ? intval(preg_replace('/[^0-9]/', '', $_POST['harga_modal'])) : "NULL";
            
            $id_kat_val = $id_kategori ? $id_kategori : "NULL";

            $sql_insert = "INSERT INTO produk (sku, nama_barang, id_kategori, karat_emas, carat_berlian, harga_modal_berlian, berat, stok, perlu_restock) 
                           VALUES ('$sku', '$nama_barang', $id_kat_val, $karat_emas, $carat_berlian, $harga_modal_berlian, $berat, $stok, 0)";
            
            if (mysqli_query($koneksi, $sql_insert)) {
                bootstrap_stok_from_db(); 
                header("Location: stok.php");
                exit;
            } else {
                $error_message = "Gagal menambah data: " . mysqli_error($koneksi);
            }
        }
    } 
    
    // 2. HANDLER EDIT BARANG (UPDATE TO DATABASE) - FIXED REDIRECT BERSIH
    elseif ($action == 'edit') {
        $id_produk = intval($_POST['id']);
        $nama_barang = mysqli_real_escape_string($koneksi, $_POST['nama']);
        $jenis_nama = $_POST['jenis'];
        
        $db_kategori_nama = $jenis_nama;
        if ($jenis_nama === 'Perhiasan') {
            $db_kategori_nama = 'Perhiasan Emas';
        }
        $id_kategori = isset($kategori_map[$db_kategori_nama]) ? $kategori_map[$db_kategori_nama] : NULL;
        
        $karat_emas = ($jenis_nama == 'Berlian') ? "NULL" : "'".intval($_POST['karat'])."K'";
        $berat = floatval($_POST['berat']);
        $stok = intval($_POST['stok']);
        
        $carat_berlian = ($jenis_nama == 'Berlian') ? floatval($_POST['carat']) : "NULL";
        $harga_modal_berlian = ($jenis_nama == 'Berlian') ? intval(preg_replace('/[^0-9]/', '', $_POST['harga_modal'])) : "NULL";
        
        $id_kat_val = $id_kategori ? $id_kategori : "NULL";
        
        // Menangkap status checkbox manual re-stock (1 jika dicentang, 0 jika tidak)
        $perlu_restock = isset($_POST['perlu_restock']) ? 1 : 0;

        $sql_update = "UPDATE produk SET 
                        nama_barang = '$nama_barang', 
                        id_kategori = $id_kat_val, 
                        karat_emas = $karat_emas, 
                        carat_berlian = $carat_berlian, 
                        harga_modal_berlian = $harga_modal_berlian, 
                        berat = $berat, 
                        stok = $stok,
                        perlu_restock = $perlu_restock
                       WHERE id_produk = $id_produk";
        
        if (mysqli_query($koneksi, $sql_update)) {
            bootstrap_stok_from_db(); 
            header("Location: stok.php"); // Memaksa refresh halaman secara bersih dan membuang cache lama
            exit;
        } else {
            $error_message = "Gagal memperbarui data: " . mysqli_error($koneksi);
        }
    }
    
    // 3. HANDLER BARANG TERJUAL
    elseif ($action == 'proses_terjual') {
        $id_produk = intval($_POST['terjual_id']);
        $qty_terjual = intval($_POST['terjual_qty']);
        $total_harga = intval(preg_replace('/[^0-9]/', '', $_POST['terjual_total_harga']));
        
        $res_cek = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = $id_produk LIMIT 1");
        if ($res_cek && mysqli_num_rows($res_cek) === 1) {
            $produk_jual = mysqli_fetch_assoc($res_cek);
            
            if ($produk_jual['stok'] >= $qty_terjual) {
                $sql_potong = "UPDATE produk SET stok = stok - $qty_terjual WHERE id_produk = $id_produk";
                mysqli_query($koneksi, $sql_potong);
                
                $tanggal_sekarang = date('Y-m-d');
                $sku = mysqli_real_escape_string($koneksi, $produk_jual['sku']);
                $nama_produk = mysqli_real_escape_string($koneksi, $produk_jual['nama_barang']);
                $berat = floatval($produk_jual['berat']);
                
                $karat_bersih = 0;
                if (!empty($produk_jual['karat_emas'])) {
                    $karat_bersih = intval(preg_replace('/[^0-9]/', '', $produk_jual['karat_emas']));
                }

                $sql_transaksi = "INSERT INTO transaksi (tanggal, jenis_transaksi, sku, nama_produk, berat, karat_emas, jumlah, total_harga) 
                                  VALUES ('$tanggal_sekarang', 'Penjualan', '$sku', '$nama_produk', $berat, $karat_bersih, $qty_terjual, $total_harga)";
                
                if (mysqli_query($koneksi, $sql_transaksi)) {
                    bootstrap_stok_from_db(); 
                    header("Location: riwayat.php");
                    exit;
                } else {
                    $error_message = "Gagal mencatatkan riwayat transaksi: " . mysqli_error($koneksi);
                }
            } else {
                $error_message = "Gagal! Jumlah barang terjual melebihi stok gudang yang tersedia.";
            }
        } else {
            $error_message = "Produk tidak ditemukan di database.";
        }
    }
}

// 4. HANDLER HAPUS BARANG
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $sql_delete = "DELETE FROM produk WHERE id_produk = $delete_id";
    if (mysqli_query($koneksi, $sql_delete)) {
        bootstrap_stok_from_db(); 
        header("Location: stok.php"); 
        exit;
    } else {
        $error_message = "Gagal menghapus data: " . mysqli_error($koneksi);
    }
}

bootstrap_stok_from_db();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stok Perhiasan & Berlian - Singgalang Jaya</title>
    <?= render_head_assets(); ?>
</head>
<body class="text-gray-300 min-h-screen flex">
    <?= render_sidebar('stok'); ?>
    <main class="page-enter flex-grow p-8 space-y-6 max-w-7xl mx-auto">

        <?php if(!empty($success_message)): ?><div class="bg-emerald-950/50 border border-emerald-700/70 text-emerald-300 p-4 rounded-2xl text-sm font-medium"><?= htmlspecialchars($success_message) ?></div><?php endif; ?>
        <?php if(!empty($error_message)): ?><div class="bg-red-950/50 border border-red-800/70 text-red-300 p-4 rounded-2xl text-sm font-medium"><?= htmlspecialchars($error_message) ?></div><?php endif; ?>

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-2 border-b border-white/[0.06]">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-white tracking-tight">Manajemen Stok Barang</h1>
                <p class="text-xs text-gray-400 mt-1">Kelola perhiasan emas, logam mulia, dan berlian secara terpadu.</p>
            </div>
            <button onclick="openAnimatedModal('modal-tambah')" class="btn-gold px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider">+ Barang Masuk</button>
        </div>

        <div class="overflow-x-auto pb-1">
            <div class="tab-track">
                <div class="tab-slider"></div>
                <button onclick="filterKategori('Semua', this)" class="tab-btn tab-active px-4 py-2 text-xs font-semibold hover:text-white">Semua Stok</button>
                <button onclick="filterKategori('Perhiasan', this)" class="tab-btn px-4 py-2 text-xs font-semibold text-gray-400 hover:text-white">Perhiasan Emas</button>
                <button onclick="filterKategori('Logam Mulia', this)" class="tab-btn px-4 py-2 text-xs font-semibold text-gray-400 hover:text-white">Logam Mulia</button>
                <button onclick="filterKategori('Berlian', this)" class="tab-btn px-4 py-2 text-xs font-semibold text-gray-400 hover:text-white">Berlian</button>
            </div>
        </div>

        <div class="dark-card p-6 rounded-3xl">
            <input type="text" id="table-search" onkeyup="filterData()" class="input-luxury text-xs text-white placeholder-gray-500 p-3 rounded-2xl w-full mb-5" placeholder="Cari SKU atau nama barang di kategori ini...">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-gray-400 border-b border-white/[0.08] uppercase text-[10px] tracking-wider">
                            <th class="pb-3.5">Keterangan Produk</th>
                            <th class="pb-3.5 text-center">Jenis</th>
                            <th class="pb-3.5 text-center">Karat (Emas)</th>
                            <th class="pb-3.5 text-center">Carat (Berlian)</th>
                            <th class="pb-3.5 text-right">Harga Modal (Berlian)</th>
                            <th class="pb-3.5 text-right">Berat (gram)</th>
                            <th class="pb-3.5 text-right">Stok</th>
                            <th class="pb-3.5 text-center">Aksi Operasional</th>
                        </tr>
                    </thead>
                    <tbody id="stok-table-body" class="divide-y divide-white/[0.05]">
                        <?php foreach ($_SESSION['stok_db'] as $item):
                            $is_restock_manual = (isset($item['perlu_restock']) && ($item['perlu_restock'] === true || $item['perlu_restock'] == 1));
                        ?>
                        <tr class="table-row-interactive" data-jenis="<?= htmlspecialchars($item['jenis']) ?>">
                            <td class="py-4">
                                <div class="font-semibold text-white flex items-center gap-2">
                                    <?= htmlspecialchars($item['nama']) ?>
                                    <?php if($is_restock_manual): ?>
                                        <span class="text-[9px] bg-red-950/80 text-red-300 px-1.5 py-0.5 rounded-md border border-red-800/60 font-bold uppercase tracking-wider">Re-Stock</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[10px] text-gray-500 font-mono mt-0.5">SKU: <?= htmlspecialchars($item['kode']) ?></div>
                            </td>
                            <td class="py-4 text-center">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold <?= $item['jenis'] == 'Berlian' ? 'bg-cyan-950/70 text-cyan-300 border border-cyan-800/40' : ($item['jenis'] == 'Logam Mulia' ? 'bg-yellow-950/70 text-yellow-300 border border-yellow-800/40' : 'bg-amber-950/70 text-[#f3d9a4] border border-[#e5c07b]/30') ?>">
                                    <?= htmlspecialchars($item['jenis']) ?>
                                </span>
                            </td>
                            <td class="py-4 text-center tabular-nums"><?= $item['jenis'] == 'Berlian' ? '-' : $item['karat'].'K' ?></td>
                            <td class="py-4 text-center font-bold text-cyan-400 tabular-nums"><?= ($item['jenis'] == 'Berlian' && !empty($item['carat'])) ? number_format($item['carat'], 2) . ' ct' : '-' ?></td>
                            <td class="py-4 text-right text-slate-300 font-mono tabular-nums"><?= ($item['jenis'] == 'Berlian' && !empty($item['harga_modal'])) ? 'Rp '.number_format($item['harga_modal'], 0, ',', '.') : '-' ?></td>
                            <td class="py-4 text-right tabular-nums"><?= number_format($item['berat'], 2) ?> g</td>
                            <td class="py-4 text-right font-bold tabular-nums <?= $is_restock_manual ? 'text-red-400' : 'text-gray-200' ?>"><?= number_format($item['stok'], 0, ',', '.') ?> pcs</td>
                            <td class="py-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button onclick="openTerjualModal(<?= htmlspecialchars(json_encode($item)) ?>)" class="btn-motion bg-emerald-950/70 hover:bg-emerald-800/80 text-emerald-300 hover:text-white border border-emerald-700/50 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold">Terjual</button>
                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($item)) ?>)" class="btn-motion bg-sky-950/60 hover:bg-sky-800/70 text-sky-300 hover:text-white border border-sky-800/50 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold">Edit</button>
                                    <a href="?delete_id=<?= $item['id'] ?>" onclick="return confirm('Hapus item ini?')" class="btn-motion btn-danger-soft px-2.5 py-1.5 rounded-lg text-[11px] font-semibold">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modal-tambah" class="modal-backdrop hidden fixed inset-0 bg-black/75 backdrop-blur-md flex items-center justify-center p-4 z-50">
        <div class="modal-panel dark-card p-6 rounded-3xl w-full max-w-md text-left border-[#e5c07b]/20">
            <h3 class="text-base font-bold mb-4 text-white">Tambah Produk Baru</h3>
            <form action="" method="POST" class="space-y-4">
                <input type="hidden" name="crud_action" value="tambah">
                <input type="text" name="kode" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl" placeholder="Kode SKU">
                <input type="text" name="nama" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl" placeholder="Nama Barang">

                <select name="jenis" id="tambah-jenis" onchange="toggleCaratInput('tambah')" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    <option value="Perhiasan">Perhiasan Emas</option>
                    <option value="Logam Mulia">Logam Mulia</option>
                    <option value="Berlian">Berlian</option>
                </select>

                <div id="tambah-berlian-fields" class="hidden space-y-3 bg-[#10141c] p-3.5 rounded-2xl border border-cyan-900/40">
                    <div>
                        <label class="block text-[10px] font-bold text-cyan-400 uppercase mb-1">Carat Berlian (ct)</label>
                        <input type="number" step="0.01" name="carat" id="tambah-carat" placeholder="Contoh: 0.50" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-cyan-400 uppercase mb-1">Harga Modal Barang (Rp)</label>
                        <input type="text" name="harga_modal" id="tambah-modal-harga" onkeyup="formatRupiah(this)" placeholder="Rp 5.000.000" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div id="tambah-karat-box">
                        <span class="text-[9px] text-gray-400 block mb-1">Karat Emas</span>
                        <input type="number" name="karat" id="tambah-karat-input" placeholder="Karat" class="input-luxury w-full text-xs p-2.5 rounded-xl text-white">
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 block mb-1">Berat (g)</span>
                        <input type="number" step="0.01" name="berat" placeholder="Berat" required class="input-luxury w-full text-xs p-2.5 rounded-xl text-white">
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 block mb-1">Jumlah Stok</span>
                        <input type="number" name="stok" placeholder="Stok" required class="input-luxury w-full text-xs p-2.5 rounded-xl text-white">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 pt-2 border-t border-white/[0.06]">
                    <button type="button" onclick="closeAnimatedModal('modal-tambah')" class="btn-motion bg-white/[0.06] hover:bg-white/[0.12] text-gray-200 px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="btn-gold px-5 py-2 rounded-xl text-xs font-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-edit" class="modal-backdrop hidden fixed inset-0 bg-black/75 backdrop-blur-md flex items-center justify-center p-4 z-50">
        <div class="modal-panel dark-card p-6 rounded-3xl w-full max-w-md text-left border-[#e5c07b]/20">
            <h3 class="text-base font-bold mb-4 text-white">Edit Data Produk</h3>
            <form action="" method="POST" class="space-y-4">
                <input type="hidden" name="crud_action" value="edit">
                <input type="hidden" name="id" id="edit-id">

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Kode SKU (Permanen)</label>
                    <input type="text" name="kode" id="edit-kode" readonly class="w-full bg-white/[0.03] border border-white/[0.06] text-xs text-gray-500 p-2.5 rounded-xl outline-none font-mono">
                </div>

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Nama Produk / Barang</label>
                    <input type="text" name="nama" id="edit-nama" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl font-semibold">
                </div>

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Kategori Jenis</label>
                    <select name="jenis" id="edit-jenis" onchange="toggleCaratInput('edit')" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                        <option value="Perhiasan">Perhiasan Emas</option>
                        <option value="Logam Mulia">Logam Mulia</option>
                        <option value="Berlian">Berlian</option>
                    </select>
                </div>

                <div id="edit-berlian-fields" class="hidden space-y-3 bg-[#10141c] p-3.5 rounded-2xl border border-cyan-900/40">
                    <div>
                        <label class="block text-[10px] font-bold text-cyan-400 uppercase mb-1">Carat Berlian (ct)</label>
                        <input type="number" step="0.01" name="carat" id="edit-carat" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-cyan-400 uppercase mb-1">Harga Modal Barang (Rp)</label>
                        <input type="text" name="harga_modal" id="edit-modal-harga" onkeyup="formatRupiah(this)" class="input-luxury w-full text-xs text-white p-2.5 rounded-xl font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div id="edit-karat-box">
                        <span class="text-[9px] text-gray-400 block mb-1">Karat Emas</span>
                        <input type="number" name="karat" id="edit-karat" class="input-luxury w-full text-xs p-2.5 rounded-xl text-white">
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 block mb-1">Berat (g)</span>
                        <input type="number" step="0.01" name="berat" id="edit-berat" required class="input-luxury w-full text-xs p-2.5 rounded-xl text-white">
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 block mb-1">Jumlah Stok</span>
                        <input type="number" name="stok" id="edit-stok" required class="input-luxury w-full text-xs p-2.5 rounded-xl text-white">
                    </div>
                </div>

                <div class="flex items-center space-x-2.5 bg-[#0f131a] p-3 rounded-2xl border border-white/[0.06] mt-2">
                    <input type="checkbox" name="perlu_restock" id="edit-restock" value="1" class="w-4 h-4 rounded accent-[#c49746]">
                    <label for="edit-restock" class="text-xs text-gray-300 font-medium cursor-pointer select-none">Tandai barang ini Perlu Re-stock di Dashboard</label>
                </div>

                <div class="flex justify-end space-x-2 pt-2 border-t border-white/[0.06]">
                    <button type="button" onclick="closeAnimatedModal('modal-edit')" class="btn-motion bg-white/[0.06] hover:bg-white/[0.12] text-gray-200 px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="btn-gold px-5 py-2 rounded-xl text-xs font-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-terjual" class="modal-backdrop hidden fixed inset-0 bg-black/80 backdrop-blur-md flex items-center justify-center p-4 z-50">
        <div class="modal-panel dark-card border-emerald-800/60 p-6 rounded-3xl w-full max-w-sm text-left">
            <h3 class="text-base font-bold mb-1 text-white">Konfirmasi Barang Terjual</h3>
            <p class="text-[11px] text-gray-400 mb-4">Data ini otomatis memotong stok gudang & tersinkron ke riwayat kasir.</p>

            <form action="" method="POST" class="space-y-4">
                <input type="hidden" name="crud_action" value="proses_terjual">
                <input type="hidden" name="terjual_id" id="terjual-id">

                <div class="bg-[#0f131a] p-3.5 rounded-2xl border border-white/[0.06]">
                    <span class="text-[10px] text-gray-500 uppercase font-bold">Nama Produk Terpilih</span>
                    <div id="terjual-nama" class="text-sm font-bold text-white mt-0.5"></div>
                    <div id="terjual-sku" class="text-[10px] text-emerald-400 font-mono mt-0.5"></div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Jumlah Keluar (Pcs)</label>
                        <input type="number" name="terjual_qty" id="terjual-qty" value="1" min="1" required class="input-luxury w-full text-xs text-white p-2.5 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Sisa Stok Toko</label>
                        <input type="text" id="terjual-stok-max" readonly class="w-full bg-white/[0.03] border border-white/[0.06] text-xs text-gray-400 p-2.5 rounded-xl outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1">Total Harga Jual Riil (Rp)</label>
                    <input type="text" name="terjual_total_harga" onkeyup="formatRupiah(this)" placeholder="Masukkan nominal deal" required class="input-luxury w-full text-xs text-emerald-300 font-bold p-3 rounded-xl">
                </div>

                <div class="flex justify-end space-x-2 pt-2 border-t border-white/[0.06]">
                    <button type="button" onclick="closeAnimatedModal('modal-terjual')" class="btn-motion bg-white/[0.06] hover:bg-white/[0.12] text-gray-200 px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="btn-motion btn-emerald px-5 py-2 rounded-xl text-xs font-bold">Konfirmasi Keluar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    let kategoriAktif = "Semua";

    function filterKategori(kategori, elemenTombol) {
        kategoriAktif = kategori;
        const semuaTombol = document.getElementsByClassName('tab-btn');
        for (let btn of semuaTombol) {
            btn.classList.remove('tab-active', 'text-gray-300');
            btn.classList.add('text-gray-400');
        }
        elemenTombol.classList.add('tab-active');
        elemenTombol.classList.remove('text-gray-400');
        if (window.updateTabSlider) {
            window.updateTabSlider(elemenTombol);
        }
        filterData();
    }

    function filterData() {
        const inputKataKunci = document.getElementById('table-search').value.toUpperCase();
        const rows = document.getElementById('stok-table-body').getElementsByTagName('tr');

        for (let i = 0; i < rows.length; i++) {
            const jenisProduk = rows[i].getAttribute('data-jenis');
            const teksBaris = rows[i].textContent.toUpperCase();

            const cocokKategori = (kategoriAktif === "Semua" || jenisProduk === kategoriAktif);
            const cocokKataKunci = (teksBaris.indexOf(inputKataKunci) > -1);

            if (cocokKategori && cocokKataKunci) {
                rows[i].style.display = "";
                rows[i].classList.remove('row-reveal');
                void rows[i].offsetWidth;
                rows[i].classList.add('row-reveal');
            } else {
                rows[i].style.display = "none";
            }
        }
    }

    function toggleCaratInput(modalType) {
        const jenisSelect = document.getElementById(modalType + '-jenis').value;
        const berlianFields = document.getElementById(modalType + '-berlian-fields');
        const caratInput = document.getElementById(modalType + '-carat');
        const karatBox = document.getElementById(modalType + '-karat-box');
        const karatInput = document.getElementById(modalType + '-karat');
        const karatInputTambah = document.getElementById('tambah-karat-input');

        if (jenisSelect === 'Berlian') {
            if(berlianFields) berlianFields.classList.remove('hidden');
            if(caratInput) caratInput.required = true;
            if(karatBox) karatBox.classList.add('hidden');
            if(karatInput) karatInput.required = false;
            if(karatInputTambah) karatInputTambah.required = false;
        } else {
            if(berlianFields) berlianFields.classList.add('hidden');
            if(caratInput) caratInput.required = false;
            if(caratInput) caratInput.value = '';
            if(karatBox) karatBox.classList.remove('hidden');
            if(karatInput) karatInput.required = true;
            if(karatInputTambah) karatInputTambah.required = true;
        }
    }

    function openEditModal(item) {
        document.getElementById('edit-id').value = item.id;
        document.getElementById('edit-kode').value = item.kode;
        document.getElementById('edit-nama').value = item.nama;
        document.getElementById('edit-jenis').value = item.jenis;
        document.getElementById('edit-karat').value = item.karat ? item.karat : 0;
        document.getElementById('edit-berat').value = item.berat;
        document.getElementById('edit-stok').value = item.stok;
        
        // Pengecekan kondisi status re-stock (bisa boolean atau integer 1/0)
        document.getElementById('edit-restock').checked = (item.perlu_restock === true || item.perlu_restock == 1);
        
        toggleCaratInput('edit');
        
        if (item.jenis === 'Berlian') {
            document.getElementById('edit-carat').value = item.carat ? item.carat : '';
            document.getElementById('edit-modal-harga').value = item.harga_modal ? formatAngkaRaw(item.harga_modal) : '';
        }
        openAnimatedModal('modal-edit');
    }

    function openTerjualModal(item) {
        document.getElementById('terjual-id').value = item.id;
        document.getElementById('terjual-nama').innerText = item.nama;
        document.getElementById('terjual-sku').innerText = "SKU: " + item.kode;
        document.getElementById('terjual-stok-max').value = item.stok + " Pcs Tersedia";
        document.getElementById('terjual-qty').max = item.stok;
        document.getElementById('terjual-qty').value = 1;
        openAnimatedModal('modal-terjual');
    }

    function formatAngkaRaw(angka) {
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