<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. KONEKSI KE DATABASE (Menggunakan Ekstensi MySQLi agar Selaras dengan Alur Sistem Anda)
$host     = "localhost";
$username = "root";
$password = "";
$database = "login_admin"; // Sesuai dengan nama database Anda

$koneksi = mysqli_connect($host, $username, $password, $database);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// 2. INISIALISASI STRUKTUR SEMENTARA AGAR PAGES LAIN TIDAK ERROR
if (!isset($_SESSION['stok_db'])) {
    $_SESSION['stok_db'] = [];
}

if (!isset($_SESSION['transaksi_db'])) {
    $_SESSION['transaksi_db'] = [];
}

if (!isset($_SESSION['harga_emas_db'])) {
    $_SESSION['harga_emas_db'] = [
        'harga_beli' => 0,
        'harga_logam_mulia_antam' => 0,
        'terakhir_diperbarui' => '-'
    ];
}

// 3. FUNGSI BOOTSTRAP: Menyesuaikan dengan Struktur Tabel Riil di MySQL
function bootstrap_stok_from_db(): void {
    global $koneksi; // Mengambil variabel koneksi dari luar fungsi

    if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
        return;
    }

    // Ambil data stok langsung dari database riil (Tabel: produk & kategori)
    $sql = "
        SELECT 
            p.id_produk,
            p.sku,
            p.nama_barang,
            p.karat_emas,
            p.carat_berlian,
            p.harga_modal_berlian,
            p.berat,
            p.stok,
            p.perlu_restock,
            k.nama_kategori
        FROM produk p
        LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
        ORDER BY p.id_produk ASC
    ";

    $result = mysqli_query($koneksi, $sql);

    $stok = [];
    if ($result && mysqli_num_rows($result) > 0) {
        while ($r = mysqli_fetch_assoc($result)) {
            // Pemetaan nama jenis/kategori agar sesuai dengan logika pembacaan di sistem
            $jenis_peta = 'Perhiasan';
            if ($r['nama_kategori'] === 'Logam Mulia') {
                $jenis_peta = 'Logam Mulia';
            } elseif ($r['nama_kategori'] === 'Berlian') {
                $jenis_peta = 'Berlian';
            }

            $stok[] = [
                'id'            => (int)$r['id_produk'],
                'kode'          => $r['sku'],            // Kolom 'sku' dari DB dipetakan ke 'kode' di program
                'nama'          => $r['nama_barang'],    // Kolom 'nama_barang' dipetakan ke 'nama'
                'jenis'         => $jenis_peta,          // Hasil pemetaan string kategori
                'karat'         => ($jenis_peta === 'Berlian') ? 0 : (int)$r['karat_emas'],
                'berat'         => (float)$r['berat'],
                'stok'          => (int)$r['stok'],
                'carat'         => ($jenis_peta === 'Berlian') ? (float)$r['carat_berlian'] : 0,
                'harga_modal'   => ($jenis_peta === 'Berlian') ? (int)$r['harga_modal_berlian'] : 0,

                // PERBAIKAN UTAMA: Mengambil nilai murni 1 atau 0 dari database tanpa intervensi jumlah sisa stok produk
                'perlu_restock' => (isset($r['perlu_restock']) && $r['perlu_restock'] == 1) ? true : false,
            ];
        }
    }

    $_SESSION['stok_db'] = $stok;
}

// Jalankan pengambilan data stok otomatis dari MySQL
bootstrap_stok_from_db();

// 4. PROTEKSI HALAMAN
function proteksi_halaman() {
    if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
        header("Location: login.php");
        exit;
    }
}

// 5. SHARED HEAD ASSETS (FONTS, LUXURY THEME & MOTION SYSTEM)
function render_head_assets() {
    return '
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
    <script src="assets/motion.js" defer></script>
    ';
}

// 6. SIDEBAR COMPONENT
function render_sidebar($active_page) {
    $menu = [
        'dashboard' => ['index.php', '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"/></svg>', 'Dashboard'],
        'stok'      => ['stok.php', '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>', 'Stok Perhiasan'],
        'harga'     => ['harga.php', '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>', 'Harga Harian'],
        'scan'      => ['scan.php', '', 'Scan Barang'],
        'riwayat'   => ['riwayat.php', '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>', 'Riwayat Transaksi'],
    ];

    $html = '<aside class="sidebar-shell w-64 flex flex-col justify-between shrink-0 sticky top-0 h-screen z-20"><div>';

    $html .= '<div class="flex flex-col items-center justify-center pt-8 pb-6 border-b border-white/[0.06] px-4">';
    $html .= '    <div class="brand-emblem w-16 h-16 rounded-full flex items-center justify-center mb-3.5">';
    $html .= '        <svg class="w-7 h-7 text-[#e5c07b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">';
    $html .= '            <path d="M6 3h12l4 6-10 12L2 9z" />';
    $html .= '            <path d="M11 3 8 9l4 12 4-12-3-6" />';
    $html .= '            <path d="M2 9h20" />';
    $html .= '        </svg>';
    $html .= '    </div>';
    $html .= '    <div class="text-center">';
    $html .= '        <h2 class="font-display text-[15px] font-bold tracking-[0.14em] text-[#f3d9a4] uppercase">Singgalang Jaya</h2>';
    $html .= '        <p class="text-[9px] uppercase tracking-[0.26em] text-gray-500 font-semibold mt-1">Sistem Inventori</p>';
    $html .= '    </div>';
    $html .= '</div><nav class="mt-6 space-y-1.5">';

    foreach ($menu as $key => $data) {
        $is_active = ($active_page == $key);
        $nav_state_class = $is_active ? 'nav-active' : 'text-gray-400 hover:text-white';
        $icon_color_class = $is_active ? 'text-[#e5c07b]' : 'text-gray-500 group-hover:text-[#e5c07b]';

        $icon_content = $data[1];
        if ($key === 'scan') {
            $ping_animation_class = $is_active ? 'animate-ping opacity-30 bg-[#e5c07b]' : 'opacity-0 group-hover:animate-ping group-hover:opacity-20 bg-[#e5c07b]';
            $icon_content = '<div class="relative w-5 h-5 flex items-center justify-center"><span class="absolute inline-flex h-full w-full rounded-md ' . $ping_animation_class . '"></span><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h2M4 8h16M4 16h16M4 4h4v4H4V4zm0 12h4v4H4v-4zm12-12h4v4h-4V4z"/></svg></div>';
        }

        $html .= '<a href="' . $data[0] . '" class="nav-item group flex items-center space-x-3 px-4 py-3 text-sm font-medium ' . $nav_state_class . '">';
        $html .= '<span class="nav-icon ' . $icon_color_class . ' shrink-0">' . $icon_content . '</span>';
        $html .= '<span class="tracking-wide">' . $data[2] . '</span></a>';
    }

    $html .= '</nav></div>';
    $html .= '<div class="p-4 border-t border-white/[0.06] bg-black/30 flex items-center justify-between gap-2"><div class="truncate">';
    $html .= '<p class="text-xs text-white font-semibold truncate">' . htmlspecialchars($_SESSION['admin_email'] ?? 'Admin') . '</p><p class="text-[10px] text-[#c49746]/80 font-medium">Administrator</p></div>';
    $html .= '<a href="login.php?logout" class="btn-motion btn-danger-soft px-3 py-1.5 rounded-xl text-xs font-semibold shrink-0">Keluar</a></div></aside>';

    return $html;
}
?>
