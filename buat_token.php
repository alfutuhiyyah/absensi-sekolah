<?php
session_start();
include 'koneksi.php';
include 'helper_token.php';

if (!isset($_SESSION['login']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'piket')) {
    header("location: login.php");
    exit;
}

$tokenData = getOrUpdateToken($conn);
$token = $tokenData['token'];
$expires = $tokenData['expires_at'];

$sisa_waktu = strtotime($expires) - time();
$sisa_waktu = ($sisa_waktu < 0) ? 0 : $sisa_waktu;

$query_set = mysqli_query($conn, "SELECT nama_sekolah FROM pengaturan WHERE id=1");
$set_sch = mysqli_fetch_assoc($query_set);
$nama_sekolah = $set_sch['nama_sekolah'] ?? 'Sistem Absensi';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Token Akses Kiosk | <?= htmlspecialchars($nama_sekolah) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <meta http-equiv="refresh" content="<?= $sisa_waktu + 2 ?>">

    <style>
        :root {
            --bg-body: #f9fafb;
            --bg-card: #ffffff;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --primary-bg: #eef2ff;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
        }

        .container-custom {
            max-width: 550px;
            margin: 0 auto;
            text-align: center;
        }

        .token-display-box {
            background-color: #f9fafb;
            border: 2px dashed var(--border-color);
            border-radius: 16px;
            padding: 40px 10px;
            margin: 24px 0;
            transition: all 0.3s ease;
        }

        .token-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-secondary);
            font-weight: 700;
            margin-bottom: 12px;
            display: block;
        }

        .token-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: 6px;
            line-height: 1;
        }

        .timer-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #ffffff;
            color: var(--text-primary);
            padding: 10px 24px;
            border-radius: 99px;
            font-size: 0.9rem;
            font-weight: 600;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .info-box {
            background-color: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-top: 32px;
            text-align: left;
            display: flex;
            gap: 16px;
            font-size: 0.875rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        .countdown-text {
            color: var(--primary-color);
            font-variant-numeric: tabular-nums;
        }

        @media (max-width: 480px) {
            .token-value {
                font-size: 2.5rem;
                letter-spacing: 4px;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <main class="container">
        <div class="container-custom">
            <div class="token-display-box" id="tokenCard">
                <span class="token-label">Kode Token Aktif</span>
                <div class="token-value" id="tokenText"><?= htmlspecialchars($token) ?></div>
            </div>

            <div class="timer-badge">
                <i class="bi bi-clock-history"></i>
                <span>Berubah dalam <span id="countdown" class="countdown-text">--:--</span></span>
            </div>

            <div class="info-box">
                <i class="bi bi-info-circle-fill text-primary fs-4"></i>
                <div>
                    <strong>Petunjuk Penggunaan:</strong><br>
                    Token berlaku 5 menit. Masukkan kode ini di pengaturan Kiosk untuk sinkronisasi.
                </div>
            </div>

            <p class="text-secondary small mt-5">
                <i class="bi bi-cpu me-1"></i> ID Server: <?= php_uname('n'); ?>
            </p>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let timeLeft = <?= (int) $sisa_waktu ?>;
        const countdownEl = document.getElementById("countdown");
        const tokenTextEl = document.getElementById("tokenText");

        function updateTimer() {
            if (timeLeft <= 0) {
                countdownEl.innerText = "Memuat...";
                tokenTextEl.style.opacity = "0.3";
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;

                countdownEl.innerText =
                    String(minutes).padStart(2, '0') + ":" +
                    String(seconds).padStart(2, '0');

                timeLeft--;
            }
        }

        setInterval(updateTimer, 1000);
        updateTimer();
    </script>
</body>

</html>