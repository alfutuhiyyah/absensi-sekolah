<?php
session_start();
include 'koneksi.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: data_siswa.php?status=danger&msg=ID+Siswa+tidak+ditemukan");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = mysqli_query($conn, "SELECT * FROM siswa WHERE id = '$id'");
$s = mysqli_fetch_assoc($query);

if (!$s) {
    header("location: data_siswa.php?status=danger&msg=Data+siswa+tidak+ditemukan");
    exit;
}

$q_set = mysqli_query($conn, "SELECT logo_sekolah, timezone, nama_sekolah FROM pengaturan WHERE id=1");
$res_set = mysqli_fetch_assoc($q_set);
$logo = $res_set['logo_sekolah'] ?? 'logo.png';
$tz = $res_set['timezone'] ?? 'Asia/Jakarta';
$nama_sekolah = $res_set['nama_sekolah'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Wajah - <?= $s['nama'] ?></title>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-body: #f9fafb;
            --bg-card: #ffffff;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --success-color: #10b981;
            --warning-bg: #fffbeb;
            --warning-text: #b45309;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar-custom {
            background-color: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1.1rem;
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            max-width: 600px;
            margin: 2rem auto;
        }

        .video-wrapper {
            position: relative;
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            background-color: #000;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            aspect-ratio: 4/3;
        }

        video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(-1);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
            background-color: var(--warning-bg);
            color: var(--warning-text);
            margin-bottom: 1.5rem;
        }

        .form-select {
            border-radius: 8px;
            border-color: var(--border-color);
            padding: 0.625rem;
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .btn-primary-custom {
            background-color: var(--primary-color);
            border: none;
            border-radius: 8px;
            padding: 0.75rem;
            font-weight: 600;
            width: 100%;
            color: white;
            transition: background 0.2s;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
        }

        .btn-primary-custom:disabled {
            background-color: #9ca3af;
        }

        .btn-outline-custom {
            border: 1px solid var(--border-color);
            background: transparent;
            color: var(--text-primary);
            border-radius: 8px;
            padding: 0.75rem;
            font-weight: 600;
            width: 100%;
            transition: background 0.2s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-outline-custom:hover {
            background-color: #f3f4f6;
        }

        .student-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .toast-container {
            z-index: 1100;
        }
    </style>
</head>

<body>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive"
            aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <nav class="navbar-custom">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="navbar-brand d-flex align-items-center gap-2" href="dashboard.php">
                <img src="img/<?= $logo ?>" width="32" height="32" class="rounded-circle border">
                <span><?= htmlspecialchars($nama_sekolah) ?></span>
            </a>
            <div class="d-flex align-items-center gap-2 text-secondary small fw-medium">
                <i class="bi bi-clock"></i>
                <span id="live-clock">--:--:--</span>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="card-modern text-center">
            <h1 class="student-name"><?= $s['nama'] ?></h1>
            <p class="text-secondary small mb-4">Posisikan wajah tepat di tengah bingkai kamera</p>

            <div class="text-start mb-2">
                <label class="form-label small fw-bold text-secondary">Pilih Kamera</label>
                <select id="camera-list" class="form-select">
                    <option value="">Mendeteksi perangkat...</option>
                </select>
            </div>

            <div class="video-wrapper">
                <video id="video" autoplay muted playsinline></video>
            </div>

            <div id="status-text" class="status-badge">
                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                Mengaktifkan Kamera...
            </div>

            <div class="row g-3">
                <div class="col-8">
                    <button id="capture" class="btn btn-primary-custom" disabled>
                        DAFTARKAN
                    </button>
                </div>
                <div class="col-4">
                    <a href="data_siswa.php" class="btn btn-outline-custom">Batal</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const video = document.getElementById('video');
        const cameraList = document.getElementById('camera-list');
        const statusText = document.getElementById('status-text');
        const btnCapture = document.getElementById('capture');
        const toastEl = document.getElementById('liveToast');
        const toastMsg = document.getElementById('toastMessage');
        const bsToast = new bootstrap.Toast(toastEl);
        let currentStream = null;

        function showNotification(type, message) {
            toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning');
            toastEl.classList.add('bg-' + type);
            toastMsg.innerText = message;
            bsToast.show();
        }

        function updateClock() {
            const tz = '<?= $tz ?>';
            try {
                const now = new Intl.DateTimeFormat('en-US', {
                    timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
                }).format(new Date());
                document.getElementById('live-clock').textContent = now;
            } catch (e) { document.getElementById('live-clock').textContent = new Date().toLocaleTimeString(); }
        }
        setInterval(updateClock, 1000);
        updateClock();

        async function initKamera() {
            try {
                statusText.innerHTML = "Meminta Izin Kamera...";
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                stream.getTracks().forEach(t => t.stop());

                const devices = await navigator.mediaDevices.enumerateDevices();
                const videoDevices = devices.filter(device => device.kind === 'videoinput');

                cameraList.innerHTML = '';
                videoDevices.forEach((device, index) => {
                    const option = document.createElement('option');
                    option.value = device.deviceId;
                    option.text = device.label || `Kamera ${index + 1}`;
                    cameraList.appendChild(option);
                });

                if (videoDevices.length > 0) {
                    startStream(videoDevices[0].deviceId);
                    initAI();
                }
            } catch (err) {
                statusText.innerHTML = "<span class='text-danger'>Akses Kamera Ditolak!</span>";
                statusText.style.backgroundColor = "#fee2e2";
                statusText.style.color = "#991b1b";
                showNotification('danger', 'Gagal mengakses kamera. Periksa perizinan browser Anda.');
            }
        }

        async function startStream(id) {
            if (currentStream) currentStream.getTracks().forEach(t => t.stop());
            try {
                currentStream = await navigator.mediaDevices.getUserMedia({ video: { deviceId: id } });
                video.srcObject = currentStream;
            } catch (e) { console.error(e); }
        }

        async function initAI() {
            try {
                statusText.innerHTML = "<span class='spinner-border spinner-border-sm me-2'></span> Memuat Model AI...";
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri('./models'),
                    faceapi.nets.faceLandmark68Net.loadFromUri('./models'),
                    faceapi.nets.faceRecognitionNet.loadFromUri('./models')
                ]);
                statusText.innerHTML = "Sistem Siap. Silakan Daftar.";
                statusText.style.backgroundColor = "#dcfce7";
                statusText.style.color = "#166534";
                btnCapture.disabled = false;
            } catch (err) {
                statusText.innerHTML = "<span class='text-danger'>Gagal memuat model AI.</span>";
                showNotification('danger', 'Gagal memuat modul pengenalan wajah.');
            }
        }

        btnCapture.addEventListener('click', async () => {
            btnCapture.disabled = true;
            statusText.innerHTML = "Menganalisa Wajah...";

            const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!detection) {
                showNotification('warning', 'Wajah tidak terdeteksi! Pastikan pencahayaan cukup dan wajah terlihat jelas.');
                btnCapture.disabled = false;
                statusText.innerHTML = "Sistem Siap. Silakan Daftar.";
                return;
            }

            const faceData = JSON.stringify(Array.from(detection.descriptor));
            fetch('simpan_wajah.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=<?= $id ?>&descriptor=${encodeURIComponent(faceData)}`
            })
                .then(res => res.text())
                .then(result => {
                    if (result.includes("success")) {
                        window.location.href = 'data_siswa.php?status=success&msg=Registrasi+Wajah+Berhasil';
                    } else {
                        showNotification('danger', 'Gagal menyimpan data: ' + result);
                        btnCapture.disabled = false;
                        statusText.innerHTML = "Gagal. Coba Lagi.";
                    }
                });
        });

        cameraList.addEventListener('change', () => startStream(cameraList.value));
        window.onload = initKamera;
    </script>
</body>

</html>