<?php
require_once 'config.php';
proteksi_halaman();

// =========================================================
// INTERNAL API: DIJALANKAN OTOMATIS SAAT KAMERA MENDETEKSI SKU
// =========================================================
if (isset($_GET['ajax_search_sku'])) {
    header('Content-Type: application/json');
    $sku_input = mysqli_real_escape_string($koneksi, strtoupper(trim($_GET['ajax_search_sku'])));
    
    // Cari kecocokan SKU di tabel produk beserta nama kategorinya
    $query = "SELECT p.*, k.nama_kategori 
              FROM produk p 
              LEFT JOIN kategori k ON p.id_kategori = k.id_kategori 
              WHERE UPPER(p.sku) = '$sku_input' LIMIT 1";
              
    $result = mysqli_query($koneksi, $query);
    
    if ($result && mysqli_num_rows($result) === 1) {
        $data = mysqli_fetch_assoc($result);
        echo json_encode([
            'status' => 'success',
            'data' => [
                'sku' => $data['sku'],
                'nama' => $data['nama_barang'],
                'jenis' => $data['karat_emas'] ? 'Perhiasan Emas' : 'Berlian / Logam Mulia',
                'karat' => $data['karat_emas'] ?? '-',
                'carat' => $data['carat_berlian'] ? $data['carat_berlian'].' ct' : '-',
                'berat' => number_format($data['berat'], 2).' g',
                'stok' => number_format($data['stok']).' pcs'
            ]
        ]);
    } else {
        echo json_encode(['status' => 'not_found']);
    }
    exit;
}

// Ambil daftar produk aktif dari database untuk Dropdown Generator QR
$list_produk = [];
$res_produk = mysqli_query($koneksi, "SELECT p.sku, p.nama_barang, p.berat, p.carat_berlian, k.nama_kategori 
                                      FROM produk p 
                                      LEFT JOIN kategori k ON p.id_kategori = k.id_kategori 
                                      ORDER BY p.sku ASC");
while ($row_p = mysqli_fetch_assoc($res_produk)) {
    $list_produk[] = $row_p;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Scan & Buat QR Code - Toko Emas Sianggalang Jaya</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0d0f12; } 
        .dark-card { background-color: #16191e; border: 1px solid #22272f; } 
        .gold-gradient { background: linear-gradient(135deg, #e5c07b 0%, #c49746 100%); }
        
        #reader { width: 100% !important; border: none !important; background-color: transparent !important; }
        #reader video { object-fit: cover !important; width: 100% !important; border-radius: 1rem; min-height: 300px; }
    </style>
</head>
<body class="text-gray-300 min-h-screen flex">
    <?= render_sidebar('scan'); ?>
    
    <main class="flex-grow p-8 space-y-8 overflow-y-auto max-w-6xl mx-auto">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Fitur QR Code Smart</h1>
            <p class="text-[11px] text-gray-500 mt-1">Scan kode barang via kamera atau pilih produk untuk menghasilkan label QR cetak.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <div class="dark-card p-6 rounded-3xl flex flex-col justify-between space-y-4">
                <div>
                    <h3 class="text-base font-bold text-white mb-1">Scan QR / Barcode Barang</h3>
                    <p class="text-[11px] text-gray-500 mb-4">Pilih kamera aktif lalu tekan "START".</p>
                    
                    <div class="space-y-3">
                        <div class="flex gap-2">
                            <select id="camera-select" class="flex-grow bg-[#111419] border border-gray-800 text-xs text-white p-2.5 rounded-xl outline-none focus:border-[#c49746]">
                                <option value="">Mendeteksi kamera perangkat...</option>
                            </select>
                            <button onclick="startScanning()" id="btn-toggle-scan" class="bg-emerald-700 hover:bg-emerald-600 text-slate-950 px-5 py-2 rounded-xl text-xs font-bold transition">START</button>
                        </div>
                        
                        <div class="relative w-full min-h-[300px] mx-auto overflow-hidden rounded-2xl border border-gray-800 bg-[#111419] flex items-center justify-center p-2">
                            <div id="reader"></div>
                            
                            <div id="scan-laser" class="hidden absolute inset-x-0 top-1/2 -translate-y-1/2 border border-dashed border-[#e5c07b]/30 mx-8 h-16 rounded-lg pointer-events-none animate-pulse">
                                <div class="w-full h-0.5 bg-[#e5c07b] shadow-[0_0_10px_#e5c07b] absolute top-1/2 left-0 -translate-y-1/2"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="container-informasi" class="p-4 bg-[#111419] border border-gray-800 rounded-xl space-y-2">
                    <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Hasil Pemindaian SKU:</p>
                    <div id="scan-result" class="text-xs font-mono text-gray-500 italic">Belum ada barcode/QR yang dipindai...</div>
                    
                    <div id="product-details" class="hidden pt-2 border-t border-gray-800/60 grid grid-cols-2 gap-2 text-xs">
                        <div class="col-span-2"><span class="text-gray-500">Nama Produk:</span> <b id="p-nama" class="text-white"></b></div>
                        <div><span class="text-gray-500">Karat Emas:</span> <b id="p-karat" class="text-[#e5c07b]"></b></div>
                        <div><span class="text-gray-500">Berat Barang:</span> <b id="p-berat" class="text-gray-300"></b></div>
                        <div><span class="text-gray-500">Carat Berlian:</span> <b id="p-carat" class="text-cyan-400"></b></div>
                        <div><span class="text-gray-500">Sisa Stok Gudang:</span> <b id="p-stok" class="text-emerald-400"></b></div>
                    </div>
                </div>
            </div>

            <div class="dark-card p-6 rounded-3xl flex flex-col justify-between space-y-6">
                <div>
                    <h3 class="text-base font-bold text-white mb-1">Buat QR Code dari Database</h3>
                    <p class="text-[11px] text-gray-500 mb-4">Pilih produk terdaftar untuk membuat gambar label QR secara otomatis.</p>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Pilih Produk Toko</label>
                            <select id="qr-product-select" class="w-full bg-[#111419] border border-gray-800 text-xs text-white p-3 rounded-xl focus:border-[#c49746] outline-none font-medium">
                                <option value="">-- Pilih SKU / Nama Produk --</option>
                                <?php foreach($list_produk as $p): ?>
                                    <option value="<?= htmlspecialchars($p['sku']) ?>" 
                                            data-nama="<?= htmlspecialchars($p['nama_barang']) ?>" 
                                            data-berat="<?= number_format($p['berat'], 2) ?> g"
                                            data-jenis="<?= htmlspecialchars($p['nama_kategori']) ?>"
                                            data-carat="<?= (float)$p['carat_berlian'] > 0 ? number_format($p['carat_berlian'], 2).' ct' : '' ?>">
                                        <?= htmlspecialchars($p['sku']) ?> - <?= htmlspecialchars($p['nama_barang']) ?> (<?= htmlspecialchars($p['nama_kategori']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button onclick="generateQRCodeWithText()" class="w-full gold-gradient text-slate-950 p-2.5 rounded-xl font-bold text-xs transition uppercase hover:opacity-90">Hasilkan Label QR</button>
                    </div>
                </div>

                <div class="flex flex-col items-center justify-center p-6 bg-[#111419] border border-dashed border-gray-800 rounded-2xl min-h-[260px] space-y-4">
                    <div id="qrcode" class="hidden"></div>
                    <canvas id="qr-canvas" class="p-3 bg-white rounded-xl hidden shadow-md"></canvas>
                    <p id="qr-placeholder" class="text-xs text-gray-600 text-center">Label QR Code akan muncul di sini setelah produk dipilih.</p>
                    
                    <button id="btn-download" onclick="downloadQRLabel()" class="hidden bg-slate-800 hover:bg-slate-700 text-amber-400 border border-amber-500/20 px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        UNDUH DATA QR (.PNG)
                    </button>
                </div>
            </div>

        </div>
    </main>

    <script>
    let html5QrCode = null;
    let kameraSedangAktif = false;
    let currentSelectedSku = "";

    document.addEventListener("DOMContentLoaded", function() {
        // Berikan jeda inisialisasi agar DOM kontainer siap
        setTimeout(() => {
            initKameraUtama();
        }, 300);
    });

    function initKameraUtama() {
        const selectKamera = document.getElementById('camera-select');
        Html5Qrcode.getCameras().then(devices => {
            if (devices && devices.length > 0) {
                selectKamera.innerHTML = "";
                devices.forEach((device, index) => {
                    const option = document.createElement('option');
                    option.value = device.id;
                    if (device.label.toLowerCase().includes('back') || device.label.toLowerCase().includes('environment') || device.label.toLowerCase().includes('rear')) {
                        option.selected = true;
                    }
                    option.text = device.label || `Kamera ${index + 1}`;
                    selectKamera.appendChild(option);
                });
            } else {
                selectKamera.innerHTML = '<option value="">Kamera fisik tidak terdeteksi</option>';
            }
        }).catch(err => {
            selectKamera.innerHTML = '<option value="">Klik START untuk memicu izin akses</option>';
        });
    }

    // =========================================================
    // PEMBARUAN UTAMA: ENGINE START STREAM KAMERA STABIL & RESPONSIF
    // =========================================================
    function startScanning() {
        const selectKamera = document.getElementById('camera-select').value;
        const btnUtama = document.getElementById('btn-toggle-scan');
        const laserLine = document.getElementById('scan-laser');
        
        if (kameraSedangAktif) {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    kameraSedangAktif = false;
                    btnUtama.innerText = "START";
                    btnUtama.className = "bg-emerald-700 hover:bg-emerald-600 text-slate-950 px-5 py-2 rounded-xl text-xs font-bold transition";
                    laserLine.classList.add('hidden');
                    document.getElementById('reader').innerHTML = ""; // Bersihkan kontainer video
                }).catch(err => console.error("Gagal menghentikan kamera:", err));
            }
        } else {
            // Selalu bersihkan element penampung sebelum memulai stream baru
            document.getElementById('reader').innerHTML = "";
            
            // Instansiasi murni engine html5-qrcode terikat ke DOM #reader
            html5QrCode = new Html5QrCode("reader");
            
            // Menggunakan fungsi penentu kotak bidik (responsive qrbox) agar kompatibel di resolusi horizontal/vertikal
            const configPemindai = {
                fps: 25, 
                qrbox: function(viewfinderWidth, viewFinderHeight) {
                    // Membuat kotak fokus horisontal ideal untuk barcode perhiasan & QR Code
                    const minEdge = Math.min(viewfinderWidth, viewFinderHeight);
                    const widthBox = Math.floor(minEdge * 0.85);
                    const heightBox = Math.floor(minEdge * 0.60);
                    return { width: widthBox, height: heightBox };
                },
                aspectRatio: 1.0
            };

            // Tentukan target kamera: Gunakan value dropdown atau gunakan parameter environment jika kosong
            const targetKamera = (selectKamera && selectKamera !== "") ? selectKamera : { facingMode: "environment" };

            html5QrCode.start(
                targetKamera, 
                configPemindai,
                (decodedText) => {
                    // Callback Sukses Mendeteksi Barcode/QR Code
                    document.getElementById('scan-result').innerText = decodedText.toUpperCase();
                    document.getElementById('scan-result').className = "text-sm font-mono text-emerald-400 font-bold break-all";
                    
                    if (navigator.vibrate) navigator.vibrate(120); 
                    fetchDataBarangDariDB(decodedText);
                },
                (errorMessage) => {
                    // Scanning ongoing... (Abaikan log pesan untuk menjaga performa memori)
                }
            ).then(() => {
                kameraSedangAktif = true;
                btnUtama.innerText = "STOP";
                btnUtama.className = "bg-red-700 hover:bg-red-600 text-white px-5 py-2 rounded-xl text-xs font-bold transition";
                laserLine.classList.remove('hidden');
            }).catch(err => {
                console.error("Gagal membuka kamera:", err);
                // Jika error akibat izin media diblokir, picu penanganan pop-up browser secara paksa
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(stream => {
                        stream.getTracks().forEach(track => track.stop());
                        initKameraUtama();
                        alert("Izin kamera diaktifkan! Silakan tekan kembali tombol START.");
                    })
                    .catch(mediaErr => {
                        alert("Gagal mengakses kamera! Pastikan Anda mengizinkan akses kamera pada ikon gembok di sebelah URL alamat browser Anda.");
                    });
            });
        }
    }

    function fetchDataBarangDariDB(sku) {
        const detailContainer = document.getElementById('product-details');
        fetch(`?ajax_search_sku=${encodeURIComponent(sku)}`)
            .then(response => response.json())
            .then(res => {
                if (res.status === 'success') {
                    document.getElementById('p-nama').innerText = res.data.nama;
                    document.getElementById('p-karat').innerText = res.data.karat;
                    document.getElementById('p-berat').innerText = res.data.berat;
                    document.getElementById('p-carat').innerText = res.data.carat;
                    document.getElementById('p-stok').innerText = res.data.stok;
                    detailContainer.classList.remove('hidden');
                } else {
                    detailContainer.classList.add('hidden');
                    document.getElementById('scan-result').innerText = sku.toUpperCase() + " (Tidak Ada di Stok)";
                    document.getElementById('scan-result').className = "text-xs font-mono text-red-400 italic break-all";
                }
            });
    }

    function generateQRCodeWithText() {
        const selectMenu = document.getElementById("qr-product-select");
        const skuVal = selectMenu.value;
        
        if (!skuVal) {
            alert("Silakan pilih produk dari database terlebih dahulu!");
            return;
        }

        currentSelectedSku = skuVal.toUpperCase();
        const optionTerpilih = selectMenu.options[selectMenu.selectedIndex];
        const beratProduk = optionTerpilih.getAttribute("data-berat");
        const jenisKategori = optionTerpilih.getAttribute("data-jenis");
        const caratBerlian = optionTerpilih.getAttribute("data-carat");

        const qrcodeContainer = document.getElementById("qrcode");
        qrcodeContainer.innerHTML = ""; 

        const qrInstansi = new QRCode(qrcodeContainer, {
            text: currentSelectedSku,
            width: 150,
            height: 150,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });

        setTimeout(() => {
            const imgQr = qrcodeContainer.querySelector("img");
            if (!imgQr) return;

            const canvas = document.getElementById("qr-canvas");
            const ctx = canvas.getContext("2d");

            if (jenisKategori === "Berlian") {
                canvas.width = 180;
                canvas.height = 235;
            } else {
                canvas.width = 180;
                canvas.height = 220;
            }

            ctx.fillStyle = "#ffffff";
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(imgQr, 15, 15, 150, 150);

            ctx.fillStyle = "#000000";
            ctx.textAlign = "center";
            
            ctx.font = "bold 11px font-mono, sans-serif";
            ctx.fillText(currentSelectedSku, 90, 185);

            ctx.font = "600 10px 'Plus Jakarta Sans', sans-serif";
            ctx.fillStyle = "#4a5568";
            ctx.fillText("Berat: " + beratProduk, 90, 202);

            if (jenisKategori === "Berlian" && caratBerlian !== "") {
                ctx.font = "bold 10px 'Plus Jakarta Sans', sans-serif";
                ctx.fillStyle = "#0ea5e9"; 
                ctx.fillText("Carat: " + caratBerlian, 90, 218);
            }

            document.getElementById("qr-placeholder").classList.add("hidden");
            canvas.classList.remove("hidden");
            document.getElementById("btn-download").classList.remove("hidden");
        }, 150);
    }

    function downloadQRLabel() {
        const canvas = document.getElementById("qr-canvas");
        if (canvas.classList.contains("hidden")) return;

        const imageUri = canvas.toDataURL("image/png");
        
        const linkTrigger = document.createElement("a");
        linkTrigger.href = imageUri;
        linkTrigger.download = `QR_LABEL_${currentSelectedSku}.png`;
        document.body.appendChild(linkTrigger);
        linkTrigger.click();
        document.body.removeChild(linkTrigger);
    }
    </script>
</body>
</html>