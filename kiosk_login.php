<?php
session_start();
include 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$q_set = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($q_set);
$nama_sekolah = $sett['nama_sekolah'] ?? "SISTEM ABSENSI";
$logo_sekolah = $sett['logo_sekolah'] ?? "default.png";

$error = '';

if (isset($_POST['submit_token'])) {
    $input_token = mysqli_real_escape_string($conn, $_POST['token']);
    $now = date('Y-m-d H:i:s');

    $sql = "SELECT * FROM kiosk_tokens WHERE id = 1 AND token = '$input_token' AND expires_at > '$now'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $_SESSION['kiosk_mode'] = true;
        $_SESSION['fresh_login'] = true;
        header("Location: index.php");
        exit;
    } else {
        $cek_expired = mysqli_query($conn, "SELECT * FROM kiosk_tokens WHERE id = 1 AND token = '$input_token'");
        if (mysqli_num_rows($cek_expired) > 0) {
            $error = "Token sudah kadaluarsa! Silakan minta token baru.";
        } else {
            $error = "Token salah! Periksa kembali kode anda.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link rel="shortcut icon" href="img/mts_mukhtar_syafaat.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mode Kiosk | <?= $nama_sekolah ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --primary-bg: #f3f4f6;
            --card-bg: #ffffff;
            --input-bg: #f9fafb;
            --border-color: #e5e7eb;
            --text-main: #111827;
            --text-muted: #6b7280;
            --accent-color: #2563eb;
            --error-bg: #fef2f2;
            --error-text: #ef4444;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--primary-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
            color: var(--text-main);
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }

        .login-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(0, 0, 0, 0.02);
            text-align: center;
        }

        .header-section {
            margin-bottom: 28px;
        }

        .logo-box {
            width: 64px;
            height: 64px;
            background: var(--input-bg);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            border: 1px solid var(--border-color);
            color: var(--accent-color);
            font-size: 24px;
        }

        .logo-box img {
            max-width: 40px;
            max-height: 40px;
            object-fit: contain;
        }

        .app-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--text-main);
            letter-spacing: -0.025em;
        }

        .app-subtitle {
            font-size: 14px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .form-control-token {
            width: 100%;
            padding: 14px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 24px;
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            transition: all 0.2s ease;
            color: var(--text-main);
            font-weight: 700;
            text-align: center;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        .form-control-token:focus {
            background-color: #fff;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .btn-submit {
            width: 100%;
            background-color: var(--text-main);
            color: #ffffff;
            font-weight: 600;
            padding: 14px;
            border-radius: 12px;
            border: none;
            font-size: 14px;
            margin-top: 10px;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .btn-submit:hover {
            opacity: 0.9;
        }

        .alert-error {
            background-color: var(--error-bg);
            color: var(--error-text);
            padding: 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .link-admin {
            display: inline-block;
            margin-top: 24px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .link-admin:hover {
            color: var(--text-main);
        }

        @media (min-width: 576px) {
            .login-card {
                padding: 40px;
            }

            .app-title {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

    <div class="login-wrapper">
        <div class="login-card">

            <div class="header-section">
                <div class="logo-box">
                    <?php if ($logo_sekolah != "default.png"): ?>
                        <img src="img/<?= $logo_sekolah ?>" alt="Logo">
                    <?php else: ?>
                        <i class="bi bi-display"></i>
                    <?php endif; ?>
                </div>
                <h1 class="app-title">Mode Kiosk</h1>
                <p class="app-subtitle">Masukkan token untuk aktifkan perangkat.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <input type="text" name="token" class="form-control-token" placeholder="······" maxlength="6"
                        autocomplete="off" required autofocus>
                </div>

                <button type="submit" name="submit_token" class="btn-submit">
                    Aktifkan Perangkat
                </button>
            </form>

            <div class="mt-4">
                <a href="login.php"
                    class="btn w-100 py-2 rounded-3 d-flex align-items-center justify-content-center gap-2"
                    style="border:1px solid var(--border-color); background:#fff; font-weight:600; font-size:13px; color:var(--text-main);">
                    <i class="bi bi-shield-lock"></i>
                    Login Administrator
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>