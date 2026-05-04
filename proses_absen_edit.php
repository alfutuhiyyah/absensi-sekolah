<?php
session_start();
include 'koneksi.php';

$querySetting = mysqli_query($conn, "SELECT nama_sekolah, timezone FROM pengaturan WHERE id=1");
$pengaturan = mysqli_fetch_assoc($querySetting);
$nama_sekolah = htmlspecialchars($pengaturan['nama_sekolah']);
$timezone_aktif = $pengaturan['timezone'] ?? 'Asia/Jakarta';

$query = mysqli_query($conn, "SELECT nis, nama, kelas, foto, face_descriptor FROM siswa WHERE face_descriptor IS NOT NULL AND face_descriptor != ''");
$db_faces = [];
while ($row = mysqli_fetch_assoc($query)) {
    $db_faces[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link rel="shortcut icon" href="img/mts_mukhtar_syafaat.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Recognition - <?= $nama_sekolah; ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap"
        rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --border: #e2e8f0;
            --primary: #2563eb;
            --success: #16a34a;
            --warning: #f59e0b;
            --danger: #dc2626;
            --text: #0f172a;
            --muted: #64748b;
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 10px;
        }

        .main-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 20px;
            width: 100%;
            max-width: 720px;
            text-align: center;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.06);
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }

        .video-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 4/3;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
            border: 2px solid var(--border);
        }

        video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(-1);
        }

        .scanner-line {
            position: absolute;
            width: 100%;
            height: 2px;
            background: var(--primary);
            top: 50%;
            animation: scan 3s infinite ease-in-out;
            opacity: 0.6;
            z-index: 10;
        }

        @keyframes scan {

            0%,
            100% {
                top: 10%;
            }

            50% {
                top: 90%;
            }
        }

        .camera-select-box {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 8px 12px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .status-badge {
            border: 1px solid var(--border);
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            margin-top: 15px;
            color: var(--muted);
            display: inline-block;
        }

        .time-box {
            border: 1px solid var(--border);
            padding: 6px 15px;
            border-radius: 50px;
            font-family: monospace;
            font-weight: 700;
            color: var(--primary);
        }

        .btn-action {
            border: 1px solid var(--border);
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            color: var(--text);
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .btn-action:hover {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .modal-content {
            border-radius: 24px;
            border: 1px solid var(--border);
        }

        .modal-header-custom {
            padding: 15px;
            text-align: center;
            font-weight: 800;
            border-top-left-radius: 23px;
            border-top-right-radius: 23px;
        }

        .bg-success-custom {
            background: var(--success);
            color: #fff;
        }

        .bg-warning-custom {
            background: var(--warning);
            color: #000;
        }

        .modal-body img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid var(--border);
            margin-bottom: 15px;
        }

        @media (min-width: 768px) {
            .main-card {
                padding: 32px;
            }

            .section-title {
                font-size: 1.25rem;
                letter-spacing: 2px;
            }

            .modal-body img {
                width: 160px;
                height: 160px;
            }
        }

        @media (max-width: 480px) {
            .footer-controls {
                flex-direction: column;
                gap: 10px !important;
            }

            .btn-action {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

    <div class="main-card">
        <div class="section-title">
            <i class="bi bi-person-bounding-box me-2"></i>Face Recognition
        </div>

        <select id="camera-list" class="form-select camera-select-box">
            <option>Detecting Cameras...</option>
        </select>

        <div class="video-wrapper">
            <video id="video" autoplay muted playsinline></video>
            <div class="scanner-line"></div>
        </div>

        <div id="status-text" class="status-badge">
            Initializing Neural Network...
        </div>

        <div class="mt-4 d-flex justify-content-center align-items-center gap-3 footer-controls">
            <div class="time-box">
                <i class="bi bi-clock me-2"></i><span id="live-clock">00:00:00</span>
            </div>
            <a href="index.php" class="btn-action">Scan RFID</a>
        </div>
    </div>

    <div class="modal fade" id="modalAbsen" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered mx-3 mx-sm-auto">
            <div class="modal-content shadow">
                <div id="modal-header" class="modal-header-custom">STATUS</div>
                <div class="modal-body text-center p-4 p-md-5">
                    <img id="m-foto" src="">
                    <h3 id="m-nama" class="fw-bold mb-1 fs-4"></h3>
                    <div id="m-kelas" class="text-muted mb-3 small"></div>
                    <div id="m-pesan" class="fw-bold fs-5"></div>
                </div>
            </div>
        </div>
    </div>

    <audio id="snd-success" src="https://assets.mixkit.co/sfx/preview/mixkit-correct-answer-tone-2870.mp3"></audio>
    <audio id="snd-fail"
        src="https://assets.mixkit.co/sfx/preview/mixkit-wrong-answer-fail-notification-946.mp3"></audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const video = document.getElementById('video');
        const cameraList = document.getElementById('camera-list');
        const statusText = document.getElementById('status-text');
        const modalAbsen = new bootstrap.Modal(document.getElementById('modalAbsen'));
        const rawDataSiswa = <?= json_encode($db_faces) ?>;

        let faceMatcher = null, isProcessing = false, currentStream = null, labeledDescriptors = [];

        function updateClock() {
            const opt = { timeZone: '<?= $timezone_aktif ?>', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const clockEl = document.getElementById('live-clock');
            if (clockEl) clockEl.textContent = new Intl.DateTimeFormat('en-US', opt).format(new Date());
        }
        setInterval(updateClock, 1000);

        async function initAI() {
            try {
                await Promise.all([
                    faceapi.nets.ssdMobilenetv1.loadFromUri('./models'),
                    faceapi.nets.faceLandmark68Net.loadFromUri('./models'),
                    faceapi.nets.faceRecognitionNet.loadFromUri('./models')
                ]);

                rawDataSiswa.forEach(s => {
                    if (s.face_descriptor) {
                        const desc = new Float32Array(JSON.parse(s.face_descriptor));
                        labeledDescriptors.push(new faceapi.LabeledFaceDescriptors(s.nis, [desc]));
                    }
                });

                if (labeledDescriptors.length > 0) {
                    faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.5);
                    statusText.innerText = "System Ready - Look at Camera";
                } else {
                    statusText.innerText = "No face data found in database";
                }
                loadCameras();
            } catch (err) {
                statusText.innerText = "Error loading AI models";
                console.error(err);
            }
        }

        async function loadCameras() {
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                const cams = devices.filter(d => d.kind === 'videoinput');
                cameraList.innerHTML = '';
                cams.forEach((d, i) => {
                    const o = document.createElement('option');
                    o.value = d.deviceId;
                    o.text = d.label || `Camera ${i + 1}`;
                    cameraList.appendChild(o);
                });
                if (cams.length > 0) startCamera(cams[0].deviceId);
            } catch (err) {
                statusText.innerText = "Camera access denied";
            }
        }

        async function startCamera(id) {
            if (currentStream) currentStream.getTracks().forEach(t => t.stop());
            try {
                currentStream = await navigator.mediaDevices.getUserMedia({
                    video: { deviceId: id ? { exact: id } : undefined }
                });
                video.srcObject = currentStream;
                detectFace();
            } catch (err) {
                console.error(err);
            }
        }

        cameraList.addEventListener('change', () => startCamera(cameraList.value));

        async function detectFace() {
            setInterval(async () => {
                if (isProcessing || !faceMatcher) return;
                const det = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();
                if (det) {
                    const match = faceMatcher.findBestMatch(det.descriptor);
                    if (match.label !== 'unknown' && match.distance < 0.45) {
                        isProcessing = true;
                        sendAttendance(match.label);
                    }
                }
            }, 600);
        }

        function sendAttendance(nis) {
            $.post('proses_absen.php', { nis }, res => {
                try {
                    const d = JSON.parse(res);
                    $('#m-nama').text(d.nama);
                    $('#m-kelas').text(d.kelas);
                    $('#m-foto').attr('src', 'img/siswa/' + (d.foto || 'default.jpg'));
                    $('#m-pesan').text(d.pesan);

                    if (d.status === 'success') {
                        $('#modal-header').attr('class', 'modal-header-custom bg-success-custom').text('ACCESS GRANTED');
                        document.getElementById('snd-success').play();
                    } else {
                        $('#modal-header').attr('class', 'modal-header-custom bg-warning-custom').text('DATA RECORDED');
                        document.getElementById('snd-fail').play();
                    }

                    modalAbsen.show();
                    setTimeout(() => {
                        modalAbsen.hide();
                        isProcessing = false;
                    }, 3000);
                } catch (e) {
                    isProcessing = false;
                }
            });
        }

        window.onload = initAI;
    </script>
</body>

</html>