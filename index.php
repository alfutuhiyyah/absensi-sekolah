<?php
session_start();
include 'koneksi.php';

$is_admin_login = isset($_SESSION['login']) && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'piket');
$is_kiosk_mode = isset($_SESSION['kiosk_mode']) && $_SESSION['kiosk_mode'] === true;

if (!$is_admin_login && !$is_kiosk_mode) {
    header("location: kiosk_login.php");
    exit;
}

$querySetting = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
$pengaturan = mysqli_fetch_assoc($querySetting);
$nama_sekolah = htmlspecialchars($pengaturan['nama_sekolah']);
$logo_sekolah = $pengaturan['logo_sekolah'] ?? 'default.png';
$timezone_aktif = $pengaturan['timezone'] ?? 'Asia/Jakarta';

date_default_timezone_set($timezone_aktif);

$label_waktu = "WIB";
if ($timezone_aktif == 'Asia/Makassar')
    $label_waktu = "WITA";
if ($timezone_aktif == 'Asia/Jayapura')
    $label_waktu = "WIT";

$tgl_hari_ini = date('Y-m-d');
$queryAbsen = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as total_hadir FROM absensi WHERE DATE(waktu_masuk) = '$tgl_hari_ini'");
$total_hadir = mysqli_fetch_assoc($queryAbsen)['total_hadir'] ?? 0;

$page_title = "Scan RFID | " . $nama_sekolah;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php include 'includes/seo_header.php'; ?>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <style>
        :root {
            --bg-body: #f1f5f9;
            --card-bg: #ffffff;
            --primary: #2563eb;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #f59e0b;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
        }

        .navbar-modern {
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            padding: 0.75rem 1rem;
        }

        .scanner-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            height: 100%;
        }

        #reader-wrapper {
            position: relative;
            width: 100%;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
            border: 2px solid var(--border);
            margin-top: 0.5rem;
        }

        .scanner-laser {
            position: absolute;
            top: 50%;
            width: 100%;
            height: 2px;
            background: var(--danger);
            opacity: 0.7;
            z-index: 10;
        }

        .stat-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #fff;
            border: 4px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 1.5rem auto;
            font-size: 2.5rem;
            font-weight: 800;
        }

        .queue-box {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.25rem;
            margin-top: auto;
        }

        .btn-icon {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            border: 1px solid var(--border);
            color: var(--text-muted);
            background: #fff;
            text-decoration: none;
        }

        .btn-icon:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        #rfid_field {
            position: absolute;
            left: -9999px;
        }

        .modal-content {
            border-radius: 24px;
            border: 1px solid var(--border);
        }

        .modal-header-custom {
            padding: 1.5rem;
            text-align: center;
            font-weight: 800;
            font-size: 1.25rem;
            border-top-left-radius: 24px;
            border-top-right-radius: 24px;
        }

        .bg-success-custom {
            background: var(--success);
            color: #fff;
        }

        .bg-warning-custom {
            background: var(--warning);
            color: #000;
        }

        .bg-danger-custom {
            background: var(--danger);
            color: #fff;
        }

        .m-foto-container {
            width: 150px;
            height: 150px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid var(--border);
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #m-foto {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        @media (min-width: 768px) {
            .navbar-modern {
                padding: 1rem 1.5rem;
            }

            .stat-circle {
                width: 140px;
                height: 140px;
                font-size: 3rem;
            }

            .m-foto-container {
                width: 180px;
                height: 180px;
            }

            .scanner-card {
                padding: 24px;
            }
        }

        @media (max-width: 576px) {
            .navbar-modern .fw-bold {
                font-size: 0.9rem;
            }

            .navbar-modern small {
                font-size: 0.75rem;
            }

            .btn-icon {
                width: 35px;
                height: 35px;
            }

            .scanner-card {
                border-radius: 16px;
            }
        }
    </style>
</head>

<body>
    <input type="text" id="rfid_field" autofocus autocomplete="off">

    <header class="sticky-top mb-3 mb-md-4">
        <nav class="navbar-modern">
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <img src="img/<?= $logo_sekolah ?>" width="35" class="d-sm-block" alt="Logo Sekolah">
                    <div>
                        <h1 class="fw-bold text-truncate m-0 fs-6" style="max-width: 150px;"><?= $nama_sekolah ?></h1>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <div class="text-end me-1 me-md-0">
                        <div id="live-clock" class="fw-bold font-monospace small">00:00:00</div>
                    </div>
                    <a href="scan_wajah.php" class="btn-icon" title="Scan Wajah"><i
                            class="bi bi-person-bounding-box"></i></a>
                    <a href="dashboard.php" class="btn-icon" title="Dashboard"><i class="bi bi-grid-fill"></i></a>
                </div>
            </div>
        </nav>
    </header>

    <div class="container pb-4">
        <div class="row g-3 g-md-4">
            <div class="col-12 col-lg-8">
                <div class="scanner-card">
                    <div class="d-flex align-items-center mb-3">
                        <i class="bi bi-camera-video me-2 text-primary"></i>
                        <select id="camera-list" class="form-select form-select-sm border-0 bg-light"></select>
                    </div>
                    <div id="reader-wrapper">
                        <div class="scanner-laser"></div>
                        <div id="reader"></div>
                    </div>
                    <div class="mt-3 text-center d-lg-none">
                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i> Posisikan QR Code di dalam
                            kotak scan</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="scanner-card text-center">
                    <h6 class="text-muted fw-bold text-uppercase small mb-0">Total Hadir Hari Ini</h6>
                    <div class="stat-circle" id="stat_hadir"><?= $total_hadir ?></div>
                    <div class="queue-box">
                        <h2 id="wa-count" class="mb-1">0</h2>
                        <small class="text-muted">Pesan Pending WhatsApp</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalRes" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered mx-3 mx-sm-auto">
            <div class="modal-content">
                <div id="m-head" class="modal-header-custom">STATUS</div>
                <div class="modal-body text-center p-4">
                    <div class="m-foto-container">
                        <img id="m-foto" src="" style="display:none;" alt="Foto Siswa">
                        <i id="m-icon-placeholder" class="bi bi-person-circle text-light" style="font-size: 5rem;"></i>
                    </div>
                    <h3 id="m-nama" class="fw-bold fs-4"></h3>
                    <div id="m-kelas" class="text-muted mb-3"></div>
                    <div id="m-pesan" class="fw-bold fs-5"></div>
                </div>
            </div>
        </div>
    </div>

    <audio id="snd-ok" src="https://assets.mixkit.co/sfx/preview/mixkit-correct-answer-tone-2870.mp3"></audio>
    <audio id="snd-no" src="https://assets.mixkit.co/sfx/preview/mixkit-wrong-answer-fail-notification-946.mp3"></audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const rfidInput = document.getElementById('rfid_field');
        const modalRes = new bootstrap.Modal(document.getElementById('modalRes'));
        let html5QrCode, isProcessing = false;

        document.addEventListener('click', () => rfidInput.focus());

        rfidInput.addEventListener('keypress', e => {
            if (e.key === 'Enter' && !isProcessing) {
                prosesAbsen(rfidInput.value);
                rfidInput.value = '';
            }
        });

        function loadCameras() {
            Html5Qrcode.getCameras().then(devices => {
                const cameraList = document.getElementById('camera-list');
                if (devices.length) {
                    devices.forEach(device => {
                        const opt = document.createElement('option');
                        opt.value = device.id;
                        opt.text = device.label;
                        cameraList.appendChild(opt);
                    });
                    startCamera(devices[0].id);

                    cameraList.addEventListener('change', e => {
                        html5QrCode.stop().then(() => startCamera(e.target.value));
                    });
                }
            }).catch(err => console.error("Camera Error", err));
        }

        async function startCamera(id) {
            html5QrCode = new Html5Qrcode("reader");
            const config = {
                fps: 20,
                qrbox: (window.innerWidth < 600) ? 200 : 250
            };
            html5QrCode.start(id, config, text => {
                if (!isProcessing) prosesAbsen(text);
            });
        }

        function prosesAbsen(nis) {
            isProcessing = true;
            $.post('proses_absen.php', { nis }, res => {
                try {
                    const d = JSON.parse(res);
                    const head = $('#m-head');

                    head.removeClass('bg-success-custom bg-warning-custom bg-danger-custom');
                    if (d.status === 'success') {
                        head.addClass('bg-success-custom').text('BERHASIL');
                        document.getElementById('snd-ok').play();
                        $('#stat_hadir').text(parseInt($('#stat_hadir').text()) + 1);
                    } else if (d.status === 'warning') {
                        head.addClass('bg-warning-custom').text('PERINGATAN');
                        document.getElementById('snd-no').play();
                    } else {
                        head.addClass('bg-danger-custom').text('GAGAL');
                        document.getElementById('snd-no').play();
                    }

                    $('#m-nama').text(d.nama);
                    $('#m-kelas').text(d.kelas);
                    $('#m-pesan').html(d.pesan);

                    if (d.foto && d.foto !== '') {
                        $('#m-foto').attr('src', 'img/siswa/' + d.foto + '?t=' + new Date().getTime()).show();
                        $('#m-icon-placeholder').hide();
                    } else {
                        $('#m-foto').hide();
                        $('#m-icon-placeholder').show();
                    }

                    modalRes.show();
                    setTimeout(() => {
                        modalRes.hide();
                        isProcessing = false;
                        rfidInput.focus();
                    }, 3000);
                } catch (e) {
                    isProcessing = false;
                }
            });
        }

        function updateClock() {
            const opt = { timeZone: '<?= $timezone_aktif ?>', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const clock = document.getElementById('live-clock');
            if (clock) clock.textContent = new Intl.DateTimeFormat('en-US', opt).format(new Date());
        }

        setInterval(updateClock, 1000);
        document.addEventListener('DOMContentLoaded', loadCameras);
    </script>
</body>

</html>