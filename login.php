<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php'; // Mengandung koneksi ke database login_admin ($koneksi)

$error_message = "";

// =========================================================================
// PERBAIKAN UTAMA: SISTEM LOGOUT TOTAL & PEMBERSIHAN COOKIE SESSION
// =========================================================================
if (isset($_GET['logout'])) {
    // 1. Kosongkan seluruh data array $_SESSION
    $_SESSION = array();

    // 2. Hapus cookie session dari browser klien agar session lama mati total
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // 3. Hancurkan session di server
    session_destroy();

    // 4. Redirect bersih ke halaman login tanpa parameter URL lagi
    header("Location: login.php");
    exit;
}

// Jika admin sudah dalam keadaan login aktif, jangan izinkan akses halaman ini, lempar ke index.php
if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['login'])) {
    $username = trim((string)$_POST['username']);
    $password = (string)$_POST['password'];

    // Mengamankan input dari SQL Injection
    $username = mysqli_real_escape_string($koneksi, $username);
    $password_md5 = md5($password); // Sesuai dengan hash MD5 di phpMyAdmin Anda

    // Query mencari admin berdasarkan email di database login_admin
    $query = "SELECT * FROM admin WHERE email = '$username' AND password = '$password_md5' LIMIT 1";
    $result = mysqli_query($koneksi, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        $_SESSION['is_logged_in'] = true;
        $_SESSION['admin_email'] = $user['email']; // Nilai email dari database (admin@gmail.com)
        $_SESSION['admin_username'] = $user['nama_lengkap'];

        // Mengambil data stok dari database sebelum diarahkan ke halaman utama
        bootstrap_stok_from_db();

        header("Location: index.php");
        exit;
    }

    $error_message = "Login Gagal! Username (Email) atau Password salah.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Singgalang Jaya</title>
    <?= render_head_assets(); ?>
</head>
<body class="text-gray-300 flex items-center justify-center min-h-screen p-4 relative overflow-hidden">

    <div class="ambient-orb pointer-events-none fixed -top-32 -right-24 w-96 h-96 rounded-full bg-[#c49746]/15 blur-3xl"></div>
    <div class="ambient-orb pointer-events-none fixed -bottom-32 -left-24 w-96 h-96 rounded-full bg-[#e5c07b]/10 blur-3xl" style="animation-delay: -4s;"></div>

    <div class="dark-card page-enter relative pt-11 pb-9 px-8 rounded-[34px] w-full max-w-[430px] border border-[#e5c07b]/15 text-center backdrop-blur-xl">

        <div class="flex flex-col items-center justify-center mb-6">
            <div class="brand-emblem w-16 h-16 rounded-full flex items-center justify-center mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-7 h-7 text-[#e5c07b]">
                    <path d="M6 3h12l4 6-10 12L2 9z" fill="url(#goldGradientLogin)" stroke="url(#goldStrokeLogin)" stroke-width="1.2"/>
                    <path d="M12 3v18" stroke="#fff" stroke-opacity="0.12"/>
                    <path d="M2 9h20" stroke="#fff" stroke-opacity="0.16"/>
                    <path d="M6 3l6 6 6-6" stroke="#fff" stroke-opacity="0.16"/>
                    <path d="M12 21L6 9h12z" stroke="#fff" stroke-opacity="0.12"/>
                    <defs>
                        <linearGradient id="goldGradientLogin" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#f3e7c4" stop-opacity="0.22" />
                            <stop offset="50%" stop-color="#c49746" stop-opacity="0.06" />
                            <stop offset="100%" stop-color="#9a7432" stop-opacity="0.22" />
                        </linearGradient>
                        <linearGradient id="goldStrokeLogin" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#e5c07b" />
                            <stop offset="50%" stop-color="#f3e7c4" />
                            <stop offset="100%" stop-color="#c49746" />
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <h2 class="font-display text-lg font-bold tracking-[0.22em] text-[#f3d9a4] uppercase">Singgalang Jaya</h2>
            <p class="text-[10px] uppercase tracking-[0.3em] text-gray-500 mt-1">Sistem Inventori</p>
        </div>

        <div class="mb-7">
            <h3 class="text-2xl font-bold text-white mb-1.5 tracking-tight">Selamat Datang</h3>
            <p class="text-xs text-gray-400">Silahkan akses panel manajemen inventory</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="bg-red-950/50 border border-red-800/70 text-red-300 p-3.5 mb-5 text-xs rounded-2xl text-left font-medium"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4 text-left">
            <div>
                <label class="block text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1.5 ml-1">Email Admin</label>
                <input type="text" name="username" required
                       class="input-luxury w-full text-white placeholder-gray-500 px-4 py-3.5 rounded-2xl text-xs font-semibold"
                       placeholder="admin@gmail.com">
            </div>

            <div>
                <label class="block text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1.5 ml-1">Kata Sandi</label>
                <div class="relative">
                    <input type="password" id="login-password" name="password" required
                           class="input-luxury w-full text-white placeholder-gray-500 px-4 py-3.5 pr-11 rounded-2xl text-xs font-semibold tracking-widest"
                           placeholder="••••••••">
                    <button type="button" onclick="toggleLoginPassword()" aria-label="Tampilkan sandi"
                            class="btn-motion absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#e5c07b] p-1.5 rounded-lg">
                        <svg id="eye-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1 pb-2 px-1 text-[11px]">
                <label class="flex items-center space-x-2 text-gray-400 cursor-pointer select-none hover:text-gray-200 transition">
                    <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded bg-gray-800 border-gray-700 accent-[#c49746]">
                    <span>Simpan sandi</span>
                </label>
                <a href="#" class="text-[#e5c07b] hover:text-[#f3d9a4] font-medium transition">Butuh Bantuan?</a>
            </div>

            <button type="submit" name="login"
                    class="btn-gold w-full py-4 rounded-2xl font-bold uppercase tracking-[0.2em] text-xs">
                Masuk
            </button>
        </form>

        <div class="relative flex py-6 items-center justify-center">
            <div class="flex-grow border-t border-white/[0.07]"></div>
            <span class="flex-shrink mx-4 text-[10px] text-gray-500 uppercase tracking-widest">Pilih Metode Lain</span>
            <div class="flex-grow border-t border-white/[0.07]"></div>
        </div>

        <div class="flex items-center justify-center space-x-3.5">
            <button type="button" class="btn-motion w-11 h-11 rounded-full bg-white/[0.03] border border-white/[0.08] flex items-center justify-center text-gray-400 hover:text-[#f3d9a4] hover:border-[#e5c07b]/40 hover:bg-[#e5c07b]/10">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12.24 10.285V13.4h6.887C18.2 15.614 15.645 18 12.24 18c-3.86 0-7-3.14-7-7s3.14-7 7-7c1.71 0 3.28.61 4.5 1.64l2.39-2.39C17.16 1.41 14.85 0 12.24 0 5.58 0 0 5.58 0 12.24s5.58 12.24 12.24 12.24c6.96 0 11.57-4.89 11.57-11.79 0-.79-.07-1.4-.21-2.01H12.24z"/>
                </svg>
            </button>
            <button type="button" class="btn-motion w-11 h-11 rounded-full bg-white/[0.03] border border-white/[0.08] flex items-center justify-center text-gray-400 hover:text-[#f3d9a4] hover:border-[#e5c07b]/40 hover:bg-[#e5c07b]/10">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 4.17c.66-.81 1.11-1.93.99-3.06-1 .04-2.21.67-2.93 1.49-.62.69-1.16 1.84-1.01 2.96 1.12.09 2.27-.58 2.95-1.39z"/>
                </svg>
            </button>
            <button type="button" class="btn-motion w-11 h-11 rounded-full bg-white/[0.03] border border-white/[0.08] flex items-center justify-center text-gray-400 hover:text-[#f3d9a4] hover:border-[#e5c07b]/40 hover:bg-[#e5c07b]/10">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
            </button>
        </div>

    </div>

    <script>
    function toggleLoginPassword() {
        const input = document.getElementById('login-password');
        input.type = input.type === 'password' ? 'text' : 'password';
    }
    </script>
</body>
</html>