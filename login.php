<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['login'])) {
    header("location: dashboard.php");
    exit;
}

$q_set = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($q_set);
$nama_sekolah = $sett['nama_sekolah'] ?? "SISTEM ABSENSI";
$logo_sekolah = $sett['logo_sekolah'] ?? "default.png";

$error_message = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    $user = mysqli_fetch_assoc($query);

    if ($user) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['kelas_diampu'] = $user['kelas_diampu'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = !empty($user['nama_lengkap']) ? $user['nama_lengkap'] : $user['username'];
            header("location: dashboard.php");
            exit;
        } else {
            $error_message = "Kata sandi yang Anda masukkan salah.";
        }
    } else {
        $error_message = "Username tidak terdaftar di sistem.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php $page_title = "Login | " . $nama_sekolah; ?>
    <?php include 'includes/seo_header.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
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
            --accent-hover: #1d4ed8;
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
        }

        .header-section {
            text-align: center;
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

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            font-size: 14px;
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            transition: all 0.2s ease;
            color: var(--text-main);
            font-weight: 500;
        }

        .form-control:focus {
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
            gap: 10px;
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
                    <img src="img/<?= $logo_sekolah ?>" alt="Logo">
                </div>
                <h1 class="app-title"><?= $nama_sekolah ?></h1>
                <p class="app-subtitle">Selamat datang kembali, silakan masuk.</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= $error_message ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan Username" required
                        autocomplete="off">
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan Kata Sandi"
                        required>
                </div>

                <button type="submit" name="login" class="btn-submit">
                    Masuk Sekarang
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>